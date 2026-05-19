<?php
// api/users.php
require_once __DIR__ . '/../includes/cors.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = (int) q('id', 0);
$db     = DB::get();

switch ($method) {

    // ── GET ───────────────────────────────────────────────
    case 'GET':
        $admin = require_admin();

        if ($id > 0) {
            // Full user profile with stats
            $stmt = $db->prepare(
                'SELECT id,name,email,phone,address,city,avatar,role,is_active,created_at,updated_at
                 FROM users WHERE id=?'
            );
            $stmt->execute([$id]);
            $user = $stmt->fetch();
            if (!$user) json_err('Utilisateur introuvable.', 404);

            // Their orders
            $oStmt = $db->prepare('SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC');
            $oStmt->execute([$id]);
            $orders = $oStmt->fetchAll();

            // Attach items
            foreach ($orders as &$o) {
                $iStmt = $db->prepare('SELECT * FROM order_items WHERE order_id=?');
                $iStmt->execute([$o['id']]);
                $o['items'] = $iStmt->fetchAll();
            }

            // Their repairs
            $rStmt = $db->prepare('SELECT * FROM repairs WHERE user_id=? ORDER BY created_at DESC');
            $rStmt->execute([$id]);
            $repairs = $rStmt->fetchAll();

            // Stats
            $statsStmt = $db->prepare(
                'SELECT COUNT(*) as order_count, COALESCE(SUM(total),0) as total_spent
                 FROM orders WHERE user_id=? AND status NOT IN ("cancelled")'
            );
            $statsStmt->execute([$id]);
            $stats = $statsStmt->fetch();

            json_ok([
                'user'    => $user,
                'orders'  => $orders,
                'repairs' => $repairs,
                'stats'   => $stats,
            ]);
        }

        // List all users
        $role   = q('role');
        $search = q('search');
        $where  = ['role != "admin"'];
        $params = [];
        if ($role)   { $where[] = 'role = ?';    $params[] = $role; }
        if ($search) {
            $where[]  = '(name LIKE ? OR email LIKE ?)';
            $like     = "%$search%";
            $params[] = $like;
            $params[] = $like;
        }
        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $stmt = $db->prepare(
            "SELECT u.id, u.name, u.email, u.phone, u.city, u.role, u.is_active, u.created_at,
                    (SELECT COUNT(*) FROM orders o WHERE o.user_id=u.id) as order_count,
                    (SELECT COALESCE(SUM(total),0) FROM orders o WHERE o.user_id=u.id AND o.status NOT IN ('cancelled')) as total_spent
             FROM users u $whereSql ORDER BY u.created_at DESC LIMIT 500"
        );
        $stmt->execute($params);
        json_ok($stmt->fetchAll());

    // ── PUT — toggle active / update user (admin) ─────────
    case 'PUT':
        require_admin();
        if (!$id) json_err('ID requis.');
        $b = body();

        if (array_key_exists('is_active', $b)) {
            $db->prepare('UPDATE users SET is_active=?, updated_at=NOW() WHERE id=?')
               ->execute([(int)(bool)$b['is_active'], $id]);
            json_ok(['message' => 'Statut utilisateur mis à jour.']);
        }
        json_err('Aucune mise à jour applicable.');

    // ── DELETE — hard delete user (admin) ─────────────────
    case 'DELETE':
        require_admin();
        if (!$id) json_err('ID requis.');

        // Prevent deleting self
        $self = current_user();
        if ($self['id'] == $id) json_err('Impossible de supprimer votre propre compte.', 403);

        // Set orders to null user
        $db->prepare('UPDATE orders  SET user_id=NULL WHERE user_id=?')->execute([$id]);
        $db->prepare('UPDATE repairs SET user_id=NULL WHERE user_id=?')->execute([$id]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
        json_ok(['message' => 'Utilisateur supprimé.']);

    default:
        json_err('Méthode non supportée.', 405);
}
