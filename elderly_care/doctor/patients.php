<?php
require_once '../includes/config.php';
requireRole('doctor');
$pageTitle='My Patients'; $db=db(); $uid=myId();

$caregivers=$db->query("SELECT id,full_name FROM users WHERE role='caregiver' AND is_active=1");

// Handle caregiver assignment
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['assign'])){
  $eid=(int)$_POST['eid']; $cid=(int)$_POST['cid'];
  $db->query("UPDATE elderly SET assigned_caregiver_id=$cid WHERE id=$eid AND assigned_doctor_id=$uid");
  logAct($uid,'Assigned Caregiver',"Elderly $eid → Caregiver $cid");
  header('Location: patients.php?msg=Caregiver+assigned+successfully'); exit;
}

$pts=$db->query("
  SELECT e.*,
    v.bp_systolic,v.bp_diastolic,v.heart_rate,v.glucose_level,v.oxygen_saturation,v.temperature,v.alert_level,v.recorded_at,
    cg.full_name cg_name, fm.full_name fm_name,
    (SELECT COUNT(*) FROM alerts al WHERE al.elderly_id=e.id AND al.is_resolved=0) alerts_cnt
  FROM elderly e
  LEFT JOIN (SELECT v1.* FROM vitals v1 JOIN (SELECT elderly_id,MAX(id) mid FROM vitals GROUP BY elderly_id) vm ON v1.elderly_id=vm.elderly_id AND v1.id=vm.mid) v ON e.id=v.elderly_id
  LEFT JOIN users cg ON e.assigned_caregiver_id=cg.id
  LEFT JOIN users fm ON e.family_user_id=fm.id
  WHERE e.assigned_doctor_id=$uid ORDER BY e.status DESC,e.full_name
");

include '../includes/head.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
  <div><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Patient Management</h3><p style="color:var(--muted);font-size:.84rem">All elderly patients assigned to you</p></div>
  <a href="register_elderly.php" class="btn btn-primary"><i class="fas fa-plus"></i> Register New Patient</a>
</div>
<div class="card mb18"><div class="card-bd" style="padding:14px 18px">
  <div style="display:flex;gap:12px;flex-wrap:wrap">
    <input type="text" class="fc" id="srch" placeholder="Search patients..." style="max-width:260px">
    <select class="fc" id="sFilter" style="max-width:150px"><option value="">All Status</option><option>Active</option><option>Stable</option><option>Critical</option><option>Discharged</option></select>
  </div>
</div></div>
<div class="card"><div class="card-bd" style="padding:0">
<table class="tbl" id="ptbl">
<thead><tr><th>Patient</th><th>Age/Sex</th><th>Conditions</th><th>Last BP</th><th>Glucose</th><th>O₂</th><th>Caregiver</th><th>Status</th><th>Alerts</th><th>Actions</th></tr></thead>
<tbody>
<?php while($p=$pts->fetch_assoc()):
  $ac=match($p['alert_level']??'normal'){'critical'=>'vital-critical','warning'=>'vital-warning',default=>''};
  $sb=statusBadge($p['status']);
  $av_bg=$p['gender']==='Female'?'linear-gradient(135deg,#f43f5e,#be123c)':'linear-gradient(135deg,#3b82f6,#1d4ed8)';
?>
<tr class="pt-row" data-status="<?=$p['status']?>">
  <td><div style="display:flex;align-items:center;gap:9px"><div class="pat-av" style="background:<?=$av_bg?>"><?=strtoupper(substr($p['full_name'],0,1))?></div><div><div style="font-weight:700;font-size:.88rem"><?=clean($p['full_name'])?></div><div style="font-size:.72rem;color:var(--muted)">Rm <?=$p['room_number']?:'N/A'?> · <?=$p['blood_type']?:'?'?></div></div></div></td>
  <td><?=age($p['date_of_birth'])?> / <?=$p['gender']?></td>
  <td style="font-size:.78rem;max-width:140px"><?=clean(substr($p['medical_conditions']??'—',0,55))?><?=strlen($p['medical_conditions']??'')>55?'...':''?></td>
  <td class="<?=$ac?>"><?=$p['bp_systolic']?$p['bp_systolic'].'/'.$p['bp_diastolic']:'—'?></td>
  <td class="<?=$ac?>"><?=$p['glucose_level']?$p['glucose_level']:'—'?></td>
  <td class="<?=$ac?>"><?=$p['oxygen_saturation']?$p['oxygen_saturation'].'%':'—'?></td>
  <td style="font-size:.82rem"><?=clean($p['cg_name']??'—')?></td>
  <td><span class="badge <?=$sb?>"><?=$p['status']?></span></td>
  <td><?php if($p['alerts_cnt']>0):?><span class="badge badge-danger"><i class="fas fa-bell"></i> <?=$p['alerts_cnt']?></span><?php else:?><span class="badge badge-success">✓</span><?php endif;?></td>
  <td><div style="display:flex;gap:4px">
    <a href="patient_detail.php?id=<?=$p['id']?>" class="btn btn-xs btn-primary" title="View"><i class="fas fa-eye"></i></a>
    <a href="record_vitals.php?eid=<?=$p['id']?>" class="btn btn-xs btn-success" title="Vitals"><i class="fas fa-heartbeat"></i></a>
    <button onclick="showAssign(<?=$p['id']?>,'<?=clean($p['full_name'])?>')" class="btn btn-xs btn-warning" title="Assign Caregiver"><i class="fas fa-user-nurse"></i></button>
    <a href="add_treatment.php?eid=<?=$p['id']?>" class="btn btn-xs btn-blue" title="Treatment"><i class="fas fa-stethoscope"></i></a>
  </div></td>
</tr>
<?php endwhile;?>
</tbody>
</table>
</div></div>

<!-- Assign Modal -->
<div class="moverlay" id="assignModal"><div class="mbox">
  <div class="mhd"><h3><i class="fas fa-user-nurse"></i> Assign Caregiver</h3><button class="mbtn-close" onclick="closeM('assignModal')"><i class="fas fa-times"></i></button></div>
  <form action="" method="POST"><div class="mbd">
    <input type="hidden" name="assign" value="1">
    <input type="hidden" name="eid" id="assignEid">
    <p style="margin-bottom:18px;color:var(--muted)">Assigning caregiver for: <strong id="assignName"></strong></p>
    <div class="fg"><label class="fl">Select Caregiver</label>
    <select name="cid" class="fc" required><option value="">-- Select --</option>
    <?php $caregivers->data_seek(0); while($c=$caregivers->fetch_assoc()):?><option value="<?=$c['id']?>"><?=clean($c['full_name'])?></option><?php endwhile;?>
    </select></div>
  </div><div class="mft"><button type="button" class="btn btn-secondary" onclick="closeM('assignModal')">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Assign</button></div></form>
</div></div>

<script>
function showAssign(id,name){document.getElementById('assignEid').value=id;document.getElementById('assignName').textContent=name;openM('assignModal')}
document.getElementById('srch').addEventListener('input',filterTable);
document.getElementById('sFilter').addEventListener('change',filterTable);
function filterTable(){
  const s=document.getElementById('srch').value.toLowerCase();
  const st=document.getElementById('sFilter').value;
  document.querySelectorAll('.pt-row').forEach(r=>{
    r.style.display=(!s||r.textContent.toLowerCase().includes(s))&&(!st||r.dataset.status===st)?'':'none';
  });
}
</script>
<?php include '../includes/foot.php';?>
