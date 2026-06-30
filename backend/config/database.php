<?php
/**
 * Database Configuration and Connection
 *
 * Manages SQLite database connection and initialization
 */

class Database {
    private static ?PDO $instance = null;
    private const DB_PATH = __DIR__ . '/../database/devrewind.db';
    private const INIT_SQL_PATH = __DIR__ . '/../database/init.sql';

    /**
     * Get PDO instance (Singleton pattern)
     */
    public static function getInstance(): PDO {
        if (self::$instance === null) {
            self::connect();
        }
        return self::$instance;
    }

    /**
     * Establish database connection and initialize if needed
     */
    private static function connect(): void {
        try {
            $dbExists = file_exists(self::DB_PATH);

            // Create database directory if it doesn't exist
            $dbDir = dirname(self::DB_PATH);
            if (!is_dir($dbDir)) {
                mkdir($dbDir, 0755, true);
            }

            // Connect to SQLite database
            self::$instance = new PDO('sqlite:' . self::DB_PATH);
            self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

            // Enable foreign keys
            self::$instance->exec('PRAGMA foreign_keys = ON;');

            // Initialize database schema if new database
            if (!$dbExists) {
                self::initializeSchema();
            }
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Database connection failed']);
            exit;
        }
    }

    /**
     * Initialize database schema from SQL file
     */
    private static function initializeSchema(): void {
        try {
            $sql = file_get_contents(self::INIT_SQL_PATH);
            if ($sql === false) {
                throw new Exception('Cannot read init.sql file');
            }

            self::$instance->exec($sql);
            error_log('Database schema initialized successfully');
        } catch (Exception $e) {
            error_log('Schema initialization failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Prevent cloning of the instance
     */
    private function __clone() {}

    /**
     * Prevent unserialization of the instance
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}
