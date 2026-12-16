<?php
require_once __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::startSession();
if (AuthHelper::isLoggedIn()) {
    AuthHelper::redirectByRole($_SESSION['role']);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';

    $db = Database::getConnection();
    $stmt = $db->prepare("SELECT * FROM users WHERE (username = :id1 OR email = :id2) AND is_active = 1 LIMIT 1");
    $stmt->execute(['id1' => $identity, 'id2' => $identity]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role']      = $user['role'];
        AuthHelper::redirectByRole($user['role']);
    } else {
        $error = "Username/Email atau kata sandi salah.";
    }
}

$pageTitle = "Masuk - Teman Setia Surabaya";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div style="max-width:440px; margin:20px auto;">
    <div class="card">
        <h2 style="text-align:center; margin-bottom:6px;">Selamat Datang</h2>
        <p style="text-align:center; color:var(--text-muted); font-size:0.9rem; margin-bottom:20px;">Masuk ke akun pelanggan atau staf restoran</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= AuthHelper::e($error) ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['registered'])): ?>
            <div class="alert alert-success">Registrasi berhasil! Silakan masuk menggunakan email Anda.</div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger">Silakan login terlebih dahulu sesuai hak akses Anda.</div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email (Pelanggan) / Username (Staf)</label>
                <input type="text" name="identity" placeholder="Contoh: zaskiya@gmail.com atau admin" required autofocus>
            </div>
            <div class="form-group">
                <label>Kata Sandi</label>
                <input type="password" name="password" placeholder="Masukkan kata sandi" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Masuk</button>
        </form>

        <div style="text-align:center; margin-top:16px; font-size:0.9rem;">
            Belum punya akun pelanggan? <a href="register.php" style="color:var(--primary); font-weight:600;">Daftar di sini</a>
        </div>

        <div style="margin-top:20px; padding-top:14px; border-top:1px dashed var(--border-color); font-size:0.82rem; color:var(--text-muted);">
            <strong>Akun Demo (Password: <code>password</code>):</strong><br>
            &bull; Admin: <code>admin</code><br>
            &bull; Kasir: <code>kasir1</code><br>
            &bull; Pelanggan: <code>zaskiya@gmail.com</code>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
