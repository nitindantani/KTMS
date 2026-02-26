<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'config/bootstrap.php';
require_once 'config/auth.php';
require_once 'config/db.php';
requireAuth();

try {
    $stmt = $pdo->prepare("SELECT p.*, v.reg_number, pl.name as plaza_name FROM passes p JOIN vehicles v ON p.vehicle_id = v.vehicle_id JOIN toll_plazas pl ON p.plaza_id = pl.plaza_id WHERE p.is_active = 1 ORDER BY p.valid_to DESC");
    $stmt->execute();
    $passes = $stmt->fetchAll();
} catch (Exception $e) { $passes = []; }
?>

<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passes — TollTrack Pro</title>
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
        .badge.monthly { background: rgba(59, 130, 246, 0.2); color: #3b82f6; }
        .badge.yearly { background: rgba(168, 85, 247, 0.2); color: #a855f7; }
    </style>
</head>
<body>

<div class="layout">
    <aside class="sidebar">
        <a href="dashboard.php" class="nav-item"><i class="fas fa-chart-line"></i> Dashboard</a>
        <a href="passes.php" class="nav-item active"><i class="fas fa-ticket"></i> Passes</a>
        <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </aside>

    <main class="main-content">
        <h1 class="page-title">🎫 Active Passes</h1>

        <div class="card">
            <table class="table">
                <thead><tr><th>Vehicle</th><th>Plaza</th><th>Type</th><th>Valid From</th><th>Valid To</th><th>Amount</th></tr></thead>
                <tbody>
                    <?php foreach ($passes as $pass): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($pass['reg_number']); ?></strong></td>
                        <td><?php echo htmlspecialchars($pass['plaza_name']); ?></td>
                        <td><span class="badge <?php echo $pass['pass_type']; ?>"><?php echo strtoupper($pass['pass_type']); ?></span></td>
                        <td><?php echo date('M d, Y', strtotime($pass['valid_from'])); ?></td>
                        <td><?php echo date('M d, Y', strtotime($pass['valid_to'])); ?></td>
                        <td>₹<?php echo number_format($pass['amount_paid'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

</body>
</html>
