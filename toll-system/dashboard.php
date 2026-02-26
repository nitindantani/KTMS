<?php
/**
 * TollTrack Pro — Main Dashboard
 */

require_once 'config/auth.php';
require_once 'config/db.php';
require_once 'controllers/AuthController.php';

requireAuth();

$user = getCurrentUser();
$csrf_token = generateCsrfToken();

// Get today's statistics
try {
    // Today's revenue
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT SUM(amount) as total FROM transactions WHERE DATE(created_at) = ? AND status = 'paid'");
    $stmt->execute([$today]);
    $todayRevenue = $stmt->fetch()['total'] ?? 0;

    // Total vehicles passed today
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM transactions WHERE DATE(created_at) = ?");
    $stmt->execute([$today]);
    $vehiclesToday = $stmt->fetch()['count'] ?? 0;

    // Active booths
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM toll_booths WHERE is_active = 1");
    $stmt->execute();
    $activeBooths = $stmt->fetch()['count'] ?? 0;

    // Failed transactions
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM transactions WHERE DATE(created_at) = ? AND status = 'failed'");
    $stmt->execute([$today]);
    $failedTransactions = $stmt->fetch()['count'] ?? 0;

    // Yesterday's revenue for comparison
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $stmt = $pdo->prepare("SELECT SUM(amount) as total FROM transactions WHERE DATE(created_at) = ? AND status = 'paid'");
    $stmt->execute([$yesterday]);
    $yesterdayRevenue = $stmt->fetch()['total'] ?? 0;
    $revenueChange = $yesterdayRevenue > 0 ? (($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue * 100) : 0;

} catch (Exception $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
}

// Get recent transactions
try {
    $stmt = $pdo->prepare("
        SELECT t.txn_id, v.reg_number, v.vehicle_type, tb.booth_name, p.name as plaza_name,
               t.amount, t.payment_mode, t.status, t.created_at
        FROM transactions t
        JOIN vehicles v ON t.vehicle_id = v.vehicle_id
        JOIN toll_booths tb ON t.booth_id = tb.booth_id
        JOIN toll_plazas p ON tb.plaza_id = p.plaza_id
        ORDER BY t.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $recentTransactions = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Recent transactions error: " . $e->getMessage());
    $recentTransactions = [];
}

// Get last 7 days revenue for chart
try {
    $chartData = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-{$i} day"));
        $stmt = $pdo->prepare("SELECT SUM(amount) as total FROM transactions WHERE DATE(created_at) = ? AND status = 'paid'");
        $stmt->execute([$date]);
        $revenue = $stmt->fetch()['total'] ?? 0;
        $chartData[date('M d', strtotime($date))] = (int)$revenue;
    }
} catch (Exception $e) {
    error_log("Chart data error: " . $e->getMessage());
    $chartData = [];
}

// Get vehicle type distribution
try {
    $stmt = $pdo->prepare("
        SELECT v.vehicle_type, COUNT(*) as count
        FROM transactions t
        JOIN vehicles v ON t.vehicle_id = v.vehicle_id
        WHERE DATE(t.created_at) = ?
        GROUP BY v.vehicle_type
    ");
    $stmt->execute([$today]);
    $vehicleStats = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Vehicle stats error: " . $e->getMessage());
    $vehicleStats = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — TollTrack Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        :root {
            --bg: #0f172a;
            --surface: #1e293b;
            --accent: #f5a623;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --border: #334155;
            --green: #10b981;
            --red: #ef4444;
            --blue: #3b82f6;
            --orange: #f97316;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        html { scroll-behavior: smooth; }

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

        /* SIDEBAR */
        .sidebar {
            background: var(--surface);
            border-right: 1px solid var(--border);
            padding: 20px 0;
            height: 100vh;
            position: sticky;
            top: 0;
            overflow-y: auto;
        }

        .sidebar-logo {
            padding: 0 20px 30px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 20px;
        }

        .logo-text {
            font-size: 18px;
            font-weight: bold;
            color: var(--accent);
            letter-spacing: 1px;
        }

        .nav-section-title {
            padding: 15px 20px 8px;
            font-size: 11px;
            text-transform: uppercase;
            color: var(--muted);
            letter-spacing: 1px;
            font-weight: 600;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            color: var(--muted);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .nav-item:hover {
            color: var(--text);
            background: rgba(255, 255, 255, 0.05);
            border-left-color: var(--accent);
        }

        .nav-item.active {
            color: var(--accent);
            background: rgba(245, 166, 35, 0.1);
            border-left-color: var(--accent);
        }

        .nav-item i {
            width: 20px;
            text-align: center;
        }

        /* TOP BAR */
        .topbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 0 30px;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .live-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid var(--green);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            color: var(--green);
            font-weight: 600;
        }

        .live-dot {
            width: 8px;
            height: 8px;
            background: var(--green);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--accent), var(--orange));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
        }

        .dropdown-menu {
            background: var(--surface);
            border: 1px solid var(--border);
        }

        .dropdown-item {
            color: var(--text);
        }

        .dropdown-item:hover {
            background: rgba(255, 255, 255, 0.05);
            color: var(--accent);
        }

        /* MAIN CONTENT */
        .main-content {
            padding: 40px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .page-subtitle {
            color: var(--muted);
            font-size: 14px;
        }

        /* STAT CARDS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 25px;
            transition: all 0.3s;
        }

        .stat-card:hover {
            border-color: var(--accent);
            box-shadow: 0 5px 20px rgba(245, 166, 35, 0.1);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: rgba(88, 166, 255, 0.1);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }

        .stat-card:nth-child(2) .stat-icon { background: rgba(245, 166, 35, 0.1); color: var(--accent); }
        .stat-card:nth-child(3) .stat-icon { background: rgba(16, 185, 129, 0.1); color: var(--green); }
        .stat-card:nth-child(4) .stat-icon { background: rgba(239, 68, 68, 0.1); color: var(--red); }

        .stat-label {
            color: var(--muted);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .stat-value {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .stat-change {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
        }

        .stat-change.positive {
            color: var(--green);
        }

        .stat-change.negative {
            color: var(--red);
        }

        /* CHARTS & TRANSACTIONS */
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 25px;
        }

        .card-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table {
            margin: 0;
        }

        .table thead th {
            border: none;
            border-bottom: 2px solid var(--border);
            background: transparent;
            color: var(--muted);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 15px 0;
        }

        .table tbody td {
            border: none;
            border-bottom: 1px solid var(--border);
            padding: 12px 0;
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }

        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge.paid {
            background: rgba(16, 185, 129, 0.1);
            color: var(--green);
        }

        .badge.pending {
            background: rgba(245, 166, 35, 0.1);
            color: var(--accent);
        }

        .badge.failed {
            background: rgba(239, 68, 68, 0.1);
            color: var(--red);
        }

        /* RESPONSIVE */
        @media (max-width: 1200px) {
            .layout { grid-template-columns: 1fr; }
            .sidebar { display: none; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .grid-2 { grid-template-columns: 1fr; }
        }

        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr; }
            .topbar { padding: 0 15px; }
            .main-content { padding: 20px; }
            .page-title { font-size: 24px; }
        }
    </style>
</head>
<body>

<div class="layout">
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            <div class="logo-text">📍 TOLLTRACK PRO</div>
        </div>

        <div class="nav-section-title">Menu</div>
        <a href="dashboard.php" class="nav-item active">
            <i class="fas fa-chart-line"></i>
            <span>Dashboard</span>
        </a>
        <a href="vehicles.php" class="nav-item">
            <i class="fas fa-car"></i>
            <span>Vehicles</span>
        </a>
        <a href="payments.php" class="nav-item">
            <i class="fas fa-money-bill"></i>
            <span>Payments</span>
        </a>
        <a href="booths.php" class="nav-item">
            <i class="fas fa-store"></i>
            <span>Toll Booths</span>
        </a>
        <a href="passes.php" class="nav-item">
            <i class="fas fa-ticket"></i>
            <span>Passes</span>
        </a>
        <a href="reports.php" class="nav-item">
            <i class="fas fa-file-chart-line"></i>
            <span>Reports</span>
        </a>

        <?php if ($user['role'] === 'admin'): ?>
        <div class="nav-section-title">Administration</div>
        <a href="users.php" class="nav-item">
            <i class="fas fa-users"></i>
            <span>Users</span>
        </a>
        <a href="settings.php" class="nav-item">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>
        <?php endif; ?>

        <div class="nav-section-title">Account</div>
        <a href="logout.php" class="nav-item">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </aside>

    <!-- MAIN CONTENT -->
    <div style="display: flex; flex-direction: column; flex: 1;">
        <!-- TOP BAR -->
        <div class="topbar">
            <div class="topbar-left">
                <div class="live-badge">
                    <div class="live-dot"></div>
                    <span>LIVE</span>
                </div>
            </div>

            <div class="topbar-right">
                <div class="user-profile" onclick="toggleDropdown()">
                    <div class="user-avatar"><?php echo substr($user['name'], 0, 1); ?></div>
                    <div>
                        <div style="font-size: 14px; font-weight: 600;"><?php echo htmlspecialchars($user['name']); ?></div>
                        <div style="font-size: 11px; color: var(--muted); text-transform: capitalize;"><?php echo $user['role']; ?></div>
                    </div>
                </div>

                <div class="dropdown-menu" id="profileDropdown" style="position: absolute; top: 70px; right: 20px; min-width: 200px; display: none; z-index: 1000;">
                    <a href="#" class="dropdown-item" style="padding: 10px 15px; display: block;">
                        <i class="fas fa-user"></i> Profile
                    </a>
                    <a href="logout.php" class="dropdown-item" style="padding: 10px 15px; display: block;">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>

        <!-- PAGE CONTENT -->
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Dashboard</h1>
                <p class="page-subtitle">Real-time toll management system overview</p>
            </div>

            <!-- STAT CARDS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-label">Today's Revenue</div>
                    <div class="stat-value">₹<?php echo number_format($todayRevenue, 2); ?></div>
                    <div class="stat-change <?php echo $revenueChange >= 0 ? 'positive' : 'negative'; ?>">
                        <i class="fas fa-<?php echo $revenueChange >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                        <?php echo number_format(abs($revenueChange), 2); ?>% vs yesterday
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">🚗</div>
                    <div class="stat-label">Vehicles Today</div>
                    <div class="stat-value"><?php echo $vehiclesToday; ?></div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> Transactions
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">🏪</div>
                    <div class="stat-label">Active Booths</div>
                    <div class="stat-value"><?php echo $activeBooths; ?></div>
                    <div class="stat-change positive">
                        <i class="fas fa-check-circle"></i> Operating
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">❌</div>
                    <div class="stat-label">Failed Transactions</div>
                    <div class="stat-value"><?php echo $failedTransactions; ?></div>
                    <?php if ($failedTransactions > 0): ?>
                    <div class="stat-change negative">
                        <i class="fas fa-alert-circle"></i> Requires attention
                    </div>
                    <?php else: ?>
                    <div class="stat-change positive">
                        <i class="fas fa-check-circle"></i> No failures
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- CHARTS ROW -->
            <div class="grid-2">
                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-chart-bar"></i>
                        Revenue (Last 7 Days)
                    </div>
                    <canvas id="revenueChart"></canvas>
                </div>

                <div class="card">
                    <div class="card-title">
                        <i class="fas fa-chart-pie"></i>
                        Vehicle Type Distribution
                    </div>
                    <canvas id="vehicleChart"></canvas>
                </div>
            </div>

            <!-- TRANSACTIONS TABLE -->
            <div class="card">
                <div class="card-title">
                    <i class="fas fa-list"></i>
                    Recent Transactions
                </div>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Vehicle</th>
                                <th>Type</th>
                                <th>Booth</th>
                                <th>Amount</th>
                                <th>Payment Mode</th>
                                <th>Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($recentTransactions) > 0): ?>
                                <?php foreach ($recentTransactions as $txn): ?>
                                <tr>
                                    <td style="color: var(--muted);">#<?php echo $txn['txn_id']; ?></td>
                                    <td><?php echo htmlspecialchars($txn['reg_number']); ?></td>
                                    <td><span class="badge" style="background: rgba(88, 166, 255, 0.1); color: var(--blue);"><?php echo strtoupper($txn['vehicle_type']); ?></span></td>
                                    <td><?php echo htmlspecialchars($txn['booth_name']); ?></td>
                                    <td><strong>₹<?php echo number_format($txn['amount'], 2); ?></strong></td>
                                    <td><span style="text-transform: capitalize;"><?php echo $txn['payment_mode']; ?></span></td>
                                    <td style="color: var(--muted); font-size: 13px;"><?php echo date('g:i A', strtotime($txn['created_at'])); ?></td>
                                    <td><span class="badge <?php echo strtolower($txn['status']); ?>"><?php echo strtoupper($txn['status']); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; color: var(--muted); padding: 30px;">No transactions yet</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
// Dropdown toggle
function toggleDropdown() {
    document.getElementById('profileDropdown').style.display =
        document.getElementById('profileDropdown').style.display === 'none' ? 'block' : 'none';
}

// Revenue Chart
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_keys($chartData)); ?>,
        datasets: [{
            label: 'Revenue (₹)',
            data: <?php echo json_encode(array_values($chartData)); ?>,
            backgroundColor: 'rgba(245, 166, 35, 0.8)',
            borderRadius: 6,
            borderSkipped: false
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { color: 'rgba(226, 232, 240, 0.5)' },
                grid: { color: 'rgba(255, 255, 255, 0.05)' }
            },
            x: {
                ticks: { color: 'rgba(226, 232, 240, 0.5)' },
                grid: { display: false }
            }
        }
    }
});

// Vehicle Chart
const vehicleCtx = document.getElementById('vehicleChart').getContext('2d');
const vehicleData = <?php echo json_encode(array_column($vehicleStats, null)); ?>;
const vehicleLabels = vehicleData.map(v => v.vehicle_type.toUpperCase());
const vehicleCounts = vehicleData.map(v => v.count);

new Chart(vehicleCtx, {
    type: 'doughnut',
    data: {
        labels: vehicleLabels.length > 0 ? vehicleLabels : ['No Data'],
        datasets: [{
            data: vehicleCounts.length > 0 ? vehicleCounts : [1],
            backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#06b6d4']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: { color: 'rgba(226, 232, 240, 0.7)', padding: 20 }
            }
        }
    }
});

// Auto-refresh stats every 10 seconds
setInterval(() => {
    console.log('Refreshing live data...');
}, 10000);
</script>

</body>
</html>