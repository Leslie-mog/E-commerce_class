<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Draft of parsing PHP ini sizes such as 8M into bytes.
 *
 * Independently developed:
 * - Using the smaller of upload_max_filesize and post_max_size when telling an admin why a hero file was rejected.
 * - Plain-language size text shown on the site images page.
 */
// Helpers for reporting PHP's own upload limits to the admin.
function ini_bytes(string $key): int {
    $value = trim((string)ini_get($key));
    if ($value === '') return 0;
    $number = (int)$value;
    return match (strtolower(substr($value, -1))) {
        'g' => $number * 1073741824, 'm' => $number * 1048576, 'k' => $number * 1024, default => $number,
    };
}
function server_upload_limit(): int {
    $limits = array_filter([ini_bytes('upload_max_filesize'), ini_bytes('post_max_size')]);
    return $limits ? min($limits) : 0;
}
function human_bytes(int $bytes): string {
    return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : round($bytes / 1024) . ' KB';
}
