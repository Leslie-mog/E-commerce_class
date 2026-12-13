<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial field checks for name, email, matching passwords, and the shape of the error list.
 *
 * Independently developed:
 * - Creating an account never signs the person in. They go to the login page next.
 * - Ghana phone and city are required, and a basket started as a guest is kept for after sign-in.
 */
// Registration never signs the user in: every account goes through the login page (one door).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/CartController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(false, 'Please use the registration form.', 'views/register.php');
if (!verify_csrf()) respond(false, 'Your session expired. Please try registering again.', 'views/register.php');

remember_input(['name', 'email', 'contact', 'city']);
$name = clean_text((string)($_POST['name'] ?? ''), 100);
$email = strtolower(clean_text((string)($_POST['email'] ?? ''), 100));
$password = (string)($_POST['password'] ?? '');
$confirmPassword = (string)($_POST['confirm_password'] ?? '');
$contact = clean_text((string)($_POST['contact'] ?? ''), 20);
$city = clean_text((string)($_POST['city'] ?? ''), 50);

$errors = [];
if (!valid_person_name($name) || mb_strlen($name) < 3) $errors[] = 'Enter your full name using letters only (spaces, apostrophes and hyphens are fine).';
if (!valid_email($email)) $errors[] = 'Enter a valid email address, for example name@example.com.';
if (!valid_phone($contact)) $errors[] = 'Enter a valid Ghana phone number, for example 024 123 4567 or +233 24 123 4567.';
if (!valid_label($city, 2, 50)) $errors[] = 'Enter your city or area.';
if (!valid_password($password)) $errors[] = 'Password must be 8–72 characters and include an uppercase letter, a lowercase letter and a number.';
elseif ($password !== trim($password)) $errors[] = 'Password cannot start or end with a space.';
if (!hash_equals($password, $confirmPassword)) $errors[] = 'The two passwords do not match.';
if ($errors) respond(false, implode(' ', $errors), 'views/register.php');

try {
    $customers = new CustomerController();
    if ($customers->emailExists($email)) respond(false, 'An account with that email already exists. Sign in instead, or use another email.', 'views/register.php', 409);
    $customers->register(compact('name', 'email', 'password', 'contact', 'city'));
} catch (Throwable $e) {
    error_log('Silver Kleen register: ' . $e->getMessage());
    respond(false, 'We could not create your account right now. Please try again shortly.', 'views/register.php', 503);
}
forget_input();
$_SESSION['old_input'] = ['email' => $email]; // pre-fill the sign-in form
try { $hasBasket = (new CartController())->count(cart_owner()) > 0; } catch (Throwable $e) { $hasBasket = false; }
respond(true, 'Account created. Please sign in to continue' . ($hasBasket ? '. Your basket will be waiting.' : '.'), 'views/login.php');
