<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::requireRole(['cashier', 'admin']);
$db = Database::getConnection();

$orderId = (int)($_GET['order_id'] ?? 0);
$stmt = $db->prepare("
    SELECT o.*, t.table_number, a.name AS area_name
    FROM orders o
    LEFT JOIN dining_tables t ON o.dining_table_id = t.id
    LEFT JOIN areas a ON t.area_id = a.id
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) die("Data tagihan tidak ditemukan.");

$outlet = $db->query("SELECT * FROM outlets LIMIT 1")->fetch();
$stmtItems = $db->prepare("SELECT oi.*, m.name AS menu_name FROM order_items oi JOIN menus m ON oi.menu_id = m.id WHERE oi.order_id = ?");
$stmtItems->execute([$orderId]);
$items = $stmtItems->fetchAll();

$baseUrl = AuthHelper::getBaseUrl();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bill <?= AuthHelper::e($order['order_number']) ?></title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/print-bill.css">
</head>
<body>

<div class="receipt-box">
    <div class="receipt-header">
        <h2 style="margin:0;"><?= AuthHelper::e($outlet['name']) ?></h2>
        <p style="margin:4px 0; font-size:0.82rem;"><?= AuthHelper::e($outlet['address']) ?><br>Telp: <?= AuthHelper::e($outlet['phone']) ?></p>
    </div>

    <div style="font-size:0.85rem; margin-bottom:10px;">
        <div>No. Bill : <strong><?= AuthHelper::e($order['order_number']) ?></strong></div>
        <div>Meja     : <?= $order['table_number'] ? AuthHelper::e($order['area_name'] . ' - ' . $order['table_number']) : 'Takeaway' ?></div>
        <div>Tamu     : <?= AuthHelper::e($order['guest_name']) ?> (<?= $order['pax'] ?> Pax)</div>
        <div>Status   : <strong><?= strtoupper($order['status']) ?></strong></div>
    </div>

    <div class="receipt-divider"></div>

    <?php foreach ($items as $it): ?>
        <div class="receipt-row">
            <span><?= $it['quantity'] ?>x <?= AuthHelper::e($it['menu_name']) ?></span>
            <span><?= number_format($it['line_total'], 0, ',', '.') ?></span>
        </div>
    <?php endforeach; ?>

    <div class="receipt-divider"></div>

    <div class="receipt-row"><span>Subtotal</span><span><?= number_format($order['subtotal'], 0, ',', '.') ?></span></div>
    <?php if ($order['discount_amount'] > 0): ?>
        <div class="receipt-row"><span>Diskon</span><span>-<?= number_format($order['discount_amount'], 0, ',', '.') ?></span></div>
    <?php endif; ?>
    <div class="receipt-row"><span>Service (<?= $outlet['service_rate'] ?>%)</span><span><?= number_format($order['service_amount'], 0, ',', '.') ?></span></div>
    <div class="receipt-row"><span>Pajak (<?= $outlet['tax_rate'] ?>%)</span><span><?= number_format($order['tax_amount'], 0, ',', '.') ?></span></div>

    <div class="receipt-divider"></div>

    <div class="receipt-row" style="font-size:1.1rem; font-weight:bold;">
        <span>TOTAL</span>
        <span>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></span>
    </div>

    <div style="text-align:center; margin-top:18px; font-size:0.82rem;">
        Terima kasih atas kunjungan Anda!
    </div>

    <div class="no-print" style="margin-top:20px; display:flex; gap:10px;">
        <button onclick="window.print()" style="flex:1; padding:10px; cursor:pointer; font-weight:bold;">Cetak Struk</button>
        <a href="pos.php" style="flex:1; padding:10px; text-align:center; background:#eee; color:#000; text-decoration:none;">Kembali ke POS</a>
    </div>
</div>
<div class="no-print" style="margin-top:20px; display:flex; gap:10px;">
    <button onclick="window.print()" style="flex:1; padding:10px; cursor:pointer; font-weight:bold;">Cetak Struk</button>
    <?php if (isset($_GET['reprint']) && $_GET['reprint'] == '1'): ?>
        <a href="history.php" style="flex:1; padding:10px; text-align:center; background:#eee; color:#000; text-decoration:none;">Kembali ke Riwayat</a>
    <?php else: ?>
        <a href="pos.php" style="flex:1; padding:10px; text-align:center; background:#eee; color:#000; text-decoration:none;">Kembali ke POS</a>
    <?php endif; ?>
</div>
</body>
</html>
