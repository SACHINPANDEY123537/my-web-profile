<?php
/**
 * Lightweight visitor statistics.
 * Stores one row per page view. IPs are hashed (never stored in plain text).
 */

require_once __DIR__ . '/functions.php';

function record_visit(string $path = '/'): void
{
    if (setting('stats_enabled', '1') !== '1') {
        return;
    }

    // Skip obvious bots so the numbers stay meaningful
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if ($ua === '' || preg_match('/bot|crawl|spider|slurp|bingpreview|headless|monitor/i', $ua)) {
        return;
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO visits (visit_date, path, ip_hash, user_agent) VALUES (CURDATE(), ?, ?, ?)'
        );
        $stmt->execute([
            mb_substr($path, 0, 190),
            hash('sha256', client_ip() . '|' . date('Y-m-d')),
            mb_substr($ua, 0, 255),
        ]);
    } catch (Throwable $e) {
        // Statistics must never break the page
    }
}
