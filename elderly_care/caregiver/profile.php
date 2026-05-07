<?php require_once '../includes/config.php'; requireRole('caregiver'); $db=db(); $uid=myId(); $pageTitle='My Profile';
$user=$db->query("SELECT * FROM users WHERE id=$uid LIMIT 1")->fetch_assoc();
if($_SERVER['REQUEST_METHOD']==='POST'){
  $name=clean($_POST['full_name']); $phone=clean($_POST['phone']??''); $addr=clean($_POST['address']??'');
  $db->query("UPDATE users SET full_name='$name',phone='$phone',address='$addr' WHERE id=$uid");
  $_SESSION['name']=$name;
  if(!empty($_POST['new_password'])&&strlen($_POST['new_password'])>=6){
    $hash=password_hash($_POST['new_password'],PASSWORD_DEFAULT);
    $db->query("UPDATE users SET password='$hash' WHERE id=$uid");
  }
  logAct($uid,'Profile Updated','');
  header('Location: profile.php?msg=Profile+updated');exit;
}
include '../includes/head.php';?>
<?php if(isset($_GET['msg'])):?><div class="a-success mb18"><i class="fas fa-check-circle"></i><?=clean($_GET['msg'])?></div><?php endif;?>
<div style="max-width:600px">
<div style="margin-bottom:20px"><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">My Profile</h3></div>
<div class="card mb22"><div class="card-bd" style="text-align:center;padding:30px">
<div style="width:80px;height:80px;border-radius:18px;background:var(--grad-green,linear-gradient(135deg,#16a34a,#0f766e));display:flex;align-items:center;justify-content:center;color:#fff;font-size:30px;font-weight:700;font-family:'Fraunces',serif;margin:0 auto 14px"><?=strtoupper(substr($user['full_name'],0,1))?></div>
<div style="font-family:'Fraunces',serif;font-size:1.4rem;font-weight:700"><?=clean($user['full_name'])?></div>
<div style="color:var(--green);font-weight:700;font-size:.85rem;margin-top:4px"><?=ucfirst($user['role'])?></div>
<div style="color:var(--muted);font-size:.83rem;margin-top:6px"><?=clean($user['email'])?></div>
<?php if($user['specialization']):?><div style="font-size:.82rem;margin-top:4px;color:var(--blue)"><?=clean($user['specialization'])?></div><?php endif;?>
<div style="font-size:.78rem;color:var(--muted);margin-top:8px">Member since <?=fDate($user['created_at'],'F Y')?></div>
</div></div>
<form method="POST" class="card"><div class="card-hd"><h3><i class="fas fa-edit"></i>Edit Profile</h3></div><div class="card-bd">
<div class="fg"><label class="fl">Full Name</label><input type="text" name="full_name" class="fc" value="<?=clean($user['full_name'])?>" required></div>
<div class="fg"><label class="fl">Phone</label><input type="text" name="phone" class="fc" value="<?=clean($user['phone']??'')?>"></div>
<div class="fg"><label class="fl">Address</label><textarea name="address" class="fc" rows="2"><?=clean($user['address']??'')?></textarea></div>
<hr style="margin:16px 0;border-color:var(--border)">
<div class="fg"><label class="fl">New Password (leave blank to keep current)</label><input type="password" name="new_password" class="fc" placeholder="Min. 6 characters"></div>
<button type="submit" class="btn btn-primary"><i class="fas fa-save"></i>Save Changes</button>
</div></form>
</div>
<?php include '../includes/foot.php';?>
