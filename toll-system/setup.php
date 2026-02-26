<?php
/**
 * TollTrack Pro — System Setup & Diagnostics
 * Run this file to check all system requirements and errors
 * Access: http://localhost/toll-system/setup.php
 */

session_start();

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>TollTrack Pro — Setup & Diagnostics</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #0f172a;
            color: #e2e8f0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 40px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        h1 {
            color: #f5a623;
            margin-bottom: 30px;
            border-bottom: 2px solid #f5a623;
            padding-bottom: 15px;
        }
        .section {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .check {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #334155;
        }
        .check:last-child {
            border-bottom: none;
        }
        .check-label {
            font-weight: 600;
        }
        .status {
            padding: 4px 12px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .status.pass {
            background: rgba(16, 185, 129, 0.2);
            color: #10b981;
        }
        .status.fail {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
        }
        .status.warn {
            background: rgba(245, 166, 35, 0.2);
            color: #f5a623;
        }
        .code {
            background: #0f172a;
            padding: 10px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            margin-top: 10px;
            overflow-x: auto;
        }
        .button {
            background: #f5a623;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            margin-top: 20px;
        }
        .button:hover {
            background: #ff8c00;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>🔧 TollTrack Pro — System Setup & Diagnostics</h1>

    <?php
    $allPass = true;

    echo '<div class="section">';
    echo '<h2 style="color: #f5a623; margin-bottom: 15px;">PHP Environment</h2>';

    // PHP Version
    $phpVersion = version_compare(PHP_VERSION, '8.0.0') >= 0 ? 'pass' : 'fail';
    if ($phpVersion === 'fail') $allPass = false;
    echo '<div class="check">';
    echo '<span class="check-label">PHP Version</span>';
    echo '<span class="status ' . $phpVersion . '">' . PHP_VERSION . '</span>';
    echo '</div>';

    // Extensions
    $extensions = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'gd', 'zip'];
    foreach ($extensions as $ext) {
        $status = extension_loaded($ext) ? 'pass' : 'fail';
        if ($status === 'fail') $allPass = false;
        echo '<div class="check">';
        echo '<span class="check-label">Extension: ' . $ext . '</span>';
        echo '<span class="status ' . $status . '">' . ($status === 'pass' ? 'OK' : 'MISSING') . '</span>';
        echo '</div>';
    }

    echo '</div>';

    // File System
    echo '<div class="section">';
    echo '<h2 style="color: #f5a623; margin-bottom: 15px;">File System</h2>';

    $directories = [
        'receipts' => 'receipts/',
        'logs' => 'logs/',
        'config' => 'config/',
        'controllers' => 'controllers/',
        'api' => 'api/',
        'services' => 'services/'
    ];

    foreach ($directories as $label => $path) {
        $exists = is_dir($path);
        $writable = $exists ? is_writable($path) : false;
        $status = $exists ? ($writable ? 'pass' : 'warn') : 'fail';
        if ($status === 'fail') $allPass = false;
        echo '<div class="check">';
        echo '<span class="check-label">📁 ' . $label . ' (' . $path . ')</span>';
        echo '<span class="status ' . $status . '">';
        echo $exists ? ($writable ? 'Writable' : 'Read-only') : 'Missing';
        echo '</span>';
        echo '</div>';
    }

    echo '</div>';

    // Environment
    echo '<div class="section">';
    echo '<h2 style="color: #f5a623; margin-bottom: 15px;">Environment & Configuration</h2>';

    // .env file
    $envExists = file_exists('.env');
    echo '<div class="check">';
    echo '<span class="check-label">.env File</span>';
    echo '<span class="status ' . ($envExists ? 'pass' : 'warn') . '">' . ($envExists ? 'Found' : 'Not Found') . '</span>';
    echo '</div>';

    if ($envExists) {
        $envContent = file_get_contents('.env');
        if (strpos($envContent, 'DB_HOST=') === false) {
            $allPass = false;
            echo '<div class="code">⚠️ Warning: .env file exists but may not be configured</div>';
        }
    } else {
        echo '<div class="code">ℹ️ Run: cp .env.example .env</div>';
    }

    // Database Test
    echo '<div class="check">';
    echo '<span class="check-label">Database Connection</span>';
    try {
        require_once 'config/bootstrap.php';
        require_once 'config/Database.php';

        $db = Database::getInstance();
        $pdo = $db->getConnection();
        $stmt = $pdo->query('SELECT 1');

        if ($stmt->fetch()) {
            echo '<span class="status pass">Connected</span>';
        } else {
            $allPass = false;
            echo '<span class="status fail">Query Failed</span>';
        }
    } catch (Exception $e) {
        $allPass = false;
        echo '<span class="status fail">Connection Error</span>';
        echo '<div class="code">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
    echo '</div>';

    echo '</div>';

    // Session Test
    echo '<div class="section">';
    echo '<h2 style="color: #f5a623; margin-bottom: 15px;">Session</h2>';

    $sessionStatus = session_status();
    echo '<div class="check">';
    echo '<span class="check-label">Session Status</span>';
    echo '<span class="status pass">' . ($sessionStatus === PHP_SESSION_ACTIVE ? 'Active' : 'Inactive') . '</span>';
    echo '</div>';

    $_SESSION['test'] = 'working';
    echo '<div class="check">';
    echo '<span class="check-label">Session Write Test</span>';
    echo '<span class="status ' . (isset($_SESSION['test']) ? 'pass' : 'fail') . '">' . (isset($_SESSION['test']) ? 'OK' : 'Failed') . '</span>';
    echo '</div>';

    echo '</div>';

    // Required Files
    echo '<div class="section">';
    echo '<h2 style="color: #f5a623; margin-bottom: 15px;">Required Files</h2>';

    $requiredFiles = [
        'config/bootstrap.php',
        'config/Database.php',
        'config/auth.php',
        'config/db.php',
        'controllers/AuthController.php',
        'controllers/VehicleController.php',
        'controllers/ReportController.php',
        'services/FasTagService.php',
        'services/NotificationService.php',
        'database/toll_db.sql',
        '.htaccess',
        'login.php',
        'dashboard.php',
        'vehicles.php'
    ];

    foreach ($requiredFiles as $file) {
        $exists = file_exists($file);
        if (!$exists) $allPass = false;
        echo '<div class="check">';
        echo '<span class="check-label">' . $file . '</span>';
        echo '<span class="status ' . ($exists ? 'pass' : 'fail') . '">' . ($exists ? 'OK' : 'Missing') . '</span>';
        echo '</div>';
    }

    echo '</div>';

    // Summary
    echo '<div class="section">';
    if ($allPass) {
        echo '<div style="padding: 20px; background: rgba(16, 185, 129, 0.1); border-left: 4px solid #10b981; border-radius: 4px;">';
        echo '<h2 style="color: #10b981;">✓ System Check Passed!</h2>';
        echo '<p style="margin-top: 10px;">All requirements met. You can proceed with:</p>';
        echo '<ol style="margin: 15px 0 0 20px;">';
        echo '<li>Ensure .env is configured with database credentials</li>';
        echo '<li>Import database: <code style="background: #0f172a; padding: 4px 8px; border-radius: 3px;">mysql -u root -p toll_db < database/toll_db.sql</code></li>';
        echo '<li>Visit: <a href="login.php" style="color: #10b981; text-decoration: underline;">login.php</a></li>';
        echo '</ol>';
        echo '</div>';
    } else {
        echo '<div style="padding: 20px; background: rgba(239, 68, 68, 0.1); border-left: 4px solid #ef4444; border-radius: 4px;">';
        echo '<h2 style="color: #ef4444;">✗ System Check Failed</h2>';
        echo '<p style="margin-top: 10px;">Please fix the errors above and refresh this page.</p>';
        echo '</div>';
    }

    echo '</div>';

    // Actions
    echo '<div style="text-align: center; margin-top: 30px;">';
    echo '<button class="button" onclick="location.reload()">↻ Refresh Check</button>';
    if ($allPass) {
        echo '<button class="button" onclick="window.location=\'login.php\'" style="margin-left: 10px;">→ Go to Login</button>';
    }
    echo '</div>';
    ?>
</div>

</body>
</html>
