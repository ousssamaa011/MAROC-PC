<?php
// api/auth.php
require_once __DIR__ . '/../includes/cors.php';

$method = $_SERVER['REQUEST_METHOD'];
$b      = body();
$action = q('action', '') ?: ($b['action'] ?? '');

switch ("$method:$action") {

    // ── GET /api/auth.php?action=me ──────────────────────
    case 'GET:me':
        $user = current_user();
        if (!$user) json_err('Not authenticated', 401);
        unset($user['password']);
        json_ok($user);

    // ── POST /api/auth.php?action=login ──────────────────
    case 'POST:login':
        $email    = strtolower(trim($b['email']    ?? ''));
        $password = trim($b['password'] ?? '');

        if (!$email || !$password) json_err('Email et mot de passe requis.');

        $db   = DB::get();
        $stmt = $db->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            json_err('Email ou mot de passe incorrect.', 401);
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role']    = $user['role'];
        session_regenerate_id(true);

        unset($user['password']);
        json_ok(['user' => $user, 'role' => $user['role']]);

    // ── POST /api/auth.php?action=register ───────────────
    case 'POST:register':
        $name     = sanitize($b['name']     ?? '');
        $email    = strtolower(trim($b['email']    ?? ''));
        $password = trim($b['password'] ?? '');
        $phone    = sanitize($b['phone']    ?? '');

        if (!$name || !$email || !$password)  json_err('Nom, email et mot de passe requis.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_err('Email invalide.');
        if (strlen($password) < 6) json_err('Le mot de passe doit contenir au moins 6 caractères.');

        $db = DB::get();
        $check = $db->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) json_err('Cet email est déjà utilisé.', 409);

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $ins  = $db->prepare(
            'INSERT INTO users (name, email, password, phone, role) VALUES (?,?,?,?,?)'
        );
        $ins->execute([$name, $email, $hash, $phone, 'client']);
        $userId = $db->lastInsertId();

        $_SESSION['user_id'] = $userId;
        $_SESSION['role']    = 'client';
        session_regenerate_id(true);

        json_ok([
            'user' => ['id' => $userId, 'name' => $name, 'email' => $email, 'role' => 'client'],
            'role' => 'client'
        ], 201);

    // ── POST /api/auth.php?action=logout ─────────────────
    case 'POST:logout':
        $_SESSION = [];
        session_destroy();
        json_ok(['message' => 'Déconnecté avec succès.']);

    // ── PUT /api/auth.php?action=update ──────────────────
    case 'PUT:update':
        $user = require_auth();
        $name    = sanitize($b['name']    ?? $user['name']);
        $phone   = sanitize($b['phone']   ?? $user['phone'] ?? '');
        $address = sanitize($b['address'] ?? $user['address'] ?? '');
        $city    = sanitize($b['city']    ?? $user['city'] ?? '');

        $db   = DB::get();
        $stmt = $db->prepare(
            'UPDATE users SET name=?, phone=?, address=?, city=?, updated_at=NOW() WHERE id=?'
        );
        $stmt->execute([$name, $phone, $address, $city, $user['id']]);

        // Change password if provided
        if (!empty($b['new_password'])) {
            if (strlen($b['new_password']) < 6) json_err('Mot de passe trop court.');
            $stmt2 = $db->prepare('UPDATE users SET password=? WHERE id=?');
            $stmt2->execute([password_hash($b['new_password'], PASSWORD_BCRYPT), $user['id']]);
        }

        json_ok(['message' => 'Profil mis à jour.']);

    default:
        json_err('Action inconnue.', 404);
}
