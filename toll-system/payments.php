<?php
/**
 * TollTrack Pro — Payments Page
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/bootstrap.php';
require_once 'config/auth.php';
require_once 'config/db.php';

requireAuth();

$user = getCurrentUser();

// Get today's transactions
try {
    $stmt = $pdo->prepare("
        SELECT t.*, v.reg_number, tb.booth_name, p.name as plaza_name
        FROM transactions t
        JOIN vehicles v ON t.vehicle_id = v.vehicle_id
        JOIN toll_booths tb ON t.booth_id = tb.booth_id
        JOIN toll_plazas p ON tb.plaza_id = p.plaza_id
        ORDER BY t.created_at DESC
        LIMIT 100
    ");
    $stmt->execute();
    $transactions = $stmt->fetchAll();
} catch (Exception $e) {
    $transactions = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments — TollTrack Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg: #0f172a;
            --surface: #1e293b;
            --accent: #f5a623;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --border: #334155;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .layout {
            display: grid;
            grid-template-columns: 260px 1fr;
            min-height: 100vh;
        }
        .sidebar {
            background: var(--surface);
            border-right: 1px solid var(--border);
            padding: 20px 0;
            overflow-y: auto;
        }
        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            color: var(--muted);
            text-decoration: none;
            border-left: 3px solid transparent;
            transition: all 0.3s;
        }
        .nav-item.active {
            color: var(--accent);
            background: rgba(245, 166, 35, 0.1);
            border-left-color: var(--accent);
        }
        .main-content {
            padding: 40px;
        }
        .page-title {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 30px;
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 20px;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }
        .table th {
            padding: 12px;
            text-align: left;
            border: none;
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
            border-bottom: 2px solid var(--border);
        }
        .table td {
            padding: 12px;
            border-bottom: 1px solid var(--border);
        }
        .badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge.paid {
            background: rgba(16, 185, 129, 0.2);
            color: #10b981;
        }
        .badge.failed {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
        }
        @media (max-width: 1200px) {
            .layout { grid-template-columns: 1fr; }
            .sidebar { display: none; }
        }
    </style>
</head>
<body>

<div class="layout">
    <aside class="sidebar">
        <a href="dashboard.php" class="nav-item">
            <i class="fas fa-chart-line"></i> Dashboard
        </a>
        <a href="vehicles.php" class="nav-item">
            <i class="fas fa-car"></i> Vehicles
        </a>
        <a href="payments.php" class="nav-item active">
            <i class="fas fa-money-bill"></i> Payments
        </a>
        <a href="reports.php" class="nav-item">
            <i class="fas fa-file-chart-line"></i> Reports
        </a>
        <a href="logout.php" class="nav-item">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </aside>

    <main class="main-content">
        <h1 class="page-title">📋 Recent Payments</h1>

        <div class="card">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Vehicle</th>
                        <th>Booth</th>
                        <th>Plaza</th>
                        <th>Amount</th>
                        <th>Mode</th>
                        <th>Status</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($transactions) > 0): ?>
                        <?php foreach ($transactions as $txn): ?>
                        <tr>
                            <td><?php echo $txn['txn_id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($txn['reg_number']); ?></strong></td>
                            <td><?php echo htmlspecialchars($txn['booth_name']); ?></td>
                            <td><?php echo htmlspecialchars($txn['plaza_name']); ?></td>
                            <td>₹<?php echo number_format($txn['amount'], 2); ?></td>
                            <td style="text-transform: capitalize;"><?php echo $txn['payment_mode']; ?></td>
                            <td><span class="badge <?php echo strtolower($txn['status']); ?>"><?php echo strtoupper($txn['status']); ?></span></td>
                            <td><?php echo date('M d, g:i A', strtotime($txn['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: var(--muted); padding: 30px;">No transactions found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

</body>
</html>
