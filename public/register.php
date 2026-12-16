<?php
require_once __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::startSession();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if (strlen($password) < 6) {
        $error = "Kata sandi minimal 6 karakter.";
    } else {
        $db = Database::getConnection();
        $cek = $db->prepare("SELECT id FROM users WHERE email = ?");
        $cek->execute([$email]);

        if ($cek->fetch()) {
            $error = "Email sudah terdaftar. Silakan gunakan email lain.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'customer')");
            $stmt->execute([$name, $email, $phone, $hash]);
            header("Location: login.php?registered=1");
            exit;
        }
    }
}

$pageTitle = "Daftar Pelanggan - Teman Setia Surabaya";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div style="max-width:460px; margin:20px auto;">
    <div class="card">
        <h2 style="text-align:center; margin-bottom:6px;">Daftar Member Baru</h2>
        <p style="text-align:center; color:var(--text-muted); font-size:0.9rem; margin-bottom:20px;">Buat akun untuk memesan meja dan pre-order menu</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= AuthHelper::e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="name" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>No. WhatsApp / Telepon</label>
                <input type="text" name="phone" required>
            </div>
            <div class="form-group">
                <label>Kata Sandi (min. 6 karakter)</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Daftar Sekarang</button>
        </form>

        <div style="text-align:center; margin-top:16px; font-size:0.9rem;">
            Sudah punya akun? <a href="login.php" style="color:var(--primary); font-weight:600;">Masuk</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
