<?php
require_once '../includes/config.php';
requireRole('family');
$db=db(); $uid=myId();
$pageTitle='Visit Log';

$elderly=$db->query("SELECT * FROM elderly WHERE family_user_id=$uid LIMIT 1")->fetch_assoc();
if(!$elderly){ header('Location: dashboard.php'); exit; }
$eid=$elderly['id'];

if($_SERVER['REQUEST_METHOD']==='POST'){
    $vdate=$_POST['visit_date']; $vtime=$_POST['visit_time']??null;
    $dur=(int)($_POST['duration_mins']??60); $mood=$_POST['patient_mood'];
    $notes=clean($_POST['notes']);
    $st=$db->prepare("INSERT INTO visit_logs (elderly_id,visitor_id,visit_date,visit_time,duration_mins,patient_mood,notes) VALUES (?,?,?,?,?,?,?)");
    $st->bind_param('iississ',$eid,$uid,$vdate,$vtime,$dur,$mood,$notes);
    $st->execute();
    logAct($uid,'Visit Logged',"Elderly $eid");
    header('Location: visit_log.php?msg=Visit+logged&t=ok'); exit;
}

$visits=$db->query("SELECT vl.*,u.full_name vname FROM visit_logs vl JOIN users u ON vl.visitor_id=u.id WHERE vl.elderly_id=$eid ORDER BY vl.visit_date DESC,vl.visit_time DESC");
$total=$db->query("SELECT COUNT(*) c FROM visit_logs WHERE elderly_id=$eid AND visitor_id=$uid")->fetch_assoc()['c'];
$this_month=$db->query("SELECT COUNT(*) c FROM visit_logs WHERE elderly_id=$eid AND visitor_id=$uid AND MONTH(visit_date)=MONTH(CURDATE()) AND YEAR(visit_date)=YEAR(CURDATE())")->fetch_assoc()['c'];
include '../includes/head.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px">
    <div><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Visit Log</h3><p style="color:var(--muted);font-size:.84rem">Track your visits to <?=clean($elderly['full_name'])?></p></div>
    <button onclick="openM('addVisit')" class="btn btn-primary"><i class="fas fa-plus"></i> Log Visit</button>
</div>

<div class="stats mb22" style="grid-template-columns:repeat(2,1fr)">
    <div class="scard gc"><div class="scard-icon ic-g"><i class="fas fa-door-open"></i></div><div class="scard-val"><?=$total?></div><div class="scard-lbl">Total Visits Logged</div></div>
    <div class="scard bc"><div class="scard-icon ic-b"><i class="fas fa-calendar-alt"></i></div><div class="scard-val"><?=$this_month?></div><div class="scard-lbl">Visits This Month</div></div>
</div>

<div class="card">
    <div class="card-hd"><h3><i class="fas fa-history"></i> Visit History</h3></div>
    <div class="card-bd" style="padding:0">
        <?php if($visits->num_rows===0):?>
        <div style="padding:36px;text-align:center;color:var(--muted)"><i class="fas fa-door-open" style="font-size:36px;opacity:.15;display:block;margin-bottom:12px"></i><div>No visits logged yet. Log your first visit!</div></div>
        <?php else:?>
        <table class="tbl"><thead><tr><th>Date</th><th>Time</th><th>Duration</th><th>Patient Mood</th><th>Notes</th></tr></thead><tbody>
        <?php while($v=$visits->fetch_assoc()):
            $mc=match($v['patient_mood']){'Happy'=>'#16a34a','Sad'=>'#ef4444','Confused'=>'#f97316','Calm'=>'#3b82f6','Tired'=>'#8b5cf6',default=>'#64748b'};?>
        <tr>
            <td style="font-weight:600"><?=fDate($v['visit_date'],'M d, Y')?></td>
            <td><?=$v['visit_time']?date('h:i A',strtotime($v['visit_time'])):'—'?></td>
            <td><?=$v['duration_mins']?$v['duration_mins'].' mins':'—'?></td>
            <td><span style="display:inline-flex;align-items:center;gap:5px;font-size:.82rem;font-weight:600;color:<?=$mc?>"><i class="fas fa-smile"></i><?=$v['patient_mood']?></span></td>
            <td style="font-size:.83rem"><?=clean($v['notes'])?:'—'?></td>
        </tr>
        <?php endwhile;?>
        </tbody></table>
        <?php endif;?>
    </div>
</div>

<div class="moverlay" id="addVisit"><div class="mbox" style="max-width:460px">
<div class="mhd"><div><h3><i class="fas fa-door-open"></i> Log a Visit</h3><p style="color:var(--muted);font-size:.83rem">For: <?=clean($elderly['full_name'])?></p></div><button class="mbtn-close" onclick="closeM('addVisit')"><i class="fas fa-times"></i></button></div>
<form method="POST"><div class="mbd">
<div class="fr2">
<div class="fg"><label class="fl">Visit Date</label><input type="date" name="visit_date" class="fc" value="<?=date('Y-m-d')?>" required></div>
<div class="fg"><label class="fl">Arrival Time</label><input type="time" name="visit_time" class="fc" value="<?=date('H:i')?>"></div>
</div>
<div class="fr2">
<div class="fg"><label class="fl">Duration (minutes)</label><input type="number" name="duration_mins" class="fc" value="60" min="5"></div>
<div class="fg"><label class="fl">Patient Mood During Visit</label><select name="patient_mood" class="fc"><option>Happy</option><option>Calm</option><option>Sad</option><option>Anxious</option><option>Confused</option><option>Tired</option><option>Other</option></select></div>
</div>
<div class="fg"><label class="fl">Notes (optional)</label><textarea name="notes" class="fc" rows="3" placeholder="How was the visit? Any notable observations?"></textarea></div>
</div>
<div class="mft"><button type="button" class="btn btn-secondary" onclick="closeM('addVisit')">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Visit</button></div>
</form></div></div>
<?php include '../includes/foot.php';?>
