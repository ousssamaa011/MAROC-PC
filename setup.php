<?php
// setup.php — Run ONCE to create admin & hash password
// Access: http://localhost:8000/setup.php
// DELETE this file after setup!

require_once __DIR__ . '/config/db.php';

$adminEmail    = 'admin@marocpc.ma';
$adminPassword = 'Admin2026!';
$hash = password_hash($adminPassword, PASSWORD_BCRYPT, ['cost' => 12]);

$db = DB::get();

// Create tables if they don't exist
$db->exec("
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(191) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  address TEXT DEFAULT NULL,
  city VARCHAR(60) DEFAULT 'Casablanca',
  avatar VARCHAR(255) DEFAULT NULL,
  role ENUM('client','admin') DEFAULT 'client',
  is_active TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL,
  category VARCHAR(50) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  original_price DECIMAL(10,2) DEFAULT NULL,
  stock INT DEFAULT 0,
  description TEXT DEFAULT NULL,
  specs JSON DEFAULT NULL,
  image_emoji VARCHAR(10) DEFAULT '🖥️',
  badge ENUM('new','hot','promo','low') DEFAULT NULL,
  views INT DEFAULT 0,
  is_active TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(20) NOT NULL UNIQUE,
  user_id INT DEFAULT NULL,
  guest_name VARCHAR(100) DEFAULT NULL,
  guest_email VARCHAR(191) DEFAULT NULL,
  status ENUM('pending','confirmed','processing','shipped','delivered','cancelled') DEFAULT 'pending',
  subtotal DECIMAL(10,2) DEFAULT 0,
  shipping_fee DECIMAL(10,2) DEFAULT 0,
  total DECIMAL(10,2) DEFAULT 0,
  address TEXT DEFAULT NULL,
  city VARCHAR(60) DEFAULT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  notes TEXT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT DEFAULT NULL,
  product_name VARCHAR(255) NOT NULL,
  product_price DECIMAL(10,2) NOT NULL,
  quantity INT DEFAULT 1,
  subtotal DECIMAL(10,2) DEFAULT 0,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS repairs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  repair_number VARCHAR(20) NOT NULL UNIQUE,
  user_id INT DEFAULT NULL,
  client_name VARCHAR(100) NOT NULL,
  client_email VARCHAR(191) DEFAULT NULL,
  client_phone VARCHAR(30) NOT NULL,
  device_type VARCHAR(30) NOT NULL,
  brand VARCHAR(50) DEFAULT NULL,
  model VARCHAR(80) DEFAULT NULL,
  issue_type VARCHAR(50) DEFAULT NULL,
  issue_description TEXT NOT NULL,
  urgency ENUM('normal','urgent','express') DEFAULT 'normal',
  status ENUM('submitted','diagnosed','awaiting_approval','in_progress','waiting_parts','ready','delivered','cancelled') DEFAULT 'submitted',
  estimated_price DECIMAL(10,2) DEFAULT NULL,
  final_price DECIMAL(10,2) DEFAULT NULL,
  technician_notes TEXT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// Delete old admin if exists, then insert fresh
$check = $db->prepare('SELECT id FROM users WHERE email = ?');
$check->execute([$adminEmail]);
if ($check->fetch()) {
    $db->prepare('UPDATE users SET password=?, role=?, is_active=1, name=? WHERE email=?')
       ->execute([$hash, 'admin', 'Admin MarocPC', $adminEmail]);
} else {
    $db->prepare('INSERT INTO users (name, email, password, role, is_active) VALUES (?,?,?,?,1)')
       ->execute(['Admin MarocPC', $adminEmail, $hash, 'admin']);
}

// Insert demo products if none exist
$productCount = $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
if ($productCount == 0) {
    $products = [
        ['ASUS ROG Strix G15', 'asus-rog-strix-g15', 'laptop', 12999, 14500, 8, 'Laptop gaming haute performance avec RTX 4060', '💻', 'hot'],
        ['MSI Katana GF66', 'msi-katana-gf66', 'laptop', 9499, 10999, 12, 'Laptop gaming 15.6" FHD 144Hz i7-12700H', '💻', 'new'],
        ['RTX 4070 Ti Super', 'rtx-4070-ti-super', 'gpu', 8999, null, 5, 'NVIDIA GeForce RTX 4070 Ti Super 16GB GDDR6X', '🎮', 'hot'],
        ['Samsung Odyssey G5', 'samsung-odyssey-g5', 'monitor', 3499, 3999, 15, 'Moniteur gaming 27" QHD 165Hz curved', '🖥️', 'promo'],
        ['Logitech G Pro X', 'logitech-g-pro-x', 'peripheral', 1299, null, 20, 'Casque gaming sans fil avec microphone Blue VO!CE', '🎧', 'new'],
        ['AMD Ryzen 7 7800X3D', 'amd-ryzen-7-7800x3d', 'component', 4299, null, 10, 'Processeur gaming ultime avec 3D V-Cache', '⚡', null],
        ['iPhone 15 Pro Max', 'iphone-15-pro-max', 'smartphone', 16999, 17999, 3, 'Apple iPhone 15 Pro Max 256GB Titane Naturel', '📱', 'hot'],
        ['iPad Air M2', 'ipad-air-m2', 'tablet', 8499, 8999, 7, 'Apple iPad Air M2 11" 128GB WiFi', '📱', 'new'],
        ['Corsair K70 RGB', 'corsair-k70-rgb', 'peripheral', 1899, 2199, 18, 'Clavier mécanique Cherry MX Red RGB', '⌨️', 'promo'],
        ['WD Black SN850X 2TB', 'wd-black-sn850x-2tb', 'component', 1999, 2499, 25, 'SSD NVMe Gen4 2TB lecture 7300 MB/s', '💾', null],
    ];
    $stmt = $db->prepare('INSERT INTO products (name,slug,category,price,original_price,stock,description,image_emoji,badge) VALUES (?,?,?,?,?,?,?,?,?)');
    foreach ($products as $p) {
        $stmt->execute($p);
    }
}

echo "<!DOCTYPE html><html lang='fr' data-theme='dark'><head><meta charset='UTF-8'/>
<meta name='viewport' content='width=device-width, initial-scale=1.0'/>
<link rel='preconnect' href='https://fonts.googleapis.com'/>
<link href='https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap' rel='stylesheet'/>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'DM Sans',sans-serif;background:#03030C;color:#F0F0FF;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:2rem}
.card{background:#0A0A1A;border:1px solid rgba(255,255,255,0.07);border-radius:24px;padding:3rem;max-width:500px;width:100%;text-align:center}
h1{font-family:'Syne',sans-serif;font-size:2rem;margin-bottom:0.5rem}
h1 span{background:linear-gradient(135deg,#FF1744,#FF6B35);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent}
.success{display:inline-block;padding:0.5rem 1rem;background:rgba(34,197,94,0.15);color:#22c55e;border:1px solid rgba(34,197,94,0.25);border-radius:999px;font-size:0.85rem;font-weight:700;margin:1rem 0}
.info{background:#121226;border:1px solid rgba(255,255,255,0.07);border-radius:12px;padding:1.25rem;margin:1rem 0;text-align:left}
.info label{font-size:0.75rem;color:#8888AA;text-transform:uppercase;letter-spacing:0.1em;margin-bottom:0.25rem;display:block}
.info code{display:block;font-size:1.1rem;color:#00E5FF;font-weight:700;margin-top:0.25rem}
.warn{color:#FF1744;font-weight:700;margin-top:1.5rem;font-size:0.9rem}
a{color:#FF1744;text-decoration:none;font-weight:600;display:inline-block;margin-top:1rem;padding:0.75rem 2rem;background:linear-gradient(135deg,#FF1744,#FF6B35);color:white;border-radius:999px;transition:transform 0.2s}
a:hover{transform:translateY(-2px)}
</style></head><body>
<div class='card'>
<h1>✅ Setup <span>Complete</span></h1>
<div class='success'>Base de données configurée avec succès</div>
<div class='info'><label>Email Admin</label><code>$adminEmail</code></div>
<div class='info'><label>Mot de passe Admin</label><code>$adminPassword</code></div>
<div class='info'><label>Produits démo</label><code>" . ($productCount == 0 ? '10 produits ajoutés' : 'Déjà existants') . "</code></div>
<p class='warn'>⚠️ SUPPRIMEZ ce fichier après la configuration !</p>
<a href='login.php'>Aller au Login →</a>
</div>
</body></html>";
