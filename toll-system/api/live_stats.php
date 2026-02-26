<?php
/**
 * TollTrack Pro — Live Stats API Endpoint
 * GET /api/live_stats.php?type=stats|transactions|chart
 */

// Start session FIRST
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/Database.php';

// Disable caching
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
header('Content-Type: application/json');

// Check authentication
if (!isLoggedIn()) {
    jsonResponse(false, null, 'Unauthorized', 401);
}

try {
    $type = sanitize($_GET['type'] ?? 'stats');
    $pdo = Database::getInstance()->getConnection();
    $today = date('Y-m-d');

    switch ($type) {
        case 'stats':
            // Get today's statistics
            $stmt = $pdo->prepare("SELECT SUM(amount) as revenue FROM transactions WHERE DATE(created_at) = ? AND status = 'paid'");
            $stmt->execute([$today]);
            $revenue = $stmt->fetch()['revenue'] ?? 0;

            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM transactions WHERE DATE(created_at) = ?");
            $stmt->execute([$today]);
            $vehicleCount = $stmt->fetch()['count'] ?? 0;

            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM toll_booths WHERE is_active = 1");
            $stmt->execute();
            $activeBooths = $stmt->fetch()['count'] ?? 0;

            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM transactions WHERE DATE(created_at) = ? AND status = 'failed'");
            $stmt->execute([$today]);
            $failedCount = $stmt->fetch()['count'] ?? 0;

            jsonResponse(true, [
                'today_revenue' => (float)$revenue,
                'vehicle_count' => (int)$vehicleCount,
                'active_booths' => (int)$activeBooths,
                'failed_transactions' => (int)$failedCount,
                'timestamp' => time()
            ]);

            break;

        case 'transactions':
            // Get recent transactions
            $stmt = $pdo->prepare("
                SELECT t.txn_id, v.reg_number, v.vehicle_type, t.amount, t.payment_mode, t.status,
                       t.created_at, DATE_FORMAT(t.created_at, '%H:%i') as time,
                       TIMESTAMPDIFF(MINUTE, t.created_at, NOW()) as minutes_ago
                FROM transactions t
                JOIN vehicles v ON t.vehicle_id = v.vehicle_id
                ORDER BY t.created_at DESC
                LIMIT 10
            ");
            $stmt->execute();
            $transactions = $stmt->fetchAll();

            jsonResponse(true, ['transactions' => $transactions]);

            break;

        case 'chart':
            // Get hourly revenue for last 24 hours
            $chartData = [];
            for ($i = 23; $i >= 0; $i--) {
                $hour = date('Y-m-d H:00:00', strtotime("-{$i} hours"));
                $stmt = $pdo->prepare("
                    SELECT SUM(amount) as revenue FROM transactions
                    WHERE DATE_FORMAT(created_at, '%Y-%m-%d %H:00:00') = ? AND status = 'paid'
                ");
                $stmt->execute([$hour]);
                $revenue = $stmt->fetch()['revenue'] ?? 0;
                $chartData[date('H:00', strtotime($hour))] = (int)$revenue;
            }

            jsonResponse(true, ['chart_data' => $chartData]);

            break;

        default:
            jsonResponse(false, null, 'Invalid type parameter', 400);
    }

} catch (Exception $e) {
    error_log("Live stats error: " . $e->getMessage());
    jsonResponse(false, null, 'Internal server error', 500);
}
?>