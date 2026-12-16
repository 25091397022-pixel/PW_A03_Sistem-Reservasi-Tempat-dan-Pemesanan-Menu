<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::requireRole(['admin']);
$db = Database::getConnection();

$editData = null;

if (isset($_GET['delete'])) {
    $stmt = $db->prepare("DELETE FROM menus WHERE id = ?");
    $stmt->execute([(int)$_GET['delete']]);
    header("Location: menus.php?msg=deleted");
    exit;
}

if (isset($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM menus WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editData = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = $_POST['id'] ?? '';
    $catId       = (int)$_POST['menu_category_id'];
    $code        = trim($_POST['code']);
    $name        = trim($_POST['name']);
    $price       = (float)$_POST['price'];
    $stock       = $_POST['stock'] !== '' ? (int)$_POST['stock'] : null;
    $description = trim($_POST['description']);
    $isAvailable = isset($_POST['is_available']) ? 1 : 0;

    if ($id) {
        $stmt = $db->prepare("UPDATE menus SET menu_category_id=?, code=?, name=?, price=?, stock=?, description=?, is_available=? WHERE id=?");
        $stmt->execute([$catId, $code, $name, $price, $stock, $description, $isAvailable, $id]);
    } else {
        $stmt = $db->prepare("INSERT INTO menus (menu_category_id, code, name, price, stock, description, is_available) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$catId, $code, $name, $price, $stock, $description, $isAvailable]);
    }
    header("Location: menus.php?msg=saved");
    exit;
}

$categories = $db->query("SELECT * FROM menu_categories ORDER BY name ASC")->fetchAll();
$menus = $db->query("SELECT m.*, c.name AS category_name FROM menus m JOIN menu_categories c ON m.menu_category_id = c.id ORDER BY m.id DESC")->fetchAll();

$pageTitle = "Master Menu - Admin";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<h1 class="page-title">Master menu</h1>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">Data menu berhasil diperbarui!</div>
<?php endif; ?>

<div class="card">
    <h3><?= $editData ? 'Ubah menu' : 'Tambah menu' ?></h3>
    <form method="POST">
        <?php if ($editData): ?>
            <input type="hidden" name="id" value="<?= $editData['id'] ?>">
        <?php endif; ?>

        <div class="grid-2">
            <div class="form-group">
                <label>Kategori</label>
                <select name="menu_category_id" required>
                    <option value="">Pilih kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($editData && $editData['menu_category_id'] == $cat['id']) ? 'selected' : '' ?>>
                            <?= AuthHelper::e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Kode menu</label>
                <input type="text" name="code" placeholder="Contoh: MN001" value="<?= AuthHelper::e($editData['code'] ?? '') ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label>Nama menu</label>
            <input type="text" name="name" value="<?= AuthHelper::e($editData['name'] ?? '') ?>" required>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label>Harga (Rp)</label>
                <input type="number" name="price" min="0" value="<?= AuthHelper::e($editData['price'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Stok (kosongkan jika tak terbatas)</label>
                <input type="number" name="stock" min="0" value="<?= AuthHelper::e($editData['stock'] ?? '') ?>">
            </div>
        </div>

        <div class="form-group">
            <label>Deskripsi</label>
            <textarea name="description"><?= AuthHelper::e($editData['description'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                <input type="checkbox" name="is_available" <?= (!$editData || $editData['is_available']) ? 'checked' : '' ?>>
                Menu tersedia
            </label>
        </div>

        <button type="submit" class="btn btn-primary"><?= $editData ? 'Simpan perubahan' : 'Simpan menu' ?></button>
        <?php if ($editData): ?>
            <a href="menus.php" class="btn btn-outline">Batal</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <h3>Daftar menu</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>KODE</th>
                    <th>NAMA</th>
                    <th>KATEGORI</th>
                    <th>HARGA</th>
                    <th>STOK</th>
                    <th>STATUS</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($menus as $m): ?>
                <tr>
                    <td><?= AuthHelper::e($m['code']) ?></td>
                    <td><strong><?= AuthHelper::e($m['name']) ?></strong></td>
                    <td><?= AuthHelper::e($m['category_name']) ?></td>
                    <td>Rp <?= number_format($m['price'], 0, ',', '.') ?></td>
                    <td><?= $m['stock'] !== null ? $m['stock'] : '&infin;' ?></td>
                    <td>
                        <span class="badge <?= $m['is_available'] ? 'badge-success' : 'badge-danger' ?>">
                            <?= $m['is_available'] ? 'Tersedia' : 'Habis' ?>
                        </span>
                    </td>
                    <td style="display:flex; gap:8px;">
                        <a href="menus.php?edit=<?= $m['id'] ?>" class="btn btn-outline btn-sm">Ubah</a>
                        <a href="menus.php?delete=<?= $m['id'] ?>" class="btn btn-danger-outline btn-sm" onclick="return confirm('Hapus menu ini?')">Hapus</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
