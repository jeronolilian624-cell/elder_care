<?php
require_once '../includes/config.php';
requireRole('doctor'); $db=db(); $uid=myId();
$eid=(int)($_GET['eid']??0);
$pageTitle='Add Treatment';

if($_SERVER['REQUEST_METHOD']==='POST'){
  $eid2=(int)$_POST['elderly_id'];
  $st=$db->prepare("INSERT INTO treatments (elderly_id,doctor_id,title,diagnosis,treatment_plan,notes,follow_up_date,status) VALUES (?,?,?,?,?,?,?,?)");
  $t=clean($_POST['title']); $d=clean($_POST['diagnosis']); $tp=clean($_POST['treatment_plan']); $nt=clean($_POST['notes']); $fu=$_POST['follow_up']?:null; $s=$_POST['status'];
  $st->bind_param('iissssss',$eid2,$uid,$t,$d,$tp,$nt,$fu,$s);
  if($st->execute()){logAct($uid,'Added Treatment',"Elderly $eid2");header("Location: patient_detail.php?id=$eid2&msg=Treatment+added");exit;}
}

$pts=$db->query("SELECT id,full_name FROM elderly WHERE assigned_doctor_id=$uid ORDER BY full_name");
$patient=$eid?$db->query("SELECT * FROM elderly WHERE id=$eid AND assigned_doctor_id=$uid LIMIT 1")->fetch_assoc():null;
$existing=$eid?$db->query("SELECT * FROM treatments WHERE elderly_id=$eid ORDER BY created_at DESC"):null;

include '../includes/head.php';
?>
<div style="max-width:780px">
<div style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center">
  <div><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Treatment Plan</h3><p style="color:var(--muted);font-size:.84rem">Add or manage treatment plans</p></div>
  <?php if($eid):?><a href="patient_detail.php?id=<?=$eid?>" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back to Patient</a><?php endif;?>
</div>

<form method="POST" class="card mb22"><div class="card-hd"><h3><i class="fas fa-stethoscope"></i> New Treatment Plan</h3></div><div class="card-bd">
  <div class="fg"><label class="fl">Patient</label>
    <select name="elderly_id" class="fc" required onchange="window.location.href='add_treatment.php?eid='+this.value">
      <option value="">Select Patient</option>
      <?php while($pt=$pts->fetch_assoc()):?><option value="<?=$pt['id']?>" <?=$patient&&$patient['id']==$pt['id']?'selected':''?>><?=clean($pt['full_name'])?></option><?php endwhile;?>
    </select>
  </div>
  <?php if($patient):?><div class="a-info"><i class="fas fa-user-injured" style="flex-shrink:0"></i><div><strong><?=clean($patient['full_name'])?></strong><div style="font-size:.78rem;opacity:.8"><?=clean($patient['medical_conditions']??'')?></div></div></div><?php endif;?>
  <div class="fg"><label class="fl">Treatment Title <span style="color:#ef4444">*</span></label><input type="text" name="title" class="fc" required placeholder="e.g. Hypertension Management Plan"></div>
  <div class="fg"><label class="fl">Diagnosis</label><textarea name="diagnosis" class="fc" rows="3" placeholder="Clinical diagnosis and findings..."></textarea></div>
  <div class="fg"><label class="fl">Treatment Plan <span style="color:#ef4444">*</span></label><textarea name="treatment_plan" class="fc" rows="5" required placeholder="Detailed treatment plan: medications, procedures, lifestyle changes, monitoring..."></textarea></div>
  <div class="fg"><label class="fl">Additional Notes</label><textarea name="notes" class="fc" rows="3" placeholder="Additional clinical notes, observations, instructions..."></textarea></div>
  <div class="fr2">
    <div class="fg"><label class="fl">Follow-up Date</label><input type="date" name="follow_up" class="fc" min="<?=date('Y-m-d')?>"></div>
    <div class="fg"><label class="fl">Status</label><select name="status" class="fc"><option value="Ongoing">Ongoing</option><option value="Pending">Pending</option><option value="Completed">Completed</option></select></div>
  </div>
  <div style="display:flex;gap:11px"><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Treatment</button><a href="<?=$eid?"patient_detail.php?id=$eid":"patients.php"?>" class="btn btn-secondary">Cancel</a></div>
</div></form>

<?php if($existing&&$existing->num_rows>0):?>
<div class="card"><div class="card-hd"><h3><i class="fas fa-history"></i> Previous Treatments</h3></div><div class="card-bd" style="padding:0">
  <table class="tbl">
    <thead><tr><th>Title</th><th>Diagnosis</th><th>Follow-up</th><th>Status</th><th>Date</th></tr></thead>
    <tbody><?php while($t=$existing->fetch_assoc()):?><tr>
      <td style="font-weight:600;font-size:.86rem"><?=clean($t['title'])?></td>
      <td style="font-size:.8rem;max-width:180px"><?=clean(substr($t['diagnosis']??'—',0,60))?></td>
      <td><?=$t['follow_up_date']?fDate($t['follow_up_date']):'—'?></td>
      <td><span class="badge <?=$t['status']==='Ongoing'?'badge-info':($t['status']==='Completed'?'badge-success':'badge-warning')?>"><?=$t['status']?></span></td>
      <td style="font-size:.78rem"><?=fDate($t['created_at'],'M d, Y')?></td>
    </tr><?php endwhile;?></tbody>
  </table>
</div></div>
<?php endif;?>
</div>
<?php include '../includes/foot.php';?>
