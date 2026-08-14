<?php
// ============================================================
//  config/auth.php — Authentication & Session Management
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

/**
 * Initializes the admins table and default admin credentials if missing.
 */
function initAuthSystem(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) return;

    try {
        // Create admins table if not exists
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admins (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                full_name VARCHAR(100) NOT NULL DEFAULT 'System Administrator',
                email VARCHAR(100) NOT NULL DEFAULT 'admin@phonevault.local',
                role VARCHAR(50) NOT NULL DEFAULT 'Superadmin',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // Check if any admin exists
        $stmt = $pdo->query("SELECT COUNT(*) AS total FROM admins");
        $count = (int) $stmt->fetchColumn();

        if ($count === 0) {
            // Seed default admin: username=admin, password=admin123
            $defaultUser = 'admin';
            $defaultPass = password_hash('admin123', PASSWORD_BCRYPT);
            $defaultName = 'System Administrator';
            $defaultEmail = 'admin@phonevault.local';
            $defaultRole = 'Superadmin';

            $insert = $pdo->prepare("
                INSERT INTO admins (username, password, full_name, email, role) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $insert->execute([$defaultUser, $defaultPass, $defaultName, $defaultEmail, $defaultRole]);
        }
        $initialized = true;
    } catch (PDOException $e) {
        error_log('Auth init error: ' . $e->getMessage());
    }
}

// Automatically ensure auth tables exist
initAuthSystem($pdo);

/**
 * Check if the current user is authenticated as an admin.
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true && !empty($_SESSION['admin_user']);
}

/**
 * Get current logged in admin data.
 */
function getLoggedInAdmin(): ?array
{
    return $_SESSION['admin_user'] ?? null;
}

/**
 * Enforce authentication for protected pages.
 * Redirects to the login page if not logged in.
 */
function requireLogin(string $loginUrl = 'login.php'): void
{
    if (!isLoggedIn()) {
        header('Location: ' . $loginUrl);
        exit;
    }
}

/**
 * Attempt to authenticate an admin.
 */
function attemptLogin(string $username, string $password): array
{
    global $pdo;

    $username = trim($username);
    $password = trim($password);

    if (empty($username) || empty($password)) {
        return [
            'success' => false,
            'message' => 'Please provide both username and password.'
        ];
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);

            // Store admin details in session (exclude hashed password)
            unset($admin['password']);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_user'] = $admin;
            $_SESSION['last_login_time'] = time();

            return [
                'success' => true,
                'message' => 'Login successful!'
            ];
        }

        return [
            'success' => false,
            'message' => 'Invalid username or password.'
        ];
    } catch (PDOException $e) {
        error_log('Login error: ' . $e->getMessage());
        return [
            'success' => false,
            'message' => 'An authentication error occurred. Please try again.'
        ];
    }
}

/**
 * Log out the current admin session.
 */
function logoutAdmin(string $redirectUrl = 'login.php'): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Unset all session values
    $_SESSION = [];

    // Destroy session cookie if set
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // Destroy session
    session_destroy();

    header("Location: $redirectUrl");
    exit;
}

/**
 * Fetch items currently at or below their minimum stock threshold.
 */
function getLowStockItems(PDO $pdo, int $limit = 10): array
{
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM items 
            WHERE stock_qty <= min_stock 
            ORDER BY stock_qty ASC, name ASC 
            LIMIT ?
        ");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Error getting low stock items: ' . $e->getMessage());
        return [];
    }
}

/**
 * Get total count of low stock items.
 */
function getLowStockCount(PDO $pdo): int
{
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM items WHERE stock_qty <= min_stock");
        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

/**
 * Record a stock movement in the audit logs.
 */
function logStockMovement(
    PDO $pdo, 
    int $itemId, 
    string $adminUsername, 
    string $actionType, 
    int $qtyChange, 
    int $resultingQty, 
    ?string $notes = null
): bool {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO stock_logs (item_id, admin_username, action_type, qty_change, resulting_qty, notes)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$itemId, $adminUsername, $actionType, $qtyChange, $resultingQty, $notes]);
    } catch (PDOException $e) {
        error_log('Stock log error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Retrieve all registered administrator accounts.
 */
function getAllAdmins(PDO $pdo): array
{
    try {
        $stmt = $pdo->query("SELECT id, username, full_name, email, role, created_at FROM admins ORDER BY created_at ASC");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Error fetching admins: ' . $e->getMessage());
        return [];
    }
}

/**
 * Create a new admin account.
 */
function createAdmin(PDO $pdo, string $username, string $password, string $fullName, string $email, string $role): array
{
    $username = trim($username);
    $fullName = trim($fullName);
    $email    = trim($email);
    $role     = trim($role);

    if (empty($username) || empty($password) || empty($fullName)) {
        return ['success' => false, 'message' => 'Username, full name, and password are required.'];
    }

    try {
        $check = $pdo->prepare("SELECT id FROM admins WHERE username = ? LIMIT 1");
        $check->execute([$username]);
        if ($check->fetch()) {
            return ['success' => false, 'message' => "Username '@{$username}' is already in use."];
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("
            INSERT INTO admins (username, password, full_name, email, role)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$username, $hash, $fullName, $email, $role]);

        return ['success' => true, 'message' => "Administrator '@{$username}' successfully created."];
    } catch (PDOException $e) {
        error_log('Error creating admin: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to create administrator account.'];
    }
}

/**
 * Update an admin's password.
 */
function updateAdminPassword(PDO $pdo, int $adminId, string $newPassword): bool
{
    if (empty($newPassword) || strlen($newPassword) < 4) {
        return false;
    }
    try {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
        return $stmt->execute([$hash, $adminId]);
    } catch (PDOException $e) {
        error_log('Error updating admin password: ' . $e->getMessage());
        return false;
    }
}

/**
 * Update admin profile details.
 */
function updateAdminProfile(PDO $pdo, int $adminId, string $fullName, string $email): bool
{
    try {
        $stmt = $pdo->prepare("UPDATE admins SET full_name = ?, email = ? WHERE id = ?");
        $success = $stmt->execute([trim($fullName), trim($email), $adminId]);
        if ($success && isset($_SESSION['admin_user']) && $_SESSION['admin_user']['id'] == $adminId) {
            $_SESSION['admin_user']['full_name'] = trim($fullName);
            $_SESSION['admin_user']['email']     = trim($email);
        }
        return $success;
    } catch (PDOException $e) {
        error_log('Error updating admin profile: ' . $e->getMessage());
        return false;
    }
}

