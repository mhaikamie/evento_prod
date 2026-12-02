<?php
require_once __DIR__ . '/includes/data.php';

unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['auth_version']);
session_regenerate_id(true);

header('Location: login.php?logout=1');
exit;
