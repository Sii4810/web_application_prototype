<?php
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/auth_check.php';
start_secure_session();
(new AuthController($conn))->logout();
header('Location: login.php');
exit;