<?php
require_once '../includes/config.php';
requireLogin();
$db=db(); $uid=myId();
$with=(int)($_GET['with']??0);
$last=(int)($_GET['last']??0);
if(!$with){echo '[]';exit;}
$r=$db->query("SELECT id FROM messages WHERE ((sender_id=$uid AND receiver_id=$with) OR (sender_id=$with AND receiver_id=$uid)) AND id>$last ORDER BY id LIMIT 20");
$ids=[];while($row=$r->fetch_assoc()) $ids[]=$row['id'];
header('Content-Type: application/json');
echo json_encode($ids);
