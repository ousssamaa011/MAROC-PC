<?php
// api/products.php
require_once __DIR__ . '/../includes/cors.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = (int) q('id', 0);
$db     = DB::get();

switch ($method) {

    // ── GET — list or single ──────────────────────────────
    case 'GET':
        if ($id > 0) {
            // Increment views
            $db->prepare('UPDATE products SET views = views+1 WHERE id=?')->execute([$id]);
            $stmt = $db->prepare('SELECT * FROM products WHERE id=? AND is_active=1');
            $stmt->execute([$id]);
            $p = $stmt->fetch();
            if (!$p) json_err('Produit introuvable.', 404);
            json_ok($p);
        }

        // Build dynamic query
        $where  = ['p.is_active = 1'];
        $params = [];

        $category = q('category');
        if ($category) { $where[] = 'p.category = ?'; $params[] = $category; }

        $badge = q('badge');
        if ($badge) { $where[] = 'p.badge = ?'; $params[] = $badge; }

        $search = q('search');
        if ($search) {
            $where[]  = '(p.name LIKE ? OR p.description LIKE ?)';
            $like     = "%$search%";
            $params[] = $like;
            $params[] = $like;
        }

        $minPrice = q('min_price');
        $maxPrice = q('max_price');
        if ($minPrice !== null) { $where[] = 'p.price >= ?'; $params[] = (float)$minPrice; }
        if ($maxPrice !== null) { $where[] = 'p.price <= ?'; $params[] = (float)$maxPrice; }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sort = q('sort', 'created_at');
        $dir  = q('dir', 'DESC');
        $allowedSorts = ['name','price','stock','views','created_at'];
        if (!in_array($sort, $allowedSorts, true)) $sort = 'created_at';
        $dir = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';

        $limit  = min((int) q('limit', 50), 100);
        $offset = (int) q('offset', 0);

        $sql  = "SELECT * FROM products p $whereSql ORDER BY $sort $dir LIMIT $limit OFFSET $offset";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll();

        // Total count (for pagination)
        $countSql  = "SELECT COUNT(*) FROM products p $whereSql";
        $cStmt     = $db->prepare($countSql);
        $cStmt->execute($params);
        $total = (int) $cStmt->fetchColumn();

        json_ok(['products' => $products, 'total' => $total]);

    // ── POST — create (admin) ─────────────────────────────
    case 'POST':
        require_admin();
        $b = body();
        $required = ['name','category','price','stock'];
        foreach ($required as $f) {
            if (empty($b[$f])) json_err("Champ requis: $f");
        }
        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($b['name'])));
        $slug .= '-' . uniqid();

        $stmt = $db->prepare(
            'INSERT INTO products (name,slug,category,price,original_price,stock,description,specs,image_emoji,badge)
             VALUES (?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            sanitize($b['name']),
            $slug,
            $b['category'],
            (float)$b['price'],
            isset($b['original_price']) ? (float)$b['original_price'] : null,
            (int)$b['stock'],
            sanitize($b['description'] ?? ''),
            isset($b['specs']) ? json_encode($b['specs']) : null,
            $b['image_emoji'] ?? '🖥️',
            $b['badge'] ?? null,
        ]);
        json_ok(['id' => $db->lastInsertId(), 'message' => 'Produit créé.'], 201);

    // ── PUT — update (admin) ──────────────────────────────
    case 'PUT':
        require_admin();
        if (!$id) json_err('ID requis.');
        $b = body();

        $fields = [];
        $params = [];

        $map = [
            'name'           => fn($v) => sanitize($v),
            'category'       => fn($v) => $v,
            'price'          => fn($v) => (float)$v,
            'original_price' => fn($v) => $v ? (float)$v : null,
            'stock'          => fn($v) => (int)$v,
            'description'    => fn($v) => sanitize($v),
            'badge'          => fn($v) => $v ?: null,
            'image_emoji'    => fn($v) => $v,
            'is_active'      => fn($v) => (int)(bool)$v,
        ];

        foreach ($map as $key => $cast) {
            if (array_key_exists($key, $b)) {
                $fields[] = "$key = ?";
                $params[] = $cast($b[$key]);
            }
        }

        if (!$fields) json_err('Aucun champ à mettre à jour.');
        $params[] = $id;
        $db->prepare('UPDATE products SET ' . implode(', ', $fields) . ', updated_at=NOW() WHERE id=?')
           ->execute($params);
        json_ok(['message' => 'Produit mis à jour.']);

    // ── DELETE — soft delete (admin) ──────────────────────
    case 'DELETE':
        require_admin();
        if (!$id) json_err('ID requis.');
        $db->prepare('UPDATE products SET is_active=0 WHERE id=?')->execute([$id]);
        json_ok(['message' => 'Produit supprimé.']);

    default:
        json_err('Méthode non supportée.', 405);
}
