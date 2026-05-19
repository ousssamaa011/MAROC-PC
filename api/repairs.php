<?php
// api/repairs.php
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
            $stmt = $db->prepare('SELECT r.*, u.name as user_name FROM repairs r LEFT JOIN users u ON r.user_id=u.id WHERE r.id=?');
            $stmt->execute([$id]);
            $repair = $stmt->fetch();
            if (!$repair) json_err('Réparation introuvable.', 404);
            if ($user['role'] !== 'admin' && $repair['user_id'] != $user['id']) json_err('Accès refusé.', 403);
            json_ok($repair);
        }

        if ($user['role'] === 'admin') {
            $status     = q('status');
            $deviceType = q('device_type');
            $where      = [];
            $params     = [];
            if ($status)     { $where[] = 'r.status = ?';      $params[] = $status; }
            if ($deviceType) { $where[] = 'r.device_type = ?'; $params[] = $deviceType; }
            $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
            $stmt = $db->prepare(
                "SELECT r.*, u.name as user_name, u.email as user_email
                 FROM repairs r LEFT JOIN users u ON r.user_id=u.id
                 $whereSql ORDER BY r.created_at DESC LIMIT 500"
            );
            $stmt->execute($params);
        } else {
            $stmt = $db->prepare('SELECT * FROM repairs WHERE user_id=? ORDER BY created_at DESC');
            $stmt->execute([$user['id']]);
        }
        json_ok($stmt->fetchAll());

    // ── POST — submit repair request ──────────────────────
    case 'POST':
        $b = body();
        $user = current_user();

        $clientName  = sanitize($b['client_name']  ?? ($user['name']  ?? ''));
        $clientEmail = sanitize($b['client_email'] ?? ($user['email'] ?? ''));
        $clientPhone = sanitize($b['client_phone'] ?? '');
        $deviceType  = $b['device_type']       ?? '';
        $brand       = sanitize($b['brand']    ?? '');
        $model       = sanitize($b['model']    ?? '');
        $issueType   = $b['issue_type']        ?? '';
        $issueDesc   = sanitize($b['issue_description'] ?? '');
        $urgency     = $b['urgency']           ?? 'normal';
        $pickup      = sanitize($b['pickup_address'] ?? '');
        $apptDate    = $b['appointment_date']  ?? null;

        $requiredFields = compact('clientName','clientPhone','deviceType','issueType','issueDesc');
        foreach ($requiredFields as $k => $v) {
            if (!$v) json_err("Champ requis: $k");
        }

        $validDevices  = ['pc','laptop','tablet','smartphone','monitor','printer','console','other'];
        $validIssues   = ['hardware','software','screen','battery','keyboard','virus','performance','water_damage','other'];
        $validUrgency  = ['normal','urgent','express'];
        if (!in_array($deviceType, $validDevices, true)) json_err('Type d\'appareil invalide.');
        if (!in_array($issueType,  $validIssues,  true)) json_err('Type de panne invalide.');
        if (!in_array($urgency,    $validUrgency,  true)) $urgency = 'normal';

        $repairNum = generate_ref('REP');

        $stmt = $db->prepare(
            'INSERT INTO repairs
             (repair_number,user_id,client_name,client_email,client_phone,device_type,brand,model,issue_type,issue_description,urgency,pickup_address,appointment_date)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $repairNum,
            $user ? $user['id'] : null,
            $clientName, $clientEmail, $clientPhone,
            $deviceType, $brand, $model,
            $issueType, $issueDesc, $urgency,
            $pickup,
            $apptDate,
        ]);
        json_ok(['repair_number' => $repairNum, 'id' => $db->lastInsertId()], 201);

    // ── PUT — update repair (admin) ───────────────────────
    case 'PUT':
        require_admin();
        if (!$id) json_err('ID requis.');
        $b = body();

        $fields = [];
        $params = [];
        $updatable = ['status','estimated_price','final_price','technician_notes','appointment_date'];
        foreach ($updatable as $f) {
            if (array_key_exists($f, $b)) {
                $fields[] = "$f = ?";
                $params[] = $b[$f];
            }
        }
        if (!$fields) json_err('Aucune mise à jour.');
        $params[] = $id;
        $db->prepare('UPDATE repairs SET ' . implode(', ', $fields) . ', updated_at=NOW() WHERE id=?')
           ->execute($params);
        json_ok(['message' => 'Réparation mise à jour.']);

    // ── DELETE — cancel repair (admin) ────────────────────
    case 'DELETE':
        require_admin();
        if (!$id) json_err('ID requis.');
        $db->prepare("UPDATE repairs SET status='cancelled' WHERE id=?")->execute([$id]);
        json_ok(['message' => 'Réparation annulée.']);

    default:
        json_err('Méthode non supportée.', 405);
}
