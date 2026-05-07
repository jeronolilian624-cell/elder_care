<?php
require_once '../includes/config.php';
requireRole('admin');
$db=db(); $uid=myId();
$pageTitle='Doctor Performance Dashboard';

$doctors=$db->query("
    SELECT u.id,u.full_name,u.email,u.specialization,u.last_login,
        (SELECT COUNT(*) FROM elderly e WHERE e.assigned_doctor_id=u.id) patients_count,
        (SELECT COUNT(*) FROM appointments a WHERE a.doctor_id=u.id AND a.status='Completed') completed_appts,
        (SELECT COUNT(*) FROM appointments a WHERE a.doctor_id=u.id AND a.appointment_datetime>=DATE_SUB(NOW(),INTERVAL 30 DAY)) appts_30d,
        (SELECT COUNT(*) FROM vitals v JOIN elderly e ON v.elderly_id=e.id WHERE e.assigned_doctor_id=u.id AND v.recorded_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)) vitals_30d,
        (SELECT COUNT(*) FROM alerts a2 JOIN elderly e2 ON a2.elderly_id=e2.id WHERE e2.assigned_doctor_id=u.id AND a2.is_resolved=1) resolved_alerts,
        (SELECT COUNT(*) FROM alerts a3 JOIN elderly e3 ON a3.elderly_id=e3.id WHERE e3.assigned_doctor_id=u.id AND a3.is_resolved=0) pending_alerts,
        (SELECT COUNT(*) FROM treatments t WHERE t.doctor_id=u.id) treatments_count
    FROM users u WHERE u.role='doctor' AND u.is_active=1 ORDER BY patients_count DESC
");

$total_patients=$db->query("SELECT COUNT(*) c FROM elderly")->fetch_assoc()['c'];
$total_appts=$db->query("SELECT COUNT(*) c FROM appointments")->fetch_assoc()['c'];
$total_alerts=$db->query("SELECT COUNT(*) c FROM alerts WHERE is_resolved=0")->fetch_assoc()['c'];
include '../includes/head.php';
?>
<div style="margin-bottom:22px">
    <h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Doctor Performance Dashboard</h3>
    <p style="color:var(--muted);font-size:.84rem">Overview of all doctors — patient load, appointments, alert response</p>
</div>

<div class="stats mb22" style="grid-template-columns:repeat(3,1fr)">
    <div class="scard gc"><div class="scard-icon ic-g"><i class="fas fa-user-injured"></i></div><div class="scard-val"><?=$total_patients?></div><div class="scard-lbl">Total Patients</div></div>
    <div class="scard bc"><div class="scard-icon ic-b"><i class="fas fa-calendar-check"></i></div><div class="scard-val"><?=$total_appts?></div><div class="scard-lbl">Total Appointments</div></div>
    <div class="scard rc"><div class="scard-icon ic-r"><i class="fas fa-bell"></i></div><div class="scard-val"><?=$total_alerts?></div><div class="scard-lbl">Pending Alerts</div></div>
</div>

<?php while($d=$doctors->fetch_assoc()):
    $rate=$d['completed_appts']>0?round($d['resolved_alerts']/max($d['completed_appts'],1)*100):0;
    $load=$total_patients>0?round($d['patients_count']/$total_patients*100):0;
    $rate_capped=min($rate,100);
    $rate_grad=$rate>70?'var(--grad-green)':($rate>40?'linear-gradient(135deg,#f59e0b,#d97706)':'var(--grad-red)');
?>
<div class="card mb22">
    <div class="card-hd">
        <div style="display:flex;align-items:center;gap:13px">
            <div style="width:46px;height:46px;border-radius:12px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);display:flex;align-items:center;justify-content:center;color:#fff;font-size:18px"><i class="fas fa-user-md"></i></div>
            <div>
                <div style="font-weight:700;font-size:1rem">Dr. <?=clean($d['full_name'])?></div>
                <div style="font-size:.78rem;color:var(--muted)"><?=clean($d['specialization']??'General')?> · <?=clean($d['email'])?></div>
            </div>
        </div>
        <div style="text-align:right;font-size:.78rem;color:var(--muted)">Last login: <?=$d['last_login']?fDate($d['last_login'],'M d, Y H:i'):'Never'?></div>
    </div>
    <div class="card-bd">
        <div style="display:grid;grid-template-columns:repeat(6,1fr);gap:16px;margin-bottom:18px">
            <?php foreach([
                ['Patients','fa-user-injured',$d['patients_count'],'var(--green)'],
                ['Completed Appts','fa-calendar-check',$d['completed_appts'],'var(--blue)'],
                ['Appts (30d)','fa-calendar-alt',$d['appts_30d'],'var(--orange)'],
                ['Vitals (30d)','fa-heartbeat',$d['vitals_30d'],'var(--teal)'],
                ['Resolved Alerts','fa-check-circle',$d['resolved_alerts'],'var(--green)'],
                ['Pending Alerts','fa-bell',$d['pending_alerts'],'var(--red)'],
            ] as [$lbl,$ico,$val,$clr]):?>
            <div style="text-align:center;padding:14px 8px;background:var(--bg);border-radius:10px">
                <i class="fas <?=$ico?>" style="color:<?=$clr?>;font-size:18px;display:block;margin-bottom:6px"></i>
                <div style="font-family:'Fraunces',serif;font-size:1.4rem;font-weight:700;color:<?=$clr?>"><?=$val?></div>
                <div style="font-size:.7rem;color:var(--muted)"><?=$lbl?></div>
            </div>
            <?php endforeach;?>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div>
                <div style="display:flex;justify-content:space-between;font-size:.82rem;margin-bottom:5px"><span>Patient Load</span><strong><?=$load?>%</strong></div>
                <div style="height:8px;background:var(--border);border-radius:4px"><div style="width:<?=$load?>%;height:100%;background:var(--grad-green);border-radius:4px"></div></div>
            </div>
            <div>
                <div style="display:flex;justify-content:space-between;font-size:.82rem;margin-bottom:5px"><span>Alert Response Rate</span><strong><?=$rate_capped?>%</strong></div>
                <div style="height:8px;background:var(--border);border-radius:4px"><div style="width:<?=$rate_capped?>%;height:100%;background:<?=$rate_grad?>;border-radius:4px"></div></div>
            </div>
        </div>
    </div>
</div>
<?php endwhile;?>

<!-- Export CSV button -->
<div style="text-align:right;margin-top:16px">
    <a href="export.php?type=doctor_performance" class="btn btn-secondary"><i class="fas fa-file-csv"></i> Export CSV</a>
</div>
<?php include '../includes/foot.php';?>