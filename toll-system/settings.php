<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'config/bootstrap.php';
require_once 'config/auth.php';
require_once 'config/db.php';
requireAuth();
requireRole('admin');
?>

<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings — TollTrack Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg: #0f172a; --surface: #1e293b; --accent: #f5a623; --text: #e2e8f0; --muted: #94a3b8; --border: #334155; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: var(--bg); color: var(--text); font-family: 'Segoe UI', sans-serif; }
        .layout { display: grid; grid-template-columns: 260px 1fr; min-height: 100vh; }
        .sidebar { background: var(--surface); border-right: 1px solid var(--border); padding: 20px 0; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 12px 20px; color: var(--muted); text-decoration: none; border-left: 3px solid transparent; }
        .nav-item.active { color: var(--accent); background: rgba(245, 166, 35, 0.1); border-left-color: var(--accent); }
        .main-content { padding: 40px; }
        .page-title { font-size: 28px; font-weight: bold; margin-bottom: 30px; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 20px; margin-bottom: 20px; }
        .card-title { font-weight: bold; margin-bottom: 20px; font-size: 18px; color: var(--accent); }
        .form-group { margin-bottom: 15px; }
        .form-label { color: var(--muted); font-size: 13px; margin-bottom: 5px; text-transform: uppercase; font-weight: 600; }
        .form-control { background: rgba(255, 255, 255, 0.05); border: 1px solid var(--border); color: var(--text); padding: 10px; border-radius: 6px; width: 100%; }
        .btn { background: var(--accent); border: none; color: white; padding: 10px 20px; border-radius: 6px; cursor: pointer; }
        .setting-row { display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid var(--border); }
        .setting-label { font-weight: 600; }
        .setting-value { color: var(--muted); }
    </style>
</head>
<body>

<div class="layout">
    <aside class="sidebar">
        <a href="dashboard.php" class="nav-item"><i class="fas fa-chart-line"></i> Dashboard</a>
        <a href="users.php" class="nav-item"><i class="fas fa-users"></i> Users</a>
        <a href="settings.php" class="nav-item active"><i class="fas fa-cog"></i> Settings</a>
        <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </aside>

    <main class="main-content">
        <h1 class="page-title">⚙️ System Settings</h1>

        <!-- Application Settings -->
        <div class="card">
            <div class="card-title">Application Settings</div>

            <div class="setting-row">
                <div>
                    <div class="setting-label">App Name</div>
                    <div class="setting-value">TollTrack Pro</div>
                </div>
                <button class="btn" style="font-size: 12px;">Edit</button>
            </div>

            <div class="setting-row">
                <div>
                    <div class="setting-label">App Environment</div>
                    <div class="setting-value">Development</div>
                </div>
                <button class="btn" style="font-size: 12px;">Edit</button>
            </div>

            <div class="setting-row">
                <div>
                    <div class="setting-label">Database Status</div>
                    <div class="setting-value" style="color: #10b981;">✓ Connected</div>
                </div>
            </div>
        </div>

        <!-- Email Settings -->
        <div class="card">
            <div class="card-title">Email Configuration</div>

            <div class="form-group">
                <label class="form-label">SMTP Host</label>
                <input type="text" class="form-control" value="<?php echo $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com'; ?>" disabled>
            </div>

            <div class="form-group">
                <label class="form-label">SMTP Port</label>
                <input type="number" class="form-control" value="<?php echo $_ENV['SMTP_PORT'] ?? 587; ?>" disabled>
            </div>

            <button class="btn">Save Email Settings</button>
        </div>

        <!-- Security Settings -->
        <div class="card">
            <div class="card-title">Security & SSL</div>

            <div class="setting-row">
                <div>
                    <div class="setting-label">HTTPS Enabled</div>
                    <div class="setting-value" style="color: #f5a623;">⚠ Not Configured</div>
                </div>
                <button class="btn" style="font-size: 12px;">Configure</button>
            </div>

            <div class="setting-row">
                <div>
                    <div class="setting-label">Session Timeout</div>
                    <div class="setting-value">1 Hour</div>
                </div>
                <button class="btn" style="font-size: 12px;">Edit</button>
            </div>
        </div>

        <!-- System Info -->
        <div class="card">
            <div class="card-title">System Information</div>

            <div class="setting-row">
                <div>
                    <div class="setting-label">PHP Version</div>
                    <div class="setting-value"><?php echo PHP_VERSION; ?></div>
                </div>
            </div>

            <div class="setting-row">
                <div>
                    <div class="setting-label">Server Time</div>
                    <div class="setting-value"><?php echo date('Y-m-d H:i:s'); ?></div>
                </div>
            </div>

            <div class="setting-row">
                <div>
                    <div class="setting-label">Timezone</div>
                    <div class="setting-value">Asia/Kolkata</div>
                </div>
            </div>
        </div>
    </main>
</div>

</body>
</html>
