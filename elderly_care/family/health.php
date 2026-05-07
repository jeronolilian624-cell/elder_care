<?php require_once '../includes/config.php'; requireRole('family'); $db=db(); $uid=myId(); $pageTitle='Health Status';
$eid=$db->query("SELECT id FROM elderly WHERE family_user_id=$uid LIMIT 1")->fetch_assoc()['id']??0;
if(!$eid){header('Location: dashboard.php');exit;}
$vits=$db->query("SELECT v.*,u.full_name rby FROM vitals v JOIN users u ON v.recorded_by=u.id WHERE v.elderly_id=$eid ORDER BY v.recorded_at DESC LIMIT 20");
$alts=$db->query("SELECT * FROM alerts WHERE elderly_id=$eid ORDER BY created_at DESC LIMIT 20");
include '../includes/head.php'; ?>
<div style="margin-bottom:20px"><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Health Status & Records</h3></div>
<div class="g2">
<div class="card"><div class="card-hd"><h3><i class="fas fa-heartbeat"></i> Vital History</h3></div><div class="card-bd" style="padding:0"><table class="tbl"><thead><tr><th>Date</th><th>BP</th><th>HR</th><th>Glucose</th><th>O₂</th><th>Level</th></tr></thead><tbody>
<?php while($v=$vits->fetch_assoc()):$vc=match($v['alert_level']){'critical'=>'vital-critical','warning'=>'vital-warning',default=>''};?>
<tr><td style="font-size:.75rem"><?=fDate($v['recorded_at'],'M d H:i')?></td><td class="<?=$vc?>"><?=$v['bp_systolic'].'/'.$v['bp_diastolic']?></td><td class="<?=$vc?>"><?=$v['heart_rate']?></td><td class="<?=$vc?>"><?=$v['glucose_level']?></td><td class="<?=$vc?>"><?=$v['oxygen_saturation']?>%</td><td><span class="badge <?=$vc==='vital-critical'?'badge-danger':($vc==='vital-warning'?'badge-warning':'badge-success')?>"><?=$v['alert_level']?></span></td></tr>
<?php endwhile;?></tbody></table></div></div>
<div class="card"><div class="card-hd"><h3><i class="fas fa-bell"></i> Health Alerts</h3></div><div class="card-bd" style="padding:12px">
<?php while($al=$alts->fetch_assoc()):$sc=sevColor($al['severity']);?>
<div style="border-left:4px solid <?=$sc?>;padding:9px 12px;margin-bottom:9px;background:var(--bg);border-radius:0 9px 9px 0">
  <div style="font-weight:700;font-size:.78rem;color:<?=$sc?>"><?=strtoupper($al['severity'])?> · <?=clean($al['alert_type'])?></div>
  <div style="font-size:.81rem;margin:3px 0"><?=clean($al['message'])?></div>
  <div style="font-size:.72rem;color:var(--muted)"><?=fDate($al['created_at'],'M d H:i')?> <?=$al['is_resolved']?'· ✓ Resolved':''?></div>
</div>
<?php endwhile;?>
</div></div>
</div>
<?php include '../includes/foot.php';?>
