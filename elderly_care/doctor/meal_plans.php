<?php require_once '../includes/config.php'; requireRole('doctor'); $db=db(); $uid=myId(); $pageTitle='Meal Plans';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $eid=(int)$_POST['elderly_id']; $d=$_POST['plan_date'];
  $b=clean($_POST['breakfast']); $l=clean($_POST['lunch']); $din=clean($_POST['dinner']); $s=clean($_POST['snacks']); $n=clean($_POST['notes']); $cal=(int)$_POST['calories'];
  $st=$db->prepare("INSERT INTO meal_plans (elderly_id,created_by,plan_date,breakfast,lunch,dinner,snacks,dietary_notes,calories_target) VALUES (?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE breakfast=VALUES(breakfast),lunch=VALUES(lunch),dinner=VALUES(dinner),snacks=VALUES(snacks),dietary_notes=VALUES(dietary_notes),calories_target=VALUES(calories_target)");
  $st->bind_param('iisssssis',$eid,$uid,$d,$b,$l,$din,$s,$cal,$n);
  $st->execute(); header('Location: meal_plans.php?msg=Plan+saved'); exit;
}
$plans=$db->query("SELECT mp.*,e.full_name pname FROM meal_plans mp JOIN elderly e ON mp.elderly_id=e.id WHERE e.assigned_doctor_id=$uid ORDER BY mp.plan_date DESC LIMIT 20");
$pts=$db->query("SELECT id,full_name,medical_conditions FROM elderly WHERE assigned_doctor_id=$uid ORDER BY full_name");
include '../includes/head.php';?>
<?php if(isset($_GET['msg'])):?><div class="a-success mb18"><i class="fas fa-check-circle"></i> <?=clean($_GET['msg'])?></div><?php endif;?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
<div><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Meal Plans</h3></div>
<button onclick="openM('addMeal')" class="btn btn-primary"><i class="fas fa-plus"></i> Add Plan</button>
</div>
<?php while($mp=$plans->fetch_assoc()):?>
<div class="card mb18"><div class="card-hd"><h3><i class="fas fa-utensils"></i> <?=clean($mp['pname'])?> — <?=fDate($mp['plan_date'],'M d, Y')?></h3><span class="badge badge-info"><?=$mp['calories_target']?> kcal</span></div>
<div class="card-bd"><div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px">
<?php foreach([['🌅 Breakfast','breakfast'],['☀️ Lunch','lunch'],['🌙 Dinner','dinner'],['🍎 Notes','dietary_notes']] as [$lbl,$key]):?>
<div style="background:var(--bg);border-radius:9px;padding:11px"><div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:5px"><?=$lbl?></div><div style="font-size:.83rem"><?=clean($mp[$key]??'—')?></div></div>
<?php endforeach;?></div></div></div>
<?php endwhile;?>
<div class="moverlay" id="addMeal"><div class="mbox lg">
<div class="mhd"><h3><i class="fas fa-utensils"></i> Create Meal Plan</h3><button class="mbtn-close" onclick="closeM('addMeal')"><i class="fas fa-times"></i></button></div>
<form method="POST"><div class="mbd">
<div class="fr2"><div class="fg"><label class="fl">Patient</label><select name="elderly_id" class="fc" required><option value="">Select</option><?php $pts->data_seek(0);while($pt=$pts->fetch_assoc()):?><option value="<?=$pt['id']?>"><?=clean($pt['full_name'])?></option><?php endwhile;?></select></div>
<div class="fg"><label class="fl">Date</label><input type="date" name="plan_date" class="fc" value="<?=date('Y-m-d')?>" required></div></div>
<div class="fg"><label class="fl">Breakfast</label><textarea name="breakfast" class="fc" rows="2"></textarea></div>
<div class="fg"><label class="fl">Lunch</label><textarea name="lunch" class="fc" rows="2"></textarea></div>
<div class="fg"><label class="fl">Dinner</label><textarea name="dinner" class="fc" rows="2"></textarea></div>
<div class="fg"><label class="fl">Snacks</label><input type="text" name="snacks" class="fc"></div>
<div class="fg"><label class="fl">Dietary Notes</label><textarea name="notes" class="fc" rows="2"></textarea></div>
<div class="fg"><label class="fl">Calorie Target</label><input type="number" name="calories" class="fc" value="1800"></div>
</div><div class="mft"><button type="button" class="btn btn-secondary" onclick="closeM('addMeal')">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Plan</button></div></form>
</div></div>
<?php include '../includes/foot.php';?>
