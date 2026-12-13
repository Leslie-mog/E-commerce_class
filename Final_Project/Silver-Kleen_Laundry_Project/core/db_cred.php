<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Suggestion to keep host, user, password, and database name in one constants file.
 *
 * Independently developed:
 * - The live Ashesi server database name and account this project actually uses.
 * - Keeping these values out of the views and out of JavaScript.
 */
// Silver Kleen database configuration for the Ashesi Linux server.
define('DB_HOST', getenv('DB_HOST') !== false ? getenv('DB_HOST') : 'localhost');
define('DB_USER', getenv('DB_USER') !== false ? getenv('DB_USER') : '');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_NAME', getenv('DB_NAME') !== false ? getenv('DB_NAME') : '');
