<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial suggestions for bcrypt hashing and password_verify on sign-in.
 *
 * Independently developed:
 * - Customer record for this shop: name, email, Ghana as the country, city, phone, and role.
 * - Register creates the account only. Signing in is a separate step.
 */
require_once __DIR__ . '/../core/db_class.php';

/** Customer accounts. Passwords are stored only as bcrypt hashes. */
class CustomerClass extends Database {
    public function __construct() {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        parent::__construct();
    }

    public function emailExists(string $email): bool {
        $stmt = $this->db->prepare('SELECT 1 FROM sk_customer WHERE customer_email=? LIMIT 1');
        $stmt->bind_param('s', $email); $stmt->execute();
        return (bool)$stmt->get_result()->fetch_row();
    }

    /** Creates a customer account (role 2) and returns its id. */
    public function register(string $name, string $email, string $pass, string $contact, string $city): int {
        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $country = 'Ghana';
        $stmt = $this->db->prepare('INSERT INTO sk_customer (customer_name, customer_email, customer_pass, customer_country, customer_city, customer_contact, user_role) VALUES (?, ?, ?, ?, ?, ?, 2)');
        $stmt->bind_param('ssssss', $name, $email, $hash, $country, $city, $contact);
        $stmt->execute();
        return (int)$stmt->insert_id;
    }

    /** Returns the account row when the email and password match, otherwise null. */
    public function authenticate(string $email, string $pass): ?array {
        $stmt = $this->db->prepare('SELECT customer_id, customer_name, customer_pass, user_role FROM sk_customer WHERE customer_email = ? LIMIT 1');
        $stmt->bind_param('s', $email); $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row && password_verify($pass, $row['customer_pass']) ? $row : null;
    }

    public function find(int $id): ?array {
        $stmt = $this->db->prepare('SELECT customer_id, customer_name, customer_email, customer_city, customer_contact, user_role FROM sk_customer WHERE customer_id = ?');
        $stmt->bind_param('i', $id); $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }
}
