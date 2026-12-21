<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::requireRole(['admin']);
$db = Database::getConnection();

$startDate = $_GET['start_date'] ?? date('Y-m-d');
$endDate   = $_GET['end_date']   ?? date('Y-m-d');

$outlet = $db->query("SELECT * FROM outlets LIMIT 1")->fetch();

// Ambil rekap seluruh produk terjual pada rentang tanggal
$stmtItems = $db->prepare("
    SELECT 
        m.name AS menu_name,
        SUM(oi.quantity) AS count_sales,
        SUM(oi.line_total) AS total_price
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN menus m ON oi.menu_id = m.id
    WHERE DATE(o.created_at) BETWEEN ? AND ?
      AND o.status IN ('paid', 'completed')
    GROUP BY oi.menu_id, m.name
    ORDER BY count_sales DESC, m.name ASC
");
$stmtItems->execute([$startDate, $endDate]);
$items = $stmtItems->fetchAll();

$grandQty   = 0;
$grandTotal = 0;
foreach ($items as $it) {
    $grandQty   += (int)$it['count_sales'];
    $grandTotal += (float)$it['total_price'];
}

$baseUrl = AuthHelper::getBaseUrl();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk Sales Recap <?= AuthHelper::e($startDate) ?></title>
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/print-bill.css">
</head>
<body>

<div class="receipt-box">
    <div class="receipt-header">
        <h2 style="margin:0;"><?= AuthHelper::e($outlet['name'] ?? 'Teman Setia Surabaya') ?></h2>
        <p style="margin:4px 0; font-size:0.82rem;">
            <?= AuthHelper::e($outlet['address'] ?? '') ?><br>
            <?= !empty($outlet['phone']) ? 'Telp: ' . AuthHelper::e($outlet['phone']) : '' ?>
        </p>
    </div>

    <div style="text-align:center; font-weight:bold; border:1px dashed #000; padding:3px 0; margin:6px 0; letter-spacing:1.5px;">
        SALES RECAP
    </div>

    <div style="font-size:0.82rem; margin-bottom:10px;">
        <div>Periode : <?= date('d/m/Y', strtotime($startDate)) ?> - <?= date('d/m/Y', strtotime($endDate)) ?></div>
        <div>Dicetak : <?= date('d/m/Y H:i') ?></div>
    </div>

    <div class="receipt-divider"></div>

    <!-- Header Kolom -->
    <div class="receipt-row" style="font-weight:bold; font-size:0.82rem;">
        <span>PRODUK (QTY)</span>
        <span>HARGA</span>
    </div>

    <div class="receipt-divider"></div>

    <?php if (!$items): ?>
        <div style="text-align:center; font-size:0.82rem; padding:10px 0;">
            Tidak ada penjualan pada periode ini.
        </div>
    <?php else: ?>
        <?php foreach ($items as $it): ?>
            <div class="receipt-row" style="font-size:0.84rem;">
                <span><?= (int)$it['count_sales'] ?>x <?= AuthHelper::e($it['menu_name']) ?></span>
                <span><?= number_format((float)$it['total_price'], 0, ',', '.') ?></span>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="receipt-divider"></div>

    <div class="receipt-row" style="font-size:0.85rem;">
        <span>Total Qty</span>
        <span><?= $grandQty ?> item</span>
    </div>
    <div class="receipt-row" style="font-size:1.05rem; font-weight:bold; margin-top:4px;">
        <span>TOTAL</span>
        <span>Rp <?= number_format($grandTotal, 0, ',', '.') ?></span>
    </div>

    <div class="no-print" style="margin-top:20px; display:flex; gap:10px;">
        <button onclick="window.print()" style="flex:1; padding:10px; cursor:pointer; font-weight:bold;">Cetak Struk</button>
        <a href="sales_recap.php?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>"
           style="flex:1; padding:10px; text-align:center; background:#eee; color:#000; text-decoration:none;">
            Kembali
        </a>
    </div>
</div>

</body>
</html>