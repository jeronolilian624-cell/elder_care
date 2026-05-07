<?php
require_once '../includes/config.php';
requireRole('doctor'); $db=db(); $uid=myId();
$eid=(int)($_GET['eid']??0);
$pageTitle='Medications';

if($_SERVER['REQUEST_METHOD']==='POST'){
  $eid2=(int)$_POST['elderly_id'];
  $n=clean($_POST['name']); $d=clean($_POST['dosage']); $f=clean($_POST['frequency']); $r=$_POST['route'];
  $sd=$_POST['start_date']; $ed=$_POST['end_date']?:null; $ins=clean($_POST['instructions']);
  $st=$db->prepare("INSERT INTO medications (elderly_id,prescribed_by,name,dosage,frequency,route,start_date,end_date,instructions) VALUES (?,?,?,?,?,?,?,?,?)");
  $st->bind_param('iisssssss',$eid2,$uid,$n,$d,$f,$r,$sd,$ed,$ins);
  if($st->execute()){logAct($uid,'Prescribed Medication',"$n for elderly $eid2");header("Location: medications.php?eid=$eid2&msg=Medication+prescribed");exit;}
}

$pts=$db->query("SELECT id,full_name FROM elderly WHERE assigned_doctor_id=$uid ORDER BY full_name");
$patient=$eid?$db->query("SELECT * FROM elderly WHERE id=$eid AND assigned_doctor_id=$uid LIMIT 1")->fetch_assoc():null;

include '../includes/head.php';
?>
<div style="max-width:700px">
<div style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center">
  <div><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Prescribe Medication</h3><p style="color:var(--muted);font-size:.84rem">Add new medication prescription</p></div>
  <?php if($eid):?><a href="patient_detail.php?id=<?=$eid?>" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back</a><?php endif;?>
</div>

<form method="POST" class="card"><div class="card-hd"><h3><i class="fas fa-pills"></i> New Prescription</h3></div><div class="card-bd">
  <div class="fg"><label class="fl">Patient</label>
    <select name="elderly_id" class="fc" required onchange="window.location.href='add_medication.php?eid='+this.value">
      <option value="">Select Patient</option>
      <?php while($pt=$pts->fetch_assoc()):?><option value="<?=$pt['id']?>" <?=$patient&&$patient['id']==$pt['id']?'selected':''?>><?=clean($pt['full_name'])?></option><?php endwhile;?>
    </select>
  </div>
  <?php if($patient):?>
  <div class="a-info"><i class="fas fa-user-injured" style="flex-shrink:0"></i><div><strong><?=clean($patient['full_name'])?></strong><div style="font-size:.78rem;opacity:.8;color:#ef4444">Allergies: <?=clean($patient['allergies']??'None known')?></div></div></div>
  <?php endif;?>
  <div class="fr2">
    <div class="fg"><label class="fl">Medication Name <span style="color:#ef4444">*</span></label><input type="text" name="name" class="fc" required placeholder="e.g. Amlodipine, Metformin..."></div>
    <div class="fg"><label class="fl">Dosage</label><input type="text" name="dosage" class="fc" placeholder="e.g. 5mg, 500mg"></div>
  </div>
  <div class="fr2">
    <div class="fg"><label class="fl">Frequency</label><input type="text" name="frequency" class="fc" placeholder="e.g. Once daily, Twice daily"></div>
    <div class="fg"><label class="fl">Route of Administration</label>
      <select name="route" class="fc"><option>Oral</option><option>Injection</option><option>Topical</option><option>Inhaled</option><option>IV</option><option>Other</option></select>
    </div>
  </div>
  <div class="fr2">
    <div class="fg"><label class="fl">Start Date</label><input type="date" name="start_date" class="fc" value="<?=date('Y-m-d')?>"></div>
    <div class="fg"><label class="fl">End Date (optional)</label><input type="date" name="end_date" class="fc"></div>
  </div>
  <div class="fg"><label class="fl">Instructions</label><textarea name="instructions" class="fc" rows="3" placeholder="Specific instructions: take with food, avoid alcohol, monitor BP, etc."></textarea></div>
  <div style="display:flex;gap:11px"><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Prescribe</button><a href="<?=$eid?"patient_detail.php?id=$eid":"patients.php"?>" class="btn btn-secondary">Cancel</a></div>
</div></form>
</div>
<?php include '../includes/foot.php';?>
