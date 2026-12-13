<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial prepared-statement queries for add, list, total, count, update, and remove.
 *
 * Independently developed:
 * - Basket keyed by a guest token or a customer id, with quantity capped at 99.
 * - Merging a guest basket into the account after sign-in, inside one database transaction.
 */
require_once __DIR__ . '/../core/db_class.php';

/**
 * Basket storage. Rows in sk_cart are keyed by an "owner" string from cart_owner():
 * "u<customer id>" for signed-in customers and "g<token>" for guests (column ip_add kept for schema compatibility).
 */
class CartClass extends Database {
    public const MAX_QTY = 99;

    public function __construct() {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        parent::__construct();
    }

    /** Adds a service; returns false if the service does not exist. Quantity is capped at MAX_QTY. */
    public function add(int $productId, string $owner, int $qty): bool {
        $exists = $this->db->prepare('SELECT 1 FROM sk_products WHERE product_id=?');
        $exists->bind_param('i', $productId); $exists->execute();
        if (!$exists->get_result()->fetch_row()) return false;
        $stmt = $this->db->prepare('INSERT INTO sk_cart (p_id, ip_add, qty) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE qty=LEAST(qty+VALUES(qty), ' . self::MAX_QTY . ')');
        $stmt->bind_param('isi', $productId, $owner, $qty); $stmt->execute();
        return true;
    }

    public function items(string $owner): array {
        $stmt = $this->db->prepare('SELECT p.*, cat.cat_name, c.qty, (p.product_price*c.qty) AS line_total
            FROM sk_cart c JOIN sk_products p ON p.product_id=c.p_id JOIN sk_categories cat ON cat.cat_id=p.product_cat
            WHERE c.ip_add=? ORDER BY p.product_title');
        $stmt->bind_param('s', $owner); $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function total(string $owner): float {
        $stmt = $this->db->prepare('SELECT COALESCE(SUM(p.product_price*c.qty),0) total FROM sk_cart c JOIN sk_products p ON p.product_id=c.p_id WHERE c.ip_add=?');
        $stmt->bind_param('s', $owner); $stmt->execute();
        return (float)$stmt->get_result()->fetch_assoc()['total'];
    }

    public function count(string $owner): int {
        $stmt = $this->db->prepare('SELECT COALESCE(SUM(qty),0) qty FROM sk_cart WHERE ip_add=?');
        $stmt->bind_param('s', $owner); $stmt->execute();
        return (int)$stmt->get_result()->fetch_assoc()['qty'];
    }

    public function update(int $productId, string $owner, int $qty): void {
        if ($qty < 1) { $this->remove($productId, $owner); return; }
        $qty = min($qty, self::MAX_QTY);
        $stmt = $this->db->prepare('UPDATE sk_cart SET qty=? WHERE p_id=? AND ip_add=?');
        $stmt->bind_param('iis', $qty, $productId, $owner); $stmt->execute();
    }

    public function remove(int $productId, string $owner): void {
        $stmt = $this->db->prepare('DELETE FROM sk_cart WHERE p_id=? AND ip_add=?');
        $stmt->bind_param('is', $productId, $owner); $stmt->execute();
    }

    public function clear(string $owner): void {
        $stmt = $this->db->prepare('DELETE FROM sk_cart WHERE ip_add=?');
        $stmt->bind_param('s', $owner); $stmt->execute();
    }

    /** Moves a guest basket into the customer's basket after sign-in, adding quantities together. */
    public function merge(string $fromOwner, string $toOwner): void {
        if ($fromOwner === $toOwner) return;
        $rows = $this->db->prepare('SELECT p_id, qty FROM sk_cart WHERE ip_add=?');
        $rows->bind_param('s', $fromOwner); $rows->execute();
        $this->db->begin_transaction();
        try {
            foreach ($rows->get_result()->fetch_all(MYSQLI_ASSOC) as $row) $this->add((int)$row['p_id'], $toOwner, (int)$row['qty']);
            $this->clear($fromOwner);
            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollback(); throw $e; }
    }
}
