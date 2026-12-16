<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::requireRole(['admin']);
$db = Database::getConnection();

if (isset($_POST['add_area'])) {
    $stmt = $db->prepare("INSERT INTO areas (outlet_id, name, description) VALUES (1, ?, ?)");
    $stmt->execute([trim($_POST['area_name']), trim($_POST['area_desc'])]);
    header("Location: areas_tables.php?msg=saved");
    exit;
}

if (isset($_POST['add_table'])) {
    $stmt = $db->prepare("INSERT INTO dining_tables (area_id, table_number, capacity, pos_x, pos_y) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([
        (int)$_POST['area_id'],
        trim($_POST['table_number']),
        (int)$_POST['capacity'],
        (int)$_POST['pos_x'],
        (int)$_POST['pos_y']
    ]);
    header("Location: areas_tables.php?msg=saved");
    exit;
}

if (isset($_GET['del_table'])) {
    $stmt = $db->prepare("DELETE FROM dining_tables WHERE id = ?");
    $stmt->execute([(int)$_GET['del_table']]);
    header("Location: areas_tables.php?msg=deleted");
    exit;
}

$areas = $db->query("SELECT * FROM areas ORDER BY id ASC")->fetchAll();
$tables = $db->query("SELECT t.*, a.name AS area_name FROM dining_tables t JOIN areas a ON t.area_id = a.id ORDER BY a.id, t.table_number")->fetchAll();

$pageTitle = "Area & Meja - Admin";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<h1 class="page-title">Master Area & Meja</h1>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">Data area dan meja berhasil diperbarui!</div>
<?php endif; ?>

<div class="grid-2">
    <div class="card">
        <h3>Tambah Area Baru</h3>
        <form method="POST">
            <div class="form-group">
                <label>Nama Area</label>
                <input type="text" name="area_name" placeholder="Contoh: Lt 2 Rooftop" required>
            </div>
            <div class="form-group">
                <label>Keterangan</label>
                <input type="text" name="area_desc" placeholder="Deskripsi singkat area">
            </div>
            <button type="submit" name="add_area" class="btn btn-primary">Simpan Area</button>
        </form>
    </div>

    <div class="card">
        <h3>Tambah Meja Baru</h3>
        <form method="POST">
            <div class="grid-2">
                <div class="form-group">
                    <label>Area</label>
                    <select name="area_id" required>
                        <?php foreach ($areas as $a): ?>
                            <option value="<?= $a['id'] ?>"><?= AuthHelper::e($a['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nomor Meja</label>
                    <input type="text" name="table_number" placeholder="Contoh: 08" required>
                </div>
            </div>
            <div class="grid-3">
                <div class="form-group">
                    <label>Kapasitas</label>
                    <input type="number" name="capacity" value="4" min="1" required>
                </div>
                <div class="form-group">
                    <label>Grid X</label>
                    <input type="number" name="pos_x" value="1" min="1" max="8" required>
                </div>
                <div class="form-group">
                    <label>Grid Y</label>
                    <input type="number" name="pos_y" value="1" min="1" max="8" required>
                </div>
            </div>
            <button type="submit" name="add_table" class="btn btn-primary">Simpan Meja</button>
        </form>
    </div>
</div>

<div class="card">
    <h3>Daftar Meja & Posisi Denah</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>AREA</th>
                    <th>NO. MEJA</th>
                    <th>KAPASITAS</th>
                    <th>POSISI (X, Y)</th>
                    <th>STATUS</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tables as $t): ?>
                <tr>
                    <td><?= AuthHelper::e($t['area_name']) ?></td>
                    <td><strong>Meja <?= AuthHelper::e($t['table_number']) ?></strong></td>
                    <td><?= $t['capacity'] ?> Orang</td>
                    <td>Kolom <?= $t['pos_x'] ?>, Baris <?= $t['pos_y'] ?></td>
                    <td><span class="badge badge-success"><?= strtoupper($t['status']) ?></span></td>
                    <td>
                        <a href="areas_tables.php?del_table=<?= $t['id'] ?>" class="btn btn-danger-outline btn-sm" onclick="return confirm('Hapus meja ini?')">Hapus</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
