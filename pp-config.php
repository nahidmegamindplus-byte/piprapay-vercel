<?php
// Vercel modification (Nahid): config comes from environment variables,
// because Vercel's filesystem is read-only and the installer cannot write this file.
// Set in Vercel Project > Settings > Environment Variables:
// DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME, DB_PREFIX (optional), DB_SSL (optional, "true")
$db_host   = getenv('DB_HOST') ?: '';
$db_port   = getenv('DB_PORT') ?: '3306';
$db_user   = getenv('DB_USER') ?: '';
$db_pass   = getenv('DB_PASS') ?: '';
$db_name   = getenv('DB_NAME') ?: '';
$db_prefix = getenv('DB_PREFIX') ?: 'pp_';
