<?php
/**
 * TollTrack Pro — Reports Page
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/bootstrap.php';
require_once 'config/auth.php';
require_once 'config/db.php';
require_once 'controllers/ReportController.php';

requireAuth();

$user = getCurrentUser();
$csrf_token = generateCsrfToken();
$reportController = new ReportController();

// Get date range from request
$startDate = sanitize($_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days')));
$endDate = sanitize($_GET['end_date'] ?? date('Y-m-d'));
$reportType = sanitize($_GET['type'] ?? 'daily');

// Get report data
$summary = $reportController->getRevenueSummary($startDate, $endDate);
$boothPerf = $reportController->getBoothPerformance(date('Y-m-d'));
$payments = $reportController->getPaymentModeStats(date('Y-m-d'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports — TollTrack Pro</title>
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
            height: 100vh;
            position: sticky;
            top: 0;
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
        .nav-item:hover, .nav-item.active {
            color: var(--accent);
            background: rgba(245, 166, 35, 0.1);
            border-left-color: var(--accent);
        }
        .main-content {
            padding: 40px;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .page-title {
            font-size: 28px;
            font-weight: bold;
        }
        .filter-section {
            background: var(--surface);
            border: 1px solid var(--border);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }
        .form-control {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            color: var(--text);
            padding: 8px 12px;
            border-radius: 4px;
        }
        .btn-primary {
            background: var(--accent);
            border: none;
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 20px;
        }
        .stat-value {
            font-size: 28px;
            font-weight: bold;
            color: var(--accent);
        }
        .stat-label {
            color: var(--muted);
            font-size: 13px;
            margin-top: 5px;
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        .table th {
            background: rgba(255, 255, 255, 0.05);
            padding: 12px;
            text-align: left;
            border: none;
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
        }
        .table td {
            padding: 12px;
            border-bottom: 1px solid var(--border);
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
        <a href="reports.php" class="nav-item active">
            <i class="fas fa-file-chart-line"></i> Reports
        </a>
        <a href="logout.php" class="nav-item">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Reports & Analytics</h1>
        </div>

        <!-- Filters -->
        <div class="filter-section">
            <input type="date" id="startDate" class="form-control" value="<?php echo htmlspecialchars($startDate); ?>">
            <input type="date" id="endDate" class="form-control" value="<?php echo htmlspecialchars($endDate); ?>">
            <select id="reportType" class="form-control">
                <option value="daily" <?php echo $reportType === 'daily' ? 'selected' : ''; ?>>Daily</option>
                <option value="weekly" <?php echo $reportType === 'weekly' ? 'selected' : ''; ?>>Weekly</option>
                <option value="monthly" <?php echo $reportType === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
            </select>
            <button class="btn-primary" onclick="applyFilters()">Apply Filters</button>
            <button class="btn-primary" onclick="exportToCSV()" style="background: #10b981;">Export CSV</button>
        </div>

        <!-- Summary Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value">₹<?php echo number_format($summary['total_revenue'] ?? 0, 2); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $summary['total_transactions'] ?? 0; ?></div>
                <div class="stat-label">Transactions</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $summary['unique_vehicles'] ?? 0; ?></div>
                <div class="stat-label">Unique Vehicles</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $summary['days_active'] ?? 0; ?></div>
                <div class="stat-label">Days Active</div>
            </div>
        </div>

        <!-- Booth Performance -->
        <div class="card">
            <h3 style="margin-bottom: 20px;">Booth Performance Today</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Booth Name</th>
                        <th>Plaza</th>
                        <th>Transactions</th>
                        <th>Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($boothPerf as $booth): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($booth['booth_name']); ?></td>
                        <td><?php echo htmlspecialchars($booth['plaza_name']); ?></td>
                        <td><?php echo $booth['transactions']; ?></td>
                        <td>₹<?php echo number_format($booth['revenue'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Payment Modes -->
        <div class="card">
            <h3 style="margin-bottom: 20px;">Payment Mode Distribution</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Payment Mode</th>
                        <th>Count</th>
                        <th>Revenue</th>
                        <th>Percentage</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $totalRev = array_sum(array_column($payments, 'revenue'));
                    foreach ($payments as $payment):
                        $pct = $totalRev > 0 ? ($payment['revenue'] / $totalRev * 100) : 0;
                    ?>
                    <tr>
                        <td style="text-transform: capitalize;"><?php echo htmlspecialchars($payment['payment_mode']); ?></td>
                        <td><?php echo $payment['count']; ?></td>
                        <td>₹<?php echo number_format($payment['revenue'], 2); ?></td>
                        <td><?php echo number_format($pct, 1); ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<script>
function applyFilters() {
    const startDate = document.getElementById('startDate').value;
    const endDate = document.getElementById('endDate').value;
    const type = document.getElementById('reportType').value;
    window.location = `reports.php?start_date=${startDate}&end_date=${endDate}&type=${type}`;
}

function exportToCSV() {
    alert('Export feature will be available in next release');
}
</script>

</body>
</html>
