<?php
// Vercel entry point: forward every request to PipraPay's front controller.
if (getenv('VERCEL')) { @mkdir('/tmp/pp-sessions', 0777, true); session_save_path('/tmp/pp-sessions'); }
chdir(__DIR__ . '/..');
$_GET['page'] = trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
require __DIR__ . '/../index.php';
