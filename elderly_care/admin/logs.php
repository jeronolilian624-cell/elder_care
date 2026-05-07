<?php
require_once '../includes/config.php';
requireRole('admin'); $db=db(); $uid=myId();
$pageTitle='Activity Logs';
$logs=$db->query("SELECT al.*,u.full_name,u.role FROM activity_logs al JOIN users u ON al.user_id=u.id ORDER BY al.created_at DESC LIMIT 150");
$rc=['admin'=>'#1a2e2a','doctor'=>'#0c2d5e','caregiver'=>'#14532d','family'=>'#3b1f6e'];
include '../includes/head.php';
?>
<div style="margin-bottom:20px"><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Activity Logs</h3><p style="color:var(--muted);font-size:.84rem">All system activity records</p></div>
<div class="card mb18"><div class="card-bd" style="padding:12px 16px"><input type="text" class="fc" id="srch" placeholder="Search logs..." style="max-width:280px"></div></div>
<div class="card"><div class="card-bd" style="padding:0">
<table class="tbl" id="ltbl">
<thead><tr><th>User</th><th>Role</th><th>Action</th><th>Details</th><th>IP Address</th><th>Time</th></tr></thead>
<tbody>
<?php while($l=$logs->fetch_assoc()):$col=$rc[$l['role']]??'#333';?>
<tr>
  <td><div style="display:flex;align-items:center;gap:8px"><div style="width:30px;height:30px;border-radius:7px;background:<?=$col?>;display:flex;align-items:center;justify-content:center;color:#fff;font-size:11px;font-weight:700"><?=strtoupper(substr($l['full_name'],0,1))?></div><span style="font-weight:600;font-size:.86rem"><?=clean($l['full_name'])?></span></div></td>
  <td><span class="badge <?=match($l['role']){'doctor'=>'badge-info','caregiver'=>'badge-success','family'=>'badge-purple',default=>'badge-secondary'}?>"><?=ucfirst($l['role'])?></span></td>
  <td style="font-weight:600;font-size:.84rem"><?=clean($l['action'])?></td>
  <td style="font-size:.8rem;color:var(--muted)"><?=clean($l['details']??'—')?></td>
  <td style="font-size:.78rem;font-family:monospace"><?=clean($l['ip_address']??'—')?></td>
  <td style="font-size:.78rem"><?=fDate($l['created_at'],'M d, Y H:i')?></td>
</tr>
<?php endwhile;?>
</tbody></table>
</div></div>
<script>document.getElementById('srch').addEventListener('input',function(){const q=this.value.toLowerCase();document.querySelectorAll('#ltbl tbody tr').forEach(r=>{r.style.display=r.textContent.toLowerCase().includes(q)?'':'none'});});</script>
<?php include '../includes/foot.php';?>
