<?php
require_once '../includes/config.php';
requireRole('doctor');
$db=db(); $uid=myId();
$eid=(int)($_GET['id']??0);
$p=$db->query("SELECT e.*,cg.full_name cg_name,cg.phone cg_phone,fm.full_name fm_name,fm.phone fm_phone FROM elderly e LEFT JOIN users cg ON e.assigned_caregiver_id=cg.id LEFT JOIN users fm ON e.family_user_id=fm.id WHERE e.id=$eid AND e.assigned_doctor_id=$uid")->fetch_assoc();
if(!$p){header('Location: patients.php');exit;}
$pageTitle=clean($p['full_name']);

$vits=$db->query("SELECT v.*,u.full_name rec_by FROM vitals v JOIN users u ON v.recorded_by=u.id WHERE v.elderly_id=$eid ORDER BY v.recorded_at DESC LIMIT 10");
$meds=$db->query("SELECT m.*,u.full_name presc FROM medications m JOIN users u ON m.prescribed_by=u.id WHERE m.elderly_id=$eid AND m.is_active=1");
$treats=$db->query("SELECT * FROM treatments WHERE elderly_id=$eid ORDER BY created_at DESC LIMIT 5");
$alts=$db->query("SELECT * FROM alerts WHERE elderly_id=$eid AND is_resolved=0 ORDER BY created_at DESC LIMIT 5");
$notes=$db->query("SELECT pn.*,u.full_name cg FROM progress_notes pn JOIN users u ON pn.caregiver_id=u.id WHERE pn.elderly_id=$eid ORDER BY pn.created_at DESC LIMIT 5");
$meals=$db->query("SELECT * FROM meal_plans WHERE elderly_id=$eid ORDER BY plan_date DESC LIMIT 1")->fetch_assoc();

// Chart vitals
$cv=$db->query("SELECT * FROM vitals WHERE elderly_id=$eid ORDER BY recorded_at ASC LIMIT 14");
$vl=$vbp=$vhr=$vgl=[];
while($r=$cv->fetch_assoc()){$vl[]=date('M d',strtotime($r['recorded_at']));$vbp[]=$r['bp_systolic'];$vhr[]=$r['heart_rate'];$vgl[]=$r['glucose_level'];}

$ag=age($p['date_of_birth']);
$sb=statusBadge($p['status']);

// Active alerts count
$acnt=$db->query("SELECT COUNT(*) c FROM alerts WHERE elderly_id=$eid AND is_resolved=0")->fetch_assoc()['c'];

include '../includes/head.php';
?>

<!-- Patient Header Card -->
<div class="card mb22">
  <div class="card-bd">
    <div style="display:flex;align-items:flex-start;gap:22px;flex-wrap:wrap">
      <div style="width:78px;height:78px;border-radius:18px;background:<?=$p['gender']==='Female'?'linear-gradient(135deg,#f43f5e,#be123c)':'linear-gradient(135deg,#3b82f6,#1d4ed8)'?>;display:flex;align-items:center;justify-content:center;color:#fff;font-size:30px;font-weight:700;font-family:'Fraunces',serif;flex-shrink:0"><?=strtoupper(substr($p['full_name'],0,1))?></div>
      <div style="flex:1">
        <div style="display:flex;align-items:center;gap:11px;flex-wrap:wrap;margin-bottom:8px">
          <h2 style="font-family:'Fraunces',serif;font-size:1.55rem"><?=clean($p['full_name'])?></h2>
          <span class="badge <?=$sb?>"><?=$p['status']?></span>
          <?php if($acnt>0):?><span class="badge badge-danger"><i class="fas fa-bell"></i> <?=$acnt?> Alert<?=$acnt>1?'s':''?></span><?php endif;?>
        </div>
        <div style="display:flex;gap:20px;flex-wrap:wrap;color:var(--muted);font-size:.85rem">
          <span><i class="fas fa-birthday-cake" style="color:var(--green)"></i> <?=$ag?> years (<?=fDate($p['date_of_birth'])?>)</span>
          <span><i class="fas fa-venus-mars" style="color:#3b82f6"></i> <?=$p['gender']?></span>
          <span><i class="fas fa-tint" style="color:#ef4444"></i> <?=$p['blood_type']?:'Unknown'?></span>
          <span><i class="fas fa-door-open" style="color:var(--accent)"></i> Room <?=$p['room_number']?:'N/A'?></span>
          <span><i class="fas fa-calendar" style="color:#8b5cf6"></i> Admitted <?=fDate($p['admission_date'])?></span>
        </div>
        <div style="display:flex;gap:16px;flex-wrap:wrap;margin-top:14px">
          <div style="font-size:.82rem"><span style="color:var(--muted);font-weight:700;text-transform:uppercase;font-size:.7rem;display:block;margin-bottom:3px">Conditions</span><?=clean($p['medical_conditions']?:'None')?></div>
          <div style="font-size:.82rem"><span style="color:var(--muted);font-weight:700;text-transform:uppercase;font-size:.7rem;display:block;margin-bottom:3px">Allergies</span><span style="color:#ef4444"><?=clean($p['allergies']?:'None known')?></span></div>
          <div style="font-size:.82rem"><span style="color:var(--muted);font-weight:700;text-transform:uppercase;font-size:.7rem;display:block;margin-bottom:3px">Caregiver</span><?=clean($p['cg_name']??'Not assigned')?></div>
          <div style="font-size:.82rem"><span style="color:var(--muted);font-weight:700;text-transform:uppercase;font-size:.7rem;display:block;margin-bottom:3px">Family</span><?=clean($p['fm_name']??'Not linked')?></div>
        </div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-self:flex-start">
        <a href="record_vitals.php?eid=<?=$eid?>" class="btn btn-sm btn-primary"><i class="fas fa-heartbeat"></i> Record Vitals</a>
        <a href="add_treatment.php?eid=<?=$eid?>" class="btn btn-sm btn-success"><i class="fas fa-stethoscope"></i> Treatment</a>
        <a href="add_medication.php?eid=<?=$eid?>" class="btn btn-sm btn-blue"><i class="fas fa-pills"></i> Prescribe</a>
        <a href="medication_ai.php?eid=<?=$eid?>" class="btn btn-sm" style="background:linear-gradient(135deg,#16a34a,#0f766e);color:#fff" title="AI Medication Recommender"><i class="fas fa-robot"></i> AI Meds</a>
        <a href="meal_plan_ai.php?eid=<?=$eid?>" class="btn btn-sm" style="background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff" title="AI Meal Planner"><i class="fas fa-utensils"></i> AI Meal</a>
        <a href="chat.php?with=<?=$p['assigned_caregiver_id']?>" class="btn btn-sm btn-secondary"><i class="fas fa-comment"></i> Caregiver</a>
      </div>
    </div>
  </div>
</div>

<?php $alts->data_seek(0); if($alts->num_rows>0):?>
<div class="a-danger mb22">
  <i class="fas fa-exclamation-triangle" style="font-size:17px;flex-shrink:0"></i>
  <div><strong>Active Alerts:</strong>
    <?php while($al=$alts->fetch_assoc()):?>
    <div style="margin-top:4px;font-size:.84rem"><?=$al['severity']==='critical'?'🔴':'🟡'?> <?=clean($al['message'])?></div>
    <?php endwhile;?>
  </div>
</div>
<?php endif;?>

<div class="g2 mb22">
  <div class="card"><div class="card-hd"><h3><i class="fas fa-chart-line"></i> Vital Trends</h3><a href="vitals.php?eid=<?=$eid?>" class="btn btn-sm btn-secondary">Full History</a></div><div class="card-bd"><canvas id="ptChart" height="200"></canvas></div></div>
  <div class="card"><div class="card-hd"><h3><i class="fas fa-heartbeat"></i> Latest Vitals</h3><a href="record_vitals.php?eid=<?=$eid?>" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Record</a></div>
  <div class="card-bd" style="padding:0"><table class="tbl">
    <thead><tr><th>Date</th><th>BP</th><th>HR</th><th>Glucose</th><th>Temp</th><th>O₂</th><th>Level</th></tr></thead>
    <tbody><?php $vits->data_seek(0); while($v=$vits->fetch_assoc()):$vc=match($v['alert_level']){'critical'=>'vital-critical','warning'=>'vital-warning',default=>''};?>
    <tr><td style="font-size:.75rem"><?=fDate($v['recorded_at'],'M d H:i')?></td><td class="<?=$vc?>"><?=$v['bp_systolic'].'/'.$v['bp_diastolic']?></td><td class="<?=$vc?>"><?=$v['heart_rate']?></td><td class="<?=$vc?>"><?=$v['glucose_level']?></td><td><?=$v['temperature']?>°</td><td class="<?=$vc?>"><?=$v['oxygen_saturation']?>%</td><td><span class="badge <?=$vc==='vital-critical'?'badge-danger':($vc==='vital-warning'?'badge-warning':'badge-success')?>"><?=$v['alert_level']?></span></td></tr>
    <?php endwhile;?></tbody>
  </table></div></div>
</div>

<div class="g3 mb22">
  <div class="card"><div class="card-hd"><h3><i class="fas fa-stethoscope"></i> Treatments</h3><a href="add_treatment.php?eid=<?=$eid?>" class="btn btn-xs btn-primary"><i class="fas fa-plus"></i></a></div><div class="card-bd" style="padding:12px">
    <?php while($t=$treats->fetch_assoc()):?><div style="border:1px solid var(--border);border-radius:9px;padding:11px;margin-bottom:9px"><div style="font-weight:700;font-size:.86rem;margin-bottom:3px"><?=clean($t['title'])?></div><div style="font-size:.76rem;color:var(--muted);margin-bottom:6px"><?=clean(substr($t['diagnosis']??'',0,70))?></div><span class="badge <?=$t['status']==='Ongoing'?'badge-info':($t['status']==='Completed'?'badge-success':'badge-warning')?>"><?=$t['status']?></span></div><?php endwhile;?>
  </div></div>
  <div class="card"><div class="card-hd"><h3><i class="fas fa-pills"></i> Medications</h3><a href="add_medication.php?eid=<?=$eid?>" class="btn btn-xs btn-primary"><i class="fas fa-plus"></i></a></div><div class="card-bd" style="padding:12px">
    <?php while($m=$meds->fetch_assoc()):?><div style="background:var(--bg);border-radius:9px;padding:9px;margin-bottom:7px"><div style="font-weight:700;font-size:.83rem;color:var(--green)"><?=clean($m['name'])?></div><div style="font-size:.75rem;color:var(--muted)"><?=$m['dosage']?> · <?=$m['frequency']?> · <?=$m['route']?></div></div><?php endwhile;?>
  </div></div>
  <div class="card"><div class="card-hd"><h3><i class="fas fa-clipboard"></i> Caregiver Notes</h3></div><div class="card-bd" style="padding:12px">
    <?php while($n=$notes->fetch_assoc()):?><div style="border-left:3px solid var(--green-lt);padding:9px 11px;margin-bottom:9px;background:var(--bg);border-radius:0 9px 9px 0"><div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:5px"><span class="badge badge-info" style="font-size:.68rem"><?=$n['mood']?></span><span class="badge badge-success" style="font-size:.68rem">Appetite:<?=$n['appetite']?></span></div><div style="font-size:.8rem"><?=clean(substr($n['notes']??'',0,90))?></div><div style="font-size:.7rem;color:var(--muted);margin-top:5px"><?=clean($n['cg'])?> · <?=fDate($n['created_at'],'M d H:i')?></div></div><?php endwhile;?>
  </div></div>
</div>

<?php if($meals):?>
<div class="card mb22"><div class="card-hd"><h3><i class="fas fa-utensils"></i> Today's Meal Plan</h3><a href="meal_plans.php?eid=<?=$eid?>" class="btn btn-sm btn-secondary">Manage Plans</a></div><div class="card-bd">
  <div class="fr2" style="grid-template-columns:repeat(4,1fr);gap:14px">
    <div style="background:var(--bg);border-radius:9px;padding:12px"><div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:6px">🌅 Breakfast</div><div style="font-size:.82rem"><?=clean($meals['breakfast']??'—')?></div></div>
    <div style="background:var(--bg);border-radius:9px;padding:12px"><div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:6px">☀️ Lunch</div><div style="font-size:.82rem"><?=clean($meals['lunch']??'—')?></div></div>
    <div style="background:var(--bg);border-radius:9px;padding:12px"><div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:6px">🌙 Dinner</div><div style="font-size:.82rem"><?=clean($meals['dinner']??'—')?></div></div>
    <div style="background:var(--bg);border-radius:9px;padding:12px"><div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:6px">🍎 Notes</div><div style="font-size:.82rem;color:#d97706"><?=clean($meals['dietary_notes']??'—')?></div></div>
  </div>
</div></div>
<?php endif;?>

<script>
new Chart(document.getElementById('ptChart').getContext('2d'),{type:'line',data:{labels:<?=json_encode($vl?:['No data'])?>,datasets:[{label:'BP Sys',data:<?=json_encode($vbp?:[0])?>,borderColor:'#ef4444',backgroundColor:'rgba(239,68,68,.07)',tension:.4,fill:true,pointRadius:3},{label:'Heart Rate',data:<?=json_encode($vhr?:[0])?>,borderColor:'#3b82f6',backgroundColor:'rgba(59,130,246,.07)',tension:.4,fill:true,pointRadius:3},{label:'Glucose',data:<?=json_encode($vgl?:[0])?>,borderColor:'#f59e0b',backgroundColor:'rgba(245,158,11,.07)',tension:.4,fill:true,pointRadius:3}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{boxWidth:10,padding:12,font:{size:11}}}},scales:{y:{grid:{color:'rgba(0,0,0,.04)'}},x:{grid:{display:false}}}}});
</script>
<?php include '../includes/foot.php';?>