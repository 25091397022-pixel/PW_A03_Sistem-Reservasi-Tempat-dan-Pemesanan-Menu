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
                <label>Email / Username</label>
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
        <div style="text-align:center; margin-top:12px;">
            <a href="https://wa.me/6282138700869?text=Halo%20Admin%20Teman%20Setia%20Surabaya%2C%20saya%20lupa%20password%20akun%20customer.%20Mohon%20bantu%20reset%20sandi%20untuk%20email%3A%20"
                target="_blank"
                style="font-size:.9rem; color:var(--primary); text-decoration:none;">
                Lupa Sandi? Hubungi Admin
            </a>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
