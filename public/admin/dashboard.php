<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::requireRole(['admin']);
$db = Database::getConnection();

// KPI Data
$totalSales = (float)$db->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'paid'")->fetchColumn();
$activeOrders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE status IN ('draft', 'ordered')")->fetchColumn();
$pendingRes = (int)$db->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'")->fetchColumn();
$occupiedTables = (int)$db->query("SELECT COUNT(*) FROM dining_tables WHERE status = 'occupied'")->fetchColumn();
$totalTables = (int)$db->query("SELECT COUNT(*) FROM dining_tables")->fetchColumn();

// Top Menu
$topMenus = $db->query("
    SELECT m.name, SUM(oi.quantity) AS total_qty
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN menus m ON oi.menu_id = m.id
    WHERE o.status != 'cancelled'
    GROUP BY m.id, m.name
    ORDER BY total_qty DESC
    LIMIT 6
")->fetchAll();
$maxQty = !empty($topMenus) ? max(array_column($topMenus, 'total_qty')) : 1;

// Recent Payments
$recentPayments = $db->query("
    SELECT p.*, o.order_number, t.table_number, a.name AS area_name
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    LEFT JOIN dining_tables t ON o.dining_table_id = t.id
    LEFT JOIN areas a ON t.area_id = a.id
    ORDER BY p.paid_at DESC
    LIMIT 6
")->fetchAll();

// Sales by Method
$byMethod = $db->query("SELECT method, COUNT(*) AS cnt, SUM(amount) AS total FROM payments WHERE status = 'success' GROUP BY method")->fetchAll();

$pageTitle = "Dashboard - Admin";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<h1 class="page-title">Dashboard</h1>
<div class="card" style="background: #fef2f2; border: 1.5px solid #fecaca; display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
        <strong style="color: #991b1b; font-size: 1rem;">🔐 Kode OTP Otorisasi Void Kasir</strong>
        <p style="margin: 4px 0 0 0; font-size: 0.85rem; color: #7f1d1d;">Berikan kode 6 digit ini kepada kasir hanya jika menyetujui pembatalan (Void) pesanan yang sudah masuk dapur. Kode diperbarui otomatis setiap 5 menit.</p>
    </div>
    <div style="background: #dc2626; color: #fff; font-size: 1.5rem; font-weight: 800; letter-spacing: 4px; padding: 10px 20px; border-radius: 12px;">
        <?= \App\Helpers\AuthHelper::generateVoidOtp() ?>
    </div>
</div>
<div class="grid-3">
    <div class="card kpi-purple">
        <div style="font-weight:600;">Total Penjualan Lunas</div>
        <div class="kpi-big">Rp <?= number_format($totalSales, 0, ',', '.') ?></div>
        <div style="font-size:0.85rem; opacity:0.9;">Akumulasi seluruh transaksi paid</div>
    </div>
    <div class="card kpi-mint">
        <div style="font-weight:600;">Pesanan aktif</div>
        <div class="kpi-big"><?= $activeOrders ?></div>
        <div style="font-size:0.85rem;">Draft dan sedang diproses</div>
    </div>
    <div class="card kpi-yellow">
        <div style="font-weight:600;">Reservasi pending</div>
        <div class="kpi-big"><?= $pendingRes ?></div>
        <div style="font-size:0.85rem;">Perlu verifikasi kasir</div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h3>Meja terisi saat ini</h3>
        <div style="font-size:2rem; font-weight:800; color:var(--primary);"><?= $occupiedTables ?> / <?= $totalTables ?> <span style="font-size:1rem; font-weight:500; color:var(--text-muted);">Meja Occupied</span></div>
        <div class="bar-track" style="margin-top:14px; height:16px;">
            <div class="bar-fill" style="width: <?= $totalTables > 0 ? round(($occupiedTables/$totalTables)*100) : 0 ?>%;"></div>
        </div>
    </div>

    <div class="card">
        <h3>Rekap Metode Bayar</h3>
        <?php if (empty($byMethod)): ?>
            <p style="color:var(--text-muted);">Belum ada data pembayaran.</p>
        <?php else: ?>
            <div class="grid-2">
                <?php foreach ($byMethod as $bm): ?>
                    <div style="padding:10px; background:var(--bg-body); border-radius:12px;">
                        <strong style="text-transform:uppercase;"><?= AuthHelper::e($bm['method']) ?></strong> (<?= $bm['cnt'] ?>x)<br>
                        <span style="color:var(--primary); font-weight:700;">Rp <?= number_format($bm['total'], 0, ',', '.') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h3>Menu terlaris</h3>
        <?php if (empty($topMenus)): ?>
            <p style="color:var(--text-muted);">Belum ada data penjualan menu.</p>
        <?php else: ?>
            <?php foreach ($topMenus as $tm): ?>
                <div class="bar-row">
                    <div class="bar-label"><?= AuthHelper::e($tm['name']) ?></div>
                    <div class="bar-track">
                        <div class="bar-fill" style="width: <?= round(($tm['total_qty'] / $maxQty) * 100) ?>%;"></div>
                    </div>
                    <div class="bar-val"><?= $tm['total_qty'] ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Pembayaran terakhir</h3>
        <div class="table-wrap">
            <table>
                <tbody>
                    <?php foreach ($recentPayments as $rp): ?>
                    <tr>
                        <td><strong><?= AuthHelper::e($rp['order_number']) ?></strong></td>
                        <td><?= $rp['table_number'] ? AuthHelper::e($rp['area_name'] . ' - ' . $rp['table_number']) : 'Takeaway' ?></td>
                        <td><span class="badge badge-success"><?= AuthHelper::e($rp['method']) ?></span></td>
                        <td style="text-align:right; font-weight:700;">Rp <?= number_format($rp['amount'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
