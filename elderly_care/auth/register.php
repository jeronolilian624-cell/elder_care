<?php
require_once '../includes/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ../index.php'); exit; }

$name     = trim($_POST['full_name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$phone    = trim($_POST['phone'] ?? '');
$role     = $_POST['role'] ?? 'family';
$code     = trim($_POST['access_code'] ?? '');
$password = $_POST['password'] ?? '';
$spec     = trim($_POST['specialization'] ?? '');

// Validate
if (!$name || !$email || !$password || strlen($password) < 6) {
    header('Location: ../index.php?err=invalid_data'); exit;
}

// Check access codes
$codes = ['admin' => ADMIN_CODE, 'doctor' => DOCTOR_CODE, 'caregiver' => CAREGIVER_CODE];
if (isset($codes[$role]) && $code !== $codes[$role]) {
    header("Location: ../index.php?err=bad_code&role=$role"); exit;
}

$db   = db();
$chk  = $db->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
$chk->bind_param('s', $email);
$chk->execute();
if ($chk->get_result()->num_rows > 0) {
    header('Location: ../index.php?err=email_exists'); exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT INTO users (full_name,email,password,role,phone,specialization,access_code) VALUES (?,?,?,?,?,?,?)");
$stmt->bind_param('sssssss', $name, $email, $hash, $role, $phone, $spec, $code);

if ($stmt->execute()) {
    $id = $db->insert_id;
    $_SESSION['uid']   = $id;
    $_SESSION['name']  = $name;
    $_SESSION['email'] = $email;
    $_SESSION['role']  = $role;
    logAct($id, 'Register', "Registered as $role");
    header("Location: ../$role/dashboard.php");
    exit;
}
header('Location: ../index.php?err=reg_fail'); exit;
