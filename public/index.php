<?php
require_once __DIR__ . '/../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::startSession();
$db = Database::getConnection();

$menus = $db->query("SELECT m.*, c.name AS category_name, c.type FROM menus m JOIN menu_categories c ON m.menu_category_id = c.id WHERE m.is_available = 1 ORDER BY c.id, m.name")->fetchAll();
$tables = $db->query("SELECT t.*, a.name AS area_name FROM dining_tables t JOIN areas a ON t.area_id = a.id ORDER BY a.id, t.table_number")->fetchAll();

$pageTitle = "Teman Setia Surabaya - Reservasi & Pemesanan Menu";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<section class="hero">
    <div class="hero-text">
        <h1>Pesan meja dan nikmati sajian favorit tanpa antre</h1>
        <p>Cek ketersediaan meja secara langsung, lakukan reservasi online, dan pesan menu lebih awal (pre-order) di Teman Setia Surabaya.</p>
        <div style="display:flex; gap:12px; flex-wrap:wrap;">
            <?php if (AuthHelper::isLoggedIn()): ?>
                <?php if ($_SESSION['role'] === 'customer'): ?>
                    <a href="customer/reservation.php" class="btn btn-primary">Buat Reservasi Sekarang</a>
                <?php elseif ($_SESSION['role'] === 'cashier'): ?>
                    <a href="cashier/pos.php" class="btn btn-primary">Buka Layar POS Kasir</a>
                <?php else: ?>
                    <a href="admin/dashboard.php" class="btn btn-primary">Buka Dashboard Admin</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="login.php" class="btn btn-primary">Reservasi Meja</a>
                <a href="register.php" class="btn btn-outline">Daftar Akun Pelanggan</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card" style="min-width:290px; text-align:center; padding:32px;">
        <div style="width:90px; height:90px; border-radius:50%; background:var(--primary); color:#fff; font-size:2rem; font-weight:800; display:flex; align-items:center; justify-content:center; margin:0 auto 14px;">TS</div>
        <h3>Teman Setia Surabaya</h3>
        <p style="color:var(--text-muted); font-size:0.9rem;">Jl. Tunjungan No. 45, Surabaya<br>Buka Setiap Hari: 07.00 - 22.00 WIB</p>
    </div>
</section>

<div class="card">
    <h3>Status Meja Saat Ini</h3>
    <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:12px;">Hijau = Kosong | Kuning = Direservasi | Biru = Terisi</p>
    <div class="floor-grid">
        <?php foreach ($tables as $t): ?>
            <div class="table-box <?= AuthHelper::e($t['status']) ?>" style="cursor:default;">
                <small style="color:var(--text-muted);"><?= AuthHelper::e($t['area_name']) ?></small>
                <div style="font-size:1.15rem; font-weight:700; margin:4px 0;">Meja <?= AuthHelper::e($t['table_number']) ?></div>
                <div style="font-size:0.85rem;">Kapasitas <?= $t['capacity'] ?> Orang</div>
                <span class="badge badge-<?= $t['status'] === 'available' ? 'success' : ($t['status'] === 'reserved' ? 'warning' : 'info') ?>" style="margin-top:8px;">
                    <?= strtoupper($t['status']) ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <h3>Daftar Menu Unggulan</h3>
    <div class="grid-3">
        <?php foreach ($menus as $m): ?>
            <div style="border:1.5px solid var(--border-color); border-radius:16px; overflow:hidden; background:#fff; display:flex; flex-direction:column;">
                <div style="width:100%; height:170px; background:#f3f4f6; overflow:hidden;">
                    <img src="assets/img/menus/<?= !empty($m['image']) ? AuthHelper::e($m['image']) : 'default-menu.jpg' ?>" 
                         alt="<?= AuthHelper::e($m['name']) ?>" 
                         style="width:100%; height:100%; object-fit:cover;">
                </div>
                <div style="padding:16px; flex:1; display:flex; flex-direction:column; justify-content:space-between;">
                    <div>
                        <span class="badge badge-warning"><?= AuthHelper::e($m['category_name']) ?></span>
                        <h4 style="margin:10px 0 6px;"><?= AuthHelper::e($m['name']) ?></h4>
                        <p style="font-size:0.88rem; color:var(--text-muted); margin-bottom:12px;">
                            <?= AuthHelper::e($m['description']) ?>
                        </p>
                    </div>
                    <strong style="color:var(--primary);">Rp <?= number_format($m['price'], 0, ',', '.') ?></strong>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
