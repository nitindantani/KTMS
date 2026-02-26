<?php
/**
 * TollTrack Pro — Health Check Endpoint
 * GET /health.php
 */

require_once 'config/bootstrap.php';

header('Content-Type: application/json');

$checks = [
    'php_version' => ['status' => 'pass', 'message' => 'PHP ' . phpversion()],
    'pdo_mysql' => ['status' => 'fail', 'message' => 'Not available'],
    'database' => ['status' => 'fail', 'message' => 'Not connected'],
    'file_permissions' => ['status' => 'pass', 'message' => 'OK'],
    'extensions' => []
];

// Check PHP version
if (version_compare(PHP_VERSION, '8.0.0') < 0) {
    $checks['php_version']['status'] = 'fail';
}

// Check required extensions
$requiredExtensions = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'gd', 'zip'];
foreach ($requiredExtensions as $ext) {
    if (extension_loaded($ext)) {
        $checks['extensions'][$ext] = 'pass';
        if ($ext === 'pdo_mysql') {
            $checks['pdo_mysql']['status'] = 'pass';
            $checks['pdo_mysql']['message'] = 'Available';
        }
    } else {
        $checks['extensions'][$ext] = 'fail';
    }
}

// Check database connection
try {
    require_once 'config/Database.php';
    $pdo = Database::getInstance()->getConnection();

    $stmt = $pdo->query('SELECT 1');
    if ($stmt->fetch()) {
        $checks['database']['status'] = 'pass';
        $checks['database']['message'] = 'Connected';
    }
} catch (Exception $e) {
    $checks['database']['status'] = 'fail';
    $checks['database']['message'] = $e->getMessage();
}

// Check file permissions
$criticalDirs = ['receipts', 'logs', 'config'];
foreach ($criticalDirs as $dir) {
    if (!is_writable($dir)) {
        $checks['file_permissions']['status'] = 'fail';
        $checks['file_permissions']['message'] = "{$dir} is not writable";
    }
}

// Determine overall status
$overallStatus = 'pass';
foreach ($checks as $key => $check) {
    if (is_array($check) && isset($check['status']) && $check['status'] === 'fail') {
        $overallStatus = 'fail';
    } elseif (is_array($check) && !isset($check['status'])) {
        foreach ($check as $subCheck) {
            if ($subCheck === 'fail') {
                $overallStatus = 'fail';
            }
        }
    }
}

$response = [
    'status' => $overallStatus,
    'timestamp' => date('Y-m-d H:i:s'),
    'uptime' => function_exists('getrusage') ? 'Available' : 'N/A',
    'checks' => $checks
];

http_response_code($overallStatus === 'pass' ? 200 : 500);
echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
?>