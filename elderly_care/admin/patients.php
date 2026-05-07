<?php
require_once '../includes/config.php';
requireRole('admin'); $db=db(); $uid=myId();
$pageTitle='All Patients';
$all=$db->query("SELECT e.*,d.full_name dname,c.full_name cname,f.full_name fname,
  (SELECT COUNT(*) FROM alerts WHERE elderly_id=e.id AND is_resolved=0) acnt,
  v.bp_systolic,v.bp_diastolic,v.alert_level
  FROM elderly e
  LEFT JOIN users d ON e.assigned_doctor_id=d.id
  LEFT JOIN users c ON e.assigned_caregiver_id=c.id
  LEFT JOIN users f ON e.family_user_id=f.id
  LEFT JOIN (SELECT v1.* FROM vitals v1 JOIN (SELECT elderly_id,MAX(id) mid FROM vitals GROUP BY elderly_id) vm ON v1.elderly_id=vm.elderly_id AND v1.id=vm.mid) v ON e.id=v.elderly_id
  ORDER BY e.status DESC,e.full_name");
include '../includes/head.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
  <div><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">All Elderly Patients</h3><p style="color:var(--muted);font-size:.84rem">System-wide patient overview</p></div>
</div>
<div class="card mb18"><div class="card-bd" style="padding:12px 16px"><input type="text" class="fc" id="srch" placeholder="Search patients..." style="max-width:280px"></div></div>
<div class="card"><div class="card-bd" style="padding:0">
<table class="tbl" id="ptbl">
<thead><tr><th>Patient</th><th>Age/Sex</th><th>Conditions</th><th>Doctor</th><th>Caregiver</th><th>Family</th><th>Last BP</th><th>Status</th><th>Alerts</th><th>Admitted</th></tr></thead>
<tbody>
<?php while($p=$all->fetch_assoc()):$sb=statusBadge($p['status']);$ac=match($p['alert_level']??'normal'){'critical'=>'vital-critical','warning'=>'vital-warning',default=>''};?>
<tr>
  <td><div style="display:flex;align-items:center;gap:8px"><div class="pat-av" style="width:32px;height:32px;font-size:12px"><?=strtoupper(substr($p['full_name'],0,1))?></div><div style="font-weight:600;font-size:.87rem"><?=clean($p['full_name'])?></div></div></td>
  <td><?=age($p['date_of_birth'])?> / <?=$p['gender']?></td>
  <td style="font-size:.78rem;max-width:130px"><?=clean(substr($p['medical_conditions']??'—',0,50))?></td>
  <td style="font-size:.8rem"><?=clean($p['dname']??'—')?></td>
  <td style="font-size:.8rem"><?=clean($p['cname']??'—')?></td>
  <td style="font-size:.8rem"><?=clean($p['fname']??'—')?></td>
  <td class="<?=$ac?>"><?=$p['bp_systolic']?$p['bp_systolic'].'/'.$p['bp_diastolic']:'—'?></td>
  <td><span class="badge <?=$sb?>"><?=$p['status']?></span></td>
  <td><?php if($p['acnt']>0):?><span class="badge badge-danger"><i class="fas fa-bell"></i> <?=$p['acnt']?></span><?php else:?><span class="badge badge-success">✓</span><?php endif;?></td>
  <td style="font-size:.78rem"><?=fDate($p['admission_date'],'M d, Y')?></td>
</tr>
<?php endwhile;?>
</tbody></table>
</div></div>
<script>document.getElementById('srch').addEventListener('input',function(){const q=this.value.toLowerCase();document.querySelectorAll('#ptbl tbody tr').forEach(r=>{r.style.display=r.textContent.toLowerCase().includes(q)?'':'none'});});</script>
<?php include '../includes/foot.php';?>
