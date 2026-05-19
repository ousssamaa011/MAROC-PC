<?php
/**
 * OMNI – API Panier unique
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Database.php';

header('Content-Type: application/json; charset=utf-8');
$isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? 80) == 443;
session_set_cookie_params(['lifetime'=>SESSION_LIFETIME,'secure'=>$isSecure,'httponly'=>true,'samesite'=>'Strict']);
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success'=>false,'message'=>'Méthode non autorisée']);
    exit;
}

$body   = json_decode(file_get_contents('php://input'), true);
$action = $body['action'] ?? '';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Connexion requise pour effectuer cette action']);
    exit;
}

$clientId = (int)$_SESSION['user_id'];

switch ($action) {

case 'add': {
    $service   = preg_replace('/[^a-z]/', '', $body['service'] ?? '');
    $itemId    = (int)($body['item_id'] ?? 0);
    $qty       = max(1, (int)($body['qty'] ?? 1));
    $price     = (float)($body['price'] ?? 0);
    $couleur   = htmlspecialchars($body['couleur'] ?? '', ENT_QUOTES, 'UTF-8');
    $taille    = htmlspecialchars($body['taille'] ?? '', ENT_QUOTES, 'UTF-8');

    if (!$service || !$itemId || $price <= 0) {
        echo json_encode(['success'=>false,'message'=>'Données invalides']);
        exit;
    }

    // Check if already in cart → update qty
    $existing = Database::fetchOne(
        "SELECT id, quantite FROM panier WHERE client_id=? AND service_type=? AND item_id=?",
        [$clientId, $service, $itemId]
    );

    if ($existing) {
        Database::query(
            "UPDATE panier SET quantite=? WHERE id=?",
            [$existing['quantite'] + $qty, $existing['id']]
        );
    } else {
        Database::insert(
            "INSERT INTO panier (client_id, service_type, item_id, quantite, prix_unitaire, couleur, taille)
             VALUES (?,?,?,?,?,?,?)",
            [$clientId, $service, $itemId, $qty, $price, $couleur, $taille]
        );
    }

    $count = Database::fetchOne(
        "SELECT SUM(quantite) as total FROM panier WHERE client_id=?",
        [$clientId]
    );

    echo json_encode(['success'=>true,'cart_count'=>(int)$count['total']]);
    break;
}

case 'remove': {
    $cartItemId = (int)($body['cart_item_id'] ?? 0);
    Database::query("DELETE FROM panier WHERE id=? AND client_id=?", [$cartItemId, $clientId]);
    echo json_encode(['success'=>true]);
    break;
}

case 'update': {
    $cartItemId = (int)($body['cart_item_id'] ?? 0);
    $qty        = max(1, (int)($body['qty'] ?? 1));
    Database::query("UPDATE panier SET quantite=? WHERE id=? AND client_id=?", [$qty, $cartItemId, $clientId]);
    echo json_encode(['success'=>true]);
    break;
}

case 'list': {
    $items = Database::fetchAll(
        "SELECT * FROM panier WHERE client_id=? ORDER BY added_at DESC",
        [$clientId]
    );
    $total = array_sum(array_map(fn($i) => $i['prix_unitaire'] * $i['quantite'], $items));
    echo json_encode(['success'=>true,'items'=>$items,'total'=>$total,'count'=>array_sum(array_column($items,'quantite'))]);
    break;
}

case 'clear': {
    Database::query("DELETE FROM panier WHERE client_id=?", [$clientId]);
    echo json_encode(['success'=>true]);
    break;
}

default:
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>'Action inconnue']);
}
