<?php
require_once '../includes/config.php';
requireRole('doctor');
$db=db(); $uid=myId();
$pageTitle='Analytics & Trends';

$pts=$db->query("SELECT id,full_name FROM elderly WHERE assigned_doctor_id=$uid ORDER BY full_name");
$sel_eid=(int)($_GET['eid']??0);
if(!$sel_eid){$first=$db->query("SELECT id FROM elderly WHERE assigned_doctor_id=$uid LIMIT 1")->fetch_assoc();$sel_eid=$first?$first['id']:0;}

$el=$sel_eid?$db->query("SELECT * FROM elderly WHERE id=$sel_eid LIMIT 1")->fetch_assoc():null;

// Vitals history for chart
$vitals_data=[]; $labels=[];
if($sel_eid){
    $vr=$db->query("SELECT bp_systolic,bp_diastolic,heart_rate,glucose_level,temperature,oxygen_saturation,weight,height,recorded_at FROM vitals WHERE elderly_id=$sel_eid ORDER BY recorded_at DESC LIMIT 20");
    while($v=$vr->fetch_assoc()){ $vitals_data[]=$v; $labels[]=date('M d',strtotime($v['recorded_at'])); }
    $vitals_data=array_reverse($vitals_data); $labels=array_reverse($labels);
}

// BMI trend
$bmi_data=array_map(fn($v)=>calcBMI($v['weight'],$v['height']),$vitals_data);

// Comparison data (all patients for doctor)
$compare=$db->query("SELECT e.full_name,e.id,v.bp_systolic,v.bp_diastolic,v.glucose_level,v.oxygen_saturation,v.heart_rate,v.alert_level,v.recorded_at FROM elderly e LEFT JOIN (SELECT v1.* FROM vitals v1 JOIN (SELECT elderly_id,MAX(id) mid FROM vitals GROUP BY elderly_id) vm ON v1.elderly_id=vm.elderly_id AND v1.id=vm.mid) v ON e.id=v.elderly_id WHERE e.assigned_doctor_id=$uid ORDER BY v.alert_level DESC,e.full_name");

// Missed doses (medications without log in last 24h)
$missed=$db->query("SELECT m.*,e.full_name pname FROM medications m JOIN elderly e ON m.elderly_id=e.id WHERE m.is_active=1 AND e.assigned_doctor_id=$uid AND m.id NOT IN (SELECT medication_id FROM medication_logs WHERE given_at>=DATE_SUB(NOW(),INTERVAL 24 HOUR)) ORDER BY e.full_name");

include '../includes/head.php';
?>
<!-- Patient selector -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px">
    <div><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Analytics & Health Trends</h3><p style="color:var(--muted);font-size:.84rem">Vitals trends, BMI tracking, patient comparison and missed doses</p></div>
    <div style="display:flex;gap:9px;align-items:center">
        <form method="GET" style="display:flex;gap:8px;align-items:center">
            <label style="font-size:.83rem;font-weight:600">Patient:</label>
            <select name="eid" class="fc" style="width:200px;margin:0" onchange="this.form.submit()">
                <?php $pts->data_seek(0);while($p=$pts->fetch_assoc()):?><option value="<?=$p['id']?>"<?=$p['id']==$sel_eid?' selected':''?>><?=clean($p['full_name'])?></option><?php endwhile;?>
            </select>
        </form>
        <?php if($sel_eid):?><a href="generate_report.php?eid=<?=$sel_eid?>" target="_blank" class="btn btn-primary btn-sm"><i class="fas fa-file-pdf"></i> PDF Report</a><?php endif;?>
    </div>
</div>

<?php if($el&&!empty($vitals_data)):
    $latest=end($vitals_data);
    $bmi=calcBMI($latest['weight']??null,$latest['height']??null);
?>
<!-- BMI Card -->
<div class="stats mb22" style="grid-template-columns:repeat(5,1fr)">
    <?php foreach([
        ['BP','fa-heart',$latest['bp_systolic'].'/'.$latest['bp_diastolic'].' mmHg','#ef4444'],
        ['Heart Rate','fa-heartbeat',$latest['heart_rate'].' bpm','#3b82f6'],
        ['Glucose','fa-tint',$latest['glucose_level'].' mg/dL','#f59e0b'],
        ['Oxygen','fa-lungs',$latest['oxygen_saturation'].'%','#8b5cf6'],
        ['BMI','fa-weight',$bmi!==null?$bmi.' ('.bmiCategory($bmi).')':'—',bmiColor($bmi)],
    ] as [$lbl,$ico,$val,$clr]):?>
    <div class="scard" style="border-top:3px solid <?=$clr?>">
        <div class="scard-icon" style="background:<?=$clr?>18;color:<?=$clr?>"><i class="fas <?=$ico?>"></i></div>
        <div class="scard-val" style="font-size:1.3rem;color:<?=$clr?>"><?=$val?></div>
        <div class="scard-lbl"><?=$lbl?></div>
    </div>
    <?php endforeach;?>
</div>

<div class="g2 mb22">
    <!-- Vitals trend chart -->
    <div class="card">
        <div class="card-hd"><h3><i class="fas fa-chart-line"></i> Vitals Trend — <?=clean($el['full_name'])?></h3></div>
        <div class="card-bd"><canvas id="vitalChart" height="220"></canvas></div>
    </div>
    <!-- BMI trend -->
    <div class="card">
        <div class="card-hd"><h3><i class="fas fa-weight"></i> Weight & BMI Trend</h3></div>
        <div class="card-bd"><canvas id="bmiChart" height="220"></canvas></div>
    </div>
</div>
<?php endif;?>

<!-- Vitals comparison all patients -->
<div class="card mb22">
    <div class="card-hd">
        <h3><i class="fas fa-chart-bar"></i> Patient Vital Signs Comparison</h3>
        <a href="../admin/export.php?type=vitals" class="btn btn-sm btn-secondary"><i class="fas fa-file-csv"></i> Export</a>
    </div>
    <div class="card-bd" style="padding:0"><table class="tbl">
    <thead><tr><th>Patient</th><th>Blood Pressure</th><th>Heart Rate</th><th>Glucose</th><th>O₂</th><th>Alert</th><th>Last Reading</th></tr></thead>
    <tbody>
    <?php while($p=$compare->fetch_assoc()):
        $ac=$p['alert_level']??'normal';
        $acl=match($ac){'critical'=>'vital-critical','warning'=>'vital-warning',default=>''};?>
    <tr>
        <td style="font-weight:700"><a href="patient_detail.php?id=<?=$p['id']?>" style="color:var(--green);text-decoration:none"><?=clean($p['full_name'])?></a></td>
        <td class="<?=$acl?>"><?=$p['bp_systolic']?$p['bp_systolic'].'/'.$p['bp_diastolic'].' mmHg':'—'?></td>
        <td class="<?=$acl?>"><?=$p['heart_rate']?$p['heart_rate'].' bpm':'—'?></td>
        <td class="<?=$acl?>"><?=$p['glucose_level']?$p['glucose_level'].' mg/dL':'—'?></td>
        <td class="<?=$acl?>"><?=$p['oxygen_saturation']?$p['oxygen_saturation'].'%':'—'?></td>
        <td><?php if($ac): $bc=match($ac){'critical'=>'badge-danger','warning'=>'badge-warning',default=>'badge-success'};?><span class="badge <?=$bc?>"><?=ucfirst($ac)?></span><?php endif;?></td>
        <td style="font-size:.78rem"><?=$p['recorded_at']?fDate($p['recorded_at'],'M d, Y H:i'):'No data'?></td>
    </tr>
    <?php endwhile;?>
    </tbody></table></div>
</div>

<!-- Missed doses -->
<div class="card">
    <div class="card-hd"><h3><i class="fas fa-pills" style="color:#ef4444"></i> Missed Doses (Last 24 Hours)</h3></div>
    <div class="card-bd" style="padding:0">
    <?php if($missed->num_rows===0):?>
    <div style="padding:28px;text-align:center;color:var(--green)"><i class="fas fa-check-circle" style="font-size:32px;opacity:.4;display:block;margin-bottom:10px"></i><div>All medications logged in the last 24 hours.</div></div>
    <?php else:?>
    <table class="tbl"><thead><tr><th>Patient</th><th>Medication</th><th>Dosage</th><th>Frequency</th><th>Action</th></tr></thead><tbody>
    <?php while($m=$missed->fetch_assoc()):?>
    <tr style="background:rgba(239,68,68,.03)">
        <td style="font-weight:700"><?=clean($m['pname'])?></td>
        <td style="color:#ef4444;font-weight:700"><?=clean($m['name'])?></td>
        <td><?=clean($m['dosage'])?></td>
        <td><?=clean($m['frequency'])?></td>
        <td><a href="medications.php?eid=<?=$m['elderly_id']?>" class="btn btn-xs btn-warning"><i class="fas fa-exclamation-triangle"></i> Review</a></td>
    </tr>
    <?php endwhile;?>
    </tbody></table>
    <?php endif;?>
    </div>
</div>

<script>
<?php if(!empty($vitals_data)):
$bp=array_column($vitals_data,'bp_systolic');
$gl=array_column($vitals_data,'glucose_level');
$o2=array_column($vitals_data,'oxygen_saturation');
$wt=array_column($vitals_data,'weight');
$lbs=json_encode($labels);
?>
new Chart(document.getElementById('vitalChart').getContext('2d'),{
    type:'line',
    data:{labels:<?=$lbs?>,datasets:[
        {label:'BP Systolic',data:<?=json_encode($bp)?>,borderColor:'#ef4444',backgroundColor:'rgba(239,68,68,.06)',tension:.4,fill:true,pointRadius:3},
        {label:'Glucose mg/dL',data:<?=json_encode($gl)?>,borderColor:'#f59e0b',backgroundColor:'rgba(245,158,11,.06)',tension:.4,fill:true,pointRadius:3},
        {label:'O₂ %',data:<?=json_encode($o2)?>,borderColor:'#8b5cf6',backgroundColor:'rgba(139,92,246,.06)',tension:.4,fill:true,pointRadius:3}
    ]},
    options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{boxWidth:10,padding:12}}},scales:{y:{grid:{color:'rgba(0,0,0,.04)'}},x:{grid:{display:false}}}}
});
new Chart(document.getElementById('bmiChart').getContext('2d'),{
    type:'line',
    data:{labels:<?=$lbs?>,datasets:[
        {label:'Weight (kg)',data:<?=json_encode($wt)?>,borderColor:'#16a34a',backgroundColor:'rgba(22,163,74,.06)',tension:.4,fill:true,pointRadius:4},
        {label:'BMI',data:<?=json_encode($bmi_data)?>,borderColor:'#3b82f6',backgroundColor:'rgba(59,130,246,.06)',tension:.4,fill:false,pointRadius:4,yAxisID:'bmiAxis'}
    ]},
    options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{boxWidth:10,padding:12}}},scales:{y:{grid:{color:'rgba(0,0,0,.04)'}},bmiAxis:{position:'right',grid:{display:false}},x:{grid:{display:false}}}}
});
<?php endif;?>
</script>
<?php include '../includes/foot.php';?>
