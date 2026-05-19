<?php
/**
 * OMNI – API Paiement Premium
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

switch ($action) {

case 'subscribe': {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success'=>false,'message'=>'Connexion requise']);
        exit;
    }

    $clientId  = (int)$_SESSION['user_id'];
    $cardLast4 = preg_replace('/\D/', '', $body['card_last4'] ?? '');
    $addDiscord = (bool)($body['discord_addon'] ?? false);

    // Vérifier si déjà premium
    $user = Database::fetchOne("SELECT is_premium FROM clients WHERE id=?", [$clientId]);
    if ($user['is_premium']) {
        echo json_encode(['success'=>false,'message'=>'Vous êtes déjà membre Premium']);
        exit;
    }

    Database::beginTransaction();
    try {
        $montant = PREMIUM_PRICE + ($addDiscord ? DISCORD_ADDON_PRICE : 0);

        // Enregistrer le paiement
        $payId = Database::insert(
            "INSERT INTO paiements_premium (client_id, montant, type, statut, carte_last4)
             VALUES (?, ?, 'premium', 'valide', ?)",
            [$clientId, $montant, $cardLast4]
        );

        // Activer premium
        Database::query(
            "UPDATE clients SET is_premium=1, premium_since=NOW(), discord_addon=?
             WHERE id=?",
            [$addDiscord ? 1 : 0, $clientId]
        );

        // Points bonus
        Database::query(
            "UPDATE clients SET points=points+500 WHERE id=?",
            [$clientId]
        );

        Database::insert(
            "INSERT INTO fidelite_transactions (client_id, points, type, description)
             VALUES (?, 500, 'bonus', 'Bonus activation Premium')",
            [$clientId]
        );

        // Log
        Database::insert(
            "INSERT INTO activite_log (user_type, user_id, action, details)
             VALUES ('client', ?, 'premium_activated', ?)",
            [$clientId, json_encode(['montant'=>$montant,'discord'=>$addDiscord])]
        );

        Database::commit();

        $_SESSION['is_premium'] = true;

        echo json_encode([
            'success'      => true,
            'message'      => 'Premium activé ! Bienvenue.',
            'payment_id'   => $payId,
            'bonus_points' => 500,
        ]);

    } catch (Exception $e) {
        Database::rollback();
        error_log('Premium payment error: ' . $e->getMessage());
        echo json_encode(['success'=>false,'message'=>'Erreur lors du traitement. Réessayez.']);
    }
    break;
}

case 'cancel': {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success'=>false,'message'=>'Connexion requise']);
        exit;
    }
    $clientId = (int)$_SESSION['user_id'];
    Database::query("UPDATE clients SET is_premium=0 WHERE id=?", [$clientId]);
    $_SESSION['is_premium'] = false;
    echo json_encode(['success'=>true,'message'=>'Abonnement Premium résilié.']);
    break;
}

case 'status': {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['is_premium'=>false]);
        exit;
    }
    $user = Database::fetchOne(
        "SELECT is_premium, premium_since, discord_addon, points FROM clients WHERE id=?",
        [(int)$_SESSION['user_id']]
    );
    echo json_encode([
        'is_premium'    => (bool)$user['is_premium'],
        'since'         => $user['premium_since'],
        'discord_addon' => (bool)$user['discord_addon'],
        'points'        => $user['points'],
    ]);
    break;
}

default:
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>'Action inconnue']);
}
