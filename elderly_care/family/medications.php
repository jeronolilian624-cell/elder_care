<?php require_once '../includes/config.php'; requireRole('family'); $db=db(); $uid=myId(); $pageTitle='Medications';
$eid=$db->query("SELECT id FROM elderly WHERE family_user_id=$uid LIMIT 1")->fetch_assoc()['id']??0;
$meds=$db->query("SELECT m.*,u.full_name pby FROM medications m JOIN users u ON m.prescribed_by=u.id WHERE m.elderly_id=$eid ORDER BY m.is_active DESC,m.name");
include '../includes/head.php';?>
<div style="margin-bottom:20px"><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Medication List</h3></div>
<div class="card"><div class="card-bd" style="padding:0"><table class="tbl"><thead><tr><th>Medication</th><th>Dosage</th><th>Frequency</th><th>Route</th><th>Prescribed By</th><th>Start Date</th><th>Instructions</th><th>Status</th></tr></thead><tbody>
<?php while($m=$meds->fetch_assoc()):?><tr>
<td style="font-weight:700;color:var(--green)"><?=clean($m['name'])?></td><td><?=clean($m['dosage']??'—')?></td><td><?=clean($m['frequency']??'—')?></td><td><span class="badge badge-secondary"><?=$m['route']?></span></td><td>Dr. <?=clean($m['pby'])?></td><td><?=fDate($m['start_date'])?></td><td style="font-size:.8rem;max-width:160px"><?=clean(substr($m['instructions']??'',0,70))?></td><td><span class="badge <?=$m['is_active']?'badge-success':'badge-secondary'?>"><?=$m['is_active']?'Active':'Ended'?></span></td>
</tr><?php endwhile;?></tbody></table></div></div>
<?php include '../includes/foot.php';?>
