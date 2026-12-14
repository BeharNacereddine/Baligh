<?php
require_once 'config.php';
startSession();
$savedLang = $_SESSION['lang'] ?? 'ar';
session_destroy();
header('Location: index.php?lang=' . $savedLang);
exit;
