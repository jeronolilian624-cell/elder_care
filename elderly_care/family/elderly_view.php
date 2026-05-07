<?php require_once '../includes/config.php'; requireRole('family'); $db=db(); $uid=myId(); $pageTitle='My Loved One';
$p=$db->query("SELECT e.*,d.full_name dname,d.phone dphone,d.email demail,c.full_name cname,c.phone cphone FROM elderly e LEFT JOIN users d ON e.assigned_doctor_id=d.id LEFT JOIN users c ON e.assigned_caregiver_id=c.id WHERE e.family_user_id=$uid LIMIT 1")->fetch_assoc();
if(!$p){header('Location: dashboard.php');exit;}
$treats=$db->query("SELECT * FROM treatments WHERE elderly_id={$p['id']} ORDER BY created_at DESC LIMIT 5");
$meals=$db->query("SELECT * FROM meal_plans WHERE elderly_id={$p['id']} ORDER BY plan_date DESC LIMIT 1")->fetch_assoc();
$notes=$db->query("SELECT pn.*,u.full_name cg FROM progress_notes pn JOIN users u ON pn.caregiver_id=u.id WHERE pn.elderly_id={$p['id']} ORDER BY pn.created_at DESC LIMIT 5");
include '../includes/head.php';?>
<div class="card mb22"><div class="card-bd">
<div style="display:flex;align-items:flex-start;gap:22px;flex-wrap:wrap">
<div style="width:80px;height:80px;border-radius:18px;background:<?=$p['gender']==='Female'?'linear-gradient(135deg,#f43f5e,#be123c)':'linear-gradient(135deg,#3b82f6,#1d4ed8)'?>;display:flex;align-items:center;justify-content:center;color:#fff;font-size:30px;font-weight:700;flex-shrink:0"><?=strtoupper(substr($p['full_name'],0,1))?></div>
<div style="flex:1">
<h2 style="font-family:'Fraunces',serif;font-size:1.5rem;margin-bottom:8px"><?=clean($p['full_name'])?> <span class="badge <?=statusBadge($p['status'])?>"><?=$p['status']?></span></h2>
<div style="display:flex;gap:18px;flex-wrap:wrap;font-size:.84rem;color:var(--muted)">
<span><i class="fas fa-birthday-cake" style="color:var(--green)"></i> Age <?=age($p['date_of_birth'])?> (<?=fDate($p['date_of_birth'])?>)</span>
<span><i class="fas fa-tint" style="color:#ef4444"></i> <?=$p['blood_type']?:'Unknown'?></span>
<span><i class="fas fa-door-open" style="color:var(--accent)"></i> Room <?=$p['room_number']?:'N/A'?></span>
</div>
<div style="margin-top:14px;display:grid;grid-template-columns:1fr 1fr;gap:12px;font-size:.84rem">
<div><div style="font-weight:700;color:var(--muted);font-size:.7rem;text-transform:uppercase;margin-bottom:3px">Medical Conditions</div><?=clean($p['medical_conditions']??'None')?></div>
<div><div style="font-weight:700;color:var(--muted);font-size:.7rem;text-transform:uppercase;margin-bottom:3px">Allergies</div><span style="color:#ef4444"><?=clean($p['allergies']??'None')?></span></div>
<div><div style="font-weight:700;color:var(--muted);font-size:.7rem;text-transform:uppercase;margin-bottom:3px">Doctor</div><?=$p['dname']?'Dr. '.clean($p['dname']):'Not assigned'?> <?=$p['dphone']?'· '.$p['dphone']:''?></div>
<div><div style="font-weight:700;color:var(--muted);font-size:.7rem;text-transform:uppercase;margin-bottom:3px">Caregiver</div><?=clean($p['cname']??'Not assigned')?> <?=$p['cphone']?'· '.$p['cphone']:''?></div>
</div>
</div>
</div>
</div></div>
<div class="g2 mb22">
<div class="card"><div class="card-hd"><h3><i class="fas fa-stethoscope"></i>Treatments</h3></div><div class="card-bd" style="padding:12px">
<?php while($t=$treats->fetch_assoc()):?><div style="border:1px solid var(--border);border-radius:9px;padding:11px;margin-bottom:9px"><div style="font-weight:700;font-size:.86rem"><?=clean($t['title'])?></div><div style="font-size:.8rem;color:var(--muted);margin-top:4px"><?=clean(substr($t['treatment_plan']??'',0,100))?></div><div style="margin-top:7px"><span class="badge <?=$t['status']==='Ongoing'?'badge-info':'badge-success'?>"><?=$t['status']?></span> <span style="font-size:.72rem;color:var(--muted)"><?=fDate($t['created_at'],'M d, Y')?></span></div></div><?php endwhile;?>
</div></div>
<div class="card"><div class="card-hd"><h3><i class="fas fa-clipboard"></i>Caregiver Notes</h3></div><div class="card-bd" style="padding:12px">
<?php while($n=$notes->fetch_assoc()):?><div style="border-left:3px solid var(--green-lt);padding:9px 11px;margin-bottom:9px;background:var(--bg);border-radius:0 9px 9px 0"><div style="display:flex;gap:5px;flex-wrap:wrap;margin-bottom:5px"><span class="badge badge-info" style="font-size:.68rem"><?=$n['mood']?></span><span class="badge badge-success" style="font-size:.68rem"><?=$n['appetite']?></span></div><div style="font-size:.82rem"><?=clean(substr($n['notes']??'',0,100))?></div><div style="font-size:.72rem;color:var(--muted);margin-top:4px"><?=clean($n['cg'])?> · <?=fDate($n['created_at'],'M d H:i')?></div></div><?php endwhile;?>
</div></div>
</div>
<?php if($meals):?><div class="card"><div class="card-hd"><h3><i class="fas fa-utensils"></i>Today's Meal Plan</h3></div><div class="card-bd"><div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px">
<?php foreach([['🌅 Breakfast','breakfast'],['☀️ Lunch','lunch'],['🌙 Dinner','dinner'],['📋 Notes','dietary_notes']] as [$lbl,$k]):?><div style="background:var(--bg);border-radius:9px;padding:12px"><div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:5px"><?=$lbl?></div><div style="font-size:.83rem"><?=clean($meals[$k]??'—')?></div></div><?php endforeach;?>
</div></div></div><?php endif;?>
<?php include '../includes/foot.php';?>
