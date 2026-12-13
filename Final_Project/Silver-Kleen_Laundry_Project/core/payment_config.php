<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Pattern for reading Paystack keys from the server environment, with a local constant as fallback.
 *
 * Independently developed:
 * - Decision that the secret key never appears in HTML or JavaScript.
 * - Public and secret lookups separated so the payment page and the verifier each get only what they need.
 */
// Server-only Paystack key values should be environment variables.

function paystack_public_key(): string {
    $key = getenv('PAYSTACK_PUBLIC_KEY');
    if ($key !== false && trim($key) !== '') return trim($key);
    return defined('PAYSTACK_PUBLIC_KEY_LOCAL') ? (string)PAYSTACK_PUBLIC_KEY_LOCAL : '';
}

function paystack_secret_key(): string {
    $key = getenv('PAYSTACK_SECRET_KEY');
    if ($key !== false && trim($key) !== '') return trim($key);
    return defined('PAYSTACK_SECRET_KEY_LOCAL') ? (string)PAYSTACK_SECRET_KEY_LOCAL : '';
}
