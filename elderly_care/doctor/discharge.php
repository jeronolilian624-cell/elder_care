<?php
require_once '../includes/config.php';
requireRole('doctor');
$db=db(); $uid=myId();
$pageTitle='Discharge & Readmission';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $act=$_POST['action']??'';
    $eid=(int)$_POST['elderly_id'];

    if($act==='discharge'){
        $reason=clean($_POST['discharge_reason']);
        $summary=clean($_POST['discharge_summary']);
        $ddate=$_POST['discharge_date'];
        $db->query("UPDATE elderly SET status='Discharged',discharge_date='$ddate',discharge_reason='$reason',discharge_summary='$summary' WHERE id=$eid");
        $st=$db->prepare("INSERT INTO discharge_records (elderly_id,discharged_by,discharge_date,discharge_reason,discharge_summary) VALUES (?,?,?,?,?)");
        $st->bind_param('iisss',$eid,$uid,$ddate,$reason,$summary);
        $st->execute();
        logAct($uid,'Patient Discharged',"Elderly $eid");
        header('Location: discharge.php?msg=Patient+discharged&t=ok'); exit;
    }
    if($act==='readmit'){
        $reason=clean($_POST['readmission_reason']);
        $rdate=$_POST['readmission_date'];
        $db->query("UPDATE elderly SET status='Active',discharge_date=NULL,discharge_reason=NULL,discharge_summary=NULL WHERE id=$eid");
        $db->query("UPDATE discharge_records SET readmission_date='$rdate',readmission_reason='$reason' WHERE elderly_id=$eid ORDER BY id DESC LIMIT 1");
        logAct($uid,'Patient Readmitted',"Elderly $eid");
        header('Location: discharge.php?msg=Patient+readmitted&t=ok'); exit;
    }
    if($act==='transfer'){
        $new_cg=(int)$_POST['new_caregiver_id'];
        $reason=clean($_POST['transfer_reason']);
        $old_cg_r=$db->query("SELECT assigned_caregiver_id FROM elderly WHERE id=$eid LIMIT 1")->fetch_assoc();
        $old_cg=$old_cg_r?$old_cg_r['assigned_caregiver_id']:null;
        $db->query("UPDATE elderly SET assigned_caregiver_id=$new_cg WHERE id=$eid");
        $st=$db->prepare("INSERT INTO caregiver_transfers (elderly_id,from_caregiver_id,to_caregiver_id,transferred_by,reason,transfer_date) VALUES (?,?,?,?,?,CURDATE())");
        $st->bind_param('iiiis',$eid,$old_cg,$new_cg,$uid,$reason);
        $st->execute();
        logAct($uid,'Caregiver Transfer',"Elderly $eid to caregiver $new_cg");
        header('Location: discharge.php?msg=Caregiver+transferred&t=ok'); exit;
    }
}

$patients=$db->query("SELECT e.*,c.full_name cname FROM elderly e LEFT JOIN users c ON e.assigned_caregiver_id=c.id WHERE e.assigned_doctor_id=$uid ORDER BY e.status DESC,e.full_name");
$caregivers=$db->query("SELECT id,full_name FROM users WHERE role='caregiver' AND is_active=1 ORDER BY full_name");
$history=$db->query("SELECT dr.*,e.full_name pname FROM discharge_records dr JOIN elderly e ON dr.elderly_id=e.id WHERE dr.discharged_by=$uid ORDER BY dr.created_at DESC LIMIT 30");
include '../includes/head.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px">
    <div><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Discharge &amp; Readmission</h3><p style="color:var(--muted);font-size:.84rem">Manage patient discharge, readmission and caregiver transfers</p></div>
</div>

<div class="card mb22">
    <div class="card-hd"><h3><i class="fas fa-user-injured"></i> Patient Management</h3></div>
    <div class="card-bd" style="padding:0"><table class="tbl">
    <thead><tr><th>Patient</th><th>Status</th><th>Caregiver</th><th>Admission</th><th>Discharge Date</th><th>Actions</th></tr></thead>
    <tbody>
    <?php while($p=$patients->fetch_assoc()):?>
    <tr>
        <td style="font-weight:700"><?=clean($p['full_name'])?></td>
        <td><span class="badge <?=statusBadge($p['status'])?>"><?=$p['status']?></span></td>
        <td><?=clean($p['cname']??'Unassigned')?></td>
        <td style="font-size:.82rem"><?=fDate($p['admission_date'])?></td>
        <td style="font-size:.82rem"><?=$p['discharge_date']?fDate($p['discharge_date']):'—'?></td>
        <td><div style="display:flex;gap:5px">
            <?php if($p['status']!=='Discharged'):?>
            <button onclick="openDischarge(<?=$p['id']?>,'<?=addslashes(clean($p['full_name']))?>')" class="btn btn-xs btn-warning"><i class="fas fa-sign-out-alt"></i> Discharge</button>
            <button onclick="openTransfer(<?=$p['id']?>,'<?=addslashes(clean($p['full_name']))?>')" class="btn btn-xs btn-blue"><i class="fas fa-exchange-alt"></i> Transfer</button>
            <?php else:?>
            <button onclick="openReadmit(<?=$p['id']?>,'<?=addslashes(clean($p['full_name']))?>')" class="btn btn-xs btn-success"><i class="fas fa-sign-in-alt"></i> Readmit</button>
            <?php endif;?>
        </div></td>
    </tr>
    <?php endwhile;?>
    </tbody></table></div>
</div>

<div class="card">
    <div class="card-hd"><h3><i class="fas fa-history"></i> Discharge History</h3></div>
    <div class="card-bd" style="padding:0"><table class="tbl">
    <thead><tr><th>Patient</th><th>Discharge Date</th><th>Reason</th><th>Readmitted</th><th>Summary</th></tr></thead>
    <tbody>
    <?php while($h=$history->fetch_assoc()):?>
    <tr>
        <td style="font-weight:700"><?=clean($h['pname'])?></td>
        <td><?=fDate($h['discharge_date'])?></td>
        <td style="font-size:.83rem"><?=clean($h['discharge_reason'])?></td>
        <td><?=$h['readmission_date']?'<span class="badge badge-warning">'.fDate($h['readmission_date']).'</span>':'<span class="badge badge-secondary">No</span>'?></td>
        <td style="font-size:.8rem;max-width:180px"><?=clean(substr($h['discharge_summary']??'—',0,80))?></td>
    </tr>
    <?php endwhile;?>
    </tbody></table></div>
</div>

<!-- Discharge Modal -->
<div class="moverlay" id="dischargeModal"><div class="mbox" style="max-width:500px">
<div class="mhd" style="background:linear-gradient(135deg,#f97316,#ea580c)"><div><h3><i class="fas fa-sign-out-alt"></i> Discharge Patient</h3><p id="dPatientName" style="color:rgba(255,255,255,.75);font-size:.82rem;margin:4px 0 0"></p></div><button class="mbtn-close" onclick="closeM('dischargeModal')"><i class="fas fa-times"></i></button></div>
<form method="POST"><input type="hidden" name="action" value="discharge"><input type="hidden" name="elderly_id" id="dEid">
<div class="mbd">
<div class="fg"><label class="fl">Discharge Date</label><input type="date" name="discharge_date" class="fc" value="<?=date('Y-m-d')?>" required></div>
<div class="fg"><label class="fl">Reason for Discharge</label><input type="text" name="discharge_reason" class="fc" required placeholder="e.g. Patient recovered, Home care requested..."></div>
<div class="fg"><label class="fl">Discharge Summary</label><textarea name="discharge_summary" class="fc" rows="4" required placeholder="Final condition, ongoing medications, follow-up instructions..."></textarea></div>
</div>
<div class="mft"><button type="button" class="btn btn-secondary" onclick="closeM('dischargeModal')">Cancel</button><button type="submit" class="btn btn-warning"><i class="fas fa-sign-out-alt"></i> Discharge</button></div>
</form></div></div>

<!-- Readmit Modal -->
<div class="moverlay" id="readmitModal"><div class="mbox" style="max-width:430px">
<div class="mhd" style="background:linear-gradient(135deg,#16a34a,#0f766e)"><div><h3><i class="fas fa-sign-in-alt"></i> Readmit Patient</h3><p id="rPatientName" style="color:rgba(255,255,255,.75);font-size:.82rem;margin:4px 0 0"></p></div><button class="mbtn-close" onclick="closeM('readmitModal')"><i class="fas fa-times"></i></button></div>
<form method="POST"><input type="hidden" name="action" value="readmit"><input type="hidden" name="elderly_id" id="rEid">
<div class="mbd">
<div class="fg"><label class="fl">Readmission Date</label><input type="date" name="readmission_date" class="fc" value="<?=date('Y-m-d')?>" required></div>
<div class="fg"><label class="fl">Reason for Readmission</label><textarea name="readmission_reason" class="fc" rows="3" required placeholder="Why is the patient being readmitted?"></textarea></div>
</div>
<div class="mft"><button type="button" class="btn btn-secondary" onclick="closeM('readmitModal')">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-sign-in-alt"></i> Readmit</button></div>
</form></div></div>

<!-- Transfer Modal -->
<div class="moverlay" id="transferModal"><div class="mbox" style="max-width:430px">
<div class="mhd" style="background:linear-gradient(135deg,#3b82f6,#1d4ed8)"><div><h3><i class="fas fa-exchange-alt"></i> Transfer Caregiver</h3><p id="tPatientName" style="color:rgba(255,255,255,.75);font-size:.82rem;margin:4px 0 0"></p></div><button class="mbtn-close" onclick="closeM('transferModal')"><i class="fas fa-times"></i></button></div>
<form method="POST"><input type="hidden" name="action" value="transfer"><input type="hidden" name="elderly_id" id="tEid">
<div class="mbd">
<div class="fg"><label class="fl">New Caregiver</label><select name="new_caregiver_id" class="fc" required><option value="">Select caregiver...</option><?php $caregivers->data_seek(0);while($cg=$caregivers->fetch_assoc()):?><option value="<?=$cg['id']?>"><?=clean($cg['full_name'])?></option><?php endwhile;?></select></div>
<div class="fg"><label class="fl">Reason for Transfer</label><textarea name="transfer_reason" class="fc" rows="3" required placeholder="Why is this transfer happening?"></textarea></div>
</div>
<div class="mft"><button type="button" class="btn btn-secondary" onclick="closeM('transferModal')">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-exchange-alt"></i> Transfer</button></div>
</form></div></div>

<script>
function openDischarge(id,name){document.getElementById('dEid').value=id;document.getElementById('dPatientName').textContent=name;openM('dischargeModal');}
function openReadmit(id,name){document.getElementById('rEid').value=id;document.getElementById('rPatientName').textContent=name;openM('readmitModal');}
function openTransfer(id,name){document.getElementById('tEid').value=id;document.getElementById('tPatientName').textContent=name;openM('transferModal');}
</script>
<?php include '../includes/foot.php';?>