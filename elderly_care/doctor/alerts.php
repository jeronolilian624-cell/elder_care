<?php
require_once '../includes/config.php';
requireRole('doctor'); $db=db(); $uid=myId();
$pageTitle='Health Alerts';

if(isset($_GET['resolve'])){
  $aid=(int)$_GET['resolve'];
  $db->query("UPDATE alerts SET is_resolved=1,is_read=1 WHERE id=$aid");
  logAct($uid,'Resolved Alert',"Alert $aid");
  header('Location: alerts.php?msg=Alert+resolved'); exit;
}
if(isset($_GET['read_all'])){
  $db->query("UPDATE alerts a JOIN elderly e ON a.elderly_id=e.id SET a.is_read=1 WHERE e.assigned_doctor_id=$uid");
  header('Location: alerts.php?msg=All+alerts+marked+as+read'); exit;
}

$filter=$_GET['filter']??'all';
$wh="e.assigned_doctor_id=$uid";
if($filter==='unread') $wh.=" AND a.is_read=0";
elseif($filter==='critical') $wh.=" AND a.severity='critical'";
elseif($filter==='unresolved') $wh.=" AND a.is_resolved=0";

$alts=$db->query("SELECT a.*,e.full_name pname,e.room_number FROM alerts a JOIN elderly e ON a.elderly_id=e.id WHERE $wh ORDER BY a.created_at DESC LIMIT 50");
$total=$db->query("SELECT COUNT(*) c FROM alerts a JOIN elderly e ON a.elderly_id=e.id WHERE e.assigned_doctor_id=$uid AND a.is_resolved=0")->fetch_assoc()['c'];

include '../includes/head.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
  <div><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Health Alerts <?php if($total>0):?><span class="badge badge-danger ml-1"><?=$total?> Active</span><?php endif;?></h3><p style="color:var(--muted);font-size:.84rem">Monitor and resolve patient health alerts</p></div>
  <div style="display:flex;gap:8px">
    <a href="alerts.php?read_all=1" class="btn btn-sm btn-secondary"><i class="fas fa-check-double"></i> Mark All Read</a>
  </div>
</div>

<div class="card mb18"><div class="card-bd" style="padding:12px 16px">
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <a href="alerts.php?filter=all" class="btn btn-sm <?=$filter==='all'?'btn-primary':'btn-secondary'?>">All</a>
    <a href="alerts.php?filter=unread" class="btn btn-sm <?=$filter==='unread'?'btn-primary':'btn-secondary'?>">Unread</a>
    <a href="alerts.php?filter=critical" class="btn btn-sm <?=$filter==='critical'?'btn-primary':'btn-secondary'?>"><i class="fas fa-exclamation-circle"></i> Critical</a>
    <a href="alerts.php?filter=unresolved" class="btn btn-sm <?=$filter==='unresolved'?'btn-primary':'btn-secondary'?>">Unresolved</a>
  </div>
</div></div>

<div style="display:flex;flex-direction:column;gap:11px">
<?php while($al=$alts->fetch_assoc()):$sc=sevColor($al['severity']);?>
<div style="background:#fff;border-radius:var(--radius);border:1px solid var(--border);border-left:5px solid <?=$sc?>;padding:16px 20px;display:flex;align-items:flex-start;gap:16px;<?=$al['is_read']?'opacity:.85':''?>">
  <div style="width:44px;height:44px;border-radius:10px;background:<?=$sc?>22;display:flex;align-items:center;justify-content:center;flex-shrink:0">
    <i class="fas fa-exclamation-circle" style="color:<?=$sc?>;font-size:18px"></i>
  </div>
  <div style="flex:1">
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:6px">
      <span style="font-weight:700;color:<?=$sc?>;font-size:.82rem;text-transform:uppercase"><?=$al['severity']?></span>
      <span style="font-weight:700;font-size:.9rem"><?=clean($al['alert_type'])?></span>
      <?php if($al['is_resolved']):?><span class="badge badge-success">Resolved</span><?php endif;?>
      <?php if(!$al['is_read']&&!$al['is_resolved']):?><span class="badge badge-danger">New</span><?php endif;?>
    </div>
    <p style="font-size:.88rem;margin-bottom:6px"><?=clean($al['message'])?></p>
    <div style="font-size:.76rem;color:var(--muted)"><strong><?=clean($al['pname'])?></strong> · Room <?=$al['room_number']?:'N/A'?> · <?=fDate($al['created_at'],'M d, Y H:i')?></div>
  </div>
  <div style="display:flex;gap:7px;flex-shrink:0">
    <a href="patient_detail.php?id=<?=$al['elderly_id']?>" class="btn btn-xs btn-primary"><i class="fas fa-eye"></i></a>
    <?php if(!$al['is_resolved']):?><a href="alerts.php?resolve=<?=$al['id']?>" class="btn btn-xs btn-success" onclick="return confirm('Mark as resolved?')"><i class="fas fa-check"></i></a><?php endif;?>
  </div>
</div>
<?php endwhile;?>
</div>
<?php include '../includes/foot.php';?>
