<?php
require_once '../includes/config.php';
requireRole('admin');
$pageTitle='Admin Dashboard'; $db=db(); $uid=myId();

$tusers=$db->query("SELECT COUNT(*) c FROM users WHERE role!='admin'")->fetch_assoc()['c'];
$telderly=$db->query("SELECT COUNT(*) c FROM elderly")->fetch_assoc()['c'];
$talerts=$db->query("SELECT COUNT(*) c FROM alerts WHERE is_resolved=0")->fetch_assoc()['c'];
$tcrit=$db->query("SELECT COUNT(*) c FROM elderly WHERE status='Critical'")->fetch_assoc()['c'];
$tdocs=$db->query("SELECT COUNT(*) c FROM users WHERE role='doctor'")->fetch_assoc()['c'];
$tcares=$db->query("SELECT COUNT(*) c FROM users WHERE role='caregiver'")->fetch_assoc()['c'];
$tfam=$db->query("SELECT COUNT(*) c FROM users WHERE role='family'")->fetch_assoc()['c'];

$rusers=$db->query("SELECT * FROM users WHERE role!='admin' ORDER BY created_at DESC LIMIT 8");
$logs=$db->query("SELECT al.*,u.full_name,u.role FROM activity_logs al JOIN users u ON al.user_id=u.id ORDER BY al.created_at DESC LIMIT 12");

// Charts
$monthly=$db->query("SELECT DATE_FORMAT(recorded_at,'%Y-%m') mn,COUNT(*) c FROM vitals WHERE recorded_at>=DATE_SUB(NOW(),INTERVAL 6 MONTH) GROUP BY mn ORDER BY mn");
$ml=$mv=[];while($r=$monthly->fetch_assoc()){$ml[]=$r['mn'];$mv[]=$r['c'];}
$usersChart=['Admin'=>1,'Doctors'=>$tdocs,'Caregivers'=>$tcares,'Family'=>$tfam];

// Handle user toggle
if(isset($_GET['toggle'])){
  $tid=(int)$_GET['toggle'];
  $db->query("UPDATE users SET is_active=1-is_active WHERE id=$tid AND role!='admin'");
  logAct($uid,'Toggled User',"User $tid");
  header('Location: dashboard.php?msg=User+status+updated'); exit;
}

include '../includes/head.php';
?>
<div class="stats mb22">
  <div class="scard gc"><div class="scard-icon ic-g"><i class="fas fa-users"></i></div><div class="scard-val"><?=$tusers?></div><div class="scard-lbl">Total Users</div></div>
  <div class="scard bc"><div class="scard-icon ic-b"><i class="fas fa-user-injured"></i></div><div class="scard-val"><?=$telderly?></div><div class="scard-lbl">Elderly Patients</div></div>
  <div class="scard oc"><div class="scard-icon ic-o"><i class="fas fa-bell"></i></div><div class="scard-val"><?=$talerts?></div><div class="scard-lbl">Active Alerts</div></div>
  <div class="scard rc"><div class="scard-icon ic-r"><i class="fas fa-exclamation"></i></div><div class="scard-val"><?=$tcrit?></div><div class="scard-lbl">Critical Patients</div></div>
</div>

<!-- Role breakdown -->
<div class="g3 mb22">
  <div class="card" style="text-align:center;padding:20px"><div style="font-size:2rem;margin-bottom:4px">👨‍⚕️</div><div style="font-family:'Fraunces',serif;font-size:1.8rem;font-weight:700;color:var(--blue)"><?=$tdocs?></div><div style="color:var(--muted);font-size:.84rem">Doctors</div></div>
  <div class="card" style="text-align:center;padding:20px"><div style="font-size:2rem;margin-bottom:4px">🤲</div><div style="font-family:'Fraunces',serif;font-size:1.8rem;font-weight:700;color:var(--green)"><?=$tcares?></div><div style="color:var(--muted);font-size:.84rem">Caregivers</div></div>
  <div class="card" style="text-align:center;padding:20px"><div style="font-size:2rem;margin-bottom:4px">👨‍👩‍👧</div><div style="font-family:'Fraunces',serif;font-size:1.8rem;font-weight:700;color:var(--purple)"><?=$tfam?></div><div style="color:var(--muted);font-size:.84rem">Family Members</div></div>
</div>

<div class="g2 mb22">
  <div class="card"><div class="card-hd"><h3><i class="fas fa-chart-bar"></i> Vital Records (6 Months)</h3></div><div class="card-bd"><canvas id="vitChart" height="200"></canvas></div></div>
  <div class="card"><div class="card-hd"><h3><i class="fas fa-chart-pie"></i> User Distribution</h3></div><div class="card-bd"><canvas id="usrChart" height="200"></canvas></div></div>
</div>

<div class="g21">
  <div class="card">
    <div class="card-hd"><h3><i class="fas fa-users"></i> Recent Users</h3><a href="users.php" class="btn btn-sm btn-primary"><i class="fas fa-cog"></i> Manage</a></div>
    <div class="card-bd" style="padding:0"><table class="tbl">
      <thead><tr><th>Name</th><th>Role</th><th>Email</th><th>Registered</th><th>Status</th><th>Action</th></tr></thead>
      <tbody><?php while($u=$rusers->fetch_assoc()):
        $rb=match($u['role']){'doctor'=>'badge-info','caregiver'=>'badge-success','family'=>'badge-purple',default=>'badge-secondary'};
      ?><tr>
        <td><div style="display:flex;align-items:center;gap:8px"><div class="pat-av" style="width:30px;height:30px;font-size:11px"><?=strtoupper(substr($u['full_name'],0,1))?></div><span style="font-weight:600;font-size:.86rem"><?=clean($u['full_name'])?></span></div></td>
        <td><span class="badge <?=$rb?>"><?=ucfirst($u['role'])?></span></td>
        <td style="font-size:.8rem"><?=clean($u['email'])?></td>
        <td style="font-size:.78rem"><?=fDate($u['created_at'],'M d, Y')?></td>
        <td><span class="badge <?=$u['is_active']?'badge-success':'badge-danger'?>"><?=$u['is_active']?'Active':'Inactive'?></span></td>
        <td><a href="dashboard.php?toggle=<?=$u['id']?>" class="btn btn-xs <?=$u['is_active']?'btn-danger':'btn-success'?>" onclick="return confirm('Toggle user status?')"><?=$u['is_active']?'Disable':'Enable'?></a></td>
      </tr><?php endwhile;?></tbody>
    </table></div>
  </div>
  <div class="card">
    <div class="card-hd"><h3><i class="fas fa-history"></i> Activity Log</h3><a href="logs.php" class="btn btn-sm btn-secondary">All</a></div>
    <div class="card-bd" style="padding:12px">
      <?php while($l=$logs->fetch_assoc()):$rc=${'rc_'.$l['role']}??'#333';?>
      <div style="display:flex;gap:9px;margin-bottom:9px;padding:9px;background:var(--bg);border-radius:9px">
        <div style="width:30px;height:30px;background:var(--grad-green,linear-gradient(135deg,#16a34a,#0f766e));border-radius:7px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:11px;font-weight:700;flex-shrink:0"><?=strtoupper(substr($l['full_name'],0,1))?></div>
        <div style="min-width:0">
          <div style="font-weight:600;font-size:.81rem"><?=clean($l['full_name'])?> <span style="font-weight:400;color:var(--muted)">·</span> <?=clean($l['action'])?></div>
          <div style="font-size:.72rem;color:var(--muted)"><?=fDate($l['created_at'],'M d H:i')?></div>
        </div>
      </div>
      <?php endwhile;?>
    </div>
  </div>
</div>

<script>
new Chart(document.getElementById('vitChart'),{type:'bar',data:{labels:<?=json_encode($ml?:['No data'])?>,datasets:[{label:'Vital Readings',data:<?=json_encode($mv?:[0])?>,backgroundColor:'rgba(22,163,74,.7)',borderRadius:5}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{grid:{color:'rgba(0,0,0,.04)'}},x:{grid:{display:false}}}}});
new Chart(document.getElementById('usrChart'),{type:'doughnut',data:{labels:['Doctors','Caregivers','Family'],datasets:[{data:[<?=$tdocs?>,<?=$tcares?>,<?=$tfam?>],backgroundColor:['#3b82f6','#16a34a','#8b5cf6'],borderWidth:0,hoverOffset:8}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{boxWidth:10,padding:12}}},cutout:'60%'}});
</script>
<?php include '../includes/foot.php';?>
