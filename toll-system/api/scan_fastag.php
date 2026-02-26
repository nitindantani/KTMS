<?php
/**
 * TollTrack Pro — FASTag Scan API
 * POST /api/scan_fastag.php
 */

// Start session FIRST
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../services/FasTagService.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(false, null, 'Unauthorized', 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'Method not allowed', 405);
}

try {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $boothId = (int)($input['booth_id'] ?? 0);
    $fastagNumber = sanitize($input['fastag_number'] ?? '');
    $regNumber = sanitize($input['reg_number'] ?? '');

    if ($boothId <= 0 || (empty($fastagNumber) && empty($regNumber))) {
        jsonResponse(false, null, 'Invalid parameters', 400);
    }

    $pdo = Database::getInstance()->getConnection();
    $fastagService = new FasTagService();

    // Fetch vehicle
    $vehicle = null;
    if (!empty($fastagNumber)) {
        $stmt = $pdo->prepare("SELECT * FROM vehicles WHERE fastag_id = ? AND is_deleted = 0");
        $stmt->execute([$fastagNumber]);
        $vehicle = $stmt->fetch();
    } elseif (!empty($regNumber)) {
        $stmt = $pdo->prepare("SELECT * FROM vehicles WHERE reg_number = ? AND is_deleted = 0");
        $stmt->execute([strtoupper($regNumber)]);
        $vehicle = $stmt->fetch();
    }

    if (!$vehicle) {
        jsonResponse(false, null, 'Vehicle not found', 404);
    }

    // Get booth and tollinfo
    $stmt = $pdo->prepare("
        SELECT tb.plaza_id, tr.base_rate FROM toll_booths tb
        JOIN toll_rates tr ON tb.plaza_id = tr.plaza_id
        WHERE tb.booth_id = ? AND tr.vehicle_type = ?
    ");
    $stmt->execute([$boothId, $vehicle['vehicle_type']]);
    $tollInfo = $stmt->fetch();

    if (!$tollInfo) {
        jsonResponse(false, null, 'Toll rate not found', 404);
    }

    $tollAmount = (float)$tollInfo['base_rate'];
    $chargeAmount = $tollAmount;

    // Check if exempt
    if ($vehicle['is_exempt'] == 1) {
        $chargeAmount = 0;
    } else {
        // Check for active pass
        $stmt = $pdo->prepare("
            SELECT pass_id FROM passes
            WHERE vehicle_id = ? AND plaza_id = ? AND is_active = 1 AND valid_to >= CURDATE()
        ");
        $stmt->execute([$vehicle['vehicle_id'], $tollInfo['plaza_id']]);

        if ($stmt->fetch()) {
            $chargeAmount = 0;
        }
    }

    // Get FASTag balance if applicable
    $fastagBalance = null;
    if ($vehicle['fastag_id']) {
        $fastagBalance = $fastagService->getBalance($vehicle['fastag_id']);
    }

    jsonResponse(true, [
        'vehicle' => [
            'vehicle_id' => $vehicle['vehicle_id'],
            'reg_number' => $vehicle['reg_number'],
            'owner_name' => $vehicle['owner_name'],
            'vehicle_type' => $vehicle['vehicle_type'],
            'is_exempt' => (bool)$vehicle['is_exempt']
        ],
        'toll' => [
            'amount' => $chargeAmount,
            'base_rate' => $tollAmount,
            'status' => $chargeAmount > 0 ? 'chargeable' : 'exempt_or_pass'
        ],
        'fastag' => [
            'enabled' => (bool)$vehicle['fastag_id'],
            'balance' => $fastagBalance,
            'sufficient' => $fastagBalance >= $chargeAmount
        ]
    ]);

} catch (Exception $e) {
    error_log("FASTag scan error: " . $e->getMessage());
    jsonResponse(false, null, 'Internal server error', 500);
}
?>