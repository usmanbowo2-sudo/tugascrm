<?php
require_once __DIR__ . '/config.php';

session_destroy();
session_start();
flash('Anda telah logout.');
redirect(BASE_URL . 'login.php');
