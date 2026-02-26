<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'config/bootstrap.php';
require_once 'config/auth.php';
require_once 'config/db.php';
requireAuth();
requireRole('admin');

try {
    $stmt = $pdo->prepare("SELECT user_id, name, email, role, is_active, created_at FROM users ORDER BY created_at DESC");
    $stmt->execute();
    $users = $stmt->fetchAll();
} catch (Exception $e) { $users = []; }
?>

<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users — TollTrack Pro</title>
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
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-title { font-size: 28px; font-weight: bold; }
        .btn { background: var(--accent); border: none; color: white; padding: 10px 20px; border-radius: 6px; cursor: pointer; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 20px; }
        .table { width: 100%; border-collapse: collapse; margin: 0; }
        .table th { padding: 12px; text-align: left; border: none; color: var(--muted); font-size: 12px; font-weight: 600; }
        .table td { padding: 12px; border-bottom: 1px solid var(--border); }
        .badge { padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: 600; }
        .badge.admin { background: rgba(239, 68, 68, 0.2); color: #ef4444; }
        .badge.supervisor { background: rgba(245, 166, 35, 0.2); color: #f5a623; }
        .badge.operator { background: rgba(59, 130, 246, 0.2); color: #3b82f6; }
        .badge.active { background: rgba(16, 185, 129, 0.2); color: #10b981; }
        .badge.inactive { background: rgba(107, 114, 128, 0.2); color: #9ca3af; }
    </style>
</head>
<body>

<div class="layout">
    <aside class="sidebar">
        <a href="dashboard.php" class="nav-item"><i class="fas fa-chart-line"></i> Dashboard</a>
        <a href="users.php" class="nav-item active"><i class="fas fa-users"></i> Users</a>
        <a href="settings.php" class="nav-item"><i class="fas fa-cog"></i> Settings</a>
        <a href="logout.php" class="nav-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">👥 User Management</h1>
            <button class="btn">+ Add User</button>
        </div>

        <div class="card">
            <table class="table">
                <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><span class="badge <?php echo $user['role']; ?>"><?php echo strtoupper($user['role']); ?></span></td>
                        <td><span class="badge <?php echo $user['is_active'] ? 'active' : 'inactive'; ?>"><?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

</body>
</html>
