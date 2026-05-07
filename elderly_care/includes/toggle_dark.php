<?php
require_once 'config.php';
requireLogin();
$uid = myId();
$cur = db()->query("SELECT dark_mode FROM notification_preferences WHERE user_id=$uid LIMIT 1")->fetch_assoc()['dark_mode']??0;
$new = $cur ? 0 : 1;
db()->query("INSERT INTO notification_preferences (user_id,dark_mode) VALUES ($uid,$new) ON DUPLICATE KEY UPDATE dark_mode=$new");
echo 'ok';
