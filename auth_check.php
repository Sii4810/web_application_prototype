<?php
/* Member 2 - SessionContract and AuthController (matches the SRS class diagram).
   Include after db_connect.php.
   Session values: account_id, name, email, role ('member' | 'admin'), redirect_after_auth.
   Guests have no account_id.
   Protect a page:  require_once 'auth_check.php'; start_secure_session(); requireLogin();
   Admin-only page: ... requireRole('admin');  
*/

const SESSION_TIMEOUT = 1800; // 30 minutes of inactivity

function start_secure_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true,
        'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])
    ]);
    session_start();
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['timed_out'] = true;
    }
    $_SESSION['last_activity'] = time();
}

/* Output escaping against XSS: echo h($value); */
if (!function_exists('h')) {
    function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

function current_role(): string { return $_SESSION['role'] ?? 'guest'; }
function is_logged_in(): bool   { return isset($_SESSION['account_id']); }
function is_guest(): bool       { return !is_logged_in(); }

/* ---- SessionContract ---- */
function requireLogin(): void {
    if (!is_logged_in()) {
        $_SESSION['redirect_after_auth'] = $_SERVER['REQUEST_URI'] ?? '';
        header('Location: login.php');
        exit;
    }
}
function requireRole(string $requiredRole): void {
    requireLogin();
    if (current_role() !== $requiredRole) {
        http_response_code(403);
        exit('Access denied. You do not have permission to view this page.');
    }
}
function destroySessionSecurely(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* Moves a guest's session cart into the database cart after login.
   ASSUMPTION for Member 3: $_SESSION['cart'] = [ebook_id => quantity].
   (A value like ['quantity' => 2] is also accepted.) Change here if your format differs. */
function syncGuestCartToDb(mysqli $conn, int $account_id): void {
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) return;
    try {
        $stmt = $conn->prepare("SELECT cart_id FROM cart WHERE account_id = ?");
        $stmt->bind_param('i', $account_id);
        $stmt->execute();
        $cart = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($cart) {
            $cart_id = (int)$cart['cart_id'];
        } else {
            $stmt = $conn->prepare("INSERT INTO cart (account_id) VALUES (?)");
            $stmt->bind_param('i', $account_id);
            $stmt->execute();
            $cart_id = (int)$conn->insert_id;
            $stmt->close();
        }
        foreach ($_SESSION['cart'] as $ebook_id => $qty) {
            if (is_array($qty)) $qty = $qty['quantity'] ?? 0;
            $ebook_id = (int)$ebook_id;
            $qty = (int)$qty;
            if ($ebook_id <= 0 || $qty <= 0) continue;

            $stmt = $conn->prepare("SELECT cart_item_id FROM cart_item WHERE cart_id = ? AND ebook_id = ?");
            $stmt->bind_param('ii', $cart_id, $ebook_id);
            $stmt->execute();
            $item = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($item) {
                $stmt = $conn->prepare("UPDATE cart_item SET quantity = quantity + ? WHERE cart_item_id = ?");
                $stmt->bind_param('ii', $qty, $item['cart_item_id']);
            } else {
                $stmt = $conn->prepare("INSERT INTO cart_item (cart_id, ebook_id, quantity) VALUES (?, ?, ?)");
                $stmt->bind_param('iii', $cart_id, $ebook_id, $qty);
            }
            $stmt->execute();
            $stmt->close();
        }
        $_SESSION['cart'] = [];   // the cart now lives in the database
    } catch (Throwable $t) {
        error_log('syncGuestCartToDb failed: ' . $t->getMessage());   // never block login
    }
}

/* CSRF protection for forms */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_verify(string $t): bool {
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}

/* Old function names, kept so any earlier code still works */
function require_login(): void { requireLogin(); }
function require_role(string $role): void { requireRole($role); }

/* ---- AuthController ---- */
class AuthController {
    const MAX_ATTEMPTS = 5;
    const LOCK_MINUTES = 5;
    private mysqli $conn;

    public function __construct(mysqli $conn) { $this->conn = $conn; }

    /* Full name: letters and single spaces only */
    public static function validateName(string $name): bool {
        return (bool)preg_match('/^[A-Za-z]+(?: [A-Za-z]+)*$/', $name) && strlen($name) <= 100;
    }
    /* Password: 6-8 chars, 1 uppercase, 1 digit, 1 special character, no spaces */
    public static function validatePassword(string $password): bool {
        return (bool)preg_match('/^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9\s])\S{6,8}$/', $password);
    }

    /* Returns ['success' => bool, 'errors' => string[]] */
    public function register(string $name, string $email, string $password): array {
        $name = trim($name);
        $email = trim($email);
        $errors = [];
        if (!self::validateName($name))
            $errors[] = 'Full name must contain letters and spaces only.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150)
            $errors[] = 'Enter a valid email address.';
        if (!self::validatePassword($password))
            $errors[] = 'Password must be 6-8 characters with 1 uppercase letter, 1 digit, 1 special character and no spaces.';
        if ($errors) return ['success' => false, 'errors' => $errors];

        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $this->conn->prepare("INSERT INTO account (name, email, password, role) VALUES (?, ?, ?, 'member')");
            $stmt->bind_param('sss', $name, $email, $hash);
            $stmt->execute();
            $stmt->close();
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() === 1062) return ['success' => false, 'errors' => ['This email is already registered.']];
            error_log($ex->getMessage());
            return ['success' => false, 'errors' => ['Registration failed. Please try again later.']];
        }
        return ['success' => true, 'errors' => []];
    }

    /* Returns ['success' => bool, 'error' => string, 'role' => ?string]. Writes the session on success. */
    public function login(string $email, string $password): array {
        $email = trim($email);
        $stmt = $this->conn->prepare(
            "SELECT account_id, name, password, role, failed_attempts,
                    (lockout_until IS NOT NULL AND lockout_until > NOW()) AS locked
             FROM account WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row && $row['locked']) {
            return ['success' => false, 'role' => null,
                    'error' => 'Too many failed attempts. Please try again in ' . self::LOCK_MINUTES . ' minutes.'];
        }

        // Always check the password, even if the email does not exist
        $hash = $row['password'] ?? '$2y$10$usesomesillystringforsaltuyAbXxTnZAbUQZV0m6Vqj5hS0X0Wa';
        $valid = password_verify($password, $hash) && $row;

        if ($valid) {
            $stmt = $this->conn->prepare("UPDATE account SET failed_attempts = 0, lockout_until = NULL WHERE account_id = ?");
            $stmt->bind_param('i', $row['account_id']);
            $stmt->execute();
            $stmt->close();

            session_regenerate_id(true);   // prevents session fixation
            $_SESSION['account_id']    = (int)$row['account_id'];
            $_SESSION['name']          = $row['name'];
            $_SESSION['email']         = $email;
            $_SESSION['role']          = $row['role'];
            $_SESSION['last_activity'] = time();

            syncGuestCartToDb($this->conn, (int)$row['account_id']);
            return ['success' => true, 'error' => '', 'role' => $row['role']];
        }

        if ($row) {
            $n = (int)$row['failed_attempts'] + 1;
            if ($n >= self::MAX_ATTEMPTS) {
                $stmt = $this->conn->prepare("UPDATE account SET failed_attempts = 0, lockout_until = DATE_ADD(NOW(), INTERVAL " . self::LOCK_MINUTES . " MINUTE) WHERE account_id = ?");
                $stmt->bind_param('i', $row['account_id']);
            } else {
                $stmt = $this->conn->prepare("UPDATE account SET failed_attempts = ? WHERE account_id = ?");
                $stmt->bind_param('ii', $n, $row['account_id']);
            }
            $stmt->execute();
            $stmt->close();
        }
        return ['success' => false, 'role' => null, 'error' => 'Incorrect email or password.'];   // same message for both cases
    }

    public function logout(): void { destroySessionSecurely(); }
}