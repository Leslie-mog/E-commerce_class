<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial suggestions for attempt throttling, session id regeneration, and a generic wrong-email-or-password message.
 *
 * Independently developed:
 * - One sign-in door for customers and staff, with staff sent to orders and customers sent to my orders.
 * - Guest basket is merged after sign-in, and the welcome message says when those services are still there.
 */
// Single sign-in door for customers and admins.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/CartController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(false, 'Please use the sign-in form.', 'views/login.php');
if (!verify_csrf()) respond(false, 'Your session expired. Please sign in again.', 'views/login.php');

remember_input(['email']);
$email = strtolower(clean_text((string)($_POST['email'] ?? ''), 100));
$password = (string)($_POST['password'] ?? '');
if (!valid_email($email)) respond(false, 'Enter a valid email address, for example name@example.com.', 'views/login.php');
if ($password === '' || strlen($password) > 72) respond(false, 'Enter your password.', 'views/login.php');

// Slow down password guessing: after 5 failures, wait 60 seconds.
$attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'since' => time()];
if ($attempts['count'] >= 5 && time() - $attempts['since'] < 60) {
    respond(false, 'Too many attempts. Please wait a minute and try again.', 'views/login.php', 429);
}

try {
    $user = (new CustomerController())->login(compact('email', 'password'));
} catch (Throwable $e) {
    error_log('Silver Kleen login: ' . $e->getMessage());
    respond(false, 'We could not reach the database. Please try again shortly.', 'views/login.php', 503);
}
if (!$user) {
    $_SESSION['login_attempts'] = ['count' => $attempts['count'] + 1, 'since' => $attempts['count'] ? $attempts['since'] : time()];
    respond(false, 'Email or password is incorrect.', 'views/login.php', 401);
}

// Keep the guest basket, then start a fresh session id to prevent session fixation.
$guestOwner = cart_owner();
session_regenerate_id(true);
unset($_SESSION['login_attempts'], $_SESSION['guest_cart'], $_SESSION['error']);
forget_input();
$_SESSION['customer_id'] = (int)$user['customer_id'];
$_SESSION['customer_name'] = $user['customer_name'];
$_SESSION['customer_email'] = $email;
$_SESSION['user_role'] = (int)$user['user_role'];

$merged = false;
try {
    $cart = new CartController();
    if ($cart->count($guestOwner) > 0) { $cart->merge($guestOwner, cart_owner()); $merged = true; }
} catch (Throwable $e) { error_log('Silver Kleen basket merge: ' . $e->getMessage()); }

$firstName = explode(' ', $user['customer_name'])[0];
flash('success', 'Welcome back, ' . $firstName . '.' . ($merged ? ' The services you picked are still in your basket.' : ''));
$target = safe_return_path($_SESSION['redirect_after_login'] ?? null);
unset($_SESSION['redirect_after_login']);
if ($merged && !$target) $target = base_url('views/cart.php');
if ($target) { header('Location: ' . $target); exit; }
redirect(is_admin() ? 'views/admin/orders.php' : 'views/account/my_account.php');
