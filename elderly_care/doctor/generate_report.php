<?php
require_once '../includes/config.php';
requireLogin();
$db=db(); $uid=myId();
$eid=(int)($_GET['eid']??$_POST['eid']??0);
if(!$eid) die('No patient specified');

$el=$db->query("SELECT e.*,d.full_name dname,c.full_name cname FROM elderly e LEFT JOIN users d ON e.assigned_doctor_id=d.id LEFT JOIN users c ON e.assigned_caregiver_id=c.id WHERE e.id=$eid LIMIT 1")->fetch_assoc();
if(!$el) die('Patient not found');

$vitals=$db->query("SELECT * FROM vitals WHERE elderly_id=$eid ORDER BY recorded_at DESC LIMIT 10");
$meds=$db->query("SELECT * FROM medications WHERE elderly_id=$eid AND is_active=1");
$alerts=$db->query("SELECT * FROM alerts WHERE elderly_id=$eid AND is_resolved=0 ORDER BY created_at DESC LIMIT 10");
$notes=$db->query("SELECT pn.*,u.full_name cgname FROM progress_notes pn JOIN users u ON pn.caregiver_id=u.id WHERE pn.elderly_id=$eid ORDER BY pn.created_at DESC LIMIT 5");
$appts=$db->query("SELECT ap.*,u.full_name dname FROM appointments ap JOIN users u ON ap.doctor_id=u.id WHERE ap.elderly_id=$eid ORDER BY ap.appointment_datetime DESC LIMIT 5");
$discharge=$db->query("SELECT * FROM discharge_records WHERE elderly_id=$eid ORDER BY created_at DESC LIMIT 1")->fetch_assoc();

// Save report record
$st=$db->prepare("INSERT INTO reports (elderly_id,generated_by,report_type,period_start,period_end) VALUES (?,?,?,CURDATE(),CURDATE())");
$rt='Comprehensive Health Report'; $st->bind_param('iis',$eid,$uid,$rt); $st->execute();

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Health Report - <?=clean($el['full_name'])?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',Arial,sans-serif;font-size:13px;color:#0f2318;background:#fff;padding:30px}
.header{background:linear-gradient(135deg,#16a34a,#0f766e);color:#fff;padding:24px 28px;border-radius:12px;margin-bottom:22px;display:flex;justify-content:space-between;align-items:center}
.header h1{font-size:1.6rem;font-weight:700}
.header p{opacity:.8;font-size:.85rem}
.section{margin-bottom:20px}
.section-title{font-size:.95rem;font-weight:700;color:#16a34a;border-bottom:2px solid #16a34a;padding-bottom:5px;margin-bottom:12px;text-transform:uppercase;letter-spacing:.5px}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.info-card{background:#f8faf9;border-radius:8px;padding:14px;border-left:3px solid #16a34a}
.info-card .label{font-size:.72rem;font-weight:700;text-transform:uppercase;color:#5a7a65;margin-bottom:3px}
.info-card .value{font-size:.92rem;font-weight:600}
table{width:100%;border-collapse:collapse;font-size:.82rem}
th{background:#f1f5f2;padding:8px 10px;text-align:left;font-weight:700;font-size:.72rem;text-transform:uppercase;color:#5a7a65}
td{padding:8px 10px;border-bottom:1px solid #e5ede8}
.badge{display:inline-block;padding:2px 8px;border-radius:12px;font-size:.72rem;font-weight:700}
.badge-g{background:#dcfce7;color:#166534} .badge-r{background:#fee2e2;color:#991b1b} .badge-y{background:#fef9c3;color:#854d0e} .badge-b{background:#dbeafe;color:#1e40af}
.critical{color:#ef4444;font-weight:700} .warning{color:#f59e0b;font-weight:700} .normal{color:#16a34a}
.footer{margin-top:28px;border-top:1px solid #d1e0d5;padding-top:14px;font-size:.75rem;color:#5a7a65;display:flex;justify-content:space-between}
@media print{body{padding:15px} .no-print{display:none} .header{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style>
</head>
<body>
<div class="header">
    <div>
        <h1>ElderCare Pro</h1>
        <p>Comprehensive Patient Health Report</p>
    </div>
    <div style="text-align:right">
        <div style="font-size:1.1rem;font-weight:700"><?=clean($el['full_name'])?></div>
        <div style="font-size:.82rem;opacity:.8">Generated: <?=date('F j, Y H:i')?></div>
        <div style="font-size:.82rem;opacity:.8">By: <?=clean($el['dname']??'—')?></div>
    </div>
</div>

<div class="no-print" style="margin-bottom:18px;display:flex;gap:9px">
    <button onclick="window.print()" style="background:#16a34a;color:#fff;border:none;padding:9px 20px;border-radius:8px;cursor:pointer;font-size:.87rem"><i class="fas fa-print"></i> Print / Save PDF</button>
    <button onclick="window.history.back()" style="background:#f1f5f2;border:1px solid #d1e0d5;padding:9px 20px;border-radius:8px;cursor:pointer;font-size:.87rem">← Back</button>
</div>

<div class="section">
    <div class="section-title">Patient Information</div>
    <div class="grid2">
        <div class="info-card"><div class="label">Full Name</div><div class="value"><?=clean($el['full_name'])?></div></div>
        <div class="info-card"><div class="label">Date of Birth / Age</div><div class="value"><?=fDate($el['date_of_birth'])?> (<?=age($el['date_of_birth'])?> years)</div></div>
        <div class="info-card"><div class="label">Gender / Blood Type</div><div class="value"><?=$el['gender']?> / <?=$el['blood_type']??'Unknown'?></div></div>
        <div class="info-card"><div class="label">Room / Status</div><div class="value">Room <?=$el['room_number']??'N/A'?> · <?=$el['status']?></div></div>
        <div class="info-card"><div class="label">Medical Conditions</div><div class="value"><?=clean($el['medical_conditions']??'None')?></div></div>
        <div class="info-card"><div class="label">Allergies</div><div class="value" style="color:#ef4444"><?=clean($el['allergies']??'None known')?></div></div>
        <div class="info-card"><div class="label">Attending Doctor</div><div class="value">Dr. <?=clean($el['dname']??'—')?></div></div>
        <div class="info-card"><div class="label">Caregiver</div><div class="value"><?=clean($el['cname']??'—')?></div></div>
    </div>
</div>

<div class="section">
    <div class="section-title">Recent Vital Signs (Last 10 Records)</div>
    <table><thead><tr><th>Date</th><th>Blood Pressure</th><th>Heart Rate</th><th>Glucose</th><th>Temp</th><th>O₂</th><th>Weight</th><th>Alert</th></tr></thead><tbody>
    <?php while($v=$vitals->fetch_assoc()): $ac=$v['alert_level'];?>
    <tr>
        <td><?=fDate($v['recorded_at'],'M d, Y H:i')?></td>
        <td class="<?=$ac?>"><?=$v['bp_systolic'].'/'.$v['bp_diastolic']?> mmHg</td>
        <td class="<?=$ac?>"><?=$v['heart_rate']?> bpm</td>
        <td class="<?=$ac?>"><?=$v['glucose_level']?> mg/dL</td>
        <td><?=$v['temperature']?>°C</td>
        <td><?=$v['oxygen_saturation']?>%</td>
        <td><?=$v['weight']??'—'?> kg</td>
        <td><span class="badge <?=match($ac){'critical'=>'badge-r','warning'=>'badge-y',default=>'badge-g'}?>"><?=ucfirst($ac)?></span></td>
    </tr>
    <?php endwhile;?>
    </tbody></table>
</div>

<div class="section">
    <div class="section-title">Active Medications</div>
    <table><thead><tr><th>Medication</th><th>Dosage</th><th>Frequency</th><th>Route</th><th>Start Date</th><th>Instructions</th></tr></thead><tbody>
    <?php $mc=0; while($m=$meds->fetch_assoc()): $mc++;?>
    <tr><td style="font-weight:700;color:#16a34a"><?=clean($m['name'])?></td><td><?=clean($m['dosage'])?></td><td><?=clean($m['frequency'])?></td><td><?=$m['route']?></td><td><?=fDate($m['start_date'])?></td><td style="font-size:.78rem"><?=clean($m['instructions']??'—')?></td></tr>
    <?php endwhile; if($mc===0):?><tr><td colspan="6" style="text-align:center;color:#5a7a65">No active medications</td></tr><?php endif;?>
    </tbody></table>
</div>

<div class="section">
    <div class="section-title">Active Alerts</div>
    <table><thead><tr><th>Alert Type</th><th>Severity</th><th>Message</th><th>Date</th></tr></thead><tbody>
    <?php $alc=0; while($al=$alerts->fetch_assoc()): $alc++;?>
    <tr><td style="font-weight:700"><?=clean($al['alert_type'])?></td>
    <td><span class="badge <?=match($al['severity']){'critical'=>'badge-r','high'=>'badge-r','medium'=>'badge-y',default=>'badge-g'}?>"><?=ucfirst($al['severity'])?></span></td>
    <td><?=clean($al['message'])?></td><td style="font-size:.78rem"><?=fDate($al['created_at'],'M d, Y')?></td></tr>
    <?php endwhile; if($alc===0):?><tr><td colspan="4" style="text-align:center;color:#16a34a">✓ No active alerts</td></tr><?php endif;?>
    </tbody></table>
</div>

<div class="section">
    <div class="section-title">Recent Caregiver Notes</div>
    <?php $nc=0; while($n=$notes->fetch_assoc()): $nc++;?>
    <div style="border:1px solid #d1e0d5;border-radius:8px;padding:13px;margin-bottom:10px">
        <div style="display:flex;justify-content:space-between;margin-bottom:8px">
            <span style="font-size:.78rem;color:#5a7a65"><?=fDate($n['created_at'],'M d, Y H:i')?> · <?=clean($n['cgname'])?></span>
            <span style="font-size:.78rem">Mood: <strong><?=$n['mood']?></strong> · Sleep: <strong><?=$n['sleep_quality']?></strong> · Appetite: <strong><?=$n['appetite']?></strong> · Pain: <strong><?=$n['pain_level']?>/10</strong></span>
        </div>
        <p style="line-height:1.65"><?=clean($n['notes'])?></p>
    </div>
    <?php endwhile; if($nc===0):?><p style="color:#5a7a65;font-size:.85rem">No caregiver notes on record.</p><?php endif;?>
</div>

<div class="section">
    <div class="section-title">Recent Appointments</div>
    <table><thead><tr><th>Title</th><th>Date</th><th>Type</th><th>Status</th><th>Outcome</th></tr></thead><tbody>
    <?php $apc=0; while($ap=$appts->fetch_assoc()): $apc++;?>
    <tr><td style="font-weight:700"><?=clean($ap['title'])?></td><td><?=fDate($ap['appointment_datetime'],'M d, Y H:i')?></td><td><?=$ap['type']?></td>
    <td><span class="badge <?=match($ap['status']){'Completed'=>'badge-g','Scheduled'=>'badge-b','Cancelled'=>'badge-r',default=>'badge-y'}?>"><?=$ap['status']?></span></td>
    <td style="font-size:.78rem"><?=clean(substr($ap['outcome']??'—',0,80))?></td></tr>
    <?php endwhile; if($apc===0):?><tr><td colspan="5" style="text-align:center;color:#5a7a65">No appointments on record</td></tr><?php endif;?>
    </tbody></table>
</div>

<?php if($discharge):?>
<div class="section">
    <div class="section-title">Discharge Record</div>
    <div class="info-card">
        <p><strong>Discharge Date:</strong> <?=fDate($discharge['discharge_date'])?></p>
        <p style="margin-top:6px"><strong>Reason:</strong> <?=clean($discharge['discharge_reason'])?></p>
        <p style="margin-top:6px"><strong>Summary:</strong> <?=clean($discharge['discharge_summary'])?></p>
        <?php if($discharge['readmission_date']):?><p style="margin-top:6px;color:#f97316"><strong>Readmitted:</strong> <?=fDate($discharge['readmission_date'])?> — <?=clean($discharge['readmission_reason'])?></p><?php endif;?>
    </div>
</div>
<?php endif;?>

<div class="footer">
    <span>ElderCare Pro — Confidential Medical Record</span>
    <span>Generated <?=date('F j, Y \a\t H:i')?> · Patient ID: #<?=$el['id']?></span>
</div>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</body>
</html>
