<?php
/**
 * Safari CRM - Database Configuration
 * Compatible with junglesafaribharat.com existing dbc.php
 * Uses PDO for security + prepared statements
 */

// ── Database Credentials ──────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'u756683211_safari_crm');   // 👈 Change this
define('DB_USER', 'u756683211_safari_user');      // 👈 Change this
define('DB_PASS', 'bL+9Mc/b');      // 👈 Change this
define('DB_CHARSET', 'utf8mb4');

// ── App Settings ──────────────────────────────────────────────────────
define('APP_NAME', 'Safari CRM');
define('APP_URL',  'https://junglesafaribharat.com/crm');
define('TIMEZONE', 'Asia/Kolkata');

date_default_timezone_set(TIMEZONE);

// ── PDO Connection (Singleton) ────────────────────────────────────────
class Database {
    private static ?PDO $instance = null;

    public static function connect(): PDO {
        if (self::$instance === null) {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // In production: log error, don't show raw message
                error_log("DB Connection failed: " . $e->getMessage());
                die(json_encode(['success' => false, 'message' => 'Database connection failed.']));
            }
        }
        return self::$instance;
    }
}

// ── Shorthand helper ──────────────────────────────────────────────────
function db(): PDO {
    return Database::connect();
}

// ── Company Settings Helper ───────────────────────────────────────────
function getCompanySetting($key, $default = '') {
    try {
        $pdo = db();
        $stmt = $pdo->prepare("SELECT value FROM company_settings WHERE `key` = ? LIMIT 1");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        return $result ? $result['value'] : $default;
    } catch (Exception $e) {
        error_log("Error fetching company setting: " . $e->getMessage());
        return $default;
    }
}

// Cached company settings
$_COMPANY_SETTINGS = null;

function getAllCompanySettings() {
    global $_COMPANY_SETTINGS;
    if ($_COMPANY_SETTINGS === null) {
        try {
            $pdo = db();
            $stmt = $pdo->query("SELECT `key`, value FROM company_settings");
            $_COMPANY_SETTINGS = [];
            while ($row = $stmt->fetch()) {
                $_COMPANY_SETTINGS[$row['key']] = $row['value'];
            }
        } catch (Exception $e) {
            $_COMPANY_SETTINGS = [];
        }
    }
    return $_COMPANY_SETTINGS;
}

?>

/**
 * HOW TO USE WITH YOUR EXISTING dbc.php:
 * ----------------------------------------
 * If your junglesafaribharat.com already has dbc.php, you can either:
 *
 * Option A: Replace credentials above with your existing ones.
 *
 * Option B: Include your existing dbc.php and wrap it:
 *   require_once '/path/to/dbc.php';  // your existing file
 *   // Then $conn or $pdo will be available
 *
 * Option C: Just update DB_HOST, DB_NAME, DB_USER, DB_PASS above
 *           with the same values from your dbc.php
 */
