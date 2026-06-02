<?php
require_once __DIR__ . '/config.php';
$_SESSION['is_admin'] = false;
header('Location: admin_login.php');
exit;
