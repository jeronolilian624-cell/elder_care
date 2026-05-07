<?php require_once '../includes/config.php'; requireRole('caregiver'); $db=db(); $uid=myId(); $pageTitle='Appointments';
$appts=$db->query("SELECT ap.*,e.full_name pname,d.full_name dname FROM appointments ap JOIN elderly e ON ap.elderly_id=e.id JOIN users d ON ap.doctor_id=d.id WHERE e.assigned_caregiver_id=$uid ORDER BY ap.appointment_datetime DESC LIMIT 30");
include '../includes/head.php';?>
<div style="margin-bottom:20px"><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Appointments</h3></div>
<div class="card"><div class="card-bd" style="padding:0"><table class="tbl"><thead><tr><th>Patient</th><th>Title</th><th>Doctor</th><th>Date & Time</th><th>Type</th><th>Status</th></tr></thead><tbody>
<?php while($ap=$appts->fetch_assoc()):?><tr>
<td style="font-weight:600"><?=clean($ap['pname'])?></td>
<td><?=clean($ap['title'])?></td>
<td>Dr. <?=clean($ap['dname'])?></td>
<td style="font-weight:600;color:var(--blue)"><?=fDate($ap['appointment_datetime'],'M d, Y H:i')?></td>
<td><span class="badge badge-info"><?=$ap['type']?></span></td>
<td><span class="badge <?=$ap['status']==='Completed'?'badge-success':($ap['status']==='Scheduled'?'badge-warning':'badge-secondary')?>"><?=$ap['status']?></span></td>
</tr><?php endwhile;?></tbody></table></div></div>
<?php include '../includes/foot.php';?>
