<?php require_once '../includes/config.php'; requireRole('family'); $db=db(); $uid=myId(); $pageTitle='Appointments';
$eid=$db->query("SELECT id FROM elderly WHERE family_user_id=$uid LIMIT 1")->fetch_assoc()['id']??0;
$appts=$db->query("SELECT ap.*,d.full_name dname FROM appointments ap JOIN users d ON ap.doctor_id=d.id WHERE ap.elderly_id=$eid ORDER BY ap.appointment_datetime DESC LIMIT 30");
include '../includes/head.php';?>
<div style="margin-bottom:20px"><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Appointments</h3></div>
<div class="card"><div class="card-bd" style="padding:0"><table class="tbl"><thead><tr><th>Title</th><th>Doctor</th><th>Date & Time</th><th>Type</th><th>Status</th><th>Notes</th></tr></thead><tbody>
<?php while($ap=$appts->fetch_assoc()):?><tr>
<td style="font-weight:600"><?=clean($ap['title'])?></td><td>Dr. <?=clean($ap['dname'])?></td>
<td style="font-weight:600;color:var(--blue)"><?=fDate($ap['appointment_datetime'],'M d, Y H:i')?></td>
<td><span class="badge badge-info"><?=$ap['type']?></span></td>
<td><span class="badge <?=$ap['status']==='Completed'?'badge-success':($ap['status']==='Scheduled'?'badge-warning':'badge-secondary')?>"><?=$ap['status']?></span></td>
<td style="font-size:.8rem"><?=clean(substr($ap['notes']??'—',0,60))?></td>
</tr><?php endwhile;?></tbody></table></div></div>
<?php include '../includes/foot.php';?>
