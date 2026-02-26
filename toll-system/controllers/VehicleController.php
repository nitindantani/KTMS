<?php
/**
 * TollTrack Pro — Vehicle Controller
 * Handles all vehicle-related operations (CRUD)
 */

require_once __DIR__ . '/../config/Database.php';

class VehicleController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Get paginated vehicles list
     */
    public function getAll(array $filters = [], int $page = 1, int $limit = 10): array {
        try {
            $where = "WHERE is_deleted = 0";
            $params = [];

            if (!empty($filters['vehicle_type'])) {
                $where .= " AND vehicle_type = ?";
                $params[] = $filters['vehicle_type'];
            }

            if (!empty($filters['is_exempt'])) {
                $where .= " AND is_exempt = ?";
                $params[] = (int)$filters['is_exempt'];
            }

            if (!empty($filters['search'])) {
                $where .= " AND (reg_number LIKE ? OR owner_name LIKE ? OR owner_email LIKE ?)";
                $search = "%{$filters['search']}%";
                $params = array_merge($params, [$search, $search, $search]);
            }

            $countStmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM vehicles {$where}");
            $countStmt->execute($params);
            $total = $countStmt->fetch()['total'];

            $offset = ($page - 1) * $limit;
            $sql = "SELECT * FROM vehicles {$where} ORDER BY created_at DESC LIMIT ? OFFSET ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array_merge($params, [$limit, $offset]));
            $vehicles = $stmt->fetchAll();

            return [
                'data' => $vehicles,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit)
            ];
        } catch (PDOException $e) {
            error_log("Get all vehicles error: " . $e->getMessage());
            return ['data' => [], 'total' => 0, 'page' => 1, 'limit' => $limit, 'pages' => 0];
        }
    }

    /**
     * Get single vehicle by ID
     */
    public function getById(int $vehicleId): ?array {
        try {
            $stmt = $this->pdo->prepare("
                SELECT v.*,
                       (SELECT COUNT(*) FROM transactions WHERE vehicle_id = v.vehicle_id) as total_transactions,
                       (SELECT SUM(amount) FROM transactions WHERE vehicle_id = v.vehicle_id AND status = 'paid') as total_paid
                FROM vehicles v
                WHERE v.vehicle_id = ? AND v.is_deleted = 0
            ");
            $stmt->execute([$vehicleId]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            error_log("Get vehicle error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Create new vehicle
     */
    public function create(array $data): ?int {
        try {
            // Validate registration number format
            if (!preg_match('/^[A-Z]{2}[0-9]{2}[A-Z]{1,2}[0-9]{4}$/', strtoupper($data['reg_number']))) {
                throw new Exception("Invalid registration number format");
            }

            // Check if already exists
            $stmt = $this->pdo->prepare("SELECT vehicle_id FROM vehicles WHERE reg_number = ?");
            $stmt->execute([strtoupper($data['reg_number'])]);
            if ($stmt->fetch()) {
                throw new Exception("Registration number already exists");
            }

            // Validate email if provided
            if (!empty($data['owner_email']) && !filter_var($data['owner_email'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Invalid email format");
            }

            $stmt = $this->pdo->prepare("
                INSERT INTO vehicles (
                    reg_number, owner_name, owner_phone, owner_email, vehicle_type, fastag_id, is_exempt, exempt_reason
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                strtoupper($data['reg_number']),
                $data['owner_name'],
                $data['owner_phone'],
                $data['owner_email'] ?? null,
                $data['vehicle_type'],
                $data['fastag_id'] ?? null,
                (int)($data['is_exempt'] ?? 0),
                $data['exempt_reason'] ?? null
            ]);

            $vehicleId = (int)$this->pdo->lastInsertId();

            // Log audit
            $this->logAudit('CREATE_VEHICLE', 'vehicles', $vehicleId, null, $data);

            return $vehicleId;
        } catch (Exception $e) {
            error_log("Create vehicle error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Update vehicle
     */
    public function update(int $vehicleId, array $data): bool {
        try {
            $vehicle = $this->getById($vehicleId);
            if (!$vehicle) {
                return false;
            }

            // Validate email if provided
            if (!empty($data['owner_email']) && !filter_var($data['owner_email'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Invalid email format");
            }

            $stmt = $this->pdo->prepare("
                UPDATE vehicles SET
                    owner_name = ?,
                    owner_phone = ?,
                    owner_email = ?,
                    fastag_id = ?,
                    is_exempt = ?,
                    exempt_reason = ?,
                    updated_at = NOW()
                WHERE vehicle_id = ?
            ");

            $result = $stmt->execute([
                $data['owner_name'] ?? $vehicle['owner_name'],
                $data['owner_phone'] ?? $vehicle['owner_phone'],
                $data['owner_email'] ?? $vehicle['owner_email'],
                $data['fastag_id'] ?? $vehicle['fastag_id'],
                (int)($data['is_exempt'] ?? $vehicle['is_exempt']),
                $data['exempt_reason'] ?? $vehicle['exempt_reason'],
                $vehicleId
            ]);

            if ($result) {
                // Log audit
                $this->logAudit('UPDATE_VEHICLE', 'vehicles', $vehicleId, $vehicle, $data);
            }

            return $result;
        } catch (Exception $e) {
            error_log("Update vehicle error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Soft delete vehicle
     */
    public function delete(int $vehicleId): bool {
        try {
            $stmt = $this->pdo->prepare("UPDATE vehicles SET is_deleted = 1 WHERE vehicle_id = ?");
            $result = $stmt->execute([$vehicleId]);

            if ($result) {
                $this->logAudit('DELETE_VEHICLE', 'vehicles', $vehicleId);
            }

            return $result;
        } catch (PDOException $e) {
            error_log("Delete vehicle error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if vehicle has active pass
     */
    public function hasActivePass(int $vehicleId): bool {
        try {
            $stmt = $this->pdo->prepare("
                SELECT pass_id FROM passes
                WHERE vehicle_id = ? AND is_active = 1 AND valid_to >= CURDATE()
                LIMIT 1
            ");
            $stmt->execute([$vehicleId]);
            return (bool)$stmt->fetch();
        } catch (PDOException $e) {
            error_log("Check active pass error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get vehicle transaction history
     */
    public function getTransactionHistory(int $vehicleId, int $limit = 20): array {
        try {
            $stmt = $this->pdo->prepare("
                SELECT t.*, tb.booth_name, p.name as plaza_name, u.name as operator_name
                FROM transactions t
                JOIN toll_booths tb ON t.booth_id = tb.booth_id
                JOIN toll_plazas p ON tb.plaza_id = p.plaza_id
                LEFT JOIN users u ON t.operator_id = u.user_id
                WHERE t.vehicle_id = ?
                ORDER BY t.created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$vehicleId, $limit]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get transaction history error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Log audit action
     */
    private function logAudit(string $action, ?string $table = null, ?int $recordId = null, ?array $oldValues = null, ?array $newValues = null): void {
        try {
            $userId = $_SESSION['user_id'] ?? null;
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';

            $stmt = $this->pdo->prepare("
                INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $userId,
                $action,
                $table,
                $recordId,
                $oldValues ? json_encode($oldValues) : null,
                $newValues ? json_encode($newValues) : null,
                $ipAddress
            ]);
        } catch (Exception $e) {
            error_log("Audit log error: " . $e->getMessage());
        }
    }
}
?>