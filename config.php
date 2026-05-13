<?php
declare(strict_types=1);

session_start();

define('APP_NAME', 'LaundryCare CRM');
define('BASE_URL', '/tugascrm/');
define('BASE_PATH', __DIR__);
define('DATA_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'data');
define('DB_HOST', 'localhost');
define('DB_NAME', 'tugascrm');
define('DB_USER', 'root');
define('DB_PASS', '');

require_once BASE_PATH . DIRECTORY_SEPARATOR . 'functions.php';

ensure_storage();
ensure_default_admin();
