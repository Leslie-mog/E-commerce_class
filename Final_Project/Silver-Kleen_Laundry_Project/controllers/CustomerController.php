<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Suggestion to trim and lowercase email before it reaches the model.
 *
 * Independently developed:
 * - Registration and sign-in stay separate, matching the one-door rule.
 * - Inputs are already validated in the actions before they get here.
 */
require_once __DIR__ . '/../classes/CustomerClass.php';

/** Thin controller between auth actions and CustomerClass. Inputs arrive already validated. */
class CustomerController {
    private CustomerClass $model;
    public function __construct() { $this->model = new CustomerClass(); }
    public function emailExists(string $email): bool { return $this->model->emailExists(strtolower(trim($email))); }
    public function register(array $data): int { return $this->model->register(trim($data['name']), strtolower(trim($data['email'])), $data['password'], trim($data['contact']), trim($data['city'])); }
    public function login(array $data): ?array { return $this->model->authenticate(strtolower(trim($data['email'])), $data['password']); }
    public function find(int $id): ?array { return $this->model->find($id); }
}
