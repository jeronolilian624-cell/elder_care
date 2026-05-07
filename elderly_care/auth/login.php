<?php
require_once '../includes/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ../index.php'); exit; }

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role     = $_POST['role'] ?? 'family';

if (!$email || !$password) { header('Location: ../index.php?err=empty'); exit; }

$db   = db();
$stmt = $db->prepare("SELECT * FROM users WHERE email=? AND role=? AND is_active=1 LIMIT 1");
$stmt->bind_param('ss', $email, $role);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($user && password_verify($password, $user['password'])) {
    $_SESSION['uid']   = $user['id'];
    $_SESSION['name']  = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role']  = $user['role'];
    $db->query("UPDATE users SET last_login=NOW() WHERE id={$user['id']}");
    logAct($user['id'], 'Login', 'Logged in');
    header("Location: ../{$user['role']}/dashboard.php");
    exit;
}
header('Location: ../index.php?err=invalid&role='.$role);
exit;
