<?php
/**
 * TollTrack Pro — Live Transaction Feed API
 * GET /api/feed.php?since=UNIX_TIMESTAMP
 */

// Start session FIRST
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/Database.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

if (!isLoggedIn()) {
    jsonResponse(false, null, 'Unauthorized', 401);
}

try {
    $since = (int)($_GET['since'] ?? time());
    $pdo = Database::getInstance()->getConnection();

    // Get new transactions since timestamp
    $sinceDate = date('Y-m-d H:i:s', $since);

    $stmt = $pdo->prepare("
        SELECT t.txn_id, v.reg_number, v.vehicle_type, tb.booth_name,
               t.amount, t.status, t.created_at,
               UNIX_TIMESTAMP(t.created_at) as timestamp,
               FLOOR((UNIX_TIMESTAMP(NOW()) - UNIX_TIMESTAMP(t.created_at)) / 60) as minutes_ago
        FROM transactions t
        JOIN vehicles v ON t.vehicle_id = v.vehicle_id
        JOIN toll_booths tb ON t.booth_id = tb.booth_id
        WHERE t.created_at > ?
        ORDER BY t.created_at DESC
        LIMIT 50
    ");
    $stmt->execute([$sinceDate]);
    $transactions = $stmt->fetchAll();

    // Get latest transaction timestamp
    $latestTimestamp = time();
    if (count($transactions) > 0) {
        $latestTimestamp = max(array_column($transactions, 'timestamp'));
    }

    jsonResponse(true, [
        'transactions' => $transactions,
        'count' => count($transactions),
        'latest_timestamp' => $latestTimestamp
    ]);

} catch (Exception $e) {
    error_log("Feed API error: " . $e->getMessage());
    jsonResponse(false, null, 'Internal server error', 500);
}
?>