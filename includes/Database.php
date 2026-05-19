<?php
/**
 * OMNI Database – Classe de connexion PDO sécurisée
 */

require_once __DIR__ . '/../config.php';

class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            try {
                $dsn = sprintf(
                    'mysql:host=%s;dbname=%s;charset=%s',
                    DB_HOST, DB_NAME, DB_CHARSET
                );
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
                ]);
            } catch (PDOException $e) {
                error_log('DB Connection Error: ' . $e->getMessage());
                http_response_code(503);
                die(json_encode(['error' => 'Service temporairement indisponible']));
            }
        }
        return self::$instance;
    }

    // Requête préparée avec paramètres
    public static function query(string $sql, array $params = []): PDOStatement {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    // Récupérer une seule ligne
    public static function fetchOne(string $sql, array $params = []): ?array {
        return self::query($sql, $params)->fetch() ?: null;
    }

    // Récupérer toutes les lignes
    public static function fetchAll(string $sql, array $params = []): array {
        return self::query($sql, $params)->fetchAll();
    }

    // Insérer et retourner l'ID
    public static function insert(string $sql, array $params = []): string {
        self::query($sql, $params);
        return self::getInstance()->lastInsertId();
    }

    // Début de transaction
    public static function beginTransaction(): void {
        self::getInstance()->beginTransaction();
    }

    // Commit
    public static function commit(): void {
        self::getInstance()->commit();
    }

    // Rollback
    public static function rollback(): void {
        self::getInstance()->rollBack();
    }
}
