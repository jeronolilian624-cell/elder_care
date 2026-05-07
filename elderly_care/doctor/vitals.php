<?php require_once '../includes/config.php'; requireRole('doctor'); $db=db(); $uid=myId(); $pageTitle='Vital Records';
$eid=(int)($_GET['eid']??0);
$pts=$db->query("SELECT id,full_name FROM elderly WHERE assigned_doctor_id=$uid ORDER BY full_name");
$patient=$eid?$db->query("SELECT * FROM elderly WHERE id=$eid AND assigned_doctor_id=$uid LIMIT 1")->fetch_assoc():null;
$vits=$eid?$db->query("SELECT v.*,u.full_name rby FROM vitals v JOIN users u ON v.recorded_by=u.id WHERE v.elderly_id=$eid ORDER BY v.recorded_at DESC LIMIT 50"):null;
include '../includes/head.php';?>
<div style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center">
<div><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Vital Records</h3></div>
<?php if($eid):?><a href="record_vitals.php?eid=<?=$eid?>" class="btn btn-primary"><i class="fas fa-plus"></i> Record</a><?php endif;?>
</div>
<div class="card mb18"><div class="card-bd" style="padding:12px 16px">
<select class="fc" style="max-width:240px" onchange="window.location.href='vitals.php?eid='+this.value">
<option value="">Select Patient</option>
<?php while($pt=$pts->fetch_assoc()):?><option value="<?=$pt['id']?>" <?=$eid==$pt['id']?'selected':''?>><?=clean($pt['full_name'])?></option><?php endwhile;?>
</select></div></div>
<?php if($vits):?>
<div class="card"><div class="card-bd" style="padding:0"><table class="tbl"><thead><tr><th>Date</th><th>BP</th><th>Heart Rate</th><th>Glucose</th><th>Temp</th><th>O₂</th><th>Weight</th><th>Level</th><th>Recorded By</th><th>Notes</th></tr></thead><tbody>
<?php while($v=$vits->fetch_assoc()):$vc=match($v['alert_level']){'critical'=>'vital-critical','warning'=>'vital-warning',default=>''};?><tr>
<td style="font-size:.78rem;font-weight:600"><?=fDate($v['recorded_at'],'M d, Y H:i')?></td>
<td class="<?=$vc?>"><?=$v['bp_systolic'].'/'.$v['bp_diastolic']?> mmHg</td>
<td class="<?=$vc?>"><?=$v['heart_rate']?> bpm</td>
<td class="<?=$vc?>"><?=$v['glucose_level']?> mg/dL</td>
<td><?=$v['temperature']?>°C</td>
<td class="<?=$vc?>"><?=$v['oxygen_saturation']?>%</td>
<td><?=$v['weight']?$v['weight'].' kg':'—'?></td>
<td><span class="badge <?=$vc==='vital-critical'?'badge-danger':($vc==='vital-warning'?'badge-warning':'badge-success')?>"><?=$v['alert_level']?></span></td>
<td style="font-size:.8rem"><?=clean($v['rby'])?></td>
<td style="font-size:.78rem;max-width:100px"><?=clean(substr($v['notes']??'',0,40))?></td>
</tr><?php endwhile;?></tbody></table></div></div>
<?php endif;?>
<?php include '../includes/foot.php';?>
