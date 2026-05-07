<?php require_once '../includes/config.php'; requireRole('caregiver'); $db=db(); $uid=myId(); $pageTitle='Medications';
if(isset($_GET['log'])){
  $mid=(int)$_GET['log']; $eid=(int)$_GET['eid'];
  $st=$db->prepare("INSERT INTO medication_logs (medication_id,elderly_id,administered_by,status) VALUES (?,?,?,'given')");
  $st->bind_param('iii',$mid,$eid,$uid);
  $st->execute();
  logAct($uid,'Medication Given',"Med $mid Elderly $eid");
  header('Location: medications.php?msg=Logged+as+given'); exit;
}
$meds=$db->query("SELECT m.*,e.full_name pname,d.full_name pby FROM medications m JOIN elderly e ON m.elderly_id=e.id JOIN users d ON m.prescribed_by=d.id WHERE e.assigned_caregiver_id=$uid AND m.is_active=1 ORDER BY e.full_name,m.name");
include '../includes/head.php';?>
<?php if(isset($_GET['msg'])):?><div class="a-success mb18"><i class="fas fa-check-circle"></i> <?=clean($_GET['msg'])?></div><?php endif;?>
<div style="margin-bottom:20px"><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Medication Schedule</h3></div>
<div class="card"><div class="card-bd" style="padding:0"><table class="tbl"><thead><tr><th>Patient</th><th>Medication</th><th>Dosage</th><th>Frequency</th><th>Route</th><th>Instructions</th><th>Action</th></tr></thead><tbody>
<?php while($m=$meds->fetch_assoc()):?><tr>
<td style="font-weight:700"><?=clean($m['pname'])?></td>
<td style="font-weight:700;color:var(--green)"><?=clean($m['name'])?></td>
<td><?=clean($m['dosage']??'—')?></td><td><?=clean($m['frequency']??'—')?></td>
<td><span class="badge badge-secondary"><?=$m['route']?></span></td>
<td style="font-size:.78rem"><?=clean(substr($m['instructions']??'',0,60))?></td>
<td><a href="medications.php?log=<?=$m['id']?>&eid=<?=$m['elderly_id']?>" class="btn btn-xs btn-success" onclick="return confirm('Mark as given?')"><i class="fas fa-check"></i> Given</a></td>
</tr><?php endwhile;?></tbody></table></div></div>
<?php include '../includes/foot.php';?>
