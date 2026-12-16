<?php
namespace App\Services;

use PDO;
use Exception;

class BillingService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Hitung ulang subtotal, diskon promo, service 3%, pajak 10%, dan total tagihan
     */
    public function recalculateOrder(int $orderId): void
    {
        $stmtOrder = $this->db->prepare("SELECT * FROM orders WHERE id = ?");
        $stmtOrder->execute([$orderId]);
        $order = $stmtOrder->fetch();
        if (!$order) return;

        // Ambil tarif outlet
        $outlet = $this->db->query("SELECT service_rate, tax_rate FROM outlets LIMIT 1")->fetch();
        $serviceRate = (float)($outlet['service_rate'] ?? 3.00);
        $taxRate     = (float)($outlet['tax_rate'] ?? 10.00);

        // Hitung subtotal item
        $stmtSum = $this->db->prepare("SELECT COALESCE(SUM(line_total), 0) FROM order_items WHERE order_id = ?");
        $stmtSum->execute([$orderId]);
        $subtotal = (float)$stmtSum->fetchColumn();

        // Hitung diskon jika ada promo_id
        $discount = 0.0;
        if (!empty($order['promo_id'])) {
            $stmtPromo = $this->db->prepare("SELECT * FROM promos WHERE id = ? AND is_active = 1");
            $stmtPromo->execute([$order['promo_id']]);
            $promo = $stmtPromo->fetch();
            if ($promo && $subtotal >= (float)$promo['min_order']) {
                if ($promo['discount_type'] === 'percent') {
                    $discount = round($subtotal * ((float)$promo['discount_value'] / 100));
                } else {
                    $discount = min($subtotal, (float)$promo['discount_value']);
                }
            }
        }

        $afterDiscount = max(0, $subtotal - $discount);
        $serviceAmount = round($afterDiscount * ($serviceRate / 100));
        $taxAmount     = round(($afterDiscount + $serviceAmount) * ($taxRate / 100));
        $totalAmount   = $afterDiscount + $serviceAmount + $taxAmount;

        $upd = $this->db->prepare("UPDATE orders SET subtotal=?, discount_amount=?, service_amount=?, tax_amount=?, total_amount=? WHERE id=?");
        $upd->execute([$subtotal, $discount, $serviceAmount, $taxAmount, $totalAmount, $orderId]);
    }

    /**
     * Proses Pelunasan Transaksi (Atomik: Payments + Orders + Meja Available + Reservasi Completed)
     */
    public function processPayment(int $orderId, int $cashierId, string $method, ?string $refNo = null): void
    {
        $this->recalculateOrder($orderId);

        $stmt = $this->db->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order || $order['status'] === 'paid') {
            throw new Exception("Pesanan tidak ditemukan atau sudah lunas.");
        }

        try {
            $this->db->beginTransaction();

            // 1. Catat pembayaran
            $insPay = $this->db->prepare("INSERT INTO payments (order_id, cashier_id, method, amount, reference_no, status, paid_at) VALUES (?, ?, ?, ?, ?, 'success', NOW())");
            $insPay->execute([$orderId, $cashierId, $method, $order['total_amount'], $refNo]);

            // 2. Tandai pesanan lunas
            $updOrd = $this->db->prepare("UPDATE orders SET status = 'paid' WHERE id = ?");
            $updOrd->execute([$orderId]);

            // 3. Kembalikan meja menjadi available
            if (!empty($order['dining_table_id'])) {
                $updTbl = $this->db->prepare("UPDATE dining_tables SET status = 'available' WHERE id = ?");
                $updTbl->execute([$order['dining_table_id']]);
            }

            // 4. Jika terkait reservasi, tandai completed
            if (!empty($order['reservation_id'])) {
                $updRes = $this->db->prepare("UPDATE reservations SET status = 'completed' WHERE id = ?");
                $updRes->execute([$order['reservation_id']]);
            }

            $this->db->commit();
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
