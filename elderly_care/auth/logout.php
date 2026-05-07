<?php
require_once '../includes/config.php';
if (isset($_SESSION['uid'])) logAct($_SESSION['uid'], 'Logout', '');
session_destroy();
header('Location: ../index.php?msg=logged_out');
exit;
