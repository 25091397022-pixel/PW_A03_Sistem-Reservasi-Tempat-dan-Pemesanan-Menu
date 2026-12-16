<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::requireRole(['admin']);
$db = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $db->prepare("INSERT INTO promos (code, name, discount_type, discount_value, min_order, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        strtoupper(trim($_POST['code'])),
        trim($_POST['name']),
        $_POST['discount_type'],
        (float)$_POST['discount_value'],
        (float)$_POST['min_order'],
        $_POST['start_date'],
        $_POST['end_date']
    ]);
    header("Location: promos.php?msg=saved");
    exit;
}

if (isset($_GET['toggle'])) {
    $stmt = $db->prepare("UPDATE promos SET is_active = NOT is_active WHERE id = ?");
    $stmt->execute([(int)$_GET['toggle']]);
    header("Location: promos.php");
    exit;
}

$promos = $db->query("SELECT * FROM promos ORDER BY id DESC")->fetchAll();
$pageTitle = "Master Promo - Admin";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<h1 class="page-title">Master Promo & Diskon</h1>

<div class="card">
    <h3>Tambah Kode Promo</h3>
    <form method="POST">
        <div class="grid-3">
            <div class="form-group">
                <label>Kode Promo</label>
                <input type="text" name="code" placeholder="Contoh: WEEKEND15" required>
            </div>
            <div class="form-group">
                <label>Nama Promo</label>
                <input type="text" name="name" placeholder="Diskon Akhir Pekan" required>
            </div>
            <div class="form-group">
                <label>Minimal Belanja (Rp)</label>
                <input type="number" name="min_order" value="50000" min="0" required>
            </div>
        </div>
        <div class="grid-3">
            <div class="form-group">
                <label>Tipe Potongan</label>
                <select name="discount_type">
                    <option value="percent">Persentase (%)</option>
                    <option value="nominal">Nominal Rupiah (Rp)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Nilai Potongan</label>
                <input type="number" name="discount_value" placeholder="10 atau 15000" required>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label>Mulai</label>
                    <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Berakhir</label>
                    <input type="date" name="end_date" value="2026-12-31" required>
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Promo</button>
    </form>
</div>

<div class="card">
    <h3>Daftar Promo</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>KODE</th>
                    <th>NAMA</th>
                    <th>POTONGAN</th>
                    <th>MIN. ORDER</th>
                    <th>BERLAKU</th>
                    <th>STATUS</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($promos as $p): ?>
                <tr>
                    <td><strong><?= AuthHelper::e($p['code']) ?></strong></td>
                    <td><?= AuthHelper::e($p['name']) ?></td>
                    <td><?= $p['discount_type'] === 'percent' ? $p['discount_value'].'%' : 'Rp '.number_format($p['discount_value'],0,',','.') ?></td>
                    <td>Rp <?= number_format($p['min_order'], 0, ',', '.') ?></td>
                    <td><?= $p['start_date'] ?> s/d <?= $p['end_date'] ?></td>
                    <td>
                        <span class="badge <?= $p['is_active'] ? 'badge-success' : 'badge-danger' ?>">
                            <?= $p['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                        </span>
                    </td>
                    <td>
                        <a href="promos.php?toggle=<?= $p['id'] ?>" class="btn btn-outline btn-sm">Ubah Status</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
