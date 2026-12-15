<?php
// Vercel entry point: DB-backed sessions (serverless instances share no /tmp),
// then forward every request to PipraPay's front controller.
if (getenv('DB_HOST')) {
    try {
        $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
        if (getenv('DB_SSL') === 'true' && defined('PDO::MYSQL_ATTR_SSL_CA')) {
            foreach (['/etc/ssl/certs/ca-certificates.crt','/etc/pki/tls/certs/ca-bundle.crt','/etc/ssl/cert.pem'] as $ca) {
                if (file_exists($ca)) { $opts[PDO::MYSQL_ATTR_SSL_CA] = $ca; break; }
            }
            $opts[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
        $GLOBALS['pp_session_pdo'] = new PDO(
            'mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4',
            getenv('DB_USER'), getenv('DB_PASS'), $opts
        );
        $GLOBALS['pp_session_table'] = (getenv('DB_PREFIX') ?: 'pp_') . 'sessions';
        $GLOBALS['pp_session_pdo']->exec("CREATE TABLE IF NOT EXISTS `{$GLOBALS['pp_session_table']}` (id VARCHAR(128) NOT NULL PRIMARY KEY, data MEDIUMTEXT, updated_at INT NOT NULL)");
        session_set_save_handler(
            function () { return true; },
            function () { return true; },
            function ($id) {
                $st = $GLOBALS['pp_session_pdo']->prepare("SELECT data FROM `{$GLOBALS['pp_session_table']}` WHERE id = ?");
                $st->execute([$id]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                return $row ? (string) $row['data'] : '';
            },
            function ($id, $data) {
                $st = $GLOBALS['pp_session_pdo']->prepare("INSERT INTO `{$GLOBALS['pp_session_table']}` (id, data, updated_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)");
                return $st->execute([$id, $data, time()]);
            },
            function ($id) {
                $st = $GLOBALS['pp_session_pdo']->prepare("DELETE FROM `{$GLOBALS['pp_session_table']}` WHERE id = ?");
                return $st->execute([$id]);
            },
            function ($max) {
                $st = $GLOBALS['pp_session_pdo']->prepare("DELETE FROM `{$GLOBALS['pp_session_table']}` WHERE updated_at < ?");
                return $st->execute([time() - $max]);
            },
            true
        );
    } catch (Throwable $e) {
        @mkdir('/tmp/pp-sessions', 0777, true);
        session_save_path('/tmp/pp-sessions');
    }
} else {
    @mkdir('/tmp/pp-sessions', 0777, true);
    session_save_path('/tmp/pp-sessions');
}
session_set_cookie_params(['path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
chdir(__DIR__ . '/..');
$_GET['page'] = trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
require __DIR__ . '/../index.php';
