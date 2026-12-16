<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::requireRole(['admin']);
$db = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (name, username, email, phone, password, role) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        trim($_POST['name']),
        trim($_POST['username']) ?: null,
        trim($_POST['email']) ?: null,
        trim($_POST['phone']),
        $hash,
        $_POST['role']
    ]);
    header("Location: users.php?msg=saved");
    exit;
}

$users = $db->query("SELECT id, name, username, email, phone, role, is_active FROM users ORDER BY id ASC")->fetchAll();
$pageTitle = "Kelola Pengguna - Admin";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<h1 class="page-title">Master Pengguna & Hak Akses</h1>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success">Pengguna baru berhasil ditambahkan!</div>
<?php endif; ?>

<div class="card">
    <h3>Tambah Staf / Pengguna</h3>
    <form method="POST">
        <div class="grid-3">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="name" required>
            </div>
            <div class="form-group">
                <label>Username (untuk Staf)</label>
                <input type="text" name="username" placeholder="Contoh: kasir2">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
        </div>
        <div class="grid-3">
            <div class="form-group">
                <label>No. Telepon</label>
                <input type="text" name="phone">
            </div>
            <div class="form-group">
                <label>Peran (Role)</label>
                <select name="role">
                    <option value="cashier">Kasir / Staf</option>
                    <option value="admin">Admin / Manajer</option>
                    <option value="customer">Pelanggan</option>
                </select>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
    </form>
</div>

<div class="card">
    <h3>Daftar Pengguna Sistem</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>NAMA</th>
                    <th>USERNAME</th>
                    <th>EMAIL</th>
                    <th>TELEPON</th>
                    <th>ROLE</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><strong><?= AuthHelper::e($u['name']) ?></strong></td>
                    <td><?= AuthHelper::e($u['username'] ?? '-') ?></td>
                    <td><?= AuthHelper::e($u['email'] ?? '-') ?></td>
                    <td><?= AuthHelper::e($u['phone'] ?? '-') ?></td>
                    <td><span class="badge badge-info"><?= strtoupper($u['role']) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
