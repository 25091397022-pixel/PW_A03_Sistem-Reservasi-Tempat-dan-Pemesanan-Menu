<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;
use App\Services\BookingService;

AuthHelper::requireRole(['customer']);
date_default_timezone_set('Asia/Jakarta');
$db = Database::getConnection();
$bookingService = new BookingService($db);

$selectedDate = $_GET['date'] ?? date('Y-m-d');
$selectedTime = $_GET['time'] ?? '12:00';
$endTimeCheck = date('H:i:s', strtotime($selectedTime . ' +2 hours'));

$bookedTableIds = $bookingService->getBookedTableIds($selectedDate, $selectedTime . ':00', $endTimeCheck);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Tolak jadwal yang sudah lewat atau di luar jam operasional (07.00 - 22.00)
        $date  = $_POST['reservation_date'] ?? '';
        $start = $_POST['start_time'] ?? '';
        if (strtotime("$date $start") < time()) {
            throw new Exception("Tanggal dan jam reservasi sudah lewat.");
        }
        if ($start < '07:00' || $start > '20:00') {
            throw new Exception("Jam mulai reservasi hanya 07.00 - 20.00 (durasi 2 jam, resto tutup 22.00).");
        }

        // Hanya menu yang jumlahnya lebih dari 0 yang dianggap pre-order
        $preorder = array_filter($_POST['preorder'] ?? [], fn($qty) => (int)$qty > 0);

        $code = $bookingService->createReservation([
            'user_id'          => $_SESSION['user_id'],
            'dining_table_id'  => (int)$_POST['dining_table_id'],
            'guest_name'       => trim($_POST['guest_name']),
            'pax'              => (int)$_POST['pax'],
            'reservation_date' => $_POST['reservation_date'],
            'start_time'       => $_POST['start_time'] . ':00',
            'notes'            => trim($_POST['notes'] ?? '')
        ], $preorder);

        header("Location: history.php?created=" . urlencode($code));
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$areas = $db->query("SELECT * FROM areas WHERE is_active = 1")->fetchAll();
$tables = $db->query("SELECT t.*, a.name AS area_name FROM dining_tables t JOIN areas a ON t.area_id = a.id WHERE t.status != 'inactive' ORDER BY a.id, t.table_number")->fetchAll();
$menus = $db->query("SELECT m.*, c.name AS cat_name FROM menus m JOIN menu_categories c ON m.menu_category_id = c.id WHERE m.is_available = 1 ORDER BY c.id, m.name")->fetchAll();

$pageTitle = "Reservasi Meja - Teman Setia Surabaya";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<h1 class="page-title">Buat Reservasi Meja & Pre-Order Menu</h1>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= AuthHelper::e($error) ?></div>
<?php endif; ?>

<!-- Langkah 1: Filter Tanggal & Jam untuk Cek Bentrok -->
<div class="card">
    <h3>1. Cek Ketersediaan Meja (Durasi standar 2 jam)</h3>
    <form method="GET" class="grid-3" style="align-items:end;">
        <div class="form-group" style="margin-bottom:0;">
            <label>Tanggal Kedatangan</label>
            <input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= AuthHelper::e($selectedDate) ?>" required>
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label>Jam Mulai</label>
            <input type="time" name="time" value="<?= AuthHelper::e($selectedTime) ?>" required>
        </div>
        <div>
            <button type="submit" class="btn btn-outline w-100">Cek Slot Meja</button>
        </div>
    </form>
</div>

<!-- Langkah 2: Form Reservasi & Denah Meja -->
<form method="POST">
    <input type="hidden" name="reservation_date" value="<?= AuthHelper::e($selectedDate) ?>">
    <input type="hidden" name="start_time" value="<?= AuthHelper::e($selectedTime) ?>">

    <div class="card">
        <h3>2. Pilih Meja pada Denah (Tanggal <?= AuthHelper::e($selectedDate) ?>, Jam <?= AuthHelper::e($selectedTime) ?> - <?= substr($endTimeCheck, 0, 5) ?>)</h3>
        <div class="floor-grid">
            <?php foreach ($tables as $t): 
                $isBooked = in_array($t['id'], $bookedTableIds);
            ?>
                <label class="table-box <?= $isBooked ? 'booked-slot' : 'available' ?>" style="display:block;">
                    <input type="radio" name="dining_table_id" value="<?= $t['id'] ?>" <?= $isBooked ? 'disabled' : 'required' ?> style="margin-bottom:6px;">
                    <div><small><?= AuthHelper::e($t['area_name']) ?></small></div>
                    <div style="font-size:1.1rem; font-weight:700;">Meja <?= AuthHelper::e($t['table_number']) ?></div>
                    <div style="font-size:0.85rem;">Maks. <?= $t['capacity'] ?> Pax</div>
                    <span class="badge <?= $isBooked ? 'badge-danger' : 'badge-success' ?>" style="margin-top:6px;">
                        <?= $isBooked ? 'Terpesan di jam ini' : 'Tersedia' ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>

        <div class="grid-3" style="margin-top:22px;">
            <div class="form-group">
                <label>Nama Tamu</label>
                <input type="text" name="guest_name" value="<?= AuthHelper::e($_SESSION['user_name']) ?>" required>
            </div>
            <div class="form-group">
                <label>Jumlah Tamu (Pax)</label>
                <input type="number" name="pax" min="1" max="15" value="2" required>
            </div>
            <div class="form-group">
                <label>Catatan Khusus (Opsional)</label>
                <input type="text" name="notes" placeholder="Contoh: Dekat jendela / kursi bayi">
            </div>
        </div>
    </div>

    <!-- Langkah 3: Pre-order Menu (Opsional) -->
    <div class="card">
        <h3>3. Pre-Order Menu di Muka (Opsional)</h3>
        <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:14px;">Isi jumlah porsi jika ingin makanan disiapkan menjelang kedatangan Anda.</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>MENU</th>
                        <th>KATEGORI</th>
                        <th>HARGA</th>
                        <th style="width:120px;">JUMLAH PORSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($menus as $m): ?>
                    <tr>
                        <td>
                            <strong><?= AuthHelper::e($m['name']) ?></strong><br>
                            <small style="color:var(--text-muted);"><?= AuthHelper::e($m['description']) ?></small>
                        </td>
                        <td><?= AuthHelper::e($m['cat_name']) ?></td>
                        <td>Rp <?= number_format($m['price'], 0, ',', '.') ?></td>
                        <td>
                            <input type="number" name="preorder[<?= $m['id'] ?>]" min="0" max="20" value="0">
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="margin-top:20px; text-align:right;">
            <button type="submit" class="btn btn-primary">Kirim Reservasi Sekarang</button>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
