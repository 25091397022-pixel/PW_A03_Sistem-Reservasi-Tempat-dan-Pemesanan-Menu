<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::requireRole(['customer']);
$db = Database::getConnection();

// Pembatalan reservasi oleh pelanggan jika masih pending/confirmed
if (isset($_GET['cancel'])) {
    $resId = (int)$_GET['cancel'];
    $stmt = $db->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status IN ('pending', 'confirmed')");
    $stmt->execute([$resId, $_SESSION['user_id']]);

    // Ikut batalkan pre-order yang belum diproses
    if ($stmt->rowCount() > 0) {
        $db->prepare("UPDATE orders SET status = 'cancelled' WHERE reservation_id = ? AND status = 'draft'")
           ->execute([$resId]);
    }
    header("Location: history.php?msg=cancelled");
    exit;
}

$stmt = $db->prepare("
    SELECT r.*, t.table_number, a.name AS area_name, o.order_number, o.total_amount
    FROM reservations r
    JOIN dining_tables t ON r.dining_table_id = t.id
    JOIN areas a ON t.area_id = a.id
    LEFT JOIN orders o ON o.reservation_id = r.id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$list = $stmt->fetchAll();

$pageTitle = "Riwayat Reservasi - Teman Setia Surabaya";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<h1 class="page-title">Riwayat Reservasi Saya</h1>

<?php if (isset($_GET['created'])): ?>
    <div class="alert alert-success">Reservasi berhasil dibuat dengan kode: <strong><?= AuthHelper::e($_GET['created']) ?></strong>. Menunggu verifikasi kasir.</div>
<?php endif; ?>
<?php if (isset($_GET['msg']) && $_GET['msg'] === 'cancelled'): ?>
    <div class="alert alert-danger">Reservasi telah dibatalkan.</div>
<?php endif; ?>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>KODE</th>
                    <th>TANGGAL & JAM</th>
                    <th>MEJA & AREA</th>
                    <th>TAMU</th>
                    <th>PRE-ORDER</th>
                    <th>STATUS</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($list)): ?>
                    <tr><td colspan="7" style="text-align:center; color:var(--text-muted);">Belum ada riwayat reservasi.</td></tr>
                <?php else: ?>
                    <?php foreach ($list as $r): ?>
                    <tr>
                        <td><strong><?= AuthHelper::e($r['reservation_code']) ?></strong></td>
                        <td><?= AuthHelper::e($r['reservation_date']) ?><br><small><?= substr($r['start_time'],0,5) ?> - <?= substr($r['end_time'],0,5) ?></small></td>
                        <td>Meja <?= AuthHelper::e($r['table_number']) ?> (<?= AuthHelper::e($r['area_name']) ?>)</td>
                        <td><?= AuthHelper::e($r['guest_name']) ?> (<?= $r['pax'] ?> pax)</td>
                        <td><?= $r['order_number'] ? AuthHelper::e($r['order_number']) . '<br><small>Rp ' . number_format($r['total_amount'],0,',','.') . '</small>' : '-' ?></td>
                        <td>
                            <?php
                            $badge = match($r['status']) {
                                'confirmed', 'checked_in', 'completed' => 'badge-success',
                                'pending' => 'badge-warning',
                                default => 'badge-danger'
                            };
                            ?>
                            <span class="badge <?= $badge ?>"><?= strtoupper($r['status']) ?></span>
                        </td>
                        <td>
                            <?php if (in_array($r['status'], ['pending', 'confirmed'])): ?>
                                <a href="history.php?cancel=<?= $r['id'] ?>" class="btn btn-danger-outline btn-sm" onclick="return confirm('Batalkan reservasi ini?')">Batalkan</a>
                            <?php else: ?>
                                <span style="color:var(--text-muted); font-size:0.85rem;">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
