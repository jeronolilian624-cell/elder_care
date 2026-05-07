<?php
require_once '../includes/config.php';
requireRole('doctor');
$db=db(); $uid=myId();
$pageTitle='Appointments & Calendar';

if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['action'])){
    $act=$_POST['action'];
    if($act==='create'){
        $eid=(int)$_POST['elderly_id']; $t=clean($_POST['title']); $dt=$_POST['datetime'];
        $type=$_POST['type']; $nt=clean($_POST['notes']); $dur=(int)($_POST['duration']??30);
        $st=$db->prepare("INSERT INTO appointments (elderly_id,doctor_id,scheduled_by,title,appointment_datetime,duration_mins,type,notes) VALUES (?,?,?,?,?,?,?,?)");
        $st->bind_param('iiisssss',$eid,$uid,$uid,$t,$dt,$dur,$type,$nt);
        $st->execute(); $appt_id=$db->insert_id;
        logAct($uid,'Appointment Created',"Elderly $eid: $t");
        sendAppointmentReminder($appt_id);
        header('Location: appointments.php?msg=Appointment+scheduled+reminder+sent&t=ok'); exit;
    }
    if($act==='outcome'){
        $aid=(int)$_POST['appt_id']; $outcome=clean($_POST['outcome']); $status=$_POST['status'];
        $db->query("UPDATE appointments SET outcome='$outcome',status='$status',outcome_recorded_at=NOW() WHERE id=$aid AND doctor_id=$uid");
        logAct($uid,'Outcome Recorded',"Appt $aid");
        header('Location: appointments.php?msg=Outcome+saved&t=ok'); exit;
    }
    if($act==='cancel'){
        $aid=(int)$_POST['appt_id'];
        $db->query("UPDATE appointments SET status='Cancelled' WHERE id=$aid AND doctor_id=$uid");
        header('Location: appointments.php?msg=Cancelled&t=ok'); exit;
    }
    if($act==='send_reminder'){
        $aid=(int)$_POST['appt_id'];
        sendAppointmentReminder($aid);
        header('Location: appointments.php?msg=Reminder+sent&t=ok'); exit;
    }
}

$view=$_GET['view']??'list';
$appts=$db->query("SELECT ap.*,e.full_name pname,e.id eid FROM appointments ap JOIN elderly e ON ap.elderly_id=e.id WHERE ap.doctor_id=$uid ORDER BY ap.appointment_datetime DESC LIMIT 60");
$pts=$db->query("SELECT id,full_name FROM elderly WHERE assigned_doctor_id=$uid ORDER BY full_name");

$cm=isset($_GET['month'])?(int)$_GET['month']:(int)date('m');
$cy=isset($_GET['year'])?(int)$_GET['year']:(int)date('Y');
$prevM=$cm==1?['m'=>12,'y'=>$cy-1]:['m'=>$cm-1,'y'=>$cy];
$nextM=$cm==12?['m'=>1,'y'=>$cy+1]:['m'=>$cm+1,'y'=>$cy];
$monthAppts=$db->query("SELECT ap.*,e.full_name pname FROM appointments ap JOIN elderly e ON ap.elderly_id=e.id WHERE ap.doctor_id=$uid AND YEAR(ap.appointment_datetime)=$cy AND MONTH(ap.appointment_datetime)=$cm ORDER BY ap.appointment_datetime");
$calEvents=[];
while($a=$monthAppts->fetch_assoc()){ $day=(int)date('j',strtotime($a['appointment_datetime'])); $calEvents[$day][]=$a; }
include '../includes/head.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px">
    <div><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Appointments</h3><p style="color:var(--muted);font-size:.84rem">Schedule, track outcomes and send reminders</p></div>
    <div style="display:flex;gap:9px">
        <a href="appointments.php?view=list" class="btn <?=$view==='list'?'btn-primary':'btn-secondary'?> btn-sm"><i class="fas fa-list"></i> List</a>
        <a href="appointments.php?view=calendar&month=<?=$cm?>&year=<?=$cy?>" class="btn <?=$view==='calendar'?'btn-primary':'btn-secondary'?> btn-sm"><i class="fas fa-calendar-alt"></i> Calendar</a>
        <button onclick="openM('addAppt')" class="btn btn-primary"><i class="fas fa-plus"></i> Schedule</button>
    </div>
</div>

<?php if($view==='calendar'): ?>
<div class="card mb22">
    <div class="card-hd">
        <a href="appointments.php?view=calendar&month=<?=$prevM['m']?>&year=<?=$prevM['y']?>" class="btn btn-sm btn-secondary"><i class="fas fa-chevron-left"></i></a>
        <h3 style="font-size:1.1rem"><?=date('F Y',mktime(0,0,0,$cm,1,$cy))?></h3>
        <a href="appointments.php?view=calendar&month=<?=$nextM['m']?>&year=<?=$nextM['y']?>" class="btn btn-sm btn-secondary"><i class="fas fa-chevron-right"></i></a>
    </div>
    <div class="card-bd" style="padding:0">
        <div style="display:grid;grid-template-columns:repeat(7,1fr);border-bottom:1px solid var(--border)">
            <?php foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $dw):?>
            <div style="padding:10px;text-align:center;font-size:.72rem;font-weight:700;text-transform:uppercase;color:var(--muted);background:var(--bg)"><?=$dw?></div>
            <?php endforeach;?>
        </div>
        <?php
        $firstDay=date('w',mktime(0,0,0,$cm,1,$cy));
        $daysInMonth=date('t',mktime(0,0,0,$cm,1,$cy));
        $today=(int)date('j'); $todayM=(int)date('m'); $todayY=(int)date('Y');
        $day=1; $cells=$firstDay+$daysInMonth; $rows=ceil($cells/7);
        for($rw=0;$rw<$rows;$rw++):?>
        <div style="display:grid;grid-template-columns:repeat(7,1fr)">
            <?php for($cl=0;$cl<7;$cl++): $cell=$rw*7+$cl; ?>
            <?php if($cell<$firstDay||$day>$daysInMonth): ?>
            <div style="min-height:90px;background:rgba(0,0,0,.02);border:1px solid var(--border)"></div>
            <?php else: $isToday=($day==$today&&$cm==$todayM&&$cy==$todayY); ?>
            <div style="min-height:90px;border:1px solid var(--border);padding:6px;<?=$isToday?'background:rgba(22,163,74,.06)':''?>">
                <div style="<?=$isToday?'width:22px;height:22px;border-radius:50%;background:var(--green);color:#fff;display:flex;align-items:center;justify-content:center;':'color:var(--muted);'?>font-size:.78rem;font-weight:<?=$isToday?'700':'500'?>;margin-bottom:4px"><?=$day?></div>
                <?php if(isset($calEvents[$day])): foreach($calEvents[$day] as $ev):
                    $ec=match($ev['status']){'Completed'=>'#16a34a','Cancelled'=>'#94a3b8','No-show'=>'#ef4444',default=>'#3b82f6'};?>
                <div title="<?=clean($ev['title'])?> — <?=clean($ev['pname'])?>"
                     onclick="showOutcomeModal(<?=$ev['id']?>,'<?=addslashes(clean($ev['title']))?>','<?=addslashes(clean($ev['pname']))?>','<?=$ev['status']?>')"
                     style="font-size:.67rem;background:<?=$ec?>18;color:<?=$ec?>;border-left:2px solid <?=$ec?>;padding:2px 5px;border-radius:3px;margin-bottom:2px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;cursor:pointer">
                    <?=date('H:i',strtotime($ev['appointment_datetime']))?> <?=clean($ev['pname'])?>
                </div>
                <?php endforeach; endif; $day++; ?>
            </div>
            <?php endif; ?>
            <?php endfor;?>
        </div>
        <?php endfor;?>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="card-bd" style="padding:0"><table class="tbl">
    <thead><tr><th>Patient</th><th>Title</th><th>Date & Time</th><th>Type</th><th>Status</th><th>Outcome</th><th>Actions</th></tr></thead>
    <tbody>
    <?php $appts->data_seek(0); while($ap=$appts->fetch_assoc()):
        $sc=match($ap['status']){'Completed'=>'badge-success','Scheduled'=>'badge-warning','Cancelled'=>'badge-secondary','No-show'=>'badge-danger',default=>'badge-secondary'};?>
    <tr>
        <td style="font-weight:700"><?=clean($ap['pname'])?></td>
        <td><?=clean($ap['title'])?></td>
        <td style="font-weight:600;color:var(--blue)"><?=fDate($ap['appointment_datetime'],'M d, Y H:i')?></td>
        <td><span class="badge badge-info"><?=$ap['type']?></span></td>
        <td><span class="badge <?=$sc?>"><?=$ap['status']?></span></td>
        <td style="font-size:.8rem;max-width:150px"><?=$ap['outcome']?'<span style="color:var(--green)">'.clean(substr($ap['outcome'],0,55)).(strlen($ap['outcome'])>55?'...':'').'</span>':'<span style="color:var(--muted);font-style:italic">—</span>'?></td>
        <td><div style="display:flex;gap:4px">
            <?php if($ap['status']==='Scheduled'):?>
            <button onclick="showOutcomeModal(<?=$ap['id']?>,'<?=addslashes(clean($ap['title']))?>','<?=addslashes(clean($ap['pname']))?>','<?=$ap['status']?>')" class="btn btn-xs btn-success" title="Record Outcome"><i class="fas fa-check"></i></button>
            <form method="POST" style="display:inline"><input type="hidden" name="action" value="send_reminder"><input type="hidden" name="appt_id" value="<?=$ap['id']?>"><button type="submit" class="btn btn-xs btn-blue" title="Send Reminder"><i class="fas fa-envelope"></i></button></form>
            <form method="POST" style="display:inline" onsubmit="return confirm('Cancel?')"><input type="hidden" name="action" value="cancel"><input type="hidden" name="appt_id" value="<?=$ap['id']?>"><button class="btn btn-xs btn-danger"><i class="fas fa-times"></i></button></form>
            <?php else:?><a href="patient_detail.php?id=<?=$ap['eid']?>" class="btn btn-xs btn-primary"><i class="fas fa-eye"></i></a><?php endif;?>
        </div></td>
    </tr>
    <?php endwhile;?>
    </tbody></table></div>
</div>
<?php endif;?>

<!-- Schedule Modal -->
<div class="moverlay" id="addAppt"><div class="mbox">
<div class="mhd"><div><h3><i class="fas fa-calendar-plus"></i> Schedule Appointment</h3></div><button class="mbtn-close" onclick="closeM('addAppt')"><i class="fas fa-times"></i></button></div>
<form method="POST"><input type="hidden" name="action" value="create"><div class="mbd">
<div class="fg"><label class="fl">Patient</label><select name="elderly_id" class="fc" required><option value="">Select patient...</option><?php $pts->data_seek(0);while($pt=$pts->fetch_assoc()):?><option value="<?=$pt['id']?>"><?=clean($pt['full_name'])?></option><?php endwhile;?></select></div>
<div class="fg"><label class="fl">Title</label><input type="text" name="title" class="fc" required placeholder="e.g. Monthly Checkup"></div>
<div class="fr2">
<div class="fg"><label class="fl">Date & Time</label><input type="datetime-local" name="datetime" class="fc" required></div>
<div class="fg"><label class="fl">Duration (mins)</label><input type="number" name="duration" class="fc" value="30" min="10" max="240"></div>
</div>
<div class="fg"><label class="fl">Type</label><select name="type" class="fc"><option>Checkup</option><option>Follow-up</option><option>Emergency</option><option>Specialist</option><option>Other</option></select></div>
<div class="fg"><label class="fl">Notes</label><textarea name="notes" class="fc" rows="2"></textarea></div>
<div class="a-info"><i class="fas fa-envelope" style="flex-shrink:0"></i><div style="font-size:.82rem">Reminder email will be automatically sent to doctor, caregiver and family.</div></div>
</div>
<div class="mft"><button type="button" class="btn btn-secondary" onclick="closeM('addAppt')">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-calendar-plus"></i> Schedule</button></div>
</form></div></div>

<!-- Outcome Modal -->
<div class="moverlay" id="outcomeModal"><div class="mbox" style="max-width:480px">
<div class="mhd" style="background:linear-gradient(135deg,#16a34a,#0f766e)"><div><h3><i class="fas fa-clipboard-check"></i> Record Outcome</h3><p id="outcomeSubtitle" style="color:rgba(255,255,255,.75);font-size:.82rem;margin:4px 0 0"></p></div><button class="mbtn-close" onclick="closeM('outcomeModal')"><i class="fas fa-times"></i></button></div>
<form method="POST"><input type="hidden" name="action" value="outcome"><input type="hidden" name="appt_id" id="outcomeApptId"><div class="mbd">
<div class="fg"><label class="fl">Final Status</label><select name="status" class="fc"><option value="Completed">Completed</option><option value="No-show">No-show</option><option value="Cancelled">Cancelled</option></select></div>
<div class="fg"><label class="fl">Outcome Summary</label><textarea name="outcome" class="fc" rows="4" required placeholder="Findings, next steps, instructions given..."></textarea></div>
</div>
<div class="mft"><button type="button" class="btn btn-secondary" onclick="closeM('outcomeModal')">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button></div>
</form></div></div>

<script>
function showOutcomeModal(id,title,patient){
    document.getElementById('outcomeApptId').value=id;
    document.getElementById('outcomeSubtitle').textContent=title+' — '+patient;
    openM('outcomeModal');
}
</script>
<?php include '../includes/foot.php';?>
