<?php
require_once '../includes/config.php';
requireRole('caregiver'); $db=db(); $uid=myId();
$pageTitle='Progress Notes';
$eid=(int)($_GET['eid']??0);
$pts=$db->query("SELECT id,full_name FROM elderly WHERE assigned_caregiver_id=$uid ORDER BY full_name");
$patient=$eid?$db->query("SELECT * FROM elderly WHERE id=$eid AND assigned_caregiver_id=$uid LIMIT 1")->fetch_assoc():null;

if($_SERVER['REQUEST_METHOD']==='POST'){
  $eid2=(int)$_POST['elderly_id'];
  $mood=$_POST['mood'];
  $act=$_POST['activity'];
  $app=$_POST['appetite'];
  $slp=$_POST['sleep'];
  $pain=(string)(int)$_POST['pain'];
  $nt=clean($_POST['notes']);
  $st=$db->prepare("INSERT INTO progress_notes (elderly_id,caregiver_id,mood,activity_level,appetite,sleep_quality,pain_level,notes) VALUES (?,?,?,?,?,?,?,?)");
  $st->bind_param('iissssss',$eid2,$uid,$mood,$act,$app,$slp,$pain,$nt);
  if($st->execute()){
    logAct($uid,'Progress Note',"Elderly $eid2");
    header("Location: progress.php?eid=$eid2&msg=Note+saved");exit;
  }
}

$notes=$eid?$db->query("SELECT pn.*,u.full_name cg FROM progress_notes pn JOIN users u ON pn.caregiver_id=u.id WHERE pn.elderly_id=$eid ORDER BY pn.created_at DESC LIMIT 10"):null;
include '../includes/head.php';
?>
<div style="max-width:820px">
<?php if(isset($_GET['msg'])):?><div class="a-success mb18"><i class="fas fa-check-circle"></i> <?=clean($_GET['msg'])?></div><?php endif;?>
<div style="margin-bottom:20px"><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Progress Notes</h3><p style="color:var(--muted);font-size:.84rem">Daily observations and patient progress</p></div>
<form method="POST" class="card mb22"><div class="card-hd"><h3><i class="fas fa-clipboard"></i> Add Progress Note</h3></div><div class="card-bd">
  <div class="fg"><label class="fl">Patient</label>
    <select name="elderly_id" class="fc" required onchange="window.location.href='progress.php?eid='+this.value">
      <option value="">Select Patient</option>
      <?php while($pt=$pts->fetch_assoc()):?><option value="<?=$pt['id']?>" <?=$patient&&$patient['id']==$pt['id']?'selected':''?>><?=clean($pt['full_name'])?></option><?php endwhile;?>
    </select>
  </div>
  <?php if($patient):?><div class="a-info"><i class="fas fa-user-injured" style="flex-shrink:0"></i><strong><?=clean($patient['full_name'])?></strong> · Room <?=$patient['room_number']?:'N/A'?> · Status: <?=$patient['status']?></div><?php endif;?>
  <div class="fr2">
    <div class="fg"><label class="fl">Mood</label><select name="mood" class="fc"><option>Neutral</option><option>Happy</option><option>Sad</option><option>Anxious</option><option>Confused</option><option>Calm</option><option>Irritable</option></select></div>
    <div class="fg"><label class="fl">Activity Level</label><select name="activity" class="fc"><option value="Moderate">Moderate</option><option value="Active">Active</option><option value="Low">Low</option><option value="Bedridden">Bedridden</option></select></div>
  </div>
  <div class="fr2">
    <div class="fg"><label class="fl">Appetite</label><select name="appetite" class="fc"><option>Good</option><option>Fair</option><option>Poor</option><option>None</option></select></div>
    <div class="fg"><label class="fl">Sleep Quality</label><select name="sleep" class="fc"><option>Good</option><option>Fair</option><option>Poor</option><option>Insomnia</option></select></div>
  </div>
  <div class="fg"><label class="fl">Pain Level: <span id="painVal" style="font-weight:700;color:var(--green)">0</span>/10</label><input type="range" name="pain" min="0" max="10" value="0" class="fc" style="padding:6px" oninput="document.getElementById('painVal').textContent=this.value"></div>
  <div class="fg"><label class="fl">Detailed Notes <span style="color:#ef4444">*</span></label><textarea name="notes" class="fc" rows="5" required placeholder="Describe the patient's condition today: behaviour, activities, complaints, incidents, medication compliance, any concerns for the doctor..."></textarea></div>
  <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Note</button>
</div></form>

<?php if($notes&&$notes->num_rows>0):?>
<div class="card"><div class="card-hd"><h3><i class="fas fa-history"></i> Previous Notes</h3></div><div class="card-bd" style="padding:12px">
  <?php while($n=$notes->fetch_assoc()):?>
  <div style="background:var(--bg);border-radius:11px;padding:14px;margin-bottom:11px;border-left:4px solid var(--green-lt)">
    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:9px">
      <div style="display:flex;gap:6px;flex-wrap:wrap">
        <span class="badge badge-info" style="font-size:.7rem">😊 <?=$n['mood']?></span>
        <span class="badge badge-success" style="font-size:.7rem">🍽️ <?=$n['appetite']?></span>
        <span class="badge badge-warning" style="font-size:.7rem">😴 <?=$n['sleep_quality']?></span>
        <span class="badge badge-secondary" style="font-size:.7rem">🏃 <?=$n['activity_level']?></span>
        <?php if($n['pain_level']>0):?><span class="badge badge-danger" style="font-size:.7rem">Pain: <?=$n['pain_level']?>/10</span><?php endif;?>
      </div>
      <span style="font-size:.74rem;color:var(--muted)"><?=clean($n['cg'])?> · <?=fDate($n['created_at'],'M d, Y H:i')?></span>
    </div>
    <p style="font-size:.86rem;line-height:1.65"><?=nl2br(clean($n['notes']))?></p>
  </div>
  <?php endwhile;?>
</div></div>
<?php endif;?>
</div>
<?php include '../includes/foot.php';?>
