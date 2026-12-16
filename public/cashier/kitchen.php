<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;

AuthHelper::requireRole(['cashier', 'admin']);
$db = Database::getConnection();

if (isset($_GET['item_id'], $_GET['status'])) {
    $allowed = ['new', 'cooking', 'ready', 'served'];
    if (in_array($_GET['status'], $allowed, true)) {
        $stmt = $db->prepare("UPDATE order_items SET kitchen_status = ? WHERE id = ?");
        $stmt->execute([$_GET['status'], (int)$_GET['item_id']]);
    }
    header("Location: kitchen.php");
    exit;
}

$items = $db->query("
    SELECT oi.*, m.name AS menu_name, o.order_number, o.guest_name, t.table_number
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN menus m ON oi.menu_id = m.id
    LEFT JOIN dining_tables t ON o.dining_table_id = t.id
    WHERE o.status IN ('draft', 'ordered') AND oi.kitchen_status != 'served'
    ORDER BY oi.created_at ASC
")->fetchAll();

$pageTitle = "Antrean Dapur - Kasir";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<h1 class="page-title">Monitor Antrean Dapur (Kitchen Display)</h1>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>MEJA / BILL</th>
                    <th>MENU</th>
                    <th>QTY</th>
                    <th>CATATAN</th>
                    <th>STATUS SAAT INI</th>
                    <th>PERBARUI STATUS</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="6" style="text-align:center; color:var(--text-muted);">Semua pesanan sudah disajikan (Served).</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $it): ?>
                    <tr>
                        <td><strong>Meja <?= AuthHelper::e($it['table_number'] ?? 'Takeaway') ?></strong><br><small><?= AuthHelper::e($it['order_number']) ?></small></td>
                        <td><strong><?= AuthHelper::e($it['menu_name']) ?></strong></td>
                        <td><?= $it['quantity'] ?>x</td>
                        <td><?= AuthHelper::e($it['notes'] ?: '-') ?></td>
                        <td><span class="badge badge-warning"><?= strtoupper($it['kitchen_status']) ?></span></td>
                        <td style="display:flex; gap:6px; flex-wrap:wrap;">
                            <a href="kitchen.php?item_id=<?= $it['id'] ?>&status=cooking" class="btn btn-outline btn-sm">Cooking</a>
                            <a href="kitchen.php?item_id=<?= $it['id'] ?>&status=ready" class="btn btn-outline btn-sm">Ready</a>
                            <a href="kitchen.php?item_id=<?= $it['id'] ?>&status=served" class="btn btn-primary btn-sm">Served</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
