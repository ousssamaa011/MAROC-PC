<?php
// api/cart_count.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Database.php';
header('Content-Type: application/json');
$isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? 80) == 443;
session_set_cookie_params(['lifetime'=>SESSION_LIFETIME,'secure'=>$isSecure,'httponly'=>true,'samesite'=>'Strict']);
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['count'=>0]);
    exit;
}

$row = Database::fetchOne(
    "SELECT COALESCE(SUM(quantite),0) as total FROM panier WHERE client_id=?",
    [(int)$_SESSION['user_id']]
);
echo json_encode(['count'=>(int)$row['total']]);
