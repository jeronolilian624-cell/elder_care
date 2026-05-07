<?php
require_once '../includes/config.php';
requireLogin();
$role=myRole();
if(!in_array($role,['doctor','caregiver'])){header('Location: ../index.php');exit;}
$pageTitle='Record Vital Signs'; $db=db(); $uid=myId();
$eid=(int)($_GET['eid']??0);

if($role==='doctor') $ptlist=$db->query("SELECT id,full_name FROM elderly WHERE assigned_doctor_id=$uid ORDER BY full_name");
else $ptlist=$db->query("SELECT id,full_name FROM elderly WHERE assigned_caregiver_id=$uid ORDER BY full_name");

$patient=$eid?$db->query("SELECT * FROM elderly WHERE id=$eid LIMIT 1")->fetch_assoc():null;

if($_SERVER['REQUEST_METHOD']==='POST'){
  $eid2=(int)$_POST['elderly_id'];
  $bps=(int)$_POST['bp_sys']; $bpd=(int)$_POST['bp_dia'];
  $hr=(int)$_POST['heart_rate']; $gl=(float)$_POST['glucose'];
  $tm=(float)$_POST['temperature']; $o2=(int)$_POST['oxygen'];
  $wt=(float)$_POST['weight']; $nt=clean($_POST['notes']??'');
  $al='normal';
  if($bps>140||$bpd>90||$gl>140||$gl<70||$o2<95||$hr>100||$hr<60||$tm>37.5) $al='warning';
  if($bps>160||$gl>200||$o2<90||($gl>0&&$gl<60)) $al='critical';
  $st=$db->prepare("INSERT INTO vitals (elderly_id,recorded_by,bp_systolic,bp_diastolic,heart_rate,glucose_level,temperature,oxygen_saturation,weight,notes,alert_level) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
  $st->bind_param('iiiiiddiiss',$eid2,$uid,$bps,$bpd,$hr,$gl,$tm,$o2,$wt,$nt,$al);
  if($st->execute()){
    $vid=$db->insert_id;
    $acnt=checkVitals($eid2,$vid,['bp_sys'=>$bps,'bp_dia'=>$bpd,'hr'=>$hr,'gl'=>$gl,'temp'=>$tm,'o2'=>$o2]);
    logAct($uid,'Recorded Vitals',"Elderly $eid2 level=$al");
    $m=$acnt>0?"$acnt+alert(s)+generated":"Vitals+recorded+successfully";
    header("Location: record_vitals.php?eid=$eid2&msg=$m"); exit;
  }
}
include '../includes/head.php';
?>
<div style="max-width:680px">
<?php if(isset($_GET['msg'])):?><div class="a-success mb18"><i class="fas fa-check-circle"></i> <?=clean($_GET['msg'])?></div><?php endif;?>
<div style="margin-bottom:20px"><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Record Vital Signs</h3><p style="color:var(--muted);font-size:.84rem">Enter the patient's current vital measurements</p></div>

<form method="POST" class="card"><div class="card-hd"><h3><i class="fas fa-heartbeat"></i> Vital Signs Entry</h3><span style="font-size:.78rem;color:var(--muted)"><?=date('D, M d Y · H:i')?></span></div><div class="card-bd">
  <div class="fg"><label class="fl">Patient <span style="color:#ef4444">*</span></label>
  <select name="elderly_id" class="fc" required onchange="window.location.href='record_vitals.php?eid='+this.value">
    <option value="">Select Patient</option>
    <?php while($pt=$ptlist->fetch_assoc()):?><option value="<?=$pt['id']?>" <?=$patient&&$patient['id']==$pt['id']?'selected':''?>><?=clean($pt['full_name'])?></option><?php endwhile;?>
  </select></div>

  <?php if($patient):?>
  <div class="a-info mb18"><i class="fas fa-user-injured" style="flex-shrink:0"></i><div><strong><?=clean($patient['full_name'])?></strong> · Age <?=age($patient['date_of_birth'])?> · <?=$patient['gender']?><div style="font-size:.78rem;opacity:.8;margin-top:2px">Conditions: <?=clean($patient['medical_conditions']??'None')?></div></div></div>
  <?php endif;?>

  <div style="background:rgba(22,163,74,.05);border:1px solid var(--border);border-radius:11px;padding:13px;margin-bottom:20px">
    <div style="font-size:.76rem;font-weight:700;color:var(--green);margin-bottom:8px"><i class="fas fa-info-circle"></i> Normal Ranges</div>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:7px;font-size:.76rem;color:var(--muted)">
      <span>🩺 BP: 90/60 – 140/90</span><span>❤️ HR: 60–100 bpm</span><span>🍬 Glucose: 70–140 mg/dL</span>
      <span>🌡️ Temp: 36.1–37.5°C</span><span>💨 O₂ Sat: ≥95%</span><span>⚖️ Weight: Track changes</span>
    </div>
  </div>

  <div class="fr2"><div class="fg"><label class="fl">BP Systolic (mmHg)</label><input type="number" name="bp_sys" class="fc" placeholder="e.g. 120" min="50" max="250" oninput="chkRange(this,'bps')"></div>
  <div class="fg"><label class="fl">BP Diastolic (mmHg)</label><input type="number" name="bp_dia" class="fc" placeholder="e.g. 80" min="30" max="150" oninput="chkRange(this,'bpd')"></div></div>
  <div class="fr2"><div class="fg"><label class="fl">Heart Rate (bpm)</label><input type="number" name="heart_rate" class="fc" placeholder="e.g. 72" min="20" max="220" oninput="chkRange(this,'hr')"></div>
  <div class="fg"><label class="fl">Blood Glucose (mg/dL)</label><input type="number" name="glucose" step=".1" class="fc" placeholder="e.g. 110" min="30" max="600" oninput="chkRange(this,'gl')"></div></div>
  <div class="fr2"><div class="fg"><label class="fl">Temperature (°C)</label><input type="number" name="temperature" step=".1" class="fc" placeholder="e.g. 36.8" min="30" max="42" oninput="chkRange(this,'tm')"></div>
  <div class="fg"><label class="fl">Oxygen Saturation (%)</label><input type="number" name="oxygen" class="fc" placeholder="e.g. 98" min="50" max="100" oninput="chkRange(this,'o2')"></div></div>
  <div class="fg" style="max-width:220px"><label class="fl">Weight (kg)</label><input type="number" name="weight" step=".1" class="fc" placeholder="e.g. 65.5"></div>

  <div id="alertPreview" style="display:none;margin-bottom:14px"></div>

  <div class="fg"><label class="fl">Additional Notes</label><textarea name="notes" class="fc" rows="3" placeholder="Any observations, complaints, or notable findings..."></textarea></div>
  <div style="display:flex;gap:11px"><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Vital Record</button><a href="patients.php" class="btn btn-secondary">Cancel</a></div>
</div></form>
</div>
<script>
const ranges={bps:[90,140],bpd:[60,90],hr:[60,100],gl:[70,140],tm:[36.1,37.5],o2:[95,100]};
function chkRange(el,k){
  const v=parseFloat(el.value);if(isNaN(v)){el.style.borderColor='';return;}
  const[mn,mx]=ranges[k];
  el.style.borderColor=(v<mn||v>mx)?(v<mn*.9||v>mx*1.1?'#ef4444':'#f59e0b'):'#16a34a';
  updatePrev();
}
function updatePrev(){
  const bps=parseFloat(document.querySelector('[name=bp_sys]').value)||0;
  const hr=parseFloat(document.querySelector('[name=heart_rate]').value)||0;
  const gl=parseFloat(document.querySelector('[name=glucose]').value)||0;
  const o2=parseFloat(document.querySelector('[name=oxygen]').value)||0;
  const tm=parseFloat(document.querySelector('[name=temperature]').value)||0;
  const w=[];
  if(bps>160)w.push('🔴 CRITICAL: Hypertensive crisis!');
  else if(bps>140)w.push('⚠️ High blood pressure');
  if(hr>120)w.push('🔴 CRITICAL: Severe tachycardia!');
  else if(hr>100)w.push('⚠️ Elevated heart rate');
  if(gl>0&&gl<60)w.push('🔴 CRITICAL: Severe hypoglycemia!');
  else if(gl>200)w.push('🔴 CRITICAL: Severe hyperglycemia!');
  else if(gl>140)w.push('⚠️ High blood glucose');
  if(o2>0&&o2<90)w.push('🔴 CRITICAL: Dangerously low oxygen!');
  else if(o2>0&&o2<95)w.push('⚠️ Low oxygen saturation');
  if(tm>38.5)w.push('⚠️ High fever');
  const pv=document.getElementById('alertPreview');
  if(w.length){
    const crit=w.some(x=>x.includes('🔴'));
    pv.style.display='block';
    pv.className=crit?'a-danger':'a-warning';
    pv.innerHTML='<i class="fas fa-exclamation-triangle" style="flex-shrink:0"></i><div><strong>Alert Preview:</strong><br>'+w.join('<br>')+'</div>';
  }else pv.style.display='none';
}
</script>
<?php include '../includes/foot.php';?>
