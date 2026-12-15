<?php
// One-time setup for Vercel: imports db.sql and creates the admin + brand.
// Protected by SETUP_TOKEN env var. Usage: /setup?token=YOUR_TOKEN
$token = getenv('SETUP_TOKEN') ?: '';
if ($token === '' || !hash_equals($token, $_GET['token'] ?? '')) {
    http_response_code(403);
    exit('SETUP_TOKEN env var set kore ?token= diye asun.');
}
define('PipraPay_INIT', true);
chdir(__DIR__ . '/..');
require __DIR__ . '/../pp-config.php';
if (!$db_host || !$db_name || !$db_user) {
    exit('Age Vercel-e DB_HOST, DB_USER, DB_PASS, DB_NAME env var bosan, tarpor redeploy korun.');
}
$dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4";
$opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
if (getenv('DB_SSL') === 'true' && defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
    foreach (['/etc/ssl/certs/ca-certificates.crt','/etc/pki/tls/certs/ca-bundle.crt','/etc/ssl/cert.pem'] as $ca) { if (file_exists($ca)) { $opts[PDO::MYSQL_ATTR_SSL_CA] = $ca; break; } }
    $opts[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
}
try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $opts);
    $exists = $pdo->query("SHOW TABLES LIKE '{$db_prefix}admin'")->fetch();
    if ($exists) {
        $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM `{$db_prefix}admin`")->fetchColumn();
        if ($adminCount > 0) { exit('Database already setup. Login page-e jan: /login'); }
        // Partial import cleanup: drop leftover tables and re-import cleanly.
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($pdo->query("SHOW TABLES LIKE '{$db_prefix}%'")->fetchAll(PDO::FETCH_COLUMN) as $tbl) {
            $pdo->exec("DROP TABLE IF EXISTS `$tbl`");
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    }
    $sql = file_get_contents(__DIR__ . '/../pp-content/pp-install/db.sql');
    if ($db_prefix !== 'pp_') $sql = str_replace('pp_', $db_prefix, $sql);
    // TiDB compatibility: AUTO_INCREMENT must be declared at CREATE TABLE time.
    $sql = str_replace('`id` int(11) NOT NULL,', '`id` int(11) NOT NULL AUTO_INCREMENT,', $sql);
    $sql = preg_replace('/ALTER TABLE `[^`]+`\s+MODIFY `id`[^;]*;/s', '', $sql);
    foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $q) { if ($q !== '') $pdo->exec($q); }
    require __DIR__ . '/../pp-content/pp-include/pp-functions.php';
    $name  = getenv('ADMIN_NAME') ?: 'Nahid';
    $email = getenv('ADMIN_EMAIL') ?: 'amanahdigital.help@gmail.com';
    $user  = getenv('ADMIN_USER') ?: 'nahid';
    $pass  = getenv('ADMIN_PASS') ?: '';
    if ($pass === '') exit('Tables imported. Ekhon ADMIN_PASS env var bosiye abar ei page khulun admin banate.');
    $a_id = generateItemID(); $brand_id = generateItemID(); $now = date('Y-m-d H:i:s');
    insertData($db_prefix.'admin', ['a_id','full_name','username','email','password','temp_password','created_date','updated_date'],
        [$a_id,$name,$user,$email,password_hash($pass,PASSWORD_BCRYPT),'--',$now,$now]);
    insertData($db_prefix.'permission', ['brand_id','a_id','permission','created_date','updated_date'],
        [$brand_id,$a_id,json_encode(permissionSchema()),$now,$now]);
    insertData($db_prefix.'brands', ['brand_id','created_date','updated_date'], [$brand_id,$now,$now]);
    insertData($db_prefix.'currency', ['brand_id','code','symbol','created_date','updated_date'], [$brand_id,'BDT','৳',$now,$now]);
    echo 'Setup complete. Ekhon /login page-e giye login korun. SETUP_TOKEN env var muche felun.';
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Setup error: ' . htmlspecialchars($e->getMessage());
}
