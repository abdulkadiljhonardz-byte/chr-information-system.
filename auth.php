<?php
// Authentication and authorization helpers.

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function login(string $email, string $password): bool
{
    require_once __DIR__ . '/config.php';
    $pdo = get_db();

    $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['full_name'] ?: $user['email'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        return true;
    }

    return false;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function current_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_role(array $roles): void
{
    require_login();
    $role = current_role();
    if (!in_array($role, $roles, true)) {
        http_response_code(403);
        echo 'Access denied.';
        exit;
    }
}

function is_admin(): bool
{
    return in_array(current_role(), ['admin', 'super_admin'], true);
}

function is_super_admin(): bool
{
    return current_role() === 'super_admin';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_input(): string
{
    $token = csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || $token === '' || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        echo 'Invalid request.';
        exit;
    }
}

function validate_upload(array $file, array $allowedExts, array $allowedMimes, int $maxBytes): array
{
    if (empty($file['name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'No file uploaded.'];
    }
    if (!empty($file['size']) && $file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'File is too large.'];
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'error' => 'Invalid file type.'];
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : null;
    if ($finfo) {
        finfo_close($finfo);
    }
    if ($mime === null || !in_array($mime, $allowedMimes, true)) {
        return ['ok' => false, 'error' => 'Invalid file content.'];
    }
    return ['ok' => true, 'ext' => $ext, 'mime' => $mime];
}

/**
 * Record an audit log entry for admin/super_admin actions.
 */
function log_action(PDO $pdo, string $action, ?string $details = null): void
{
    if (!is_logged_in()) {
        return;
    }
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $username = $_SESSION['username'] ?? '';
    if ($userId <= 0 || $username === '') {
        return;
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, username, action, details) VALUES (?,?,?,?)');
        $stmt->execute([$userId, $username, $action, $details]);
    } catch (Throwable $e) {
        // Do not interrupt main flow if logging fails.
    }
}
