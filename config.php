<?php
/**
 * MAROC PC – Configuration Centrale (OMNI Database)
 * Toutes les informations modifiables ici sans toucher au code
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'omni');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ─── Site ──────────────────────────────────────────────────────────────────
define('SITE_NAME',    'Maroc PC');
define('SITE_URL',     'https://marocpc.ma');
define('SITE_VERSION', '1.0.0');
define('SITE_LANGS',   ['fr','en','ar','es']);
define('DEFAULT_LANG', 'fr');

// ─── Paiement ──────────────────────────────────────────────────────────────
define('PREMIUM_PRICE',        300);
define('DISCORD_ADDON_PRICE',  100);
define('CURRENCY',             'DH');

// ─── Livraison ─────────────────────────────────────────────────────────────
define('DELIVERY_CASA',        20);
define('DELIVERY_MAROC',       30);
define('DELIVERY_INTERNATIONAL', 300);
define('DELIVERY_EXPRESS_CASA', 10);
define('DELIVERY_EXPRESS_MAROC', 20);
define('DELIVERY_EXPRESS_INTL', 100);

// ─── SAV ───────────────────────────────────────────────────────────────────
define('SAV_DAYS_MAROC', 7);
define('SAV_DAYS_INTL',  15);

// ─── Sécurité ──────────────────────────────────────────────────────────────
define('CSRF_TOKEN_LENGTH', 32);
define('SESSION_LIFETIME',  3600);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION',  900);

// ─── Uploads ───────────────────────────────────────────────────────────────
define('UPLOAD_MAX_SIZE', 10 * 1024 * 1024); // 10MB
define('UPLOAD_ALLOWED_TYPES', ['image/jpeg','image/png','image/webp','image/gif']);
define('UPLOAD_PATH', __DIR__ . '/uploads/');
