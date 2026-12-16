<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::requireRole(['admin']);
$db = Database::getConnection();

$uploadDir = __DIR__ . '/../assets/img/menus/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$success = '';
$error   = '';

/**
 * Helper upload gambar menu
 */
function uploadMenuImage(array $file, string $uploadDir): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Gagal mengunggah gambar (Kode error: {$file['error']}).");
    }

    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        throw new Exception("Format gambar harus JPG, JPEG, PNG, atau WEBP.");
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        throw new Exception("Ukuran gambar maksimal 2 MB.");
    }

    $newFileName = 'menu-' . date('ymdHis') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newFileName)) {
        throw new Exception("Gagal menyimpan file gambar ke folder server.");
    }

    return $newFileName;
}

// 1. Tambah Menu Baru
if (isset($_POST['add_menu'])) {
    try {
        $categoryId  = (int)$_POST['menu_category_id'];
        $code        = strtoupper(trim($_POST['code']));
        $name        = trim($_POST['name']);
        $description = trim($_POST['description'] ?? '');
        $price       = (float)$_POST['price'];
        $stock       = $_POST['stock'] !== '' ? (int)$_POST['stock'] : null;
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;

        $uploadedFile = uploadMenuImage($_FILES['image'] ?? [], $uploadDir);
        $imageName    = $uploadedFile ?? 'default-menu.jpg';

        $stmt = $db->prepare("
            INSERT INTO menus (menu_category_id, code, name, description, price, image, stock, is_available) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$categoryId, $code, $name, $description, $price, $imageName, $stock, $isAvailable]);

        $success = "Menu baru berhasil ditambahkan!";
    } catch (Exception $e) {
        $error = "Gagal menambah menu: " . $e->getMessage();
    }
}

// 2. Update Menu (termasuk ganti gambar jika ada file baru)
if (isset($_POST['update_menu'])) {
    try {
        $id          = (int)$_POST['id'];
        $categoryId  = (int)$_POST['menu_category_id'];
        $code        = strtoupper(trim($_POST['code']));
        $name        = trim($_POST['name']);
        $description = trim($_POST['description'] ?? '');
        $price       = (float)$_POST['price'];
        $stock       = $_POST['stock'] !== '' ? (int)$_POST['stock'] : null;
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;

        $stmtOld = $db->prepare("SELECT image FROM menus WHERE id = ?");
        $stmtOld->execute([$id]);
        $oldImage = $stmtOld->fetchColumn() ?: 'default-menu.jpg';

        $uploadedFile = uploadMenuImage($_FILES['image'] ?? [], $uploadDir);
        $imageName    = $uploadedFile ?? $oldImage;

        $stmt = $db->prepare("
            UPDATE menus 
            SET menu_category_id = ?, code = ?, name = ?, description = ?, price = ?, image = ?, stock = ?, is_available = ? 
            WHERE id = ?
        ");
        $stmt->execute([$categoryId, $code, $name, $description, $price, $imageName, $stock, $isAvailable, $id]);

        if ($uploadedFile && $oldImage !== 'default-menu.jpg' && file_exists($uploadDir . $oldImage)) {
            @unlink($uploadDir . $oldImage);
        }

        $success = "Data menu berhasil diperbarui!";
    } catch (Exception $e) {
        $error = "Gagal memperbarui menu: " . $e->getMessage();
    }
}

// 3. Hapus Menu
if (isset($_POST['delete_menu'])) {
    $id = (int)$_POST['id'];
    try {
        $stmtOld = $db->prepare("SELECT image FROM menus WHERE id = ?");
        $stmtOld->execute([$id]);
        $oldImage = $stmtOld->fetchColumn();

        $db->prepare("DELETE FROM menus WHERE id = ?")->execute([$id]);

        if ($oldImage && $oldImage !== 'default-menu.jpg' && file_exists($uploadDir . $oldImage)) {
            @unlink($uploadDir . $oldImage);
        }
        $success = "Menu berhasil dihapus.";
    } catch (Exception $e) {
        $error = "Menu tidak dapat dihapus karena sudah tercatat pada riwayat transaksi.";
    }
}

$categories = $db->query("SELECT * FROM menu_categories ORDER BY name ASC")->fetchAll();
$menus = $db->query("
    SELECT m.*, c.name AS category_name 
    FROM menus m 
    JOIN menu_categories c ON m.menu_category_id = c.id 
    ORDER BY c.name ASC, m.name ASC
")->fetchAll();

$editMenu = null;
if (isset($_GET['edit'])) {
    $stmtEdit = $db->prepare("SELECT * FROM menus WHERE id = ?");
    $stmtEdit->execute([(int)$_GET['edit']]);
    $editMenu = $stmtEdit->fetch();
}

$pageTitle = "Kelola Menu & Foto - Admin";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<h1 class="page-title">Manajemen Menu & Foto Hidangan</h1>

<?php if ($success): ?>
    <div class="alert alert-success"><?= AuthHelper::e($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= AuthHelper::e($error) ?></div>
<?php endif; ?>

<div class="grid-2" style="grid-template-columns: 1fr 2fr; align-items: start;">
    <!-- FORM TAMBAH / EDIT MENU -->
    <div class="card">
        <h3><?= $editMenu ? 'Edit Menu' : 'Tambah Menu Baru' ?></h3>
        <form method="POST" enctype="multipart/form-data">
            <?php if ($editMenu): ?>
                <input type="hidden" name="id" value="<?= $editMenu['id'] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label>Kode Menu (Unik)</label>
                <input type="text" name="code" value="<?= AuthHelper::e($editMenu['code'] ?? '') ?>" placeholder="Contoh: MNU-007" required>
            </div>

            <div class="form-group">
                <label>Kategori</label>
                <select name="menu_category_id" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($editMenu && (int)$editMenu['menu_category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                            <?= AuthHelper::e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Nama Menu</label>
                <input type="text" name="name" value="<?= AuthHelper::e($editMenu['name'] ?? '') ?>" placeholder="Contoh: Nasi Goreng Teman Setia" required>
            </div>

            <div class="grid-2" style="gap: 12px;">
                <div class="form-group">
                    <label>Harga (Rp)</label>
                    <input type="number" name="price" min="0" step="500" value="<?= AuthHelper::e($editMenu['price'] ?? '') ?>" placeholder="25000" required>
                </div>

                <div class="form-group">
                    <label>Stok (Opsional)</label>
                    <input type="number" name="stock" min="0" value="<?= AuthHelper::e($editMenu['stock'] ?? '') ?>" placeholder="Kosongkan jika unlimited">
                </div>
            </div>

            <div class="form-group">
                <label>Deskripsi Singkat</label>
                <textarea name="description" rows="2" placeholder="Keterangan bahan atau rasa..."><?= AuthHelper::e($editMenu['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>Foto Menu (JPG/PNG/WEBP, Maks 2MB)</label>
                <?php if ($editMenu && !empty($editMenu['image'])): ?>
                    <div style="margin-bottom:8px;">
                        <img src="../assets/img/menus/<?= AuthHelper::e($editMenu['image']) ?>" alt="Preview" style="width:90px; height:90px; object-fit:cover; border-radius:12px; border:1px solid var(--border-color);">
                    </div>
                <?php endif; ?>
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
            </div>

            <div class="form-group" style="display:flex; align-items:center; gap:8px;">
                <input type="checkbox" id="is_available" name="is_available" style="width:auto;" <?= (!$editMenu || $editMenu['is_available']) ? 'checked' : '' ?>>
                <label for="is_available" style="margin:0;">Tersedia untuk dipesan</label>
            </div>

            <?php if ($editMenu): ?>
                <div style="display:flex; gap:8px;">
                    <button type="submit" name="update_menu" class="btn btn-primary w-100">Simpan Perubahan</button>
                    <a href="menus.php" class="btn btn-outline">Batal</a>
                </div>
            <?php else: ?>
                <button type="submit" name="add_menu" class="btn btn-primary w-100">+ Tambah Menu</button>
            <?php endif; ?>
        </form>
    </div>

    <!-- DAFTAR MENU -->
    <div class="card">
        <h3>Daftar Menu Restoran</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>FOTO</th>
                        <th>KODE & NAMA MENU</th>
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
                        <td>
                            <img src="../assets/img/menus/<?= !empty($m['image']) ? AuthHelper::e($m['image']) : 'default-menu.jpg' ?>"
                                 alt="<?= AuthHelper::e($m['name']) ?>"
                                 style="width:52px; height:52px; object-fit:cover; border-radius:10px; border:1px solid var(--border-color);">
                        </td>
                        <td>
                            <small style="color:var(--text-muted); font-weight:600;"><?= AuthHelper::e($m['code']) ?></small><br>
                            <strong><?= AuthHelper::e($m['name']) ?></strong>
                            <?php if (!empty($m['description'])): ?>
                                <br><small style="color:var(--text-muted);"><?= AuthHelper::e($m['description']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= AuthHelper::e($m['category_name']) ?></td>
                        <td>Rp <?= number_format($m['price'], 0, ',', '.') ?></td>
                        <td><?= $m['stock'] !== null ? (int)$m['stock'] : '∞' ?></td>
                        <td>
                            <?php if ($m['is_available']): ?>
                                <span class="badge badge-success">Tersedia</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Habis</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex; gap:6px;">
                                <a href="menus.php?edit=<?= $m['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                                <form method="POST" onsubmit="return confirm('Hapus menu ini?')">
                                    <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                    <button type="submit" name="delete_menu" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>