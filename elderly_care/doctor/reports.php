<?php
require_once '../includes/config.php';
requireRole('doctor');
$db=db(); $uid=myId();
$pageTitle='Reports';

$pts=$db->query("SELECT id,full_name FROM elderly WHERE assigned_doctor_id=$uid ORDER BY full_name");
$prev_reports=$db->query("SELECT r.*,e.full_name pname FROM reports r JOIN elderly e ON r.elderly_id=e.id WHERE r.generated_by=$uid ORDER BY r.created_at DESC LIMIT 20");
include '../includes/head.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px">
    <div><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Reports</h3><p style="color:var(--muted);font-size:.84rem">Generate comprehensive PDF health reports and export data</p></div>
</div>

<div class="g2 mb22">
    <!-- PDF Report generator -->
    <div class="card">
        <div class="card-hd"><h3><i class="fas fa-file-pdf" style="color:#ef4444"></i> Generate PDF Health Report</h3></div>
        <div class="card-bd">
            <p style="color:var(--muted);font-size:.86rem;margin-bottom:18px">Select a patient to generate a comprehensive PDF report including vitals, medications, alerts, caregiver notes and appointments.</p>
            <div style="display:flex;flex-direction:column;gap:11px">
            <?php $pts->data_seek(0); while($p=$pts->fetch_assoc()):?>
            <a href="generate_report.php?eid=<?=$p['id']?>" target="_blank" style="display:flex;align-items:center;gap:12px;padding:13px 15px;background:var(--bg);border-radius:11px;border:1px solid var(--border);text-decoration:none;color:var(--text);transition:all .2s" onmouseover="this.style.borderColor='var(--green)';this.style.background='rgba(22,163,74,.04)'" onmouseout="this.style.borderColor='var(--border)';this.style.background='var(--bg)'">
                <div style="width:38px;height:38px;border-radius:9px;background:rgba(239,68,68,.1);display:flex;align-items:center;justify-content:center;flex-shrink:0"><i class="fas fa-file-pdf" style="color:#ef4444"></i></div>
                <div style="flex:1"><div style="font-weight:600;font-size:.88rem"><?=clean($p['full_name'])?></div><div style="font-size:.72rem;color:var(--muted)">Click to generate & print PDF</div></div>
                <i class="fas fa-external-link-alt" style="color:var(--muted);font-size:.8rem"></i>
            </a>
            <?php endwhile;?>
            </div>
        </div>
    </div>

    <!-- CSV Export -->
    <div class="card">
        <div class="card-hd"><h3><i class="fas fa-file-csv" style="color:#16a34a"></i> Export Data to CSV</h3></div>
        <div class="card-bd">
            <p style="color:var(--muted);font-size:.86rem;margin-bottom:18px">Download data as spreadsheet files for external analysis or record keeping.</p>
            <div style="display:flex;flex-direction:column;gap:10px">
            <?php foreach([
                ['patients','My Patients','fa-user-injured','#16a34a','Patient demographics and status'],
                ['vitals','Vital Records','fa-heartbeat','#ef4444','All vital sign readings'],
                ['medications','Medications','fa-pills','#f59e0b','Prescribed medications'],
                ['appointments','Appointments','fa-calendar-check','#3b82f6','Appointment history and outcomes'],
            ] as [$type,$label,$ico,$clr,$desc]):?>
            <a href="../admin/export.php?type=<?=$type?>" class="btn btn-secondary" style="display:flex;align-items:center;gap:11px;text-align:left;padding:12px 14px;justify-content:flex-start">
                <i class="fas <?=$ico?>" style="color:<?=$clr?>;font-size:15px;width:20px;text-align:center"></i>
                <div><div style="font-weight:600;font-size:.86rem"><?=$label?></div><div style="font-size:.72rem;color:var(--muted)"><?=$desc?></div></div>
            </a>
            <?php endforeach;?>
            </div>
        </div>
    </div>
</div>

<!-- Report history -->
<div class="card">
    <div class="card-hd"><h3><i class="fas fa-history"></i> Report Generation History</h3></div>
    <div class="card-bd" style="padding:0">
    <?php if($prev_reports->num_rows===0):?>
    <div style="padding:28px;text-align:center;color:var(--muted)"><i class="fas fa-file-alt" style="font-size:36px;opacity:.15;display:block;margin-bottom:12px"></i>No reports generated yet.</div>
    <?php else:?>
    <table class="tbl"><thead><tr><th>Patient</th><th>Report Type</th><th>Generated</th><th>Action</th></tr></thead><tbody>
    <?php while($r=$prev_reports->fetch_assoc()):?>
    <tr>
        <td style="font-weight:700"><?=clean($r['pname'])?></td>
        <td><?=clean($r['report_type'])?></td>
        <td style="font-size:.82rem"><?=fDate($r['created_at'],'M d, Y H:i')?></td>
        <td><a href="generate_report.php?eid=<?=$r['elderly_id']?>" target="_blank" class="btn btn-xs btn-primary"><i class="fas fa-file-pdf"></i> Regenerate</a></td>
    </tr>
    <?php endwhile;?>
    </tbody></table>
    <?php endif;?>
    </div>
</div>
<?php include '../includes/foot.php';?>
