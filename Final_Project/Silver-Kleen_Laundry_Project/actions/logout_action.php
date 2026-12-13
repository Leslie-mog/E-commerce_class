<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Standard clearing of the session cookie and session_destroy.
 *
 * Independently developed:
 * - Sign-out returns to the Silver Kleen home page.
 * - Placed with the other account actions so login and logout stay a pair.
 */
require_once __DIR__ . '/../core/core.php';
$_SESSION = [];
if (ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']); }
session_destroy();
redirect('index.php');
