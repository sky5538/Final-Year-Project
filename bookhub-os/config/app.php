<?php
// config/app.php – Application-wide settings

define('APP_NAME', 'BookHub OS');
define('APP_VERSION', '1.0.0');

// Session lifetime (seconds)
define('SESSION_LIFETIME', 3600);

function start_app_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Channel API base URLs (point these to your Mockoon instances)
define('SHOPEE_API_BASE',  'http://localhost:3001');
define('LAZADA_API_BASE',  'http://localhost:3002');
define('WEBSITE_API_BASE', 'http://localhost:3003');

// Low-stock default threshold
define('LOW_STOCK_THRESHOLD', 5);

// Timezone
date_default_timezone_set('Asia/Kuala_Lumpur');

// ── Dynamic Base URL ─────────────────────────────────────────────────
if (!defined('BASE_URL')) {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
    $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $subPath = ($docRoot && strpos($appRoot, $docRoot) === 0) ? substr($appRoot, strlen($docRoot)) : '';
    define('BASE_URL', rtrim($subPath, '/'));
}

/**
 * Generate full URL taking subdirectory into account (e.g. /bookhub-os/assets/...)
 */
function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}

// ── Helpers ──────────────────────────────────────────────────────────

/**
 * Redirect to a page and exit.
 */
function redirect(string $url): void {
    if (strpos($url, 'http://') !== 0 && strpos($url, 'https://') !== 0) {
        $url = url($url);
    }
    header('Location: ' . $url);
    exit;
}

/**
 * Return JSON response and exit. Used by API endpoints.
 */
function json_response(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Get raw JSON body from request.
 */
function request_body(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}

/**
 * Ensure user is authenticated; redirect to login otherwise.
 */
function require_auth(): void {
    if (!isset($_SESSION['user_id'])) {
        redirect('/login.php');
    }
}

/** Require one of the allowed application roles. */
function require_role(array $roles): void {
    require_auth();
    $role = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
    $allowed = array_map(static fn($value) => strtolower((string)$value), $roles);
    if (!in_array($role, $allowed, true)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}

function require_admin(): void {
    require_role(['admin', 'owner']);
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $provided = null): void {
    $provided ??= (string)($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = (string)($_SESSION['csrf_token'] ?? '');
    if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
        http_response_code(419);
        exit('Session expired. Reload the page and try again.');
    }
}

function escape_html(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Map a stock status to a CSS stamp class.
 */
function stock_stamp(int $qty, int $threshold = LOW_STOCK_THRESHOLD): string {
    if ($qty === 0) return '<span class="stamp danger">Stock-out</span>';
    if ($qty <= $threshold) return '<span class="stamp warning">Low stock</span>';
    return '<span class="stamp success">Active</span>';
}

/**
 * Map an order status string to a CSS stamp class.
 */
function order_stamp(string $status): string {
    $map = [
        'pending'    => 'warning',
        'processing' => 'accent',
        'shipped'    => 'accent',
        'completed'  => 'success',
        'cancelled'  => 'danger',
        'conflict'   => 'danger',
    ];
    $cls = $map[strtolower($status)] ?? 'neutral';
    return '<span class="stamp ' . $cls . '">' . htmlspecialchars(ucfirst($status)) . '</span>';
}
