<?php
require_once '../includes/config.php';
requireRole('admin'); $db=db(); $uid=myId();
$pageTitle='System Reports';

$totals=[
  'elderly'  => $db->query("SELECT COUNT(*) c FROM elderly")->fetch_assoc()['c'],
  'vitals'   => $db->query("SELECT COUNT(*) c FROM vitals")->fetch_assoc()['c'],
  'alerts'   => $db->query("SELECT COUNT(*) c FROM alerts")->fetch_assoc()['c'],
  'meds'     => $db->query("SELECT COUNT(*) c FROM medications WHERE is_active=1")->fetch_assoc()['c'],
  'treats'   => $db->query("SELECT COUNT(*) c FROM treatments")->fetch_assoc()['c'],
  'appts'    => $db->query("SELECT COUNT(*) c FROM appointments")->fetch_assoc()['c'],
  'notes'    => $db->query("SELECT COUNT(*) c FROM progress_notes")->fetch_assoc()['c'],
  'msgs'     => $db->query("SELECT COUNT(*) c FROM messages")->fetch_assoc()['c'],
];

$critical_pts=$db->query("SELECT e.*,d.full_name dname,c.full_name cname FROM elderly e LEFT JOIN users d ON e.assigned_doctor_id=d.id LEFT JOIN users c ON e.assigned_caregiver_id=c.id WHERE e.status='Critical' ORDER BY e.full_name");
$top_alerts=$db->query("SELECT elderly_id,e.full_name,COUNT(*) cnt FROM alerts a JOIN elderly e ON a.elderly_id=e.id WHERE a.created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY) GROUP BY elderly_id ORDER BY cnt DESC LIMIT 5");

include '../includes/head.php';
?>
<div style="margin-bottom:20px"><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">System Overview Reports</h3><p style="color:var(--muted);font-size:.84rem">Generated: <?=date('F j, Y H:i')?></p></div>

<div class="stats mb22">
  <div class="scard gc"><div class="scard-icon ic-g"><i class="fas fa-user-injured"></i></div><div class="scard-val"><?=$totals['elderly']?></div><div class="scard-lbl">Total Patients</div></div>
  <div class="scard bc"><div class="scard-icon ic-b"><i class="fas fa-heartbeat"></i></div><div class="scard-val"><?=$totals['vitals']?></div><div class="scard-lbl">Vital Records</div></div>
  <div class="scard oc"><div class="scard-icon ic-o"><i class="fas fa-bell"></i></div><div class="scard-val"><?=$totals['alerts']?></div><div class="scard-lbl">Total Alerts</div></div>
  <div class="scard rc"><div class="scard-icon ic-r"><i class="fas fa-pills"></i></div><div class="scard-val"><?=$totals['meds']?></div><div class="scard-lbl">Active Medications</div></div>
</div>

<div class="g2 mb22">
  <div class="card">
    <div class="card-hd"><h3><i class="fas fa-exclamation-circle" style="color:#ef4444"></i> Critical Patients</h3></div>
    <div class="card-bd" style="padding:0">
      <table class="tbl">
        <thead><tr><th>Patient</th><th>Doctor</th><th>Caregiver</th><th>Room</th></tr></thead>
        <tbody><?php while($p=$critical_pts->fetch_assoc()):?>
        <tr><td style="font-weight:600"><?=clean($p['full_name'])?></td><td style="font-size:.82rem"><?=clean($p['dname']??'—')?></td><td style="font-size:.82rem"><?=clean($p['cname']??'—')?></td><td><?=$p['room_number']?:'—'?></td></tr>
        <?php endwhile;?></tbody>
      </table>
    </div>
  </div>
  <div class="card">
    <div class="card-hd"><h3><i class="fas fa-chart-bar"></i> Most Alerts (30 Days)</h3></div>
    <div class="card-bd" style="padding:0">
      <table class="tbl">
        <thead><tr><th>Patient</th><th>Alert Count</th><th>Severity</th></tr></thead>
        <tbody><?php while($a=$top_alerts->fetch_assoc()):?>
        <tr><td style="font-weight:600"><?=clean($a['full_name'])?></td><td><span class="badge badge-danger"><?=$a['cnt']?></span></td><td><div class="pbar" style="width:100px"><div class="pfill" style="width:<?=min(100,($a['cnt']/10)*100)?>%;background:linear-gradient(90deg,#ef4444,#f97316)"></div></div></td></tr>
        <?php endwhile;?></tbody>
      </table>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-hd"><h3><i class="fas fa-table"></i> System Summary</h3></div>
  <div class="card-bd">
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px">
      <?php foreach([['Treatments','stethoscope',$totals['treats'],'ic-t'],['Appointments','calendar',$totals['appts'],'ic-b'],['Progress Notes','clipboard',$totals['notes'],'ic-g'],['Messages Sent','comment',$totals['msgs'],'ic-p']] as [$lbl,$ico,$val,$ic]):?>
      <div style="text-align:center;padding:18px;background:var(--bg);border-radius:11px">
        <div class="scard-icon <?=$ic?>" style="margin:0 auto 11px"><i class="fas fa-<?=$ico?>"></i></div>
        <div style="font-family:'Fraunces',serif;font-size:1.8rem;font-weight:700"><?=$val?></div>
        <div style="font-size:.82rem;color:var(--muted)"><?=$lbl?></div>
      </div>
      <?php endforeach;?>
    </div>
  </div>
</div>
<?php include '../includes/foot.php';?>
