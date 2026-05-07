<?php
require_once '../includes/config.php';
requireLogin();
$db = db(); $uid = myId();
$action = $_POST['action'] ?? '';

if ($action === 'dark') {
    $current = (int)($_SESSION['dark_mode'] ?? 0);
    $new = $current ? 0 : 1;
    $_SESSION['dark_mode'] = $new;
    $db->query("UPDATE users SET dark_mode=$new WHERE id=$uid");
    $redirect = $_POST['redirect'] ?? '';
    if ($redirect) { header('Location: '.$redirect); exit; }
    echo json_encode(['dark'=>$new]);
    exit;
}

if ($action === 'lang') {
    $lang = $_POST['lang'] === 'sw' ? 'sw' : 'en';
    $_SESSION['lang'] = $lang;
    $db->query("UPDATE users SET language='$lang' WHERE id=$uid");
    $redirect = $_POST['redirect'] ?? '';
    header('Location: '.($redirect ?: BASE_URL));
    exit;
}

header('Location: '.BASE_URL);
