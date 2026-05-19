-- ============================================================
-- MAROC PC — DATABASE: youness
-- Engine: MySQL 8+  |  Charset: utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS youness
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE youness;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(120)  NOT NULL,
  email       VARCHAR(180)  NOT NULL UNIQUE,
  password    VARCHAR(255)  NOT NULL,
  phone       VARCHAR(25),
  address     TEXT,
  city        VARCHAR(100)  DEFAULT 'Casablanca',
  avatar      VARCHAR(255),
  role        ENUM('client','admin') NOT NULL DEFAULT 'client',
  is_active   TINYINT(1)    NOT NULL DEFAULT 1,
  created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_email (email),
  INDEX idx_role  (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: products
-- ============================================================
CREATE TABLE IF NOT EXISTS products (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(200)  NOT NULL,
  slug           VARCHAR(220)  NOT NULL UNIQUE,
  category       ENUM('laptop','desktop','gpu','monitor','peripheral','component','smartphone','tablet') NOT NULL,
  price          DECIMAL(10,2) NOT NULL,
  original_price DECIMAL(10,2) DEFAULT NULL,
  stock          INT UNSIGNED  NOT NULL DEFAULT 0,
  description    TEXT,
  specs          JSON,
  image_emoji    VARCHAR(10)   DEFAULT '🖥️',
  badge          ENUM('new','hot','promo','low') DEFAULT NULL,
  is_active      TINYINT(1)    NOT NULL DEFAULT 1,
  views          INT UNSIGNED  NOT NULL DEFAULT 0,
  created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_category (category),
  INDEX idx_badge    (badge),
  INDEX idx_active   (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: orders
-- ============================================================
CREATE TABLE IF NOT EXISTS orders (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number  VARCHAR(20)   NOT NULL UNIQUE,
  user_id       INT UNSIGNED  DEFAULT NULL,
  guest_name    VARCHAR(120)  DEFAULT NULL,
  guest_email   VARCHAR(180)  DEFAULT NULL,
  status        ENUM('pending','confirmed','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  subtotal      DECIMAL(10,2) NOT NULL DEFAULT 0,
  shipping_fee  DECIMAL(10,2) NOT NULL DEFAULT 0,
  total         DECIMAL(10,2) NOT NULL DEFAULT 0,
  address       TEXT          NOT NULL,
  city          VARCHAR(100)  NOT NULL DEFAULT 'Casablanca',
  phone         VARCHAR(25)   NOT NULL,
  notes         TEXT,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_user_id (user_id),
  INDEX idx_status  (status),
  INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: order_items
-- ============================================================
CREATE TABLE IF NOT EXISTS order_items (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id       INT UNSIGNED  NOT NULL,
  product_id     INT UNSIGNED  DEFAULT NULL,
  product_name   VARCHAR(200)  NOT NULL,
  product_price  DECIMAL(10,2) NOT NULL,
  quantity       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  subtotal       DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
  INDEX idx_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: repairs
-- ============================================================
CREATE TABLE IF NOT EXISTS repairs (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  repair_number     VARCHAR(20)   NOT NULL UNIQUE,
  user_id           INT UNSIGNED  DEFAULT NULL,
  client_name       VARCHAR(120)  NOT NULL,
  client_email      VARCHAR(180),
  client_phone      VARCHAR(25)   NOT NULL,
  device_type       ENUM('pc','laptop','tablet','smartphone','monitor','printer','console','other') NOT NULL,
  brand             VARCHAR(100),
  model             VARCHAR(100),
  issue_type        ENUM('hardware','software','screen','battery','keyboard','virus','performance','water_damage','other') NOT NULL,
  issue_description TEXT          NOT NULL,
  urgency           ENUM('normal','urgent','express') NOT NULL DEFAULT 'normal',
  status            ENUM('submitted','diagnosed','awaiting_approval','in_progress','waiting_parts','ready','delivered','cancelled') NOT NULL DEFAULT 'submitted',
  estimated_price   DECIMAL(10,2) DEFAULT NULL,
  final_price       DECIMAL(10,2) DEFAULT NULL,
  technician_notes  TEXT,
  appointment_date  DATETIME      DEFAULT NULL,
  pickup_address    TEXT,
  created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_user_id (user_id),
  INDEX idx_status  (status),
  INDEX idx_device  (device_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: sessions
-- ============================================================
CREATE TABLE IF NOT EXISTS sessions (
  token       VARCHAR(128) NOT NULL PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  ip          VARCHAR(45),
  user_agent  TEXT,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at  DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user (user_id),
  INDEX idx_exp  (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SEED: Admin user  (password: Admin2026!)
-- Run: php -r "echo password_hash('Admin2026!', PASSWORD_BCRYPT, ['cost'=>12]);"
-- and replace the hash below, OR just run setup.php
-- ============================================================
INSERT IGNORE INTO users (name, email, password, role, is_active)
VALUES ('Admin Youness', 'admin@marocpc.ma',
        '$2y$12$HqcABWeV0TF710pHcjS/4.XPzZb9izP8Nc5M0PlnE0PkJRwlTcx42', 'admin', 1);

-- ============================================================
-- SEED: Products
-- ============================================================
INSERT IGNORE INTO products
  (name, slug, category, price, original_price, stock, description, image_emoji, badge)
VALUES
  -- Laptops
  ('ASUS ROG Zephyrus G14 2025','asus-rog-zephyrus-g14','laptop',18999.00,22000.00,8,'AMD Ryzen 9 HX370 • RTX 4060 8GB • 32GB DDR5 • 1TB NVMe — Gaming ultime en format compact 14"','💻','hot'),
  ('Lenovo ThinkPad X1 Carbon Gen12','lenovo-thinkpad-x1-carbon','laptop',22500.00,NULL,5,'Intel Core Ultra 7 165H • 32GB LPDDR5 • 1TB SSD PCIe G4 • Écran OLED 2.8K 120Hz','💻','new'),
  ('HP Victus 16 Gaming','hp-victus-16','laptop',9999.00,12500.00,12,'AMD Ryzen 5 7535HS • RTX 4060 • 16GB • 512GB SSD — Rapport qualité-prix imbattable','💻','promo'),
  ('MacBook Pro M4 Pro 14"','macbook-pro-m4','laptop',26999.00,NULL,4,'Apple M4 Pro 14-core • 24GB RAM unifiée • 512GB SSD — Pour le montage vidéo pro','💻','new'),
  ('Dell XPS 15 OLED','dell-xps-15','laptop',19500.00,21000.00,6,'Intel i9-14900H • RTX 4060M • OLED 3.5K 120Hz • 32GB DDR5','💻','promo'),
  -- Desktops
  ('PC Gaming Custom BEAST X','pc-gaming-beast-x','desktop',27999.00,NULL,3,'Intel i9-14900KF • RTX 4080 16GB • 64GB DDR5 6000MHz • 2TB NVMe — Le monstre absolu','🖥️','hot'),
  ('PC Gamer MID-RANGE Pro','pc-gamer-mid','desktop',13500.00,NULL,7,'Intel i7-14700K • RTX 4070 Ti • 32GB DDR5 • 1TB SSD — Gaming 1440p parfait','🖥️','new'),
  ('PC Bureautique Pro Elite','pc-bureau-elite','desktop',6500.00,NULL,15,'Intel i5-13400 • 16GB DDR4 • 512GB SSD — Performant, silencieux, fiable','🖥️','new'),
  -- GPUs
  ('NVIDIA GeForce RTX 4090 Founders','rtx-4090','gpu',12999.00,NULL,2,'24GB GDDR6X • 16384 CUDA • DLSS 3.5 • Ray Tracing Ada — La reine incontestée','🎮','hot'),
  ('NVIDIA GeForce RTX 4070 Ti SUPER','rtx-4070-ti-super','gpu',7500.00,NULL,7,'16GB GDDR6X • DLSS 3 • Gaming 4K ultra fluide, rendu créatif IA','🎮','hot'),
  ('NVIDIA GeForce RTX 4060','rtx-4060','gpu',4200.00,4800.00,10,'8GB GDDR6 • DLSS 3 • Frame Gen — Excellent 1080p gaming à prix raisonnable','🎮','promo'),
  ('AMD Radeon RX 7800 XT','rx-7800-xt','gpu',4900.00,NULL,8,'16GB GDDR6 • AMD FSR 3.1 • 1440p natif sans compromis','🎮','new'),
  -- Monitors
  ('Samsung Odyssey OLED G8 34"','samsung-oled-g8','monitor',6500.00,7500.00,4,'3440×1440 • 175Hz • OLED • 0.03ms — Expérience immersive totale','🖥️','hot'),
  ('LG UltraGear 27" QHD 240Hz','lg-ultragear-27','monitor',4200.00,NULL,6,'2560×1440 • 240Hz • 1ms • G-Sync — Pour les joueurs compétitifs','🖥️','new'),
  ('ASUS ProArt PA32UCG 32"','asus-proart-32','monitor',9800.00,11000.00,3,'4K 120Hz • HDR1000 Mini-LED • Pantone • DCI-P3 99% — Écran créatif ultime','🖥️','promo'),
  -- Peripherals
  ('Clavier HyperX Alloy Origins 65','hyperx-alloy-65','peripheral',1200.00,NULL,20,'HyperX Red switches • RGB par touche • Format 65% compact travel','⌨️','new'),
  ('Souris Logitech G Pro X Superlight 2','logitech-gpro-x2','peripheral',1299.00,NULL,18,'HERO 25K • 60g • Blanc/Noir • Parfaite pour FPS compétitif','🖱️','hot'),
  ('Casque SteelSeries Arctis Nova Pro','steelseries-arctis-nova','peripheral',2400.00,NULL,9,'Hi-Res • ANC actif • Recharge rapide • PC + Console — Audio de référence','🎧','new'),
  ('Tapis Corsair MM700 RGB XL','corsair-mm700','peripheral',1100.00,NULL,14,'940×400mm • RGB périphérique • Surface Speed/Control — Pour toute la config','🖱️','new'),
  -- Components
  ('SSD Samsung 990 Pro 2TB','samsung-990-pro','component',2100.00,NULL,25,'PCIe 4.0 NVMe • 7450/6900 MB/s • Parfait OS + jeux','💾','new'),
  ('RAM Corsair Dominator Titanium 64GB','corsair-dominator-64','component',2800.00,NULL,10,'DDR5-6400 • RGB • Aluminium forgé — Pour le workstation ultime','💾','new'),
  ('Ventirad Noctua NH-D15 Chromax','noctua-nh-d15','component',900.00,NULL,12,'Dual-tower • Silencieux • Compatible toutes plateformes AM5/LGA1700','🌀','new'),
  -- Smartphones
  ('iPhone 16 Pro Max 256GB','iphone-16-pro-max','smartphone',18999.00,NULL,5,'A18 Pro • Titane • Caméra 48MP • USB-C 3.2 Gen 2 — Le meilleur iPhone','📱','hot'),
  ('Samsung Galaxy S25 Ultra','samsung-s25-ultra','smartphone',17500.00,NULL,7,'Snapdragon 8 Elite • 200MP • S-Pen intégré • Galaxy AI — Bête à part','📱','new'),
  ('Google Pixel 9 Pro XL','pixel-9-pro-xl','smartphone',15999.00,17000.00,4,'Tensor G4 • 50MP • IA native Google — Photo & vidéo pro','📱','promo'),
  -- Tablets
  ('iPad Pro M4 13" 256GB','ipad-pro-m4','tablet',15999.00,NULL,4,'Puce M4 • OLED Ultra Retina XDR • Wi-Fi 6E • Face ID — Pro ultime','📱','new'),
  ('Samsung Galaxy Tab S9 Ultra','galaxy-tab-s9-ultra','tablet',9999.00,11500.00,6,'14.6" OLED 120Hz • Snapdragon 8 Gen 2 • S-Pen inclus • 512GB','📱','promo');

-- ============================================================
-- VIEW: monthly revenue (helper for dashboard)
-- ============================================================
CREATE OR REPLACE VIEW v_monthly_revenue AS
SELECT
  DATE_FORMAT(created_at, '%Y-%m') AS month,
  COUNT(*)                          AS order_count,
  SUM(total)                        AS revenue
FROM orders
WHERE status NOT IN ('cancelled','pending')
GROUP BY DATE_FORMAT(created_at, '%Y-%m')
ORDER BY month DESC;
