<?php
require_once __DIR__ . '/config.php';

$user = current_user();
redirect($user ? role_home($user['role'] ?? 'customer') : BASE_URL . 'login.php');
