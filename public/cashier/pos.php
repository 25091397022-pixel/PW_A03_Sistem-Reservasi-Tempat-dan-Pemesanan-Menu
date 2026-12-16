<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Config\Database;
use App\Helpers\AuthHelper;
use App\Services\BillingService;
use App\Services\BookingService;

AuthHelper::requireRole(['cashier', 'admin']);
$db = Database::getConnection();
$billing = new BillingService($db);
$bookingService = new BookingService($db);

$selectedTableId = isset($_GET['table_id']) ? (int)$_GET['table_id'] : null;
$posError = '';

// 1. Buka meja Walk-in (dengan pengecekan bentrok & transaksi DB)
if (isset($_POST['open_walkin'])) {
    $tableId   = (int)$_POST['table_id'];
    $guestName = trim($_POST['guest_name']);
    $pax       = (int)$_POST['pax'];

    $nowDate  = date('Y-m-d');
    $nowTime  = date('H:i:s');
    $endTime  = date('H:i:s', strtotime('+2 hours'));

    try {
        $db->beginTransaction();

        $stmtLock = $db->prepare("SELECT status FROM dining_tables WHERE id = ? FOR UPDATE");
        $stmtLock->execute([$tableId]);
        $currentStatus = $stmtLock->fetchColumn();

        if ($currentStatus !== 'available') {
            throw new Exception("Meja ini sudah tidak kosong (status: $currentStatus).");
        }

        if (!$bookingService->isTableAvailable($tableId, $nowDate, $nowTime, $endTime)) {
            throw new Exception("Meja ini sudah direservasi pelanggan online dalam rentang 2 jam ke depan. Silakan pilih meja lain.");
        }

        $orderNum = 'TS-' . date('ymd') . '-' . rand(100, 999);
        $db->prepare("INSERT INTO orders (order_number, dining_table_id, user_id, guest_name, pax, order_type, status) VALUES (?, ?, ?, ?, ?, 'dine_in', 'draft')")
           ->execute([$orderNum, $tableId, $_SESSION['user_id'], $guestName, $pax]);
        $db->prepare("UPDATE dining_tables SET status = 'occupied' WHERE id = ?")->execute([$tableId]);

        $db->commit();
        header("Location: pos.php?table_id=" . $tableId);
        exit;
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $posError = $e->getMessage();
    }
}

// 2. Tambah item ke order
if (isset($_POST['add_item'])) {
    $orderId = (int)$_POST['order_id'];
    $menuId  = (int)$_POST['menu_id'];
    $qty     = max(1, (int)$_POST['quantity']);
    $notes   = trim($_POST['notes'] ?? '');

    $stmtM = $db->prepare("SELECT price FROM menus WHERE id = ?");
    $stmtM->execute([$menuId]);
    $price = (float)$stmtM->fetchColumn();

    $db->prepare("INSERT INTO order_items (order_id, menu_id, quantity, unit_price, line_total, notes, kitchen_status) VALUES (?, ?, ?, ?, ?, ?, 'new')")
       ->execute([$orderId, $menuId, $qty, $price, $price * $qty, $notes]);

    $billing->recalculateOrder($orderId);
    header("Location: pos.php?table_id=" . $selectedTableId);
    exit;
}

// 2b. Hapus item satuan dari order (jika masih new/draft)
if (isset($_POST['remove_item'])) {
    $itemId  = (int)$_POST['item_id'];
    $orderId = (int)$_POST['order_id'];

    $db->prepare("DELETE FROM order_items WHERE id = ? AND order_id = ?")->execute([$itemId, $orderId]);
    $billing->recalculateOrder($orderId);

    header("Location: pos.php?table_id=" . $selectedTableId);
    exit;
}

// 3. Terapkan Kode Promo
if (isset($_POST['apply_promo'])) {
    $orderId = (int)$_POST['order_id'];
    $code = strtoupper(trim($_POST['promo_code']));
    $stmtP = $db->prepare("SELECT id FROM promos WHERE code = ? AND is_active = 1 AND CURDATE() BETWEEN start_date AND end_date");
    $stmtP->execute([$code]);
    $promoId = $stmtP->fetchColumn();

    if ($promoId) {
        $db->prepare("UPDATE orders SET promo_id = ? WHERE id = ?")->execute([$promoId, $orderId]);
        $billing->recalculateOrder($orderId);
    }
    header("Location: pos.php?table_id=" . $selectedTableId);
    exit;
}

// 4. Kirim ke Dapur (status draft -> ordered)
if (isset($_POST['send_kitchen'])) {
    $orderId = (int)$_POST['order_id'];
    $db->prepare("UPDATE orders SET status = 'ordered' WHERE id = ?")->execute([$orderId]);
    header("Location: pos.php?table_id=" . $selectedTableId . "&sent=1");
    exit;
}

// 5. Proses Pembayaran Lunas
if (isset($_POST['pay_order'])) {
    $orderId = (int)$_POST['order_id'];
    $method  = $_POST['method'];
    $refNo   = trim($_POST['reference_no'] ?? '') ?: null;

    $billing->processPayment($orderId, (int)$_SESSION['user_id'], $method, $refNo);
    header("Location: print_bill.php?order_id=" . $orderId);
    exit;
}

// 6. Void Order / Hapus Draft dengan OTP Admin & Reason
if (isset($_POST['void_order'])) {
    $orderId    = (int)$_POST['order_id'];
    $voidReason = trim($_POST['void_reason'] ?? '');
    $adminOtp   = trim($_POST['admin_otp'] ?? '');

    try {
        if ($voidReason === '') {
            throw new Exception("Alasan pembatalan (Reason) wajib diisi!");
        }

        $db->beginTransaction();

        $stmtOrd = $db->prepare("SELECT dining_table_id, reservation_id, status FROM orders WHERE id = ? FOR UPDATE");
        $stmtOrd->execute([$orderId]);
        $ord = $stmtOrd->fetch();

        if (!$ord || !in_array($ord['status'], ['draft', 'ordered'], true)) {
            throw new Exception("Pesanan tidak ditemukan atau sudah dibayar/dibatalkan.");
        }

        if ($ord['status'] === 'draft') {
            // Hapus draft sebelum masuk dapur
            $db->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$orderId]);
            $db->prepare("DELETE FROM orders WHERE id = ?")->execute([$orderId]);
        } else {
            // Status 'ordered' (sudah masuk dapur) WAJIB verifikasi OTP dari Admin
            if (!AuthHelper::verifyVoidOtp($adminOtp)) {
                throw new Exception("Kode OTP Admin salah atau sudah kedaluwarsa! Minta kode OTP terbaru dari Admin.");
            }

            $recordedReason = $voidReason . ' (Void by: ' . ($_SESSION['name'] ?? 'Kasir') . ')';
            $db->prepare("UPDATE orders SET status = 'cancelled', void_reason = ? WHERE id = ?")
               ->execute([$recordedReason, $orderId]);
        }

        // Kosongkan kembali meja
        if (!empty($ord['dining_table_id'])) {
            $db->prepare("UPDATE dining_tables SET status = 'available' WHERE id = ?")->execute([$ord['dining_table_id']]);
        }

        // Batalkan reservasi terkait jika ada
        if (!empty($ord['reservation_id'])) {
            $db->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?")->execute([$ord['reservation_id']]);
        }

        $db->commit();
        header("Location: pos.php?voided=1");
        exit;
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $posError = $e->getMessage();
    }
}

// Ambil semua meja + order aktif jika ada
$tables = $db->query("
    SELECT t.*, a.name AS area_name,
           o.id AS active_order_id, o.order_number, o.guest_name, o.pax, o.total_amount
    FROM dining_tables t
    JOIN areas a ON t.area_id = a.id
    LEFT JOIN orders o ON o.dining_table_id = t.id AND o.status IN ('draft', 'ordered')
    ORDER BY a.id, t.table_number
")->fetchAll();

$activeOrder = null;
$orderItems = [];
$selectedTable = null;

if ($selectedTableId) {
    $stmtT = $db->prepare("SELECT t.*, a.name AS area_name FROM dining_tables t JOIN areas a ON t.area_id = a.id WHERE t.id = ?");
    $stmtT->execute([$selectedTableId]);
    $selectedTable = $stmtT->fetch();

    $stmtO = $db->prepare("SELECT * FROM orders WHERE dining_table_id = ? AND status IN ('draft', 'ordered') LIMIT 1");
    $stmtO->execute([$selectedTableId]);
    $activeOrder = $stmtO->fetch();

    if ($activeOrder) {
        $billing->recalculateOrder((int)$activeOrder['id']);
        $stmtO->execute([$selectedTableId]);
        $activeOrder = $stmtO->fetch();

        $stmtItems = $db->prepare("SELECT oi.*, m.name AS menu_name FROM order_items oi JOIN menus m ON oi.menu_id = m.id WHERE oi.order_id = ?");
        $stmtItems->execute([$activeOrder['id']]);
        $orderItems = $stmtItems->fetchAll();
    }
}

$menus = $db->query("SELECT * FROM menus WHERE is_available = 1 ORDER BY name ASC")->fetchAll();

$pageTitle = "POS & Denah Meja - Kasir";
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<h1 class="page-title">Point of Sale (POS) & Denah Meja</h1>

<?php if ($posError): ?>
    <div class="alert alert-danger"><?= AuthHelper::e($posError) ?></div>
<?php endif; ?>
<?php if (isset($_GET['sent'])): ?>
    <div class="alert alert-success">Pesanan berhasil dikirim ke antrean dapur!</div>
<?php endif; ?>
<?php if (isset($_GET['voided'])): ?>
    <div class="alert alert-warning">Pesanan berhasil dibatalkan (Void) dan meja telah dikosongkan kembali.</div>
<?php endif; ?>

<div class="pos-layout">
    <!-- KIRI: DENAH MEJA -->
    <div class="card">
        <h3>Denah Meja Restoran (Klik meja untuk kelola)</h3>
        <div class="floor-grid">
            <?php foreach ($tables as $t): ?>
                <a href="pos.php?table_id=<?= $t['id'] ?>" class="table-box <?= AuthHelper::e($t['status']) ?> <?= $selectedTableId === (int)$t['id'] ? 'selected-table' : '' ?>">
                    <small><?= AuthHelper::e($t['area_name']) ?></small>
                    <div style="font-size:1.15rem; font-weight:800; margin:4px 0;">Meja <?= AuthHelper::e($t['table_number']) ?></div>
                    <?php if ($t['active_order_id']): ?>
                        <div style="font-size:0.8rem; font-weight:600;"><?= AuthHelper::e($t['guest_name']) ?> (<?= $t['pax'] ?>p)</div>
                        <div style="font-size:0.82rem; color:var(--primary); font-weight:700;">Rp <?= number_format($t['total_amount'], 0, ',', '.') ?></div>
                    <?php else: ?>
                        <div style="font-size:0.82rem; color:var(--text-muted);">Kosong (<?= $t['capacity'] ?> pax)</div>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- KANAN: PANEL ORDER & TAGIHAN -->
    <div class="card">
        <?php if (!$selectedTable): ?>
            <h3>Panel Pesanan Meja</h3>
            <p style="color:var(--text-muted);">Pilih salah satu meja di denah sebelah kiri untuk membuka pesanan walk-in, menambah menu, atau memproses pembayaran.</p>
        <?php elseif (!$activeOrder): ?>
            <h3>Buka Meja <?= AuthHelper::e($selectedTable['table_number']) ?> (Walk-In)</h3>
            <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:16px;">Area: <?= AuthHelper::e($selectedTable['area_name']) ?> &bull; Kapasitas: <?= $selectedTable['capacity'] ?> orang</p>
            <form method="POST">
                <input type="hidden" name="table_id" value="<?= $selectedTable['id'] ?>">
                <div class="form-group">
                    <label>Nama Tamu</label>
                    <input type="text" name="guest_name" placeholder="Nama tamu" required>
                </div>
                <div class="form-group">
                    <label>Jumlah Tamu (Pax)</label>
                    <input type="number" name="pax" min="1" max="<?= $selectedTable['capacity'] ?>" value="2" required>
                </div>
                <button type="submit" name="open_walkin" class="btn btn-primary w-100">Buka Meja & Buat Pesanan</button>
            </form>
        <?php else: ?>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <div>
                    <h3 style="margin:0;">Meja <?= AuthHelper::e($selectedTable['table_number']) ?> &bull; <?= AuthHelper::e($activeOrder['guest_name']) ?></h3>
                    <small style="color:var(--text-muted);">Bill: <?= AuthHelper::e($activeOrder['order_number']) ?> (<?= $activeOrder['pax'] ?> Pax)</small>
                </div>
                <span class="badge badge-warning"><?= strtoupper($activeOrder['status']) ?></span>
            </div>

            <!-- Form Tambah Menu -->
            <form method="POST" style="background:var(--bg-body); padding:14px; border-radius:14px; margin-bottom:16px;">
                <input type="hidden" name="order_id" value="<?= $activeOrder['id'] ?>">
                <div class="form-group" style="margin-bottom:10px;">
                    <select name="menu_id" required>
                        <option value="">+ Pilih Menu...</option>
                        <?php foreach ($menus as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= AuthHelper::e($m['name']) ?> (Rp <?= number_format($m['price'],0,',','.') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid-2" style="gap:10px; margin-bottom:10px;">
                    <input type="number" name="quantity" value="1" min="1" placeholder="Qty" required>
                    <input type="text" name="notes" placeholder="Catatan (pedas/es)">
                </div>
                <button type="submit" name="add_item" class="btn btn-outline btn-sm w-100">+ Tambah ke Pesanan</button>
            </form>

            <!-- Daftar Item Pesanan -->
            <div class="table-wrap" style="margin-bottom:14px;">
                <table>
                    <thead>
                        <tr>
                            <th>ITEM</th>
                            <th>QTY</th>
                            <th>DAPUR</th>
                            <th style="text-align:right;">TOTAL</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orderItems as $item): ?>
                        <tr>
                            <td>
                                <?= AuthHelper::e($item['menu_name']) ?>
                                <?php if ($item['notes']): ?><br><small style="color:var(--text-muted);">(<?= AuthHelper::e($item['notes']) ?>)</small><?php endif; ?>
                            </td>
                            <td><?= $item['quantity'] ?></td>
                            <td><span class="badge badge-info"><?= $item['kitchen_status'] ?></span></td>
                            <td style="text-align:right;">Rp <?= number_format($item['line_total'], 0, ',', '.') ?></td>
                            <td style="text-align:right;">
                                <?php if ($item['kitchen_status'] === 'new'): ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus item ini dari pesanan?')">
                                        <input type="hidden" name="order_id" value="<?= $activeOrder['id'] ?>">
                                        <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                        <button type="submit" name="remove_item" class="btn btn-sm" style="background:#fee2e2; color:#dc2626; padding:2px 8px; border-radius:6px;" title="Hapus Item">&times;</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Promo -->
            <form method="POST" style="display:flex; gap:8px; margin-bottom:14px;">
                <input type="hidden" name="order_id" value="<?= $activeOrder['id'] ?>">
                <input type="text" name="promo_code" placeholder="Kode Promo (HEMAT10)">
                <button type="submit" name="apply_promo" class="btn btn-outline btn-sm">Pakai</button>
            </form>

            <!-- Ringkasan Tagihan -->
            <div style="border-top:1.5px solid var(--border-color); padding-top:12px; font-size:0.92rem;">
                <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                    <span>Subtotal</span><span>Rp <?= number_format($activeOrder['subtotal'], 0, ',', '.') ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; margin-bottom:4px; color:#10b981;">
                    <span>Diskon Promo</span><span>- Rp <?= number_format($activeOrder['discount_amount'], 0, ',', '.') ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                    <span>Service (3%)</span><span>Rp <?= number_format($activeOrder['service_amount'], 0, ',', '.') ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                    <span>Pajak Resto (10%)</span><span>Rp <?= number_format($activeOrder['tax_amount'], 0, ',', '.') ?></span>
                </div>
                <div style="display:flex; justify-content:space-between; font-size:1.15rem; font-weight:800; color:var(--primary); border-top:1px dashed var(--border-color); padding-top:8px;">
                    <span>TOTAL TAGIHAN</span><span>Rp <?= number_format($activeOrder['total_amount'], 0, ',', '.') ?></span>
                </div>
            </div>

            <!-- Tombol Kirim Dapur & Print Draft -->
            <div class="grid-2" style="margin-top:14px; gap:10px;">
                <form method="POST">
                    <input type="hidden" name="order_id" value="<?= $activeOrder['id'] ?>">
                    <button type="submit" name="send_kitchen" class="btn btn-outline w-100">Kirim Dapur</button>
                </form>
                <a href="print_bill.php?order_id=<?= $activeOrder['id'] ?>" target="_blank" class="btn btn-outline w-100">Cetak Draft Bill</a>
            </div>

            <!-- Form Pembayaran -->
            <form method="POST" style="margin-top:16px; padding-top:14px; border-top:1.5px solid var(--border-color);">
                <input type="hidden" name="order_id" value="<?= $activeOrder['id'] ?>">
                <div class="grid-2" style="gap:10px; margin-bottom:10px;">
                    <select name="method">
                        <option value="cash">Tunai (Cash)</option>
                        <option value="qris">QRIS</option>
                        <option value="debit">Kartu Debit</option>
                        <option value="transfer">Transfer Bank</option>
                    </select>
                    <input type="text" name="reference_no" placeholder="No. Ref (opsional)">
                </div>
                <button type="submit" name="pay_order" class="btn btn-primary w-100" onclick="return confirm('Konfirmasi pelunasan pembayaran?')">Bayar & Selesaikan Meja</button>
            </form>

            <!-- Panel Void Order / Hapus Draft dengan OTP Admin & Reason -->
            <details style="margin-top:14px; background:#fef2f2; border:1px solid #fecaca; border-radius:12px; padding:12px;">
                <summary style="cursor:pointer; color:#dc2626; font-weight:700; font-size:0.9rem;">
                    <?= $activeOrder['status'] === 'draft' ? 'Hapus Draft & Kosongkan Meja' : 'Void / Batalkan Pesanan (Perlu OTP Admin)' ?>
                </summary>
                <form method="POST" style="margin-top:12px;" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini dan mengosongkan meja?')">
                    <input type="hidden" name="order_id" value="<?= $activeOrder['id'] ?>">
                    
                    <div class="form-group" style="margin-bottom:10px;">
                        <label style="font-size:0.82rem; color:#991b1b;">Alasan Pembatalan (Reason) *</label>
                        <input type="text" name="void_reason" placeholder="Contoh: Tamu batal pesan / salah input meja" required>
                    </div>

                    <?php if ($activeOrder['status'] !== 'draft'): ?>
                        <div class="form-group" style="margin-bottom:10px;">
                            <label style="font-size:0.82rem; color:#991b1b;">Kode OTP dari Admin (6 Digit) *</label>
                            <input type="text" name="admin_otp" maxlength="6" pattern="\d{6}" placeholder="Masukkan 6 digit OTP Admin" required>
                        </div>
                    <?php endif; ?>

                    <button type="submit" name="void_order" class="btn w-100" style="background:#dc2626; color:#fff; font-weight:600;">
                        <?= $activeOrder['status'] === 'draft' ? 'Konfirmasi Hapus Draft' : 'Konfirmasi Void Order' ?>
                    </button>
                </form>
            </details>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>