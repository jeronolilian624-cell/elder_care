<?php
require_once 'config.php';
requireLogin();
$lang = in_array($_POST['lang']??'en',['en','sw']) ? $_POST['lang'] : 'en';
$uid = myId();
db()->query("INSERT INTO notification_preferences (user_id,language) VALUES ($uid,'$lang') ON DUPLICATE KEY UPDATE language='$lang'");
$_SESSION['lang'] = $lang;
$redirect = $_POST['redirect'] ?? '../'.myRole().'/dashboard.php';
header('Location: '.$redirect);
exit;
