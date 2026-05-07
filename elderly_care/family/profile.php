<?php
require_once '../includes/config.php';
requireRole('family');
$db=db(); $uid=myId();
$pageTitle='My Profile & Preferences';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $act=$_POST['action']??'';
    if($act==='profile'){
        $name=clean($_POST['full_name']); $phone=clean($_POST['phone']); $address=clean($_POST['address']);
        $photo=null;
        if(!empty($_FILES['profile_photo']['tmp_name'])) $photo=handleUpload($_FILES['profile_photo'],'patients');
        if($photo) $db->query("UPDATE users SET full_name='$name',phone='$phone',address='$address',profile_photo='$photo' WHERE id=$uid");
        else $db->query("UPDATE users SET full_name='$name',phone='$phone',address='$address' WHERE id=$uid");
        $_SESSION['name']=$name;
        logAct($uid,'Profile Updated','');
        header('Location: profile.php?msg=Profile+updated&t=ok'); exit;
    }
    if($act==='notifications'){
        $na=(int)isset($_POST['notify_alerts']); $nap=(int)isset($_POST['notify_appointments']);
        $nm=(int)isset($_POST['notify_messages']); $nv=(int)isset($_POST['notify_vitals']); $nmd=(int)isset($_POST['notify_medications']);
        $db->query("UPDATE users SET notify_alerts=$na,notify_appointments=$nap,notify_messages=$nm,notify_vitals=$nv,notify_medications=$nmd WHERE id=$uid");
        header('Location: profile.php?msg=Notification+preferences+saved&t=ok'); exit;
    }
    if($act==='password'){
        $cur=$_POST['current_pw']; $new=$_POST['new_pw']; $conf=$_POST['confirm_pw'];
        $hr=$db->query("SELECT password FROM users WHERE id=$uid LIMIT 1")->fetch_assoc();
        if(!password_verify($cur,$hr['password'])){header('Location: profile.php?msg=Current+password+incorrect&t=err');exit;}
        if($new!==$conf){header('Location: profile.php?msg=Passwords+do+not+match&t=err');exit;}
        $hash=password_hash($new,PASSWORD_DEFAULT);
        $db->query("UPDATE users SET password='$hash' WHERE id=$uid");
        header('Location: profile.php?msg=Password+changed&t=ok'); exit;
    }
}

$user=$db->query("SELECT * FROM users WHERE id=$uid LIMIT 1")->fetch_assoc();
include '../includes/head.php';
?>
<div style="max-width:720px">
<div style="margin-bottom:22px"><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Profile & Preferences</h3><p style="color:var(--muted);font-size:.84rem">Update your personal info, notification preferences and password</p></div>

<!-- Profile -->
<div class="card mb22">
    <div class="card-hd"><h3><i class="fas fa-user-circle"></i> Personal Information</h3></div>
    <div class="card-bd">
        <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="profile">
        <div style="display:flex;align-items:center;gap:18px;margin-bottom:22px">
            <?php $photo=$user['profile_photo']?UPLOAD_URL.$user['profile_photo']:null;?>
            <div style="width:72px;height:72px;border-radius:16px;background:linear-gradient(135deg,#7c3aed,#5b21b6);display:flex;align-items:center;justify-content:center;color:#fff;font-size:26px;font-weight:700;overflow:hidden">
                <?php if($photo):?><img src="<?=$photo?>" style="width:100%;height:100%;object-fit:cover"><?php else:?><?=strtoupper(substr($user['full_name'],0,1))?><?php endif;?>
            </div>
            <div><label class="btn btn-secondary btn-sm" style="cursor:pointer"><i class="fas fa-camera"></i> Change Photo<input type="file" name="profile_photo" accept="image/*" style="display:none"></label><div style="font-size:.76rem;color:var(--muted);margin-top:5px">JPG, PNG up to 2MB</div></div>
        </div>
        <div class="fr2"><div class="fg"><label class="fl">Full Name</label><input type="text" name="full_name" class="fc" value="<?=clean($user['full_name'])?>" required></div><div class="fg"><label class="fl">Phone</label><input type="text" name="phone" class="fc" value="<?=clean($user['phone']??'')?>"></div></div>
        <div class="fg"><label class="fl">Address</label><input type="text" name="address" class="fc" value="<?=clean($user['address']??'')?>"></div>
        <div class="fg"><label class="fl">Email (cannot change)</label><input type="email" class="fc" value="<?=clean($user['email'])?>" disabled style="opacity:.6"></div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Profile</button>
        </form>
    </div>
</div>

<!-- Notifications -->
<div class="card mb22">
    <div class="card-hd"><h3><i class="fas fa-bell"></i> Notification Preferences</h3></div>
    <div class="card-bd">
        <p style="color:var(--muted);font-size:.84rem;margin-bottom:16px">Choose which email notifications you want to receive about your loved one:</p>
        <form method="POST">
        <input type="hidden" name="action" value="notifications">
        <div style="display:flex;flex-direction:column;gap:12px">
        <?php foreach([
            ['notify_alerts','Critical health alerts','bell','#ef4444'],
            ['notify_appointments','Appointment reminders','calendar-check','#3b82f6'],
            ['notify_messages','New messages from care team','comment-dots','#16a34a'],
            ['notify_vitals','Vital sign updates','heartbeat','#f59e0b'],
            ['notify_medications','Medication reminders','pills','#8b5cf6'],
        ] as [$key,$label,$icon,$color]):?>
        <label style="display:flex;align-items:center;gap:13px;padding:12px 14px;border-radius:9px;cursor:pointer;border:1px solid var(--border);transition:background .15s" onmouseover="this.style.background='var(--bg)'" onmouseout="this.style.background=''">
            <div style="width:36px;height:36px;border-radius:9px;background:<?=$color?>18;display:flex;align-items:center;justify-content:center;flex-shrink:0"><i class="fas fa-<?=$icon?>" style="color:<?=$color?>"></i></div>
            <span style="flex:1;font-size:.88rem;font-weight:500"><?=$label?></span>
            <input type="checkbox" name="<?=$key?>" value="1" <?=($user[$key]??1)?'checked':''?> style="width:18px;height:18px;accent-color:var(--green)">
        </label>
        <?php endforeach;?>
        </div>
        <button type="submit" class="btn btn-primary" style="margin-top:18px"><i class="fas fa-save"></i> Save Preferences</button>
        </form>
    </div>
</div>

<!-- Password -->
<div class="card">
    <div class="card-hd"><h3><i class="fas fa-lock"></i> Change Password</h3></div>
    <div class="card-bd">
        <form method="POST">
        <input type="hidden" name="action" value="password">
        <div class="fg"><label class="fl">Current Password</label><input type="password" name="current_pw" class="fc" required></div>
        <div class="fr2"><div class="fg"><label class="fl">New Password</label><input type="password" name="new_pw" class="fc" required minlength="8"></div><div class="fg"><label class="fl">Confirm New Password</label><input type="password" name="confirm_pw" class="fc" required></div></div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-key"></i> Change Password</button>
        </form>
    </div>
</div>
</div>
<?php include '../includes/foot.php';?>
