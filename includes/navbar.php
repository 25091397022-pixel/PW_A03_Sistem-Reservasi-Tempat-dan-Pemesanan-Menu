<?php
use App\Helpers\AuthHelper;
$currentPage = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'guest';
$userName = $_SESSION['user_name'] ?? 'Tamu';
$initial = strtoupper(substr($userName, 0, 1));
$baseUrl = AuthHelper::getBaseUrl() . '/public';
?>
<header class="topbar">
    <a href="<?= $baseUrl ?>/index.php" class="brand">
        <div class="brand-icon">TS</div>
        <span>Teman Setia Surabaya</span>
    </a>

    <nav class="nav-pills">
        <?php if ($role === 'admin'): ?>
            <a href="<?= $baseUrl ?>/admin/dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
            <a href="<?= $baseUrl ?>/admin/menus.php" class="<?= $currentPage === 'menus.php' ? 'active' : '' ?>">Master Menu</a>
            <a href="<?= $baseUrl ?>/admin/areas_tables.php" class="<?= $currentPage === 'areas_tables.php' ? 'active' : '' ?>">Area & Meja</a>
            <a href="<?= $baseUrl ?>/admin/promos.php" class="<?= $currentPage === 'promos.php' ? 'active' : '' ?>">Promo</a>
            <a href="<?= $baseUrl ?>/admin/users.php" class="<?= $currentPage === 'users.php' ? 'active' : '' ?>">Pengguna</a>
            <a href="<?= $baseUrl ?>/admin/sales_recap.php">Sales Recap</a>
        <?php elseif ($role === 'cashier'): ?>
            <a href="<?= $baseUrl ?>/cashier/pos.php" class="<?= $currentPage === 'pos.php' ? 'active' : '' ?>">Denah & POS</a>
            <a href="<?= $baseUrl ?>/cashier/reservations.php" class="<?= $currentPage === 'reservations.php' ? 'active' : '' ?>">Reservasi Masuk</a>
            <a href="<?= $baseUrl ?>/cashier/kitchen.php" class="<?= $currentPage === 'kitchen.php' ? 'active' : '' ?>">Antrean Dapur</a>
            <a href="<?= $baseUrl ?>/cashier/history.php">Riwayat</a>
        <?php elseif ($role === 'customer'): ?>
            <a href="<?= $baseUrl ?>/index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Katalog Menu</a>
            <a href="<?= $baseUrl ?>/customer/reservation.php" class="<?= $currentPage === 'reservation.php' ? 'active' : '' ?>">Reservasi Meja</a>
            <a href="<?= $baseUrl ?>/customer/history.php" class="<?= $currentPage === 'history.php' ? 'active' : '' ?>">Riwayat Saya</a>
        <?php else: ?>
            <a href="<?= $baseUrl ?>/index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Beranda & Menu</a>
            <a href="<?= $baseUrl ?>/login.php" class="<?= $currentPage === 'login.php' ? 'active' : '' ?>">Masuk</a>
            <a href="<?= $baseUrl ?>/register.php" class="<?= $currentPage === 'register.php' ? 'active' : '' ?>">Daftar</a>
        <?php endif; ?>
    </nav>

    <?php if ($role !== 'guest'): ?>
        <div class="user-badge">
            <div class="user-avatar"><?= AuthHelper::e($initial) ?></div>
            <span><?= AuthHelper::e($userName) ?></span>
            <a href="<?= $baseUrl ?>/logout.php" style="color:#ef4444; margin-left:6px; font-size:0.8rem;">Keluar</a>
        </div>
    <?php endif; ?>
</header>
<main class="container">
