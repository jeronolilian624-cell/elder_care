<?php
require_once '../includes/config.php';
requireRole('doctor');
$pageTitle = 'Doctor Dashboard';
$db = db(); $uid = myId();

$total   = $db->query("SELECT COUNT(*) c FROM elderly WHERE assigned_doctor_id=$uid")->fetch_assoc()['c'];
$crit    = $db->query("SELECT COUNT(*) c FROM elderly WHERE assigned_doctor_id=$uid AND status='Critical'")->fetch_assoc()['c'];
$ualerts = unreadAlerts($uid,'doctor');
$appts   = $db->query("SELECT COUNT(*) c FROM appointments WHERE doctor_id=$uid AND DATE(appointment_datetime)=CURDATE()")->fetch_assoc()['c'];

// Patients with latest vitals
$pts = $db->query("
  SELECT e.*,
    v.bp_systolic,v.bp_diastolic,v.heart_rate,v.glucose_level,v.oxygen_saturation,v.alert_level,v.recorded_at,
    u.full_name caregiver_name
  FROM elderly e
  LEFT JOIN (SELECT v1.* FROM vitals v1 JOIN (SELECT elderly_id,MAX(id) mid FROM vitals GROUP BY elderly_id) vm ON v1.elderly_id=vm.elderly_id AND v1.id=vm.mid) v ON e.id=v.elderly_id
  LEFT JOIN users u ON e.assigned_caregiver_id=u.id
  WHERE e.assigned_doctor_id=$uid ORDER BY e.status DESC,e.full_name LIMIT 8
");

// Unresolved alerts
$alts = $db->query("SELECT a.*,e.full_name pname FROM alerts a JOIN elderly e ON a.elderly_id=e.id WHERE e.assigned_doctor_id=$uid AND a.is_resolved=0 ORDER BY a.created_at DESC LIMIT 6");

// Upcoming appointments
$ups = $db->query("SELECT ap.*,e.full_name pname FROM appointments ap JOIN elderly e ON ap.elderly_id=e.id WHERE ap.doctor_id=$uid AND ap.appointment_datetime>=NOW() AND ap.status='Scheduled' ORDER BY ap.appointment_datetime LIMIT 4");

// Chart data - 7 day vitals trend
$ch = $db->query("SELECT DATE(v.recorded_at) d,AVG(bp_systolic) bs,AVG(heart_rate) hr,AVG(glucose_level) gl FROM vitals v JOIN elderly e ON v.elderly_id=e.id WHERE e.assigned_doctor_id=$uid AND v.recorded_at>=DATE_SUB(NOW(),INTERVAL 7 DAY) GROUP BY d ORDER BY d");
$cl=$cb=$chr=$cgl=[];
while($r=$ch->fetch_assoc()){$cl[]=date('M d',strtotime($r['d']));$cb[]=round($r['bs'],1);$chr[]=round($r['hr'],1);$cgl[]=round($r['gl'],1);}

// Patient status distribution
$sd=$db->query("SELECT status,COUNT(*) c FROM elderly WHERE assigned_doctor_id=$uid GROUP BY status");
$sl=$sv=[];while($r=$sd->fetch_assoc()){$sl[]=$r['status'];$sv[]=$r['c'];}

include '../includes/head.php';
?>

<div class="stats mb22">
  <div class="scard gc"><div class="scard-icon ic-g"><i class="fas fa-user-injured"></i></div><div class="scard-val"><?=$total?></div><div class="scard-lbl">Total Patients</div><span class="scard-tag tag-up"><i class="fas fa-check"></i> Active</span></div>
  <div class="scard rc"><div class="scard-icon ic-r"><i class="fas fa-exclamation-triangle"></i></div><div class="scard-val"><?=$crit?></div><div class="scard-lbl">Critical Cases</div><?php if($crit>0):?><span class="scard-tag tag-dn"><i class="fas fa-circle"></i> Attention</span><?php else:?><span class="scard-tag tag-up"><i class="fas fa-check"></i> All OK</span><?php endif;?></div>
  <div class="scard oc"><div class="scard-icon ic-o"><i class="fas fa-bell"></i></div><div class="scard-val"><?=$ualerts?></div><div class="scard-lbl">Active Alerts</div><?php if($ualerts>0):?><span class="scard-tag tag-dn"><i class="fas fa-dot-circle"></i> Action needed</span><?php else:?><span class="scard-tag tag-up"><i class="fas fa-check"></i> Clear</span><?php endif;?></div>
  <div class="scard bc"><div class="scard-icon ic-b"><i class="fas fa-calendar-day"></i></div><div class="scard-val"><?=$appts?></div><div class="scard-lbl">Today's Appts</div><span class="scard-tag tag-nt"><i class="fas fa-clock"></i> Scheduled</span></div>
</div>

<div class="g2 mb22">
  <div class="card">
    <div class="card-hd"><h3><i class="fas fa-chart-line"></i> 7-Day Vital Trends</h3><a href="analytics.php" class="btn btn-sm btn-secondary">Full Analytics</a></div>
    <div class="card-bd"><canvas id="vitChart" height="200"></canvas></div>
  </div>
  <div class="card">
    <div class="card-hd"><h3><i class="fas fa-chart-pie"></i> Patient Status</h3><a href="patients.php" class="btn btn-sm btn-secondary">All Patients</a></div>
    <div class="card-bd"><canvas id="statChart" height="200"></canvas></div>
  </div>
</div>

<div class="g21 mb22">
  <div class="card">
    <div class="card-hd"><h3><i class="fas fa-user-injured"></i> My Patients</h3><div style="display:flex;gap:8px"><a href="register_elderly.php" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Add</a><a href="patients.php" class="btn btn-sm btn-secondary">All</a></div></div>
    <div class="card-bd" style="padding:0">
      <table class="tbl">
        <thead><tr><th>Patient</th><th>Last BP</th><th>Glucose</th><th>O₂</th><th>Caregiver</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php $pts->data_seek(0); while($p=$pts->fetch_assoc()):
          $ac=match($p['alert_level']??'normal'){'critical'=>'vital-critical','warning'=>'vital-warning',default=>''};
          $sb=statusBadge($p['status']);
        ?>
        <tr>
          <td><div style="display:flex;align-items:center;gap:9px"><div class="pat-av"><?=strtoupper(substr($p['full_name'],0,1))?></div><div><div style="font-weight:600;font-size:.88rem"><?=clean($p['full_name'])?></div><div style="font-size:.72rem;color:var(--muted)">Rm <?=$p['room_number']?:'N/A'?></div></div></div></td>
          <td class="<?=$ac?>"><?=$p['bp_systolic']?$p['bp_systolic'].'/'.$p['bp_diastolic']:'—'?></td>
          <td class="<?=$ac?>"><?=$p['glucose_level']?$p['glucose_level'].' mg/dL':'—'?></td>
          <td class="<?=$ac?>"><?=$p['oxygen_saturation']?$p['oxygen_saturation'].'%':'—'?></td>
          <td style="font-size:.82rem"><?=clean($p['caregiver_name']??'—')?></td>
          <td><span class="badge <?=$sb?>"><?=$p['status']?></span></td>
          <td><a href="patient_detail.php?id=<?=$p['id']?>" class="btn btn-xs btn-primary">View</a></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div>
    <div class="card mb18">
      <div class="card-hd"><h3><i class="fas fa-bell"></i> Alerts</h3><a href="alerts.php" class="btn btn-sm btn-secondary">All</a></div>
      <div class="card-bd" style="padding:12px">
        <?php $alts->data_seek(0); while($al=$alts->fetch_assoc()):$sc=sevColor($al['severity']);?>
        <div style="border-left:4px solid <?=$sc?>;padding:9px 11px;margin-bottom:9px;background:var(--bg);border-radius:0 9px 9px 0">
          <div style="font-weight:700;font-size:.78rem;color:<?=$sc?>"><?=strtoupper($al['severity'])?> · <?=clean($al['alert_type'])?></div>
          <div style="font-size:.8rem;margin:3px 0"><?=clean(substr($al['message'],0,75))?>...</div>
          <div style="font-size:.72rem;color:var(--muted)"><?=clean($al['pname'])?> · <?=fDate($al['created_at'],'M d, H:i')?></div>
        </div>
        <?php endwhile; if($ualerts==0):?><div style="text-align:center;padding:18px;color:var(--muted)"><i class="fas fa-check-circle" style="font-size:26px;color:var(--green-lt);display:block;margin-bottom:6px"></i>No active alerts</div><?php endif;?>
      </div>
    </div>
    <div class="card">
      <div class="card-hd"><h3><i class="fas fa-calendar"></i> Upcoming</h3><a href="appointments.php" class="btn btn-sm btn-secondary">All</a></div>
      <div class="card-bd" style="padding:12px">
        <?php while($ap=$ups->fetch_assoc()):?>
        <div style="display:flex;align-items:center;gap:9px;padding:9px;background:var(--bg);border-radius:9px;margin-bottom:7px">
          <div style="width:38px;height:38px;background:var(--grad-blue,linear-gradient(135deg,#3b82f6,#1d4ed8));border-radius:8px;display:flex;align-items:center;justify-content:center;color:#fff;flex-shrink:0"><i class="fas fa-calendar-day"></i></div>
          <div style="min-width:0"><div style="font-weight:600;font-size:.83rem"><?=clean($ap['pname'])?></div><div style="font-size:.75rem;color:var(--muted)"><?=clean($ap['title'])?></div><div style="font-size:.73rem;color:#3b82f6;font-weight:600"><?=fDate($ap['appointment_datetime'],'M d, H:i')?></div></div>
        </div>
        <?php endwhile;?>
      </div>
    </div>
  </div>
</div>

<script>
const grn='#16a34a',red='#ef4444',ylw='#f59e0b',blu='#3b82f6';
const lo={responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{boxWidth:10,padding:12,font:{size:11}}}},scales:{y:{grid:{color:'rgba(0,0,0,.04)'}},x:{grid:{display:false}}}};
new Chart(document.getElementById('vitChart').getContext('2d'),{type:'line',data:{labels:<?=json_encode($cl?:['No data'])?>,datasets:[{label:'BP Systolic',data:<?=json_encode($cb?:[0])?>,borderColor:red,backgroundColor:'rgba(239,68,68,.07)',tension:.4,fill:true,pointRadius:3},{label:'Heart Rate',data:<?=json_encode($chr?:[0])?>,borderColor:blu,backgroundColor:'rgba(59,130,246,.07)',tension:.4,fill:true,pointRadius:3},{label:'Glucose mg/dL',data:<?=json_encode($cgl?:[0])?>,borderColor:ylw,backgroundColor:'rgba(245,158,11,.07)',tension:.4,fill:true,pointRadius:3}]},options:lo});
new Chart(document.getElementById('statChart').getContext('2d'),{type:'doughnut',data:{labels:<?=json_encode($sl?:['None'])?>,datasets:[{data:<?=json_encode($sv?:[1])?>,backgroundColor:['#3b82f6','#16a34a','#ef4444','#64748b'],borderWidth:0,hoverOffset:8}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{boxWidth:10,padding:12}}},cutout:'62%'}});
</script>
<?php include '../includes/foot.php'; ?>
