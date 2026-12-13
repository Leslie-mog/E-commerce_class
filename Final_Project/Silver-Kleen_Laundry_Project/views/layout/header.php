<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial suggestions for the document head, flash message, and a basket count badge.
 *
 * Independently developed:
 * - Silver Kleen navigation, North Legon description, and which links show for a guest, a customer, or staff.
 * - Active page marking and the shared fonts and stylesheets.
 */
// Shared page header: <head>, site navigation and flash messages.
// Views may set $pageTitle and $bodyClass before including this file.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CartController.php';
try { $cartCount = (new CartController())->count(cart_owner()); } catch (Throwable $e) { $cartCount = 0; }
$pageTitle = isset($pageTitle) ? $pageTitle . ' · Silver Kleen' : 'Silver Kleen · Laundry & Dry Cleaning, North Legon';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
$isActive = fn(string $path): string => rtrim(base_url($path), '/') === rtrim($currentPath, '/') ? ' aria-current="page"' : '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="Silver Kleen provides in-house laundry, dry cleaning and pressing in North Legon, Accra. Book online and drop off at your chosen time.">
  <meta name="theme-color" content="#0b2545">
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 64 64%27%3E%3Crect width=%2764%27 height=%2764%27 rx=%2720%27 fill=%27%230b2545%27/%3E%3Ctext x=%2732%27 y=%2742%27 font-family=%27Georgia%27 font-size=%2728%27 fill=%27white%27 text-anchor=%27middle%27%3ESK%3C/text%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(base_url('css/site.css')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('css/orbit-hero.css')) ?>">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
  <div class="header-inner">
    <a class="brand" href="<?= e(base_url('index.php')) ?>" aria-label="Silver Kleen home">
      <span class="brand-mark">SK</span>
      <span class="brand-text"><strong>Silver Kleen</strong><small>Laundry &amp; Dry Cleaning</small></span>
    </a>

    <nav class="main-nav" id="main-nav" aria-label="Main navigation">
      <a href="<?= e(base_url('index.php')) ?>"<?= $isActive('') ?>>Home</a>
      <a href="<?= e(base_url('views/all_products.php')) ?>"<?= $isActive('views/all_products.php') ?>>Services</a>
      <a href="<?= e(base_url('index.php')) ?>#how">How it works</a>
      <a href="<?= e(base_url('index.php')) ?>#faq">FAQ</a>
      <div class="nav-account">
        <?php if (is_admin()): ?>
          <a href="<?= e(base_url('views/admin/orders.php')) ?>">Dashboard</a>
        <?php elseif (is_logged_in()): ?>
          <a href="<?= e(base_url('views/account/my_account.php')) ?>">My orders</a>
        <?php endif; ?>
        <?php if (is_logged_in()): ?>
          <a href="<?= e(base_url('actions/logout_action.php')) ?>">Sign out</a>
        <?php else: ?>
          <a href="<?= e(base_url('views/login.php')) ?>">Sign in</a>
          <a href="<?= e(base_url('views/register.php')) ?>">Create account</a>
        <?php endif; ?>
      </div>
    </nav>

    <div class="header-actions">
      <?php if (!is_admin()): ?>
      <a class="basket-link" href="<?= e(base_url('views/cart.php')) ?>" aria-label="Basket, <?= (int)$cartCount ?> item<?= $cartCount === 1 ? '' : 's' ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l-1.3 11.2a2 2 0 0 1-2 1.8H8.3a2 2 0 0 1-2-1.8L5 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
        <b data-basket-count><?= (int)$cartCount ?></b>
      </a>
      <?php endif; ?>
      <?php if (is_logged_in()): ?>
        <a class="btn btn-ghost btn-sm hide-mobile" href="<?= e(base_url(is_admin() ? 'views/admin/orders.php' : 'views/account/my_account.php')) ?>"><?= is_admin() ? 'Dashboard' : 'My orders' ?></a>
        <a class="btn btn-primary btn-sm hide-mobile" href="<?= e(base_url('actions/logout_action.php')) ?>">Sign out</a>
      <?php else: ?>
        <a class="btn btn-ghost btn-sm hide-mobile" href="<?= e(base_url('views/login.php')) ?>">Sign in</a>
        <a class="btn btn-primary btn-sm hide-mobile" href="<?= e(base_url('views/register.php')) ?>">Create account</a>
      <?php endif; ?>
      <button class="menu-toggle" type="button" aria-controls="main-nav" aria-expanded="false" aria-label="Open menu"><span></span><span></span></button>
    </div>
  </div>
</header>
<?php
// Booking progress bar on the four checkout steps.
$bookingPages = [
    'views/all_products.php' => 1, 'views/cart.php' => 1, 'views/checkout.php' => 2,
    'views/payment.php' => 3, 'views/payment_success.php' => 4,
];
$currentStep = 0;
foreach ($bookingPages as $page => $step) if (rtrim(base_url($page), '/') === $currentPath) $currentStep = $step;
if ($currentStep > 0): ?>
<div class="booking-progress" aria-label="Booking progress">
  <ol>
    <?php foreach (['Services', 'Schedule', 'Payment', 'Confirmed'] as $index => $label): $number = $index + 1; ?>
      <li class="<?= $number < $currentStep ? 'is-done' : ($number === $currentStep ? 'is-current' : '') ?>"<?= $number === $currentStep ? ' aria-current="step"' : '' ?>>
        <span><?= $number < $currentStep ? '✓' : $number ?></span><?= e($label) ?>
      </li>
    <?php endforeach; ?>
  </ol>
</div>
<?php endif; ?>
<main id="main">
<div class="flash-stack" aria-live="polite">
  <?php foreach (['success', 'error'] as $type): if ($message = flash($type)): ?>
    <div class="flash flash-<?= $type ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
      <span><?= e($message) ?></span>
      <button type="button" class="flash-close" aria-label="Dismiss message">×</button>
    </div>
  <?php endif; endforeach; ?>
</div>
