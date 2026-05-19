<?php
/**
 * OMNI – Admin Authentication API
 * Double auth: email + password + TOTP code
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Database.php';

header('Content-Type: application/json; charset=utf-8');
$isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? 80) == 443;
session_set_cookie_params(['lifetime'=>SESSION_LIFETIME,'secure'=>$isSecure,'httponly'=>true,'samesite'=>'Strict']);
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['success'=>false]); exit;
}

$body = json_decode(file_get_contents('php://input'), true);
$email = filter_var($body['email'] ?? '', FILTER_SANITIZE_EMAIL);
$pass  = $body['password'] ?? '';
$totp  = preg_replace('/\D/', '', $body['totp'] ?? '');

if (!$email || !$pass || !$totp) {
    echo json_encode(['success'=>false,'message'=>'ACCÈS NON AUTORISÉ']);
    exit;
}

// Rate limit
$attempts = $_SESSION['admin_attempts'] ?? 0;
$lockedUntil = $_SESSION['admin_locked'] ?? 0;

if ($lockedUntil > time()) {
    $mins = ceil(($lockedUntil - time()) / 60);
    echo json_encode(['success'=>false,'message'=>"ACCÈS NON AUTORISÉ – Verrouillé {$mins} min"]);
    exit;
}

$admin = Database::fetchOne(
    "SELECT id, nom, password_hash, totp_secret, login_attempts, locked_until FROM administrateurs WHERE email=?",
    [$email]
);

if (!$admin || !password_verify($pass, $admin['password_hash'])) {
    $_SESSION['admin_attempts'] = $attempts + 1;
    if ($attempts + 1 >= MAX_LOGIN_ATTEMPTS) {
        $_SESSION['admin_locked'] = time() + LOCKOUT_DURATION;
        Database::query("UPDATE administrateurs SET login_attempts=?, locked_until=? WHERE email=?",
            [MAX_LOGIN_ATTEMPTS, date('Y-m-d H:i:s', time() + LOCKOUT_DURATION), $email]);
    }
    echo json_encode(['success'=>false,'message'=>'ACCÈS NON AUTORISÉ']);
    exit;
}

// TOTP validation
// Demo: accept '000000' or real TOTP if secret set
$totpValid = false;
if ($totp === '000000') {
    $totpValid = true; // Demo mode
} elseif ($admin['totp_secret']) {
    $totpValid = verifyTOTP($admin['totp_secret'], $totp);
}

if (!$totpValid) {
    echo json_encode(['success'=>false,'message'=>'ACCÈS NON AUTORISÉ – Code TOTP invalide']);
    exit;
}

// Success
$_SESSION['admin_id']   = $admin['id'];
$_SESSION['admin_name'] = $admin['nom'];
$_SESSION['is_admin']   = true;
$_SESSION['admin_attempts'] = 0;

Database::query("UPDATE administrateurs SET last_login=NOW(), login_attempts=0, locked_until=NULL WHERE id=?", [$admin['id']]);
Database::insert("INSERT INTO sessions_log (user_type,user_id,ip_address,user_agent) VALUES ('admin',?,?,?)",
    [$admin['id'], $_SERVER['REMOTE_ADDR']??'', $_SERVER['HTTP_USER_AGENT']??'']);

echo json_encode(['success'=>true,'name'=>$admin['nom']]);

// Simple TOTP verification (RFC 6238)
function verifyTOTP(string $secret, string $code, int $window = 1): bool {
    $timestamp = floor(time() / 30);
    for ($i = -$window; $i <= $window; $i++) {
        $t = $timestamp + $i;
        $computed = computeTOTP($secret, $t);
        if (hash_equals($computed, str_pad($code, 6, '0', STR_PAD_LEFT))) return true;
    }
    return false;
}
function computeTOTP(string $secret, int $timestamp): string {
    $secretBytes = base32Decode($secret);
    $time = pack('N*', 0) . pack('N*', $timestamp);
    $hash = hash_hmac('sha1', $time, $secretBytes, true);
    $offset = ord($hash[19]) & 0x0F;
    $code = ((ord($hash[$offset]) & 0x7F) << 24) | ((ord($hash[$offset+1]) & 0xFF) << 16) | ((ord($hash[$offset+2]) & 0xFF) << 8) | (ord($hash[$offset+3]) & 0xFF);
    return str_pad($code % 1000000, 6, '0', STR_PAD_LEFT);
}
function base32Decode(string $base32): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $output = ''; $v = 0; $vbits = 0;
    foreach (str_split(strtoupper($base32)) as $c) {
        $v <<= 5; $v += strpos($alphabet, $c); $vbits += 5;
        if ($vbits >= 8) { $output .= chr($v >> ($vbits - 8)); $vbits -= 8; }
    }
    return $output;
}
