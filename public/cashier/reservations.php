<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::requireRole(['cashier', 'admin']);
$db = Database::getConnection();

// Verifikasi (Approve / Reject)
if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    $act = $_GET['action'];

    if ($act === 'confirm') {
        $db->prepare("UPDATE reservations SET status = 'confirmed' WHERE id = ?")->execute([$id]);
    } elseif ($act === 'reject') {
        $db->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?")->execute([$id]);
    } elseif ($act === 'checkin') {
        $stmt = $db->prepare("SELECT * FROM reservations WHERE id = ?");
        $stmt->execute([$id]);
        $res = $stmt->fetch();

        if ($res) {
            try {
                $db->beginTransaction();

                // Kunci baris meja agar tidak bentrok (race condition)
                $stmtLock = $db->prepare("SELECT status FROM dining_tables WHERE id = ? FOR UPDATE");
                $stmtLock->execute([$res['dining_table_id']]);
                $tableStatus = $stmtLock->fetchColumn();

                // Cek apakah masih ada order aktif (draft/ordered) lain di meja ini
                $stmtAktif = $db->prepare("
                    SELECT COUNT(*) FROM orders 
                    WHERE dining_table_id = ? 
                      AND status IN ('draft', 'ordered') 
                      AND (reservation_id IS NULL OR reservation_id != ?)
                ");
                $stmtAktif->execute([$res['dining_table_id'], $id]);
                $hasOtherActiveOrder = (int)$stmtAktif->fetchColumn() > 0;

                if ($tableStatus === 'occupied' || $hasOtherActiveOrder) {
                    throw new Exception("Gagal Check-In: Meja masih terisi tamu lain! Selesaikan pembayaran atau kosongkan meja terlebih dahulu.");
                }

                // Jika aman, lakukan check-in
                $db->prepare("UPDATE reservations SET status = 'checked_in' WHERE id = ?")->execute([$id]);
                $db->prepare("UPDATE dining_tables SET status = 'occupied' WHERE id = ?")->execute([$res['dining_table_id']]);

                // Cek apakah sudah ada order pre-order
                $cekOrd = $db->prepare("SELECT id FROM orders WHERE reservation_id = ?");
                $cekOrd->execute([$id]);
                $ordId = $cekOrd->fetchColumn();

                if (!$ordId) {
                    $orderNum = 'TS-' . date('ymd') . '-' . rand(100, 999);
                    $db->prepare("INSERT INTO orders (order_number, reservation_id, dining_table_id, user_id, guest_name, pax, order_type, status) VALUES (?, ?, ?, ?, ?, ?, 'dine_in', 'draft')")
                       ->execute([$orderNum, $id, $res['dining_table_id'], $_SESSION['user_id'], $res['guest_name'], $res['pax']]);
                }

                $db->commit();
                header("Location: pos.php?table_id=" . $res['dining_table_id']);
                exit;
            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                header("Location: reservations.php?err=" . urlencode($e->getMessage()));
                exit;
            }
        }
    }
    header("Location: reservations.php?msg=updated");
    exit;
}

$reservations = $db->query("
    SELECT r.*, t.table_number, a.name AS area_name, u.phone
    FROM reservations r
    JOIN dining_tables t ON r.dining_table_id = t.id
    JOIN areas a ON t.area_id = a.id
    JOIN users u ON r.user_id = u.id
    ORDER BY FIELD(r.status, 'pending', 'confirmed', 'checked_in', 'completed', 'cancelled'), r.reservation_date ASC, r.start_time ASC
")->fetchAll();

$pageTitle = "Reservasi Masuk - Kasir";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<h1 class="page-title">Verifikasi & Check-in Reservasi</h1>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">Status reservasi berhasil diperbarui!</div>
<?php endif; ?>

<?php if (isset($_GET['err'])): ?>
    <div class="alert alert-danger"><?= AuthHelper::e($_GET['err']) ?></div>
<?php endif; ?>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>KODE</th>
                    <th>TAMU & KONTAK</th>
                    <th>JADWAL</th>
                    <th>MEJA</th>
                    <th>CATATAN</th>
                    <th>STATUS</th>
                    <th>AKSI KASIR</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $r): ?>
                <tr>
                    <td><strong><?= AuthHelper::e($r['reservation_code']) ?></strong></td>
                    <td><?= AuthHelper::e($r['guest_name']) ?> (<?= $r['pax'] ?> pax)<br><small><?= AuthHelper::e($r['phone']) ?></small></td>
                    <td><?= AuthHelper::e($r['reservation_date']) ?><br><small><?= substr($r['start_time'],0,5) ?> - <?= substr($r['end_time'],0,5) ?></small></td>
                    <td>Meja <?= AuthHelper::e($r['table_number']) ?> (<?= AuthHelper::e($r['area_name']) ?>)</td>
                    <td><?= AuthHelper::e($r['notes'] ?: '-') ?></td>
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
                    <td style="display:flex; gap:6px; flex-wrap:wrap;">
                        <?php if ($r['status'] === 'pending'): ?>
                            <a href="reservations.php?action=confirm&id=<?= $r['id'] ?>" class="btn btn-primary btn-sm">Setujui</a>
                            <a href="reservations.php?action=reject&id=<?= $r['id'] ?>" class="btn btn-danger-outline btn-sm">Tolak</a>
                        <?php elseif ($r['status'] === 'confirmed'): ?>
                            <a href="reservations.php?action=checkin&id=<?= $r['id'] ?>" class="btn btn-primary btn-sm">Check-In Meja</a>
                        <?php else: ?>
                            <span style="color:var(--text-muted); font-size:0.85rem;">Selesai</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
