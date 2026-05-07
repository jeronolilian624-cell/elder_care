<?php
require_once '../includes/config.php';
requireRole('admin'); $db=db(); $uid=myId();
$pageTitle='Manage Users';

if(isset($_GET['toggle'])){
  $tid=(int)$_GET['toggle'];
  $db->query("UPDATE users SET is_active=1-is_active WHERE id=$tid AND role!='admin'");
  logAct($uid,'Toggled User',"User $tid");
  header('Location: users.php?msg=User+status+updated'); exit;
}

$rf=clean($_GET['role']??'');
$wh=$rf?"WHERE u.role='$rf'":"WHERE u.role!='admin'";
$users=$db->query("SELECT u.*, (SELECT COUNT(*) FROM elderly WHERE assigned_doctor_id=u.id OR assigned_caregiver_id=u.id OR family_user_id=u.id) pts FROM users u $wh ORDER BY u.role,u.full_name");
include '../includes/head.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
  <div><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">User Management</h3><p style="color:var(--muted);font-size:.84rem">View and manage all system users</p></div>
</div>
<div class="card mb18"><div class="card-bd" style="padding:12px 16px">
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    <a href="users.php" class="btn btn-sm <?=!$rf?'btn-primary':'btn-secondary'?>">All</a>
    <a href="users.php?role=doctor" class="btn btn-sm <?=$rf==='doctor'?'btn-primary':'btn-secondary'?>"><i class="fas fa-user-md"></i> Doctors</a>
    <a href="users.php?role=caregiver" class="btn btn-sm <?=$rf==='caregiver'?'btn-primary':'btn-secondary'?>"><i class="fas fa-hands-helping"></i> Caregivers</a>
    <a href="users.php?role=family" class="btn btn-sm <?=$rf==='family'?'btn-primary':'btn-secondary'?>"><i class="fas fa-home"></i> Family</a>
    <input type="text" class="fc" id="srch" placeholder="Search users..." style="max-width:220px;margin-left:auto">
  </div>
</div></div>
<div class="card"><div class="card-bd" style="padding:0">
<table class="tbl" id="utbl">
<thead><tr><th>Name</th><th>Role</th><th>Email</th><th>Phone</th><th>Specialization</th><th>Patients</th><th>Registered</th><th>Last Login</th><th>Status</th><th>Action</th></tr></thead>
<tbody>
<?php while($u=$users->fetch_assoc()):
  $rb=match($u['role']){'doctor'=>'badge-info','caregiver'=>'badge-success','family'=>'badge-purple',default=>'badge-secondary'};
?>
<tr>
  <td><div style="display:flex;align-items:center;gap:8px">
    <div class="pat-av" style="width:34px;height:34px;font-size:13px"><?=strtoupper(substr($u['full_name'],0,1))?></div>
    <div style="font-weight:600;font-size:.87rem"><?=clean($u['full_name'])?></div>
  </div></td>
  <td><span class="badge <?=$rb?>"><?=ucfirst($u['role'])?></span></td>
  <td style="font-size:.82rem"><?=clean($u['email'])?></td>
  <td style="font-size:.82rem"><?=clean($u['phone']??'—')?></td>
  <td style="font-size:.82rem"><?=clean($u['specialization']??'—')?></td>
  <td style="text-align:center"><?=$u['pts']?></td>
  <td style="font-size:.78rem"><?=fDate($u['created_at'],'M d, Y')?></td>
  <td style="font-size:.78rem"><?=$u['last_login']?fDate($u['last_login'],'M d H:i'):'Never'?></td>
  <td><span class="badge <?=$u['is_active']?'badge-success':'badge-danger'?>"><?=$u['is_active']?'Active':'Inactive'?></span></td>
  <td><a href="users.php?toggle=<?=$u['id']?>" class="btn btn-xs <?=$u['is_active']?'btn-danger':'btn-success'?>" onclick="return confirm('Toggle status?')"><?=$u['is_active']?'Disable':'Enable'?></a></td>
</tr>
<?php endwhile;?>
</tbody></table>
</div></div>
<script>document.getElementById('srch').addEventListener('input',function(){const q=this.value.toLowerCase();document.querySelectorAll('#utbl tbody tr').forEach(r=>{r.style.display=r.textContent.toLowerCase().includes(q)?'':'none'});});</script>
<?php include '../includes/foot.php';?>
