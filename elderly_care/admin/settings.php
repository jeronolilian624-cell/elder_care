<?php
require_once '../includes/config.php';
requireRole('admin');
$db=db(); $uid=myId();
$pageTitle='System Settings';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $act=$_POST['action']??'';
    if($act==='save_settings'){
        $keys=['smtp_host','smtp_port','smtp_user','smtp_pass','smtp_from_name','email_alerts_enabled','email_appointments_enabled','email_meds_enabled','backup_enabled','backup_path','backup_frequency','appointment_reminder_hours','site_name'];
        foreach($keys as $k){
            $val=clean($_POST[$k]??'');
            $db->query("UPDATE system_settings SET setting_value='".addslashes($val)."' WHERE setting_key='".addslashes($k)."'");
        }
        logAct($uid,'Settings Updated','System settings saved');
        header('Location: settings.php?msg=Settings+saved&t=ok'); exit;
    }
    if($act==='backup'){
        $result=runBackup();
        if($result['success']) header('Location: settings.php?msg=Backup+created:+'.$result['file'].'&t=ok');
        else header('Location: settings.php?msg=Backup+failed&t=err');
        exit;
    }
    if($act==='test_email'){
        $to=clean($_POST['test_email_to']??'');
        if($to){
            $body="<h3>Test Email</h3><p>This is a test email from ElderCare Pro. Your email configuration is working correctly.</p>";
            $sent=sendMail($to,'Test Email - ElderCare Pro',emailTemplate('Email Test',$body));
            header('Location: settings.php?msg='.($sent?'Test+email+sent':'Test+email+failed+check+SMTP').'&t='.($sent?'ok':'err')); exit;
        }
    }
}

// Load settings
$settings=[];
$sr=$db->query("SELECT setting_key,setting_value FROM system_settings");
while($s=$sr->fetch_assoc()) $settings[$s['setting_key']]=$s['setting_value'];

// Backup files list
$backupDir=__DIR__.'/../backups/';
$backups=[];
if(is_dir($backupDir)){
    $files=glob($backupDir.'*.sql');
    rsort($files);
    foreach(array_slice($files,0,10) as $f) $backups[]=['name'=>basename($f),'size'=>filesize($f),'time'=>filemtime($f)];
}
include '../includes/head.php';
?>
<div style="margin-bottom:22px">
    <h3 style="font-family:'Fraunces',serif;font-size:1.3rem">System Settings</h3>
    <p style="color:var(--muted);font-size:.84rem">Email configuration, backup scheduling and system preferences</p>
</div>

<form method="POST">
<input type="hidden" name="action" value="save_settings">
<div class="g2 mb22">
<!-- Email Settings -->
<div class="card">
    <div class="card-hd"><h3><i class="fas fa-envelope"></i> Email Settings (SMTP)</h3></div>
    <div class="card-bd">
        <div class="fg"><label class="fl">SMTP Host</label><input type="text" name="smtp_host" class="fc" value="<?=clean($settings['smtp_host']??'smtp.gmail.com')?>"></div>
        <div class="fr2">
            <div class="fg"><label class="fl">SMTP Port</label><input type="number" name="smtp_port" class="fc" value="<?=clean($settings['smtp_port']??'587')?>"></div>
            <div class="fg"><label class="fl">From Name</label><input type="text" name="smtp_from_name" class="fc" value="<?=clean($settings['smtp_from_name']??'ElderCare Pro')?>"></div>
        </div>
        <div class="fg"><label class="fl">SMTP Username/Email</label><input type="email" name="smtp_user" class="fc" value="<?=clean($settings['smtp_user']??'')?>"></div>
        <div class="fg"><label class="fl">SMTP Password/App Password</label><input type="password" name="smtp_pass" class="fc" placeholder="Leave blank to keep current"></div>
        <div style="margin-top:14px;display:flex;flex-direction:column;gap:9px">
            <?php foreach([['email_alerts_enabled','Send alert emails to doctors'],['email_appointments_enabled','Send appointment reminders'],['email_meds_enabled','Send medication reminders']] as [$k,$l]):?>
            <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
                <input type="checkbox" name="<?=$k?>" value="1" <?=($settings[$k]??1)?'checked':''?> style="width:16px;height:16px;accent-color:var(--green)">
                <span style="font-size:.87rem"><?=$l?></span>
            </label>
            <?php endforeach;?>
        </div>
        <div class="fg" style="margin-top:14px"><label class="fl">Reminder Hours Before Appointment</label><input type="number" name="appointment_reminder_hours" class="fc" value="<?=clean($settings['appointment_reminder_hours']??24)?>" min="1" max="72"></div>
    </div>
</div>

<!-- Backup Settings -->
<div class="card">
    <div class="card-hd"><h3><i class="fas fa-database"></i> Backup Settings</h3></div>
    <div class="card-bd">
        <div class="fg"><label class="fl">Site Name</label><input type="text" name="site_name" class="fc" value="<?=clean($settings['site_name']??'ElderCare Pro')?>"></div>
        <div class="fg"><label class="fl">Backup Directory Path</label><input type="text" name="backup_path" class="fc" value="<?=clean($settings['backup_path']??'backups/')?>"></div>
        <div class="fg"><label class="fl">Backup Frequency</label><select name="backup_frequency" class="fc"><option value="daily" <?=($settings['backup_frequency']??'daily')==='daily'?'selected':''?>>Daily</option><option value="weekly" <?=($settings['backup_frequency']??'')==='weekly'?'selected':''?>>Weekly</option><option value="manual" <?=($settings['backup_frequency']??'')==='manual'?'selected':''?>>Manual Only</option></select></div>
        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;margin-bottom:18px">
            <input type="checkbox" name="backup_enabled" value="1" <?=($settings['backup_enabled']??1)?'checked':''?> style="width:16px;height:16px;accent-color:var(--green)">
            <span style="font-size:.87rem">Enable automatic backup</span>
        </label>
        <?php if(!empty($settings['backup_last_run'])):?>
        <div class="a-info mb18"><i class="fas fa-clock" style="flex-shrink:0"></i><div style="font-size:.83rem">Last backup: <strong><?=fDate($settings['backup_last_run'],'M d, Y H:i')?></strong></div></div>
        <?php endif;?>
        <form method="POST" style="margin-bottom:0"><input type="hidden" name="action" value="backup">
            <button type="submit" class="btn btn-secondary" style="width:100%"><i class="fas fa-download"></i> Run Backup Now</button>
        </form>
    </div>
</div>
</div>
<div style="text-align:right;margin-bottom:28px"><button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Save Settings</button></div>
</form>

<!-- Test Email -->
<div class="card mb22">
    <div class="card-hd"><h3><i class="fas fa-paper-plane"></i> Test Email Configuration</h3></div>
    <div class="card-bd">
        <form method="POST" style="display:flex;gap:11px;align-items:flex-end">
            <input type="hidden" name="action" value="test_email">
            <div class="fg" style="flex:1;margin-bottom:0"><label class="fl">Send test email to</label><input type="email" name="test_email_to" class="fc" placeholder="Enter email address" required></div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send Test</button>
        </form>
    </div>
</div>

<!-- Backup Files -->
<?php if(!empty($backups)):?>
<div class="card">
    <div class="card-hd"><h3><i class="fas fa-archive"></i> Recent Backups</h3></div>
    <div class="card-bd" style="padding:0"><table class="tbl">
    <thead><tr><th>Filename</th><th>Size</th><th>Created</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach($backups as $b):?>
    <tr>
        <td style="font-family:monospace;font-size:.82rem"><?=clean($b['name'])?></td>
        <td><?=number_format($b['size']/1024,1)?> KB</td>
        <td><?=date('M d, Y H:i',$b['time'])?></td>
        <td><a href="download_backup.php?file=<?=urlencode($b['name'])?>" class="btn btn-xs btn-secondary"><i class="fas fa-download"></i> Download</a></td>
    </tr>
    <?php endforeach;?>
    </tbody></table></div>
</div>
<?php endif;?>
<?php include '../includes/foot.php';?>
