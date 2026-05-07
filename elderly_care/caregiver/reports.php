<?php require_once '../includes/config.php'; requireRole('caregiver'); $db=db(); $uid=myId(); $pageTitle='Reports';
$v7=$db->query("SELECT COUNT(*) c FROM vitals WHERE recorded_by=$uid AND recorded_at>=DATE_SUB(NOW(),INTERVAL 7 DAY)")->fetch_assoc()['c'];
$n7=$db->query("SELECT COUNT(*) c FROM progress_notes WHERE caregiver_id=$uid AND created_at>=DATE_SUB(NOW(),INTERVAL 7 DAY)")->fetch_assoc()['c'];
$ml7=$db->query("SELECT COUNT(*) c FROM medication_logs WHERE administered_by=$uid AND given_at>=DATE_SUB(NOW(),INTERVAL 7 DAY)")->fetch_assoc()['c'];
$pts=$db->query("SELECT COUNT(*) c FROM elderly WHERE assigned_caregiver_id=$uid")->fetch_assoc()['c'];
include '../includes/head.php';?>
<div style="margin-bottom:20px"><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">My Activity Reports</h3><p style="color:var(--muted);font-size:.84rem">Generated: <?=date('F j, Y H:i')?></p></div>
<div class="stats mb22">
<div class="scard gc"><div class="scard-icon ic-g"><i class="fas fa-user-injured"></i></div><div class="scard-val"><?=$pts?></div><div class="scard-lbl">My Patients</div></div>
<div class="scard bc"><div class="scard-icon ic-b"><i class="fas fa-heartbeat"></i></div><div class="scard-val"><?=$v7?></div><div class="scard-lbl">Vitals Recorded (7d)</div></div>
<div class="scard oc"><div class="scard-icon ic-o"><i class="fas fa-clipboard"></i></div><div class="scard-val"><?=$n7?></div><div class="scard-lbl">Notes Added (7d)</div></div>
<div class="scard rc"><div class="scard-icon ic-r"><i class="fas fa-pills"></i></div><div class="scard-val"><?=$ml7?></div><div class="scard-lbl">Meds Given (7d)</div></div>
</div>
<div class="a-info"><i class="fas fa-info-circle" style="flex-shrink:0"></i><div>This summary reflects your recent activity. Contact your administrator for full system reports.</div></div>
<?php include '../includes/foot.php';?>
