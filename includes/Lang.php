<?php
/**
 * OMNI – Language Manager
 */
class Lang {
    private static array $strings = [];
    private static string $current = 'fr';

    public static function load(string $lang = 'fr'): void {
        $allowed = ['fr','en','ar','es'];
        $lang = in_array($lang, $allowed) ? $lang : 'fr';
        self::$current = $lang;
        $file = __DIR__ . '/../languages/' . $lang . '.php';
        if (file_exists($file)) {
            self::$strings = require $file;
        }
    }

    public static function get(string $key, array $replace = []): string {
        $str = self::$strings[$key] ?? $key;
        foreach ($replace as $k => $v) {
            $str = str_replace(':' . $k, $v, $str);
        }
        return $str;
    }

    public static function current(): string {
        return self::$current;
    }

    public static function isRtl(): bool {
        return self::$current === 'ar';
    }

    public static function fromRequest(): string {
        // 1. URL param
        if (isset($_GET['lang'])) return $_GET['lang'];
        // 2. Session
        if (isset($_SESSION['lang'])) return $_SESSION['lang'];
        // 3. Cookie
        if (isset($_COOKIE['mpc_lang'])) return $_COOKIE['mpc_lang'];
        // 4. Browser
        $accept = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'fr';
        $primary = substr($accept, 0, 2);
        return in_array($primary, ['fr','en','ar','es']) ? $primary : 'fr';
    }
}

// Helper function
function __t(string $key, array $replace = []): string {
    return Lang::get($key, $replace);
}
