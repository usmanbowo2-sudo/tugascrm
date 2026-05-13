<?php
require_once __DIR__ . '/config.php';

$user = require_login();
redirect(role_home($user['role'] ?? 'customer', $_GET['page'] ?? 'dashboard'));
