<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Thin pass-through from the catalogue and admin catalog to ProductClass.
 *
 * Independently developed:
 * - Search, category, and sort stay in the model so both the services page and the admin page share one query.
 * - Controller limited to the four calls those pages need.
 */
require_once __DIR__ . '/../classes/ProductClass.php';

/** Thin controller between catalogue views and ProductClass. */
class ProductController {
    private ProductClass $model;
    public function __construct() { $this->model = new ProductClass(); }
    public function all(): array { return $this->model->all(); }
    public function find(int $id): ?array { return $this->model->find($id); }
    public function filter(string $term, ?int $categoryId, string $sort): array { return $this->model->filter($term, $categoryId, $sort); }
    public function categories(): array { return $this->model->categories(); }
}
