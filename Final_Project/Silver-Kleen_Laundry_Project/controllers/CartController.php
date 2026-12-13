<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Thin pass-through methods from the basket pages to CartClass.
 *
 * Independently developed:
 * - Keeping basket rules in the model and using this controller only as the door the pages call.
 * - Same method names the cart, checkout, and sign-in actions already use.
 */
require_once __DIR__ . '/../classes/CartClass.php';

/** Thin controller between basket views/actions and CartClass. */
class CartController {
    private CartClass $model;
    public function __construct() { $this->model = new CartClass(); }
    public function add(int $id, string $owner, int $qty): bool { return $this->model->add($id, $owner, $qty); }
    public function items(string $owner): array { return $this->model->items($owner); }
    public function total(string $owner): float { return $this->model->total($owner); }
    public function count(string $owner): int { return $this->model->count($owner); }
    public function update(int $id, string $owner, int $qty): void { $this->model->update($id, $owner, $qty); }
    public function remove(int $id, string $owner): void { $this->model->remove($id, $owner); }
    public function clear(string $owner): void { $this->model->clear($owner); }
    public function merge(string $from, string $to): void { $this->model->merge($from, $to); }
}
