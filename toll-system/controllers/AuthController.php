<?php
/**
 * TollTrack Pro — Authentication Controller
 */

require_once __DIR__ . '/../config/Database.php';

class AuthController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
    }

    /**
     * Authenticate user with email and password
     */
    public function login(string $email, string $password): ?array {
        try {
            $stmt = $this->pdo->prepare("SELECT user_id, name, email, password, role FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['login_time'] = time();

                // Log audit
                $this->pdo->prepare(
                    "INSERT INTO audit_logs (user_id, action, ip_address) VALUES (?, ?, ?)"
                )->execute([$user['user_id'], 'LOGIN', $_SERVER['REMOTE_ADDR'] ?? '']);

                return $user;
            }

            return null;
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Logout user
     */
    public function logout(): void {
        if (isset($_SESSION['user_id'])) {
            // Log audit
            $this->pdo->prepare(
                "INSERT INTO audit_logs (user_id, action, ip_address) VALUES (?, ?, ?)"
            )->execute([$_SESSION['user_id'], 'LOGOUT', $_SERVER['REMOTE_ADDR'] ?? '']);
        }

        session_destroy();
    }

    /**
     * Get user by ID
     */
    public function getUserById(int $userId): ?array {
        try {
            $stmt = $this->pdo->prepare("SELECT user_id, name, email, role, is_active FROM users WHERE user_id = ?");
            $stmt->execute([$userId]);
            return $stmt->fetch() ?: null;
        } catch (PDOException $e) {
            error_log("Get user error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Create new user (admin only)
     */
    public function createUser(string $name, string $email, string $password, string $role = 'operator'): ?array {
        try {
            // Check if email already exists
            $stmt = $this->pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                throw new Exception("Email already exists");
            }

            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

            $stmt = $this->pdo->prepare(
                "INSERT INTO users (name, email, password, role, is_active) VALUES (?, ?, ?, ?, 1)"
            );
            $stmt->execute([$name, $email, $hashedPassword, $role]);

            $userId = (int)$this->pdo->lastInsertId();

            // Log audit
            $this->pdo->prepare(
                "INSERT INTO audit_logs (user_id, action, table_name, record_id, new_values) VALUES (?, ?, ?, ?, ?)"
            )->execute([
                $_SESSION['user_id'] ?? null,
                'CREATE_USER',
                'users',
                $userId,
                json_encode(['name' => $name, 'email' => $email, 'role' => $role])
            ]);

            return $this->getUserById($userId);
        } catch (Exception $e) {
            error_log("Create user error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Update user password
     */
    public function updatePassword(int $userId, string $currentPassword, string $newPassword): bool {
        try {
            $stmt = $this->pdo->prepare("SELECT password FROM users WHERE user_id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($currentPassword, $user['password'])) {
                return false;
            }

            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

            $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $result = $stmt->execute([$hashedPassword, $userId]);

            // Log audit
            $this->pdo->prepare(
                "INSERT INTO audit_logs (user_id, action, table_name, record_id) VALUES (?, ?, ?, ?)"
            )->execute([$userId, 'UPDATE_PASSWORD', 'users', $userId]);

            return $result;
        } catch (PDOException $e) {
            error_log("Update password error: " . $e->getMessage());
            return false;
        }
    }
}
?>