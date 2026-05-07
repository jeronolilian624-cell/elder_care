<?php
require_once '../includes/config.php';
requireRole('family');
$db=db(); $uid=myId();
$pageTitle='Submit Observation';

$elderly=$db->query("SELECT * FROM elderly WHERE family_user_id=$uid LIMIT 1")->fetch_assoc();
if(!$elderly){ header('Location: dashboard.php'); exit; }
$eid=$elderly['id'];

if($_SERVER['REQUEST_METHOD']==='POST'){
    $type=clean($_POST['observation_type']); $desc=clean($_POST['description']); $sev=$_POST['severity'];
    $st=$db->prepare("INSERT INTO family_observations (elderly_id,submitted_by,observation_type,observation,urgency) VALUES (?,?,?,?,?)");
    $urgency=match($sev){'urgent'=>'Emergency','concern'=>'Medium',default=>'Low'};
    $st->bind_param('iisss',$eid,$uid,$type,$desc,$urgency);
    $st->execute();
    // Notify caregiver/doctor if urgent
    if($sev==='urgent'){
        $care=$db->query("SELECT u.email,u.full_name,u.notify_alerts FROM users u WHERE u.id={$elderly['assigned_caregiver_id']} LIMIT 1")->fetch_assoc();
        if($care&&$care['notify_alerts']){
            $body="<h3>Urgent Observation from Family</h3><p><strong>Patient:</strong> {$elderly['full_name']}</p><p><strong>Type:</strong> $type</p><p><strong>Description:</strong> ".htmlspecialchars($desc)."</p>";
            sendMail($care['email'],"Urgent Observation: {$elderly['full_name']}",emailTemplate('Family Observation',$body));
        }
    }
    logAct($uid,'Family Observation Submitted',"Elderly $eid: $type");
    header('Location: observations.php?msg=Observation+submitted&t=ok'); exit;
}

$obs=$db->query("SELECT fo.*,u.full_name vname FROM family_observations fo JOIN users u ON fo.submitted_by=u.id WHERE fo.elderly_id=$eid ORDER BY fo.created_at DESC");
include '../includes/head.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px">
    <div><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Family Observations</h3><p style="color:var(--muted);font-size:.84rem">Report observations about <strong><?=clean($elderly['full_name'])?></strong> to the care team</p></div>
    <button onclick="openM('addObs')" class="btn btn-primary"><i class="fas fa-plus"></i> Submit Observation</button>
</div>

<div class="card mb22">
    <div class="card-hd"><h3><i class="fas fa-eye"></i> Submitted Observations</h3></div>
    <div class="card-bd" style="padding:0">
        <?php if($obs->num_rows===0):?>
        <div style="padding:36px;text-align:center;color:var(--muted)"><i class="fas fa-eye-slash" style="font-size:36px;opacity:.15;display:block;margin-bottom:12px"></i><div>No observations submitted yet.</div></div>
        <?php else:?>
        <table class="tbl"><thead><tr><th>Date</th><th>Type</th><th>Severity</th><th>Description</th></tr></thead><tbody>
        <?php while($o=$obs->fetch_assoc()):
            $sc=match($o['urgency']){'Emergency'=>'badge-danger','High'=>'badge-danger','Medium'=>'badge-warning','Low'=>'badge-success',default=>'badge-success'};
            $sev_label=match($o['urgency']){'Emergency'=>'Urgent','High'=>'High','Medium'=>'Concern','Low'=>'Normal',default=>'Normal'};
        ?>
        <tr>
            <td style="font-size:.8rem"><?=fDate($o['created_at'],'M d, Y H:i')?></td>
            <td><span class="badge badge-info"><?=$o['observation_type']?></span></td>
            <td><span class="badge <?=$sc?>"><?=$sev_label?></span></td>
            <td><?=clean($o['observation'])?></td>
        </tr>
        <?php endwhile;?>
        </tbody></table>
        <?php endif;?>
    </div>
</div>

<div class="moverlay" id="addObs"><div class="mbox" style="max-width:500px">
<div class="mhd"><div><h3><i class="fas fa-eye"></i> Submit Observation</h3><p style="color:var(--muted);font-size:.83rem">For: <?=clean($elderly['full_name'])?></p></div><button class="mbtn-close" onclick="closeM('addObs')"><i class="fas fa-times"></i></button></div>
<form method="POST"><div class="mbd">
<div class="fr2">
<div class="fg"><label class="fl">Observation Type</label><select name="observation_type" class="fc"><option>Behavior</option><option>Physical</option><option>Mood</option><option>Eating</option><option>Sleep</option><option>Other</option></select></div>
<div class="fg"><label class="fl">Severity</label><select name="severity" class="fc"><option value="normal">Normal (Info only)</option><option value="concern">Concern (Monitor)</option><option value="urgent">Urgent (Alert team)</option></select></div>
</div>
<div class="fg"><label class="fl">Description</label><textarea name="description" class="fc" rows="4" required placeholder="Describe what you observed in detail..."></textarea></div>
<div class="a-warning"><i class="fas fa-exclamation-triangle" style="flex-shrink:0"></i><div style="font-size:.82rem">Selecting <strong>Urgent</strong> will immediately send an email alert to the caregiver and doctor.</div></div>
</div>
<div class="mft"><button type="button" class="btn btn-secondary" onclick="closeM('addObs')">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit</button></div>
</form></div></div>
<?php include '../includes/foot.php';?>