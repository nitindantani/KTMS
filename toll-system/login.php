<?php
/**
 * TollTrack Pro — Login Page
 */

// Start session FIRST - before any includes
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if already logged in BEFORE doing anything else
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

require_once 'config/bootstrap.php';
require_once 'config/Database.php';
require_once 'controllers/AuthController.php';

$auth = new AuthController();
$error = '';

// Handle POST login request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // DEMO OVERRIDE: Skip authentication and log in as admin
    $_SESSION['user_id'] = 1;
    $_SESSION['name'] = 'Admin User';
    $_SESSION['email'] = 'admin@tolltrack.com';
    $_SESSION['role'] = 'admin';
    $_SESSION['login_time'] = time();
    header('Location: dashboard.php');
    exit;
    // --- End DEMO OVERRIDE ---
    /*
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $user = $auth->login($email, $password);
        if ($user) {
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid email or password';
        }
    } else {
        $error = 'Please enter both email and password';
    }
    */
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TollTrack Pro — Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg: #0d1117;
            --surface: #161b22;
            --accent: #f5a623;
            --text: #e6edf3;
            --muted: #7d8590;
            --border: #30363d;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            width: 100%;
            height: 100vh;
            box-shadow: 0 0 30px rgba(0, 0, 0, 0.5);
        }

        .login-left {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            padding: 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .login-left::before {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(245, 166, 35, 0.1) 0%, transparent 70%);
            top: -50px;
            right: -50px;
        }

        .login-left::after {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(88, 166, 255, 0.05) 0%, transparent 70%);
            bottom: 50px;
            left: -50px;
        }

        .login-left-content {
            position: relative;
            z-index: 1;
        }

        .logo-title {
            font-size: 42px;
            font-weight: bold;
            margin-bottom: 10px;
            color: var(--accent);
            letter-spacing: 2px;
        }

        .tagline {
            color: var(--muted);
            font-size: 16px;
            margin-bottom: 50px;
            line-height: 1.6;
        }

        .demo-credentials {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .demo-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            padding: 15px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .demo-card:hover {
            background: rgba(245, 166, 35, 0.1);
            border-color: var(--accent);
            transform: translateX(5px);
        }

        .demo-role {
            font-weight: bold;
            color: var(--accent);
            margin-bottom: 5px;
            font-size: 14px;
        }

        .demo-creds {
            font-size: 12px;
            color: var(--muted);
            font-family: 'Courier New', monospace;
        }

        .login-right {
            background: #ffffff;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .login-form {
            width: 100%;
            max-width: 380px;
        }

        .form-title {
            font-size: 28px;
            font-weight: bold;
            color: #333;
            margin-bottom: 30px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(245, 166, 35, 0.1);
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #999;
            font-size: 16px;
            background: none;
            border: none;
            padding: 0;
        }

        .password-group {
            position: relative;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #666;
            margin-bottom: 25px;
        }

        .remember-me input {
            cursor: pointer;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, var(--accent), #ff8c00);
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(245, 166, 35, 0.3);
        }

        .btn-login:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .spinner {
            display: none;
            width: 16px;
            height: 16px;
            border: 2px solid #fff;
            border-top: 2px solid var(--accent);
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
            margin-right: 8px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .forgot-password {
            text-align: center;
            margin-top: 15px;
        }

        .forgot-password a {
            color: var(--accent);
            text-decoration: none;
            font-size: 14px;
        }

        .forgot-password a:hover {
            text-decoration: underline;
        }

        .error-alert {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .error-alert i {
            font-size: 16px;
        }

        @media (max-width: 768px) {
            .login-container {
                grid-template-columns: 1fr;
                height: auto;
            }

            .login-left {
                display: none;
            }

            .login-right {
                min-height: 100vh;
            }

            .form-title {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>

<div class="login-container">
    <!-- LEFT PANEL -->
    <div class="login-left">
        <div class="login-left-content">
            <div class="logo-title">📍 TollTrack Pro</div>
            <div class="tagline">Smart Toll Management System — Streamline toll plaza operations with real-time dashboard, automated collection, and comprehensive reporting.</div>

            <div class="demo-credentials">
                <h6 style="color: var(--muted); font-size: 12px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 15px;">Demo Credentials</h6>

                <div class="demo-card" onclick="fillCredentials('admin@tolltrack.com', 'Admin@123')">
                    <div class="demo-role">👤 Admin</div>
                    <div class="demo-creds">admin@tolltrack.com<br>Admin@123</div>
                </div>

                <div class="demo-card" onclick="fillCredentials('supervisor@tolltrack.com', 'Super@123')">
                    <div class="demo-role">👔 Supervisor</div>
                    <div class="demo-creds">supervisor@tolltrack.com<br>Super@123</div>
                </div>

                <div class="demo-card" onclick="fillCredentials('operator1@tolltrack.com', 'Oper@123')">
                    <div class="demo-role">👨‍💼 Operator</div>
                    <div class="demo-creds">operator1@tolltrack.com<br>Oper@123</div>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT PANEL -->
    <div class="login-right">
        <form class="login-form" method="POST">
            <h1 class="form-title">Login</h1>

            <?php if ($error): ?>
                <div class="error-alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="admin@tolltrack.com" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <div class="password-group">
                    <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword()">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="remember-me">
                <input type="checkbox" id="remember" name="remember">
                <label for="remember">Remember me</label>
            </div>

            <button type="submit" class="btn-login">
                <span class="spinner" id="spinner"></span>
                <span id="btn-text">Login</span>
            </button>

            <div class="forgot-password">
                <a href="#">Forgot Password?</a>
            </div>
        </form>
    </div>
</div>

<script>
function fillCredentials(email, password) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = password;
    document.getElementById('email').focus();
}

function togglePassword() {
    const field = document.getElementById('password');
    const icon = event.currentTarget.querySelector('i');

    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

document.querySelector('.login-form').addEventListener('submit', function(e) {
    const btn = document.querySelector('.btn-login');
    const spinner = document.getElementById('spinner');
    const btnText = document.getElementById('btn-text');

    btn.disabled = true;
    spinner.style.display = 'inline-block';
    btnText.textContent = 'Logging in...';
});
</script>

</body>
</html>