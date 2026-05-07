<?php
require_once '../includes/config.php';
requireRole('admin');
$db=db(); $uid=myId();
$pageTitle='Role Permissions';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $roles=['doctor','caregiver','family'];
    foreach($roles as $role){
        $perms=$db->query("SELECT permission FROM role_permissions WHERE role='$role'");
        while($p=$perms->fetch_assoc()){
            $key=$p['permission'];
            $enabled=isset($_POST[$role.'_'.$key])?1:0;
            $db->query("UPDATE role_permissions SET is_granted=$enabled WHERE role='$role' AND permission='$key'");
        }
    }
    logAct($uid,'Permissions Updated','Admin updated role permissions');
    header('Location: permissions.php?msg=Permissions+updated&t=ok'); exit;
}

$perms_by_role=[];
$all=$db->query("SELECT * FROM role_permissions ORDER BY role,permission");
while($p=$all->fetch_assoc()) $perms_by_role[$p['role']][]=$p;
include '../includes/head.php';
?>
<div style="margin-bottom:22px">
    <h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Role Permission Management</h3>
    <p style="color:var(--muted);font-size:.84rem">Control what each role can access and do in the system</p>
</div>
<div class="a-info mb22"><i class="fas fa-info-circle" style="flex-shrink:0"></i><div>Admins always have full access and cannot be restricted. Changes take effect immediately for all users of that role.</div></div>

<form method="POST">
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:22px;margin-bottom:22px">
<?php
$roleInfo=['doctor'=>['Doctor','#0c2d5e','fa-user-md'],'caregiver'=>['Caregiver','#0d3d25','fa-hands-helping'],'family'=>['Family','#3b1f6e','fa-users']];
foreach($roleInfo as $role=>[$label,$color,$icon]):?>
<div class="card">
    <div class="card-hd" style="background:<?=$color?>;border-radius:var(--radius) var(--radius) 0 0">
        <h3 style="color:#fff"><i class="fas <?=$icon?>"></i> <?=$label?></h3>
    </div>
    <div class="card-bd" style="padding:14px">
        <?php if(!empty($perms_by_role[$role])): foreach($perms_by_role[$role] as $p):?>
        <label style="display:flex;align-items:center;gap:10px;padding:10px;border-radius:8px;cursor:pointer;transition:background .15s;margin-bottom:4px" onmouseover="this.style.background='var(--bg)'" onmouseout="this.style.background=''">
            <input type="checkbox" name="<?=$role?>_<?=$p['permission']?>" value="1" <?=$p['is_granted']?'checked':''?> style="width:16px;height:16px;accent-color:var(--green)">
            <span style="font-size:.86rem"><?=clean($p['permission_label'] ?? ucwords(str_replace('_',' ',$p['permission'])))?></span>
        </label>
        <?php endforeach; else:?>
        <p style="color:var(--muted);font-size:.84rem;text-align:center;padding:16px">No permissions configured.</p>
        <?php endif;?>
    </div>
</div>
<?php endforeach;?>
</div>
<div style="text-align:right"><button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Save All Permissions</button></div>
</form>
<?php include '../includes/foot.php';?>