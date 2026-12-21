<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::requireRole(['cashier', 'admin']);
$db = Database::getConnection();

$date   = $_GET['date'] ?? date('Y-m-d');
$q      = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? 'paid'; // Default langsung tampilkan yang sudah payment

// 1. Ringkasan transaksi yang sudah payment pada tanggal terpilih
$stmtSummary = $db->prepare("
    SELECT 
        COUNT(*) AS total_paid,
        COALESCE(SUM(total_amount), 0) AS total_omzet
    FROM orders
    WHERE DATE(created_at) = ?
      AND status IN ('paid', 'completed')
");
$stmtSummary->execute([$date]);
$summary = $stmtSummary->fetch();

// 2. Query daftar transaksi sesuai tanggal, status, dan pencarian
$sql = "
    SELECT o.*, t.table_number, a.name AS area_name
    FROM orders o
    LEFT JOIN dining_tables t ON o.dining_table_id = t.id
    LEFT JOIN areas a ON t.area_id = a.id
    WHERE DATE(o.created_at) = ?
";
$params = [$date];

if ($status === 'paid') {
    $sql .= " AND o.status IN ('paid', 'completed')";
} elseif ($status === 'cancelled') {
    $sql .= " AND o.status = 'cancelled'";
} else {
    $sql .= " AND o.status IN ('paid', 'completed', 'cancelled')";
}

if ($q !== '') {
    $sql .= " AND (o.order_number LIKE ? OR o.guest_name LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

$sql .= " ORDER BY o.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$pageTitle = "Riwayat & Reprint Bill - Kasir";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<h1 class="page-title">Riwayat Transaksi & Reprint Bill</h1>

<div class="card" style="margin-bottom:16px;">
    <form method="GET" style="display:flex; gap:10px; flex-wrap:wrap; align-items:end;">
        <div class="form-group" style="margin:0;">
            <label>Tanggal</label>
            <input type="date" name="date" value="<?= AuthHelper::e($date) ?>" onchange="this.form.submit()">
        </div>
        <div class="form-group" style="margin:0;">
            <label>Status</label>
            <select name="status" onchange="this.form.submit()">
                <option value="paid" <?= $status === 'paid' ? 'selected' : '' ?>>Sudah Payment (Lunas)</option>
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Semua (Lunas & Void)</option>
                <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Void / Batal</option>
            </select>
        </div>
        <div class="form-group" style="margin:0; flex:1; min-width:200px;">
            <label>Cari No. Bill / Nama Tamu</label>
            <input type="text" name="q" value="<?= AuthHelper::e($q) ?>" placeholder="TS-2612... atau nama tamu">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
</div>

<!-- Ringkasan Payment per Tanggal -->
<div class="grid-2" style="gap:14px; margin-bottom:16px;">
    <div class="card">
        <small style="color:var(--text-muted);">Transaksi Lunas (<?= date('d/m/Y', strtotime($date)) ?>)</small>
        <div style="font-size:1.4rem; font-weight:800;"><?= (int)$summary['total_paid'] ?> Bill</div>
    </div>
    <div class="card">
        <small style="color:var(--text-muted);">Total Payment Masuk</small>
        <div style="font-size:1.4rem; font-weight:800; color:var(--primary);">Rp <?= number_format((float)$summary['total_omzet'], 0, ',', '.') ?></div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>NO. BILL</th>
                    <th>WAKTU</th>
                    <th>MEJA</th>
                    <th>TAMU</th>
                    <th>STATUS</th>
                    <th style="text-align:right;">TOTAL</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$orders): ?>
                    <tr><td colspan="7" style="text-align:center; color:var(--text-muted);">Belum ada transaksi pada tanggal <?= date('d/m/Y', strtotime($date)) ?>.</td></tr>
                <?php endif; ?>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td><strong><?= AuthHelper::e($o['order_number']) ?></strong></td>
                    <td><?= date('H:i', strtotime($o['created_at'])) ?></td>
                    <td><?= $o['table_number'] ? 'Meja ' . AuthHelper::e($o['table_number']) : 'Takeaway' ?></td>
                    <td><?= AuthHelper::e($o['guest_name']) ?> (<?= (int)$o['pax'] ?>p)</td>
                    <td>
                        <?php $badge = $o['status'] === 'cancelled' ? 'badge-danger' : 'badge-success'; ?>
                        <span class="badge <?= $badge ?>"><?= strtoupper(AuthHelper::e($o['status'])) ?></span>
                    </td>
                    <td style="text-align:right;"><strong>Rp <?= number_format((float)$o['total_amount'], 0, ',', '.') ?></strong></td>
                    <td>
                        <a href="print_bill.php?order_id=<?= (int)$o['id'] ?>&reprint=1" target="_blank" class="btn btn-outline btn-sm">Reprint Bill</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>