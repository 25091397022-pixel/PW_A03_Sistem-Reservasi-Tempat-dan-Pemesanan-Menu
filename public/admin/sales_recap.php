<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::requireRole(['admin']);
$db = Database::getConnection();

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate   = $_GET['end_date']   ?? date('Y-m-d');

// 1. Ringkasan Omzet
$stmtSummary = $db->prepare("
    SELECT 
        COUNT(CASE WHEN status IN ('paid', 'completed') THEN 1 END) AS total_orders,
        COALESCE(SUM(CASE WHEN status IN ('paid', 'completed') THEN total_amount ELSE 0 END), 0) AS gross_sales,
        COALESCE(SUM(CASE WHEN status IN ('paid', 'completed') THEN discount_amount ELSE 0 END), 0) AS total_discount,
        COALESCE(SUM(CASE WHEN status IN ('paid', 'completed') THEN tax_amount ELSE 0 END), 0) AS total_tax,
        COUNT(CASE WHEN status = 'cancelled' THEN 1 END) AS total_void
    FROM orders
    WHERE DATE(created_at) BETWEEN ? AND ?
");
$stmtSummary->execute([$startDate, $endDate]);
$summary = $stmtSummary->fetch();

$avgBill = $summary['total_orders'] > 0 ? $summary['gross_sales'] / $summary['total_orders'] : 0;

// 2. Top 5 Menu Terlaris
$stmtTop = $db->prepare("
    SELECT m.name, SUM(oi.quantity) AS total_qty, SUM(oi.line_total) AS total_sales
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN menus m ON oi.menu_id = m.id
    WHERE DATE(o.created_at) BETWEEN ? AND ?
      AND o.status IN ('paid', 'completed')
    GROUP BY oi.menu_id, m.name
    ORDER BY total_qty DESC
    LIMIT 5
");
$stmtTop->execute([$startDate, $endDate]);
$topMenus = $stmtTop->fetchAll();

// 3. Rekap per Metode Pembayaran
$stmtPayment = $db->prepare("
    SELECT 
        COALESCE(payment_method, 'cash') AS method,
        COUNT(*) AS trx_count,
        SUM(total_amount) AS total_sales
    FROM orders
    WHERE DATE(created_at) BETWEEN ? AND ?
      AND status IN ('paid', 'completed')
    GROUP BY COALESCE(payment_method, 'cash')
    ORDER BY total_sales DESC
");
$stmtPayment->execute([$startDate, $endDate]);
$paymentMethods = $stmtPayment->fetchAll();

// 4. Rekap Penjualan Harian
$stmtDaily = $db->prepare("
    SELECT DATE(created_at) AS sale_date, COUNT(*) AS trx_count, SUM(total_amount) AS daily_sales
    FROM orders
    WHERE DATE(created_at) BETWEEN ? AND ?
      AND status IN ('paid', 'completed')
    GROUP BY DATE(created_at)
    ORDER BY sale_date DESC
");
$stmtDaily->execute([$startDate, $endDate]);
$dailySales = $stmtDaily->fetchAll();

$pageTitle = "Statistik & Sales Recap - Admin";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <h1 class="page-title" style="margin:0;">Statistik & Sales Recap</h1>
    <button type="button" onclick="window.print()" class="btn btn-outline btn-sm no-print">Cetak Laporan</button>
</div>

<div class="card no-print" style="margin:16px 0;">
    <form method="GET" style="display:flex; gap:10px; flex-wrap:wrap; align-items:end;">
        <div class="form-group" style="margin:0;">
            <label>Dari Tanggal</label>
            <input type="date" name="start_date" value="<?= AuthHelper::e($startDate) ?>">
        </div>
        <div class="form-group" style="margin:0;">
            <label>Sampai Tanggal</label>
            <input type="date" name="end_date" value="<?= AuthHelper::e($endDate) ?>">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Tampilkan</button>
    </form>
</div>

<?php
// Ambil info outlet untuk kop laporan cetak (opsional)
$outlet = $db->query("SELECT name, address, phone FROM outlets LIMIT 1")->fetch();
?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <h1 class="page-title" style="margin:0;">Statistik & Sales Recap</h1>
    <a href="print_sales_recap.php?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>"
       target="_blank"
       class="btn btn-primary btn-sm no-print">
        Print Recap
    </a>
</div>

<div class="grid-2" style="gap:14px; margin-bottom:16px;">
    <div class="card">
        <small style="color:var(--text-muted);">Total Omzet</small>
        <div style="font-size:1.5rem; font-weight:800; color:var(--primary);">Rp <?= number_format((float)$summary['gross_sales'], 0, ',', '.') ?></div>
        <small style="color:var(--text-muted);">Pajak: Rp <?= number_format((float)$summary['total_tax'], 0, ',', '.') ?> &bull; Diskon: Rp <?= number_format((float)$summary['total_discount'], 0, ',', '.') ?></small>
    </div>
    <div class="card">
        <small style="color:var(--text-muted);">Transaksi Lunas</small>
        <div style="font-size:1.5rem; font-weight:800;"><?= (int)$summary['total_orders'] ?> Bill</div>
        <small style="color:var(--text-muted);">Rata-rata: Rp <?= number_format((float)$avgBill, 0, ',', '.') ?>/bill &bull; Void: <?= (int)$summary['total_void'] ?></small>
    </div>
</div>

<div class="card" style="margin-bottom:16px;">
    <h3>Top 5 Menu Terlaris</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>MENU</th>
                    <th>TERJUAL</th>
                    <th style="text-align:right;">OMZET</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$topMenus): ?>
                    <tr><td colspan="3" style="text-align:center; color:var(--text-muted);">Belum ada data penjualan.</td></tr>
                <?php endif; ?>
                <?php foreach ($topMenus as $tm): ?>
                <tr>
                    <td><strong><?= AuthHelper::e($tm['name']) ?></strong></td>
                    <td><?= (int)$tm['total_qty'] ?> porsi</td>
                    <td style="text-align:right;">Rp <?= number_format((float)$tm['total_sales'], 0, ',', '.') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="margin-bottom:16px;">
    <h3>Rekap per Metode Pembayaran</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>METODE</th>
                    <th>JUMLAH TRANSAKSI</th>
                    <th style="text-align:right;">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$paymentMethods): ?>
                    <tr><td colspan="3" style="text-align:center; color:var(--text-muted);">Belum ada data pembayaran.</td></tr>
                <?php endif; ?>
                <?php foreach ($paymentMethods as $pm): ?>
                <tr>
                    <td><strong><?= strtoupper(AuthHelper::e($pm['method'])) ?></strong></td>
                    <td><?= (int)$pm['trx_count'] ?> Bill</td>
                    <td style="text-align:right;">Rp <?= number_format((float)$pm['total_sales'], 0, ',', '.') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h3>Rekap Penjualan Harian</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>TANGGAL</th>
                    <th>JUMLAH TRANSAKSI</th>
                    <th style="text-align:right;">TOTAL PENJUALAN</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$dailySales): ?>
                    <tr><td colspan="3" style="text-align:center; color:var(--text-muted);">Belum ada transaksi pada rentang ini.</td></tr>
                <?php endif; ?>
                <?php foreach ($dailySales as $ds): ?>
                <tr>
                    <td><?= AuthHelper::e($ds['sale_date']) ?></td>
                    <td><?= (int)$ds['trx_count'] ?> Bill</td>
                    <td style="text-align:right;"><strong>Rp <?= number_format((float)$ds['daily_sales'], 0, ',', '.') ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>