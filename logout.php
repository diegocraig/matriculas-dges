<?php
require_once __DIR__ . '/config.php';
session_name(SESSION_NM);
session_start();
session_destroy();
header('Location: /matriculas/login.php');
exit;
