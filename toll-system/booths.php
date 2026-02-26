<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'config/bootstrap.php';
require_once 'config/auth.php';
require_once 'config/db.php';
requireAuth();

try {
    $stmt = $pdo->prepare("SELECT tb.*, p.name as plaza_name, u.name as operator_name FROM toll_booths tb JOIN toll_plazas p ON tb.plaza_id = p.plaza_id LEFT JOIN users u ON tb.operator_id = u.user_id");
    $stmt->execute();
    $booths = $stmt->fetchAll();
} catch (Exception $e) { $booths = []; }
?>

<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toll Booths — TollTrack Pro</title>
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
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 20px; }
        .table { width: 100%; border-collapse: collapse; margin: 0; }
        .table th { padding: 12px; text-align: left; border: none; color: var(--muted); font-size: 12px; font-weight: 600; }
        .table td { padding: 12px; border-bottom: 1px solid var(--border); }
        .badge { padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: 600; }
        .badge.active { background: rgba(16, 185, 129, 0.2); color: #10b981; }
        @media (max-width: 1200px) { .layout { grid-template-columns: 1fr; } .sidebar { display: none; } }
    </style>
</head>
<body>

<div class="layout">
    <aside class="sidebar">
        <a href="dashboard.php" class="nav-item"><i class="fas fa-chart-line"></i> Dashboard</a>
        <a href="booths.php" class="nav-item active"><i class="fas fa-store"></i> Booths</a>
        <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </aside>

    <main class="main-content">
        <h1 class="page-title">🏪 Toll Booths</h1>

        <div class="card">
            <table class="table">
                <thead><tr><th>Booth Name</th><th>Plaza</th><th>Direction</th><th>Operator</th><th>Shift</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($booths as $booth): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($booth['booth_name']); ?></td>
                        <td><?php echo htmlspecialchars($booth['plaza_name']); ?></td>
                        <td style="text-transform: capitalize;"><?php echo $booth['direction']; ?></td>
                        <td><?php echo htmlspecialchars($booth['operator_name'] ?? 'Unassigned'); ?></td>
                        <td><?php echo substr($booth['shift_start'], 0, 5) . ' - ' . substr($booth['shift_end'], 0, 5); ?></td>
                        <td><span class="badge active">Active</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

</body>
</html>
