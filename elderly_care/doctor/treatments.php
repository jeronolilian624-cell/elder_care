<?php require_once '../includes/config.php'; requireRole('doctor'); $db=db(); $uid=myId(); $pageTitle='Treatments';
$treats=$db->query("SELECT t.*,e.full_name pname FROM treatments t JOIN elderly e ON t.elderly_id=e.id WHERE t.doctor_id=$uid ORDER BY t.created_at DESC");
include '../includes/head.php';?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
<div><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Treatment Plans</h3></div>
<a href="add_treatment.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Treatment</a>
</div>
<div class="card"><div class="card-bd" style="padding:0"><table class="tbl"><thead><tr><th>Patient</th><th>Title</th><th>Diagnosis</th><th>Follow-up</th><th>Status</th><th>Date</th><th>Action</th></tr></thead><tbody>
<?php while($t=$treats->fetch_assoc()):?><tr>
<td style="font-weight:700"><?=clean($t['pname'])?></td>
<td style="font-weight:600;font-size:.86rem"><?=clean($t['title'])?></td>
<td style="font-size:.78rem;max-width:150px"><?=clean(substr($t['diagnosis']??'—',0,60))?></td>
<td><?=$t['follow_up_date']?fDate($t['follow_up_date']):'—'?></td>
<td><span class="badge <?=$t['status']==='Ongoing'?'badge-info':($t['status']==='Completed'?'badge-success':'badge-warning')?>"><?=$t['status']?></span></td>
<td style="font-size:.78rem"><?=fDate($t['created_at'],'M d, Y')?></td>
<td><a href="patient_detail.php?id=<?=$t['elderly_id']?>" class="btn btn-xs btn-primary"><i class="fas fa-eye"></i></a></td>
</tr><?php endwhile;?></tbody></table></div></div>
<?php include '../includes/foot.php';?>
