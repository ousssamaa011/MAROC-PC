<?php
// api/orders.php
require_once __DIR__ . '/../includes/cors.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = (int) q('id', 0);
$db     = DB::get();

switch ($method) {

    // ── GET ───────────────────────────────────────────────
    case 'GET':
        $user = current_user();
        if (!$user) json_err('Non authentifié.', 401);

        if ($id > 0) {
            // Single order — admin sees all, user sees own
            $stmt = $db->prepare(
                'SELECT o.*, u.name as user_name, u.email as user_email
                 FROM orders o LEFT JOIN users u ON o.user_id=u.id WHERE o.id=?'
            );
            $stmt->execute([$id]);
            $order = $stmt->fetch();
            if (!$order) json_err('Commande introuvable.', 404);
            if ($user['role'] !== 'admin' && $order['user_id'] != $user['id']) {
                json_err('Accès refusé.', 403);
            }
            // Load items
            $iStmt = $db->prepare('SELECT * FROM order_items WHERE order_id=?');
            $iStmt->execute([$id]);
            $order['items'] = $iStmt->fetchAll();
            json_ok($order);
        }

        // List
        if ($user['role'] === 'admin') {
            $status = q('status');
            $where  = $status ? 'WHERE o.status = ?' : '';
            $params = $status ? [$status] : [];
            $stmt   = $db->prepare(
                "SELECT o.*, u.name as user_name, u.email as user_email
                 FROM orders o LEFT JOIN users u ON o.user_id=u.id $where
                 ORDER BY o.created_at DESC LIMIT 200"
            );
        } else {
            $where  = 'WHERE o.user_id = ?';
            $params = [$user['id']];
            $stmt   = $db->prepare(
                "SELECT o.* FROM orders o $where ORDER BY o.created_at DESC"
            );
        }
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        // Attach items for each order
        foreach ($orders as &$o) {
            $iStmt = $db->prepare('SELECT * FROM order_items WHERE order_id=?');
            $iStmt->execute([$o['id']]);
            $o['items'] = $iStmt->fetchAll();
        }

        json_ok($orders);

    // ── POST — place order ────────────────────────────────
    case 'POST':
        $b = body();
        $user = current_user(); // Optional: guest checkout allowed

        $items   = $b['items']   ?? [];
        $address = sanitize($b['address'] ?? '');
        $city    = sanitize($b['city']    ?? 'Casablanca');
        $phone   = sanitize($b['phone']   ?? '');
        $notes   = sanitize($b['notes']   ?? '');
        $gName   = sanitize($b['guest_name']  ?? '');
        $gEmail  = sanitize($b['guest_email'] ?? '');

        if (empty($items))   json_err('Le panier est vide.');
        if (!$address)       json_err('Adresse requise.');
        if (!$phone)         json_err('Téléphone requis.');
        if (!$user && !$gName) json_err('Nom requis pour commande invité.');

        // Validate products & compute total
        $subtotal = 0;
        $resolved = [];
        foreach ($items as $item) {
            $pId  = (int)($item['product_id'] ?? 0);
            $qty  = (int)($item['quantity']   ?? 1);
            if ($qty < 1) continue;

            $stmt = $db->prepare('SELECT id,name,price,stock FROM products WHERE id=? AND is_active=1');
            $stmt->execute([$pId]);
            $p = $stmt->fetch();
            if (!$p) json_err("Produit ID $pId introuvable.");
            if ($p['stock'] < $qty) json_err("Stock insuffisant pour «{$p['name']}».");

            $line      = (float)$p['price'] * $qty;
            $subtotal += $line;
            $resolved[] = ['product' => $p, 'qty' => $qty, 'line' => $line];
        }

        $shippingFee = $subtotal >= 5000 ? 0 : 60;
        $total       = $subtotal + $shippingFee;
        $orderNum    = generate_ref('MP');

        $db->beginTransaction();
        try {
            $ins = $db->prepare(
                'INSERT INTO orders (order_number,user_id,guest_name,guest_email,status,subtotal,shipping_fee,total,address,city,phone,notes)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $ins->execute([
                $orderNum,
                $user ? $user['id'] : null,
                $user ? null : $gName,
                $user ? null : $gEmail,
                'pending',
                $subtotal, $shippingFee, $total,
                $address, $city, $phone, $notes,
            ]);
            $orderId = $db->lastInsertId();

            foreach ($resolved as $r) {
                $iIns = $db->prepare(
                    'INSERT INTO order_items (order_id,product_id,product_name,product_price,quantity,subtotal)
                     VALUES (?,?,?,?,?,?)'
                );
                $iIns->execute([$orderId, $r['product']['id'], $r['product']['name'], $r['product']['price'], $r['qty'], $r['line']]);
                // Decrement stock
                $db->prepare('UPDATE products SET stock=stock-? WHERE id=?')->execute([$r['qty'], $r['product']['id']]);
            }

            $db->commit();
        } catch (Exception $e) {
            $db->rollBack();
            json_err('Erreur lors de la création de commande: ' . $e->getMessage(), 500);
        }

        json_ok(['order_number' => $orderNum, 'order_id' => $orderId, 'total' => $total], 201);

    // ── PUT — update status (admin) ───────────────────────
    case 'PUT':
        require_admin();
        if (!$id) json_err('ID requis.');
        $b = body();
        $status = $b['status'] ?? '';
        $allowed = ['pending','confirmed','processing','shipped','delivered','cancelled'];
        if (!in_array($status, $allowed, true)) json_err('Statut invalide.');

        $db->prepare('UPDATE orders SET status=?, updated_at=NOW() WHERE id=?')->execute([$status, $id]);

        // If cancelled, restore stock
        if ($status === 'cancelled') {
            $iStmt = $db->prepare('SELECT * FROM order_items WHERE order_id=?');
            $iStmt->execute([$id]);
            foreach ($iStmt->fetchAll() as $item) {
                if ($item['product_id']) {
                    $db->prepare('UPDATE products SET stock=stock+? WHERE id=?')
                       ->execute([$item['quantity'], $item['product_id']]);
                }
            }
        }
        json_ok(['message' => "Commande mise à jour: $status"]);

    // ── DELETE — cancel (admin) ───────────────────────────
    case 'DELETE':
        require_admin();
        if (!$id) json_err('ID requis.');
        $db->prepare("UPDATE orders SET status='cancelled', updated_at=NOW() WHERE id=?")->execute([$id]);
        json_ok(['message' => 'Commande annulée.']);

    default:
        json_err('Méthode non supportée.', 405);
}
