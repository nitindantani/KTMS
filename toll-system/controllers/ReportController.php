<?php
/**
 * TollTrack Pro — Report Controller
 * Handles report generation and analytics
 */

require_once __DIR__ . '/../config/Database.php';

class ReportController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Get daily revenue by hour
     */
    public function getDailyRevenue(string $date): array {
        try {
            $stmt = $this->pdo->prepare("
                SELECT HOUR(created_at) as hour, SUM(amount) as revenue, COUNT(*) as count
                FROM transactions
                WHERE DATE(created_at) = ? AND status = 'paid'
                GROUP BY HOUR(created_at)
                ORDER BY hour ASC
            ");
            $stmt->execute([$date]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get daily revenue error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get weekly revenue
     */
    public function getWeeklyRevenue(string $startDate): array {
        try {
            $stmt = $this->pdo->prepare("
                SELECT DATE(created_at) as date, SUM(amount) as revenue, COUNT(*) as count
                FROM transactions
                WHERE created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 7 DAY) AND status = 'paid'
                GROUP BY DATE(created_at)
                ORDER BY date ASC
            ");
            $stmt->execute([$startDate, $startDate]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get weekly revenue error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get vehicle type statistics
     */
    public function getVehicleTypeStats(string $date): array {
        try {
            $stmt = $this->pdo->prepare("
                SELECT v.vehicle_type, COUNT(*) as count, SUM(t.amount) as revenue
                FROM transactions t
                JOIN vehicles v ON t.vehicle_id = v.vehicle_id
                WHERE DATE(t.created_at) = ? AND t.status = 'paid'
                GROUP BY v.vehicle_type
                ORDER BY count DESC
            ");
            $stmt->execute([$date]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get vehicle type stats error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get transaction report with filters
     */
    public function getTransactionReport(array $filters = [], int $page = 1, int $limit = 50): array {
        try {
            $where = "WHERE t.status = 'paid'";
            $params = [];

            if (!empty($filters['date_from'])) {
                $where .= " AND DATE(t.created_at) >= ?";
                $params[] = $filters['date_from'];
            }

            if (!empty($filters['date_to'])) {
                $where .= " AND DATE(t.created_at) <= ?";
                $params[] = $filters['date_to'];
            }

            if (!empty($filters['plaza_id'])) {
                $where .= " AND tb.plaza_id = ?";
                $params[] = $filters['plaza_id'];
            }

            if (!empty($filters['payment_mode'])) {
                $where .= " AND t.payment_mode = ?";
                $params[] = $filters['payment_mode'];
            }

            // Get total count
            $countStmt = $this->pdo->prepare("
                SELECT COUNT(*) as total FROM transactions t
                JOIN toll_booths tb ON t.booth_id = tb.booth_id
                {$where}
            ");
            $countStmt->execute($params);
            $total = $countStmt->fetch()['total'];

            // Get paginated results
            $offset = ($page - 1) * $limit;
            $sql = "
                SELECT t.*, v.reg_number, v.vehicle_type, tb.booth_name, p.name as plaza_name, u.name as operator_name
                FROM transactions t
                JOIN vehicles v ON t.vehicle_id = v.vehicle_id
                JOIN toll_booths tb ON t.booth_id = tb.booth_id
                JOIN toll_plazas p ON tb.plaza_id = p.plaza_id
                LEFT JOIN users u ON t.operator_id = u.user_id
                {$where}
                ORDER BY t.created_at DESC
                LIMIT ? OFFSET ?
            ";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array_merge($params, [$limit, $offset]));
            $transactions = $stmt->fetchAll();

            return [
                'data' => $transactions,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit)
            ];
        } catch (PDOException $e) {
            error_log("Get transaction report error: " . $e->getMessage());
            return ['data' => [], 'total' => 0, 'page' => 1, 'limit' => $limit, 'pages' => 0];
        }
    }

    /**
     * Get revenue summary
     */
    public function getRevenueSummary(string $startDate, string $endDate): ?array {
        try {
            $stmt = $this->pdo->prepare("
                SELECT
                    SUM(amount) as total_revenue,
                    COUNT(*) as total_transactions,
                    COUNT(DISTINCT vehicle_id) as unique_vehicles,
                    COUNT(DISTINCT DATE(created_at)) as days_active
                FROM transactions
                WHERE DATE(created_at) >= ? AND DATE(created_at) <= ? AND status = 'paid'
            ");
            $stmt->execute([$startDate, $endDate]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get revenue summary error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get booth performance
     */
    public function getBoothPerformance(string $date): array {
        try {
            $stmt = $this->pdo->prepare("
                SELECT tb.booth_id, tb.booth_name, p.name as plaza_name,
                       COUNT(*) as transactions, SUM(t.amount) as revenue
                FROM transactions t
                JOIN toll_booths tb ON t.booth_id = tb.booth_id
                JOIN toll_plazas p ON tb.plaza_id = p.plaza_id
                WHERE DATE(t.created_at) = ? AND t.status = 'paid'
                GROUP BY tb.booth_id, tb.booth_name, p.name
                ORDER BY revenue DESC
            ");
            $stmt->execute([$date]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get booth performance error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get payment mode distribution
     */
    public function getPaymentModeStats(string $date): array {
        try {
            $stmt = $this->pdo->prepare("
                SELECT payment_mode, COUNT(*) as count, SUM(amount) as revenue
                FROM transactions
                WHERE DATE(created_at) = ? AND status = 'paid'
                GROUP BY payment_mode
            ");
            $stmt->execute([$date]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get payment mode stats error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Export report to CSV
     */
    public function exportToCSV(array $data, string $filename = 'report.csv'): void {
        header('Content-Type: text/csv');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");

        $output = fopen('php://output', 'w');

        if (count($data) > 0) {
            // Headers
            fputcsv($output, array_keys($data[0]));

            // Data
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
        }

        fclose($output);
        exit;
    }
}
?>