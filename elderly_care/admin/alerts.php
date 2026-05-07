<?php
require_once '../includes/config.php';
requireRole('admin'); $db=db(); $uid=myId();
$pageTitle='System Alerts';
if(isset($_GET['resolve'])){$db->query("UPDATE alerts SET is_resolved=1,is_read=1 WHERE id=".(int)$_GET['resolve']);header('Location: alerts.php?msg=Resolved');exit;}
$alts=$db->query("SELECT a.*,e.full_name pname,e.room_number,d.full_name dname FROM alerts a JOIN elderly e ON a.elderly_id=e.id LEFT JOIN users d ON e.assigned_doctor_id=d.id ORDER BY a.is_resolved ASC,a.created_at DESC LIMIT 80");
include '../includes/head.php';
?>
<div style="margin-bottom:20px"><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">System-Wide Alerts</h3></div>
<div style="display:flex;flex-direction:column;gap:10px">
<?php while($al=$alts->fetch_assoc()):$sc=sevColor($al['severity']);?>
<div style="background:#fff;border-radius:var(--radius);border:1px solid var(--border);border-left:5px solid <?=$sc?>;padding:15px 19px;display:flex;align-items:center;gap:14px;<?=$al['is_resolved']?'opacity:.6':''?>">
  <div style="width:40px;height:40px;border-radius:10px;background:<?=$sc?>22;display:flex;align-items:center;justify-content:center;flex-shrink:0"><i class="fas fa-bell" style="color:<?=$sc?>"></i></div>
  <div style="flex:1">
    <div style="font-weight:700;font-size:.88rem;margin-bottom:3px"><?=clean($al['alert_type'])?> <span style="color:<?=$sc?>;font-size:.75rem;font-weight:700"><?=strtoupper($al['severity'])?></span></div>
    <p style="font-size:.84rem;margin-bottom:4px"><?=clean($al['message'])?></p>
    <div style="font-size:.74rem;color:var(--muted)"><strong><?=clean($al['pname'])?></strong> · Rm <?=$al['room_number']?:'N/A'?> · Dr. <?=clean($al['dname']??'Unassigned')?> · <?=fDate($al['created_at'],'M d H:i')?></div>
  </div>
  <div>
    <?php if(!$al['is_resolved']):?><a href="alerts.php?resolve=<?=$al['id']?>" class="btn btn-xs btn-success" onclick="return confirm('Resolve?')"><i class="fas fa-check"></i> Resolve</a><?php else:?><span class="badge badge-success">Resolved</span><?php endif;?>
  </div>
</div>
<?php endwhile;?>
</div>
<?php include '../includes/foot.php';?>
