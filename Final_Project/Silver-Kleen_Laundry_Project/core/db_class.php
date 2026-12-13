<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Draft of a shared mysqli connection that throws on failure instead of failing quietly.
 *
 * Independently developed:
 * - Decision that every model reuses one connection for the request.
 * - Connection pointed at the Ashesi database settings in db_cred.php.
 */
require_once __DIR__ . '/db_cred.php';

/** Base class for models: opens one mysqli connection per model in strict (exception) mode. */
class Database {
    protected $db;

    public function __construct() {
        $this->db = db();
    }
}

/**
 * Shared connection for the request. Throws mysqli_sql_exception on failure,
 * so callers can show a friendly message instead of silently using bad data.
 */
function db(): mysqli {
    static $connection = null;
    if ($connection === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $connection->set_charset('utf8mb4');
    }
    return $connection;
}
