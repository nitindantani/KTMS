<?php
/**
 * TollTrack Pro — Quick System Test
 * Visit: http://localhost/toll-system/test.php
 */

echo "<!DOCTYPE html>
<html>
<head>
    <title>TollTrack Pro - System Test</title>
    <style>
        body { font-family: Arial; background: #0f172a; color: #e2e8f0; padding: 40px; }
        .test { padding: 15px; margin: 10px 0; border-radius: 6px; }
        .pass { background: rgba(16, 185, 129, 0.1); border-left: 4px solid #10b981; }
        .fail { background: rgba(239, 68, 68, 0.1); border-left: 4px solid #ef4444; }
        code { background: #1e293b; padding: 2px 6px; border-radius: 3px; }
        h1 { color: #f5a623; }
    </style>
</head>
<body>
<h1>🔧 TollTrack Pro System Test</h1>";

// Test 1: PHP Version
$test1 = version_compare(PHP_VERSION, '8.0.0') >= 0;
echo '<div class="test ' . ($test1 ? 'pass' : 'fail') . '">';
echo $test1 ? '✓' : '✗';
echo ' PHP Version: ' . PHP_VERSION . '</div>';

// Test 2: PDO Extension
$test2 = extension_loaded('pdo_mysql');
echo '<div class="test ' . ($test2 ? 'pass' : 'fail') . '">';
echo $test2 ? '✓' : '✗';
echo ' PDO MySQL Extension</div>';

// Test 3: Bootstrap file
$test3 = file_exists('config/bootstrap.php');
echo '<div class="test ' . ($test3 ? 'pass' : 'fail') . '">';
echo $test3 ? '✓' : '✗';
echo ' config/bootstrap.php exists</div>';

// Test 4: Can include bootstrap
$test4 = false;
try {
    require_once 'config/bootstrap.php';
    $test4 = true;
} catch (Exception $e) {
    $error = htmlspecialchars($e->getMessage());
}
echo '<div class="test ' . ($test4 ? 'pass' : 'fail') . '">';
echo $test4 ? '✓' : '✗';
echo ' Can include bootstrap.php';
if (!$test4) echo " - Error: $error";
echo '</div>';

// Test 5: Session functions available
$test5 = true;
try {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    require_once 'config/auth.php';
    $test5 = function_exists('isLoggedIn') && function_exists('jsonResponse');
} catch (Exception $e) {
    $test5 = false;
}
echo '<div class="test ' . ($test5 ? 'pass' : 'fail') . '">';
echo $test5 ? '✓' : '✗';
echo ' Auth functions available</div>';

// Test 6: Database connection
$test6 = false;
try {
    require_once 'config/Database.php';
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    $stmt = $pdo->query('SELECT 1');
    $test6 = (bool)$stmt->fetch();
} catch (Exception $e) {
    $error = htmlspecialchars($e->getMessage());
}
echo '<div class="test ' . ($test6 ? 'pass' : 'fail') . '">';
echo $test6 ? '✓' : '✗';
echo ' Database Connection';
if (!$test6) echo " - Error: $error";
echo '</div>';

// Test 7: Required directories
$dirs = ['receipts', 'logs', 'config', 'controllers', 'api', 'services'];
$test7 = true;
foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        $test7 = false;
        break;
    }
}
echo '<div class="test ' . ($test7 ? 'pass' : 'fail') . '">';
echo $test7 ? '✓' : '✗';
echo ' All required directories exist</div>';

// Summary
$allPass = $test1 && $test2 && $test3 && $test4 && $test5 && $test6 && $test7;
echo '<hr style="border: none; border-top: 2px solid #f5a623; margin: 30px 0;">';
echo '<div class="test ' . ($allPass ? 'pass' : 'fail') . '">';
echo '<strong>' . ($allPass ? '✓ All Tests Passed!' : '✗ Some Tests Failed') . '</strong>';
if ($allPass) {
    echo '<br><br><a href="setup.php" style="color: #10b981; text-decoration: underline;">→ Run Full Setup Check</a>';
    echo ' | <a href="login.php" style="color: #10b981; text-decoration: underline;">→ Go to Login</a>';
}
echo '</div>';

echo "</body>
</html>";
?>
