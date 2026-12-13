<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Draft of the transactional insert for an order and its line items, and the grouped stats query.
 *
 * Independently developed:
 * - Garment journey from Awaiting Drop-off through Cleaning, Pressing, Ready for Collection, and Collected.
 * - Admin search on order code, customer name, and phone, plus the pay-at-counter status counting as the first step.
 */
require_once __DIR__ . '/../core/db_class.php';

/** Orders and their line items. */
class OrderClass extends Database {
    /** The garment journey, in order. "Awaiting Drop-off (Pay at Counter)" counts as the first step. */
    public const STATUSES = ['Awaiting Drop-off','Received','Cleaning','Pressing','Ready for Collection','Collected'];

    public function __construct() {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        parent::__construct();
    }

    /** Index of a status in STATUSES (variants such as "... (Pay at Counter)" map to their base step). */
    public static function stepIndex(string $status): int {
        foreach (self::STATUSES as $i => $name) if (str_starts_with($status, $name)) return $i;
        return 0;
    }

    /** Saves an order and its items in one transaction; returns the new order id. */
    public function create(array $order, array $items): int {
        $this->db->begin_transaction();
        try {
            $stmt = $this->db->prepare('INSERT INTO sk_orders (customer_id,invoice_no,order_code,dropoff_date,dropoff_slot,special_notes,payment_method,payment_ref,order_date,order_status,total_amount) VALUES (?,?,?,?,?,?,?,?,NOW(),?,?)');
            $stmt->bind_param('iisssssssd', $order['customer_id'], $order['invoice_no'], $order['order_code'], $order['dropoff_date'], $order['dropoff_slot'], $order['special_notes'], $order['payment_method'], $order['payment_ref'], $order['status'], $order['total']);
            $stmt->execute();
            $orderId = (int)$stmt->insert_id;
            $detail = $this->db->prepare('INSERT INTO sk_orderdetails (order_id,product_id,qty,unit_price) VALUES (?,?,?,?)');
            foreach ($items as $item) {
                $detail->bind_param('iiid', $orderId, $item['product_id'], $item['qty'], $item['product_price']);
                $detail->execute();
            }
            $this->db->commit();
            return $orderId;
        } catch (Throwable $e) { $this->db->rollback(); throw $e; }
    }

    /** True when a Paystack reference has already paid for an order (stops replaying one payment). */
    public function referenceUsed(string $reference): bool {
        $stmt = $this->db->prepare('SELECT 1 FROM sk_orders WHERE payment_ref=? LIMIT 1');
        $stmt->bind_param('s', $reference); $stmt->execute();
        return (bool)$stmt->get_result()->fetch_row();
    }

    public function byCustomer(int $customerId): array {
        $stmt = $this->db->prepare('SELECT * FROM sk_orders WHERE customer_id=? ORDER BY order_date DESC');
        $stmt->bind_param('i', $customerId); $stmt->execute();
        $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        return $this->attachItems($orders);
    }

    /** All orders for admin, optionally filtered by status step and a search on code/customer. */
    public function all(?string $status = null, string $term = ''): array {
        $sql = 'SELECT o.*, c.customer_name, c.customer_contact, c.customer_email FROM sk_orders o JOIN sk_customer c ON c.customer_id=o.customer_id WHERE 1=1';
        $types = ''; $params = [];
        if ($status !== null) { $sql .= ' AND o.order_status LIKE ?'; $types .= 's'; $params[] = addcslashes($status, '%_\\') . '%'; }
        if ($term !== '') {
            $like = like_pattern($term);
            $sql .= ' AND (o.order_code LIKE ? OR c.customer_name LIKE ? OR c.customer_contact LIKE ?)';
            $types .= 'sss'; array_push($params, $like, $like, $like);
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY o.order_date DESC');
        if ($params) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $this->attachItems($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
    }

    /** Dashboard numbers: orders per step, open orders and revenue. */
    public function stats(): array {
        $stats = ['total' => 0, 'open' => 0, 'revenue' => 0.0, 'steps' => array_fill_keys(self::STATUSES, 0)];
        foreach ($this->db->query('SELECT order_status, COUNT(*) n, SUM(total_amount) amount FROM sk_orders GROUP BY order_status') as $row) {
            $step = self::STATUSES[self::stepIndex($row['order_status'])];
            $stats['steps'][$step] += (int)$row['n'];
            $stats['total'] += (int)$row['n'];
            $stats['revenue'] += (float)$row['amount'];
            if ($step !== 'Collected') $stats['open'] += (int)$row['n'];
        }
        return $stats;
    }

    /** Returns false when the order does not exist. */
    public function updateStatus(int $orderId, string $status): bool {
        $exists = $this->db->prepare('SELECT 1 FROM sk_orders WHERE order_id=?');
        $exists->bind_param('i', $orderId); $exists->execute();
        if (!$exists->get_result()->fetch_row()) return false;
        $stmt = $this->db->prepare('UPDATE sk_orders SET order_status=? WHERE order_id=?');
        $stmt->bind_param('si', $status, $orderId); $stmt->execute();
        return true;
    }

    /** Adds an "items" list (qty × title) to each order row. */
    private function attachItems(array $orders): array {
        if (!$orders) return $orders;
        $ids = implode(',', array_map(fn($o) => (int)$o['order_id'], $orders));
        $byOrder = [];
        foreach ($this->db->query("SELECT d.order_id, d.qty, d.unit_price, p.product_title, p.product_image, p.product_cat FROM sk_orderdetails d JOIN sk_products p ON p.product_id=d.product_id WHERE d.order_id IN ($ids)") as $row) {
            $byOrder[$row['order_id']][] = $row;
        }
        foreach ($orders as &$order) $order['items'] = $byOrder[$order['order_id']] ?? [];
        return $orders;
    }
}
