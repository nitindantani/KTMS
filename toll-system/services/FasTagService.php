<?php
/**
 * TollTrack Pro — FASTag Service
 * Handles FASTag balance and debit operations
 */

require_once __DIR__ . '/../config/Database.php';

class FasTagService {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Validate FASTag number
     */
    public function validateTag(string $tagNumber): bool {
        try {
            $stmt = $this->pdo->prepare("
                SELECT fastag_id FROM fastag_accounts
                WHERE tag_number = ? AND is_active = 1
            ");
            $stmt->execute([$tagNumber]);
            return (bool)$stmt->fetch();
        } catch (PDOException $e) {
            error_log("Validate tag error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get FASTag balance
     */
    public function getBalance(string $tagNumber): ?float {
        try {
            $stmt = $this->pdo->prepare("
                SELECT balance FROM fastag_accounts
                WHERE tag_number = ? AND is_active = 1
            ");
            $stmt->execute([$tagNumber]);
            $result = $stmt->fetch();
            return $result ? (float)$result['balance'] : null;
        } catch (PDOException $e) {
            error_log("Get balance error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Deduct amount from FASTag
     */
    public function deductAmount(string $tagNumber, float $amount, int $txnId): array {
        try {
            $this->pdo->beginTransaction();

            // Get current balance
            $stmt = $this->pdo->prepare("
                SELECT fastag_id, balance FROM fastag_accounts
                WHERE tag_number = ? AND is_active = 1
                FOR UPDATE
            ");
            $stmt->execute([$tagNumber]);
            $fastag = $stmt->fetch();

            if (!$fastag) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'FASTag not found'];
            }

            $balanceBefore = (float)$fastag['balance'];

            if ($balanceBefore < $amount) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'Insufficient balance', 'balance' => $balanceBefore];
            }

            $balanceAfter = $balanceBefore - $amount;

            // Update balance
            $stmt = $this->pdo->prepare("
                UPDATE fastag_accounts
                SET balance = ?
                WHERE fastag_id = ?
            ");
            $stmt->execute([$balanceAfter, $fastag['fastag_id']]);

            // Log transaction
            $stmt = $this->pdo->prepare("
                INSERT INTO fastag_transactions (tag_number, txn_id, amount, balance_before, balance_after)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$tagNumber, $txnId, $amount, $balanceBefore, $balanceAfter]);

            // Trigger low balance alert if needed
            if ($balanceAfter < 100) {
                $this->sendLowBalanceAlert($tagNumber, $balanceAfter);
            }

            $this->pdo->commit();

            return [
                'success' => true,
                'message' => 'Amount deducted successfully',
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'amount' => $amount
            ];
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Deduct amount error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }

    /**
     * Recharge FASTag balance
     */
    public function rechargeBalance(string $tagNumber, float $amount, int $rechargeldBy): array {
        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare("
                SELECT fastag_id, balance FROM fastag_accounts
                WHERE tag_number = ? AND is_active = 1
                FOR UPDATE
            ");
            $stmt->execute([$tagNumber]);
            $fastag = $stmt->fetch();

            if (!$fastag) {
                $this->pdo->rollBack();
                return ['success' => false, 'message' => 'FASTag not found'];
            }

            $balanceBefore = (float)$fastag['balance'];
            $balanceAfter = $balanceBefore + $amount;

            // Update balance
            $stmt = $this->pdo->prepare("
                UPDATE fastag_accounts
                SET balance = ?, last_recharged_at = NOW()
                WHERE fastag_id = ?
            ");
            $stmt->execute([$balanceAfter, $fastag['fastag_id']]);

            $this->pdo->commit();

            return [
                'success' => true,
                'message' => 'Balance recharged successfully',
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'amount' => $amount
            ];
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Recharge error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }

    /**
     * Get transaction history
     */
    public function getTransactionHistory(string $tagNumber, int $limit = 50): array {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM fastag_transactions
                WHERE tag_number = ?
                ORDER BY created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$tagNumber, $limit]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get transaction history error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get FASTag details
     */
    public function getDetails(string $tagNumber): ?array {
        try {
            $stmt = $this->pdo->prepare("
                SELECT fa.*, v.reg_number, v.owner_name, v.owner_email
                FROM fastag_accounts fa
                LEFT JOIN vehicles v ON fa.vehicle_id = v.vehicle_id
                WHERE fa.tag_number = ?
            ");
            $stmt->execute([$tagNumber]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            error_log("Get details error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Send low balance alert (placeholder - integrate with NotificationService)
     */
    private function sendLowBalanceAlert(string $tagNumber, float $balance): void {
        try {
            $details = $this->getDetails($tagNumber);
            if ($details && $details['owner_email']) {
                // TODO: Send email notification
                error_log("Low balance alert for {$tagNumber}: ₹{$balance}");
            }
        } catch (Exception $e) {
            error_log("Low balance alert error: " . $e->getMessage());
        }
    }
}
?>