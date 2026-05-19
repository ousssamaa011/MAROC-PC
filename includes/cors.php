<?php
// includes/cors.php — Common API helpers

// CORS Headers (adjust origin for production)
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// ── Session bootstrap ─────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
}

require_once __DIR__ . '/../config/db.php';

// ── Response helpers ──────────────────────────────────────
function json_ok(mixed $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode(['success' => true,  'data'  => $data],  JSON_UNESCAPED_UNICODE);
    exit;
}

function json_err(string $message, int $code = 400): never
{
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── Input helpers ─────────────────────────────────────────
function body(): array
{
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}

function q(string $key, mixed $default = null): mixed
{
    return $_GET[$key] ?? $default;
}

// ── Auth helpers ──────────────────────────────────────────
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        if (!empty($_SESSION['admin_id']) && !empty($_SESSION['is_admin'])) {
            return [
                'id'        => $_SESSION['admin_id'],
                'name'      => $_SESSION['admin_name'] ?? 'Admin OMNI',
                'email'     => 'admin@marocpc.ma',
                'role'      => 'admin',
                'is_active' => 1
            ];
        }
        return null;
    }
    $db   = DB::get();
    $stmt = $db->prepare('SELECT id,name,email,phone,address,city,avatar,role FROM users WHERE id=? AND is_active=1');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function require_auth(): array
{
    $user = current_user();
    if (!$user) json_err('Non authentifié. Connectez-vous.', 401);
    return $user;
}

function require_admin(): array
{
    $user = require_auth();
    if ($user['role'] !== 'admin') json_err('Accès administrateur requis.', 403);
    return $user;
}

// ── Utility ───────────────────────────────────────────────
function generate_ref(string $prefix, int $digits = 6): string
{
    return $prefix . '-' . strtoupper(substr(md5(uniqid('', true)), 0, $digits));
}

function sanitize(string $val): string
{
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}
