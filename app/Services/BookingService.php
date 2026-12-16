<?php
namespace App\Services;

use PDO;
use Exception;

class BookingService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Cek apakah meja bentrok pada tanggal & rentang jam (durasi standar 2 jam)
     */
    public function isTableAvailable(int $tableId, string $date, string $startTime, string $endTime): bool
    {
        $bookedIds = $this->getBookedTableIds($date, $startTime, $endTime);
        return !in_array($tableId, array_map('intval', $bookedIds), true);
    }

    /**
     * Ambil daftar ID meja yang tidak tersedia pada tanggal & jam tertentu
     * Mengecek 2 sumber: tabel reservations DAN meja aktif walk-in (dining_tables + orders)
     */
    public function getBookedTableIds(string $date, string $startTime, string $endTime): array
    {
        // 1. Cek jadwal di tabel reservations
        $sqlRes = "SELECT DISTINCT dining_table_id 
                   FROM reservations 
                   WHERE reservation_date = :res_date
                     AND status IN ('pending', 'confirmed', 'checked_in')
                     AND (start_time < :end_time AND end_time > :start_time)";
        $stmtRes = $this->db->prepare($sqlRes);
        $stmtRes->execute([
            'res_date'   => $date,
            'start_time' => $startTime,
            'end_time'   => $endTime
        ]);
        $reservedIds = $stmtRes->fetchAll(PDO::FETCH_COLUMN);

        // 2. Cek meja walk-in / open table kasir yang sedang aktif (status = 'occupied')
        // Dikunci selama 2 jam sejak pesanan walk-in dibuat (orders.created_at)
        $reqStart = $date . ' ' . $startTime;
        $reqEnd   = $date . ' ' . $endTime;

        $sqlWalkIn = "SELECT DISTINCT t.id 
                      FROM dining_tables t
                      LEFT JOIN orders o 
                        ON o.dining_table_id = t.id 
                       AND o.status IN ('draft', 'ordered')
                      WHERE t.status = 'occupied'
                        AND (
                            (o.id IS NOT NULL AND :req_start1 < DATE_ADD(o.created_at, INTERVAL 2 HOUR) AND :req_end1 > o.created_at)
                            OR
                            (o.id IS NULL AND :req_start2 < DATE_ADD(NOW(), INTERVAL 2 HOUR) AND :req_end2 > NOW())
                        )";
        $stmtWalkIn = $this->db->prepare($sqlWalkIn);
        $stmtWalkIn->execute([
            'req_start1' => $reqStart,
            'req_end1'   => $reqEnd,
            'req_start2' => $reqStart,
            'req_end2'   => $reqEnd,
        ]);
        $walkInIds = $stmtWalkIn->fetchAll(PDO::FETCH_COLUMN);

        return array_values(array_unique(array_merge($reservedIds, $walkInIds)));
    }

    /**
     * Buat reservasi + opsional pre-order menu dalam 1 transaksi DB
     */
    public function createReservation(array $data, array $preorderItems = []): string
    {
        $startTime = $data['start_time'];
        $endTime   = date('H:i:s', strtotime($startTime . ' +2 hours'));

        try {
            $this->db->beginTransaction();

            // Kunci baris meja agar mencegah bentrok di detik yang sama
            $stmtTable = $this->db->prepare("SELECT capacity FROM dining_tables WHERE id = ? FOR UPDATE");
            $stmtTable->execute([$data['dining_table_id']]);
            $capacity = (int)$stmtTable->fetchColumn();

            if ($data['pax'] > $capacity) {
                throw new Exception("Jumlah tamu ({$data['pax']} orang) melebihi kapasitas meja ($capacity orang).");
            }

            if (!$this->isTableAvailable((int)$data['dining_table_id'], $data['reservation_date'], $startTime, $endTime)) {
                throw new Exception("Maaf, meja tersebut sedang terisi atau baru saja dipesan pada jam yang bertumpuk. Silakan pilih meja atau jam lain.");
            }

            $resCode = 'RSV-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -4));

            $stmt = $this->db->prepare("INSERT INTO reservations 
                (reservation_code, user_id, dining_table_id, guest_name, pax, reservation_date, start_time, end_time, status, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
            $stmt->execute([
                $resCode,
                $data['user_id'],
                $data['dining_table_id'],
                $data['guest_name'],
                $data['pax'],
                $data['reservation_date'],
                $startTime,
                $endTime,
                $data['notes'] ?? ''
            ]);
            $reservationId = (int)$this->db->lastInsertId();

            // Jika ada pre-order menu
            if (!empty($preorderItems)) {
                $orderNum = 'ORD-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -4));
                $stmtOrd = $this->db->prepare("INSERT INTO orders 
                    (order_number, reservation_id, dining_table_id, user_id, guest_name, pax, order_type, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'dine_in', 'draft')");
                $stmtOrd->execute([
                    $orderNum,
                    $reservationId,
                    $data['dining_table_id'],
                    $data['user_id'],
                    $data['guest_name'],
                    $data['pax']
                ]);
                $orderId = (int)$this->db->lastInsertId();

                $stmtMenu = $this->db->prepare("SELECT price FROM menus WHERE id = ?");
                $stmtItem = $this->db->prepare("INSERT INTO order_items (order_id, menu_id, quantity, unit_price, line_total, kitchen_status) VALUES (?, ?, ?, ?, ?, 'new')");

                foreach ($preorderItems as $menuId => $qty) {
                    $qty = (int)$qty;
                    if ($qty > 0) {
                        $stmtMenu->execute([(int)$menuId]);
                        $price = (float)$stmtMenu->fetchColumn();
                        $stmtItem->execute([$orderId, (int)$menuId, $qty, $price, $price * $qty]);
                    }
                }

                // Recalculate order totals
                $billing = new BillingService($this->db);
                $billing->recalculateOrder($orderId);
            }

            $this->db->commit();
            return $resCode;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}