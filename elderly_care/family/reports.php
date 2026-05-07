<?php require_once '../includes/config.php'; requireRole('family'); $db=db(); $uid=myId(); $pageTitle='Reports';
$eid=$db->query("SELECT id,full_name FROM elderly WHERE family_user_id=$uid LIMIT 1")->fetch_assoc();
if(!$eid){header('Location: dashboard.php');exit;}
$v7=$db->query("SELECT COUNT(*) c FROM vitals WHERE elderly_id={$eid['id']} AND recorded_at>=DATE_SUB(NOW(),INTERVAL 7 DAY)")->fetch_assoc()['c'];
$meds=$db->query("SELECT COUNT(*) c FROM medications WHERE elderly_id={$eid['id']} AND is_active=1")->fetch_assoc()['c'];
$alts=$db->query("SELECT COUNT(*) c FROM alerts WHERE elderly_id={$eid['id']} AND created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)")->fetch_assoc()['c'];
$notes=$db->query("SELECT COUNT(*) c FROM progress_notes WHERE elderly_id={$eid['id']} AND created_at>=DATE_SUB(NOW(),INTERVAL 7 DAY)")->fetch_assoc()['c'];
include '../includes/head.php';?>
<div style="margin-bottom:20px"><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Health Report: <?=clean($eid['full_name'])?></h3><p style="color:var(--muted);font-size:.84rem">Generated: <?=date('F j, Y H:i')?></p></div>
<div class="stats mb22">
<div class="scard gc"><div class="scard-icon ic-g"><i class="fas fa-heartbeat"></i></div><div class="scard-val"><?=$v7?></div><div class="scard-lbl">Vitals (7 Days)</div></div>
<div class="scard bc"><div class="scard-icon ic-b"><i class="fas fa-pills"></i></div><div class="scard-val"><?=$meds?></div><div class="scard-lbl">Active Medications</div></div>
<div class="scard oc"><div class="scard-icon ic-o"><i class="fas fa-bell"></i></div><div class="scard-val"><?=$alts?></div><div class="scard-lbl">Alerts (30 Days)</div></div>
<div class="scard rc"><div class="scard-icon ic-r"><i class="fas fa-clipboard"></i></div><div class="scard-val"><?=$notes?></div><div class="scard-lbl">Notes (7 Days)</div></div>
</div>
<div class="a-info"><i class="fas fa-info-circle" style="flex-shrink:0"></i><div>For a detailed printed report, please contact your doctor or caregiver. This summary reflects recent activity in the ElderCare system.</div></div>
<?php include '../includes/foot.php';?>
