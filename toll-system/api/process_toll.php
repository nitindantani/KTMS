<?php
/**
 * TollTrack Pro — Toll Processing API Endpoint
 * POST /api/process_toll.php
 */

// Start session FIRST
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../services/FasTagService.php';

// Check authentication
if (!isLoggedIn()) {
    jsonResponse(false, null, 'Unauthorized', 401);
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'Method not allowed', 405);
}

try {
    // Parse input
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    // Validate CSRF token
    if (empty($input['csrf_token']) || !verifyCsrfToken($input['csrf_token'])) {
        jsonResponse(false, null, 'Invalid CSRF token', 403);
    }

    // Validate inputs
    $vehicleId = (int)($input['vehicle_id'] ?? 0);
    $boothId = (int)($input['booth_id'] ?? 0);
    $paymentMode = sanitize($input['payment_mode'] ?? '');

    if ($vehicleId <= 0 || $boothId <= 0 || empty($paymentMode)) {
        jsonResponse(false, null, 'Invalid input parameters', 400);
    }

    $pdo = Database::getInstance()->getConnection();
    $fastagService = new FasTagService();

    // Begin transaction
    $pdo->beginTransaction();

    try {
        // Fetch vehicle
        $stmt = $pdo->prepare("SELECT * FROM vehicles WHERE vehicle_id = ? AND is_deleted = 0");
        $stmt->execute([$vehicleId]);
        $vehicle = $stmt->fetch();

        if (!$vehicle) {
            throw new Exception('Vehicle not found');
        }

        // Get toll amount
        $stmt = $pdo->prepare("
            SELECT tb.plaza_id, tr.base_rate FROM toll_booths tb
            JOIN toll_rates tr ON tb.plaza_id = tr.plaza_id
            WHERE tb.booth_id = ? AND tr.vehicle_type = ?
        ");
        $stmt->execute([$boothId, $vehicle['vehicle_type']]);
        $tollInfo = $stmt->fetch();

        if (!$tollInfo) {
            throw new Exception('Toll rate not found');
        }

        $tollAmount = (float)$tollInfo['base_rate'];
        $chargeAmount = $tollAmount;

        // Check if vehicle is exempt
        if ($vehicle['is_exempt'] == 1) {
            $chargeAmount = 0;
        } else {
            // Check for active pass
            $stmt = $pdo->prepare("
                SELECT pass_id FROM passes
                WHERE vehicle_id = ? AND plaza_id = ? AND is_active = 1 AND valid_to >= CURDATE()
            ");
            $stmt->execute([$vehicleId, $tollInfo['plaza_id']]);

            if ($stmt->fetch()) {
                // Vehicle has active pass, no charge
                $chargeAmount = 0;
            }
        }

        // Process payment
        $paymentStatus = 'paid';

        if ($chargeAmount > 0 && $paymentMode === 'fastag') {
            // FASTag debit
            if (!$vehicle['fastag_id']) {
                throw new Exception('Vehicle does not have FASTag');
            }

            $fasTagResult = $fastagService->deductAmount($vehicle['fastag_id'], $chargeAmount, 0);

            if (!$fasTagResult['success']) {
                throw new Exception($fasTagResult['message']);
            }
        }

        // Insert transaction
        $stmt = $pdo->prepare("
            INSERT INTO transactions (
                vehicle_id, booth_id, operator_id, amount, payment_mode, status, notes, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        $stmt->execute([
            $vehicleId,
            $boothId,
            $_SESSION['user_id'],
            $chargeAmount,
            $paymentMode,
            $paymentStatus,
            $vehicle['is_exempt'] ? 'Exempt vehicle' : ($chargeAmount == 0 ? 'Monthly/Yearly Pass' : 'Regular toll')
        ]);

        $txnId = (int)$pdo->lastInsertId();

        // Log audit
        logAudit('PROCESS_TOLL', 'transactions', $txnId, null, [
            'vehicle_id' => $vehicleId,
            'booth_id' => $boothId,
            'amount' => $chargeAmount,
            'payment_mode' => $paymentMode
        ]);

        $pdo->commit();

        jsonResponse(true, [
            'txn_id' => $txnId,
            'vehicle_reg' => $vehicle['reg_number'],
            'amount' => $chargeAmount,
            'payment_mode' => $paymentMode,
            'status' => $paymentStatus,
            'timestamp' => date('Y-m-d H:i:s')
        ], 'Transaction processed successfully');

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }

} catch (Exception $e) {
    error_log("Toll processing error: " . $e->getMessage());
    jsonResponse(false, null, $e->getMessage(), 400);
}
?>