<?php
// api/dashboard.php — Admin statistics
require_once __DIR__ . '/../includes/cors.php';

require_admin();
$db = DB::get();

// ── Revenue ───────────────────────────────────────────────
$revTotal = $db->query(
    "SELECT COALESCE(SUM(total),0) FROM orders WHERE status NOT IN ('cancelled','pending')"
)->fetchColumn();

$revToday = $db->query(
    "SELECT COALESCE(SUM(total),0) FROM orders
     WHERE DATE(created_at)=CURDATE() AND status NOT IN ('cancelled')"
)->fetchColumn();

$revWeek = $db->query(
    "SELECT COALESCE(SUM(total),0) FROM orders
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND status NOT IN ('cancelled')"
)->fetchColumn();

$revMonth = $db->query(
    "SELECT COALESCE(SUM(total),0) FROM orders
     WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW()) AND status NOT IN ('cancelled')"
)->fetchColumn();

// ── Orders ────────────────────────────────────────────────
$ordersTotal   = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$ordersPending = $db->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
$ordersConfirm = $db->query("SELECT COUNT(*) FROM orders WHERE status='confirmed'")->fetchColumn();
$ordersShipped = $db->query("SELECT COUNT(*) FROM orders WHERE status='shipped'")->fetchColumn();

// ── Users ─────────────────────────────────────────────────
$usersTotal = $db->query("SELECT COUNT(*) FROM users WHERE role='client'")->fetchColumn();
$usersNew   = $db->query(
    "SELECT COUNT(*) FROM users WHERE role='client' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
)->fetchColumn();

// ── Products ──────────────────────────────────────────────
$productsTotal   = $db->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();
$productsLowStock= $db->query("SELECT COUNT(*) FROM products WHERE is_active=1 AND stock>0 AND stock<=5")->fetchColumn();
$productsOutStock= $db->query("SELECT COUNT(*) FROM products WHERE is_active=1 AND stock=0")->fetchColumn();

// ── Repairs ───────────────────────────────────────────────
$repairsTotal   = $db->query("SELECT COUNT(*) FROM repairs")->fetchColumn();
$repairsPending = $db->query("SELECT COUNT(*) FROM repairs WHERE status IN ('submitted','diagnosed')")->fetchColumn();
$repairsActive  = $db->query("SELECT COUNT(*) FROM repairs WHERE status='in_progress'")->fetchColumn();

$repairRevenue  = $db->query(
    "SELECT COALESCE(SUM(final_price),0) FROM repairs WHERE status='delivered'"
)->fetchColumn();

// ── Monthly revenue chart (last 6 months) ─────────────────
$monthlyStmt = $db->query(
    "SELECT DATE_FORMAT(created_at,'%Y-%m') as month,
            COUNT(*) as orders,
            COALESCE(SUM(total),0) as revenue
     FROM orders WHERE status NOT IN ('cancelled')
     AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY DATE_FORMAT(created_at,'%Y-%m')
     ORDER BY month ASC"
);
$monthly = $monthlyStmt->fetchAll();

// ── Top products (by order frequency) ────────────────────
$topStmt = $db->query(
    "SELECT p.name, p.category, p.price,
            COUNT(oi.id) as sold_count,
            SUM(oi.quantity) as total_qty
     FROM order_items oi
     JOIN products p ON oi.product_id=p.id
     JOIN orders o ON oi.order_id=o.id
     WHERE o.status NOT IN ('cancelled')
     GROUP BY oi.product_id
     ORDER BY total_qty DESC LIMIT 5"
);
$topProducts = $topStmt->fetchAll();

// ── Low-stock alerts ──────────────────────────────────────
$alertsStmt = $db->query(
    "SELECT id,name,category,stock FROM products WHERE is_active=1 AND stock<=5 ORDER BY stock ASC LIMIT 10"
);
$lowStockAlerts = $alertsStmt->fetchAll();

// ── Recent orders ─────────────────────────────────────────
$recentStmt = $db->query(
    "SELECT o.id,o.order_number,o.total,o.status,o.created_at,
            COALESCE(u.name, o.guest_name) as client_name
     FROM orders o LEFT JOIN users u ON o.user_id=u.id
     ORDER BY o.created_at DESC LIMIT 10"
);
$recentOrders = $recentStmt->fetchAll();

// ── Recent repairs ────────────────────────────────────────
$recentRepairs = $db->query(
    "SELECT id,repair_number,client_name,device_type,status,created_at
     FROM repairs ORDER BY created_at DESC LIMIT 10"
)->fetchAll();

json_ok([
    'revenue' => [
        'total'   => (float)$revTotal,
        'today'   => (float)$revToday,
        'week'    => (float)$revWeek,
        'month'   => (float)$revMonth,
        'repairs' => (float)$repairRevenue,
    ],
    'orders' => [
        'total'     => (int)$ordersTotal,
        'pending'   => (int)$ordersPending,
        'confirmed' => (int)$ordersConfirm,
        'shipped'   => (int)$ordersShipped,
    ],
    'users' => [
        'total'   => (int)$usersTotal,
        'new'     => (int)$usersNew,
    ],
    'products' => [
        'total'     => (int)$productsTotal,
        'low_stock' => (int)$productsLowStock,
        'out_stock' => (int)$productsOutStock,
    ],
    'repairs' => [
        'total'   => (int)$repairsTotal,
        'pending' => (int)$repairsPending,
        'active'  => (int)$repairsActive,
    ],
    'monthly_revenue' => $monthly,
    'top_products'    => $topProducts,
    'low_stock_alerts'=> $lowStockAlerts,
    'recent_orders'   => $recentOrders,
    'recent_repairs'  => $recentRepairs,
]);
