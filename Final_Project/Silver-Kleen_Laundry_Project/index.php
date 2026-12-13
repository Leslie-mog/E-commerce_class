<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial try/catch around the homepage product query, with a logged fallback when the database is down.
 *
 * Independently developed:
 * - Choice to show four featured services on the home page.
 * - Wiring of the home view between the shared header and footer.
 */
// Home page.
require_once __DIR__ . '/core/core.php';
require_once __DIR__ . '/controllers/ProductController.php';

try {
    $products = array_slice((new ProductController())->all(), 0, 4);
    $catalogError = false;
} catch (Throwable $e) {
    error_log('Silver Kleen home: ' . $e->getMessage());
    $products = [];
    $catalogError = true;
}
$bodyClass = 'page-home';
include __DIR__ . '/views/layout/header.php';
include __DIR__ . '/views/home.php';
include __DIR__ . '/views/layout/footer.php';
