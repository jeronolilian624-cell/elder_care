<?php
require_once '../includes/config.php';
requireRole('caregiver');
$db = db(); $uid = myId();
$pageTitle = 'My Elderly Patients';

// Handle quick unlink from this page
if (isset($_GET['unlink']) && isset($_GET['eid'])) {
    $eid = (int)$_GET['eid'];
    $db->query("UPDATE elderly SET family_user_id=NULL WHERE id=$eid AND assigned_caregiver_id=$uid");
    logAct($uid, 'Unlinked Family', "Elderly $eid");
    header('Location: patients.php?msg=Family+member+unlinked&t=ok');
    exit;
}

$pts = $db->query("
    SELECT e.*,
        v.bp_systolic,v.bp_diastolic,v.heart_rate,v.glucose_level,v.oxygen_saturation,v.alert_level,
        d.full_name dname,
        f.full_name fname, f.email femail, f.phone fphone
    FROM elderly e
    LEFT JOIN (
        SELECT v1.* FROM vitals v1
        JOIN (SELECT elderly_id,MAX(id) mid FROM vitals GROUP BY elderly_id) vm
        ON v1.elderly_id=vm.elderly_id AND v1.id=vm.mid
    ) v ON e.id=v.elderly_id
    LEFT JOIN users d ON e.assigned_doctor_id=d.id
    LEFT JOIN users f ON e.family_user_id=f.id
    WHERE e.assigned_caregiver_id=$uid
    ORDER BY e.status DESC, e.full_name
");

$family_users = $db->query("SELECT id,full_name,email,phone FROM users WHERE role='family' AND is_active=1 ORDER BY full_name");

include '../includes/head.php';
?>

<?php if (isset($_GET['msg'])): ?>
<script>document.addEventListener('DOMContentLoaded',()=>toast('<?= addslashes(clean($_GET['msg'])) ?>','<?= $_GET['t']??'ok' ?>'));</script>
<?php endif; ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
    <div>
        <h3 style="font-family:'Fraunces',serif;font-size:1.3rem">My Patients</h3>
        <p style="color:var(--muted);font-size:.84rem">Manage patients and connect them to their family members</p>
    </div>
    <div style="display:flex;gap:9px">
        <a href="link_family.php" class="btn btn-secondary btn-sm"><i class="fas fa-link"></i> Manage Family Links</a>
        <a href="record_vitals.php" class="btn btn-primary"><i class="fas fa-heartbeat"></i> Record Vitals</a>
    </div>
</div>

<div class="a-info mb22">
    <i class="fas fa-info-circle" style="flex-shrink:0"></i>
    <div>Use the <strong><i class="fas fa-link"></i> Link</strong> button to connect an elderly patient to their registered family member account. Once linked, the family member will immediately see all health data, vitals, medications and updates for their loved one.</div>
</div>

<div class="card">
    <div class="card-bd" style="padding:0">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Patient</th><th>Age/Sex</th><th>Last BP</th><th>Glucose</th>
                    <th>O₂</th><th>Status</th><th>Doctor</th><th>Family Member</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($p = $pts->fetch_assoc()):
                $ac = match($p['alert_level'] ?? 'normal') {
                    'critical' => 'vital-critical', 'warning' => 'vital-warning', default => ''
                };
                $linked = !empty($p['family_user_id']);
            ?>
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:9px">
                        <div class="pat-av" style="background:<?= $p['gender']==='Female'?'linear-gradient(135deg,#f43f5e,#be123c)':'linear-gradient(135deg,#3b82f6,#1d4ed8)' ?>"><?= strtoupper(substr($p['full_name'],0,1)) ?></div>
                        <div>
                            <div style="font-weight:600;font-size:.88rem"><?= clean($p['full_name']) ?></div>
                            <div style="font-size:.7rem;color:var(--muted)">Rm <?= $p['room_number']?:'N/A' ?></div>
                        </div>
                    </div>
                </td>
                <td><?= age($p['date_of_birth']) ?> / <?= $p['gender'] ?></td>
                <td class="<?= $ac ?>"><?= $p['bp_systolic'] ? $p['bp_systolic'].'/'.$p['bp_diastolic'] : '—' ?></td>
                <td class="<?= $ac ?>"><?= $p['glucose_level'] ?: '—' ?></td>
                <td class="<?= $ac ?>"><?= $p['oxygen_saturation'] ? $p['oxygen_saturation'].'%' : '—' ?></td>
                <td><span class="badge <?= statusBadge($p['status']) ?>"><?= $p['status'] ?></span></td>
                <td style="font-size:.82rem">Dr. <?= clean($p['dname'] ?? '—') ?></td>
                <td>
                    <?php if ($linked): ?>
                    <div style="display:flex;align-items:center;gap:7px">
                        <div style="width:30px;height:30px;border-radius:7px;background:linear-gradient(135deg,#7c3aed,#5b21b6);display:flex;align-items:center;justify-content:center;color:#fff;font-size:11px;font-weight:700;flex-shrink:0"><?= strtoupper(substr($p['fname'],0,1)) ?></div>
                        <div>
                            <div style="font-weight:600;font-size:.82rem"><?= clean($p['fname']) ?></div>
                            <div style="font-size:.7rem;color:var(--muted)"><?= clean($p['femail']) ?></div>
                        </div>
                    </div>
                    <?php else: ?>
                    <span style="font-size:.8rem;color:var(--muted);font-style:italic"><i class="fas fa-unlink" style="opacity:.4"></i> Not linked</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="display:flex;gap:4px">
                        <a href="record_vitals.php?eid=<?= $p['id'] ?>" class="btn btn-xs btn-primary" title="Record Vitals"><i class="fas fa-heartbeat"></i></a>
                        <a href="progress.php?eid=<?= $p['id'] ?>" class="btn btn-xs btn-success" title="Progress Note"><i class="fas fa-clipboard"></i></a>
                        <?php if ($linked): ?>
                        <button onclick="confirmUnlink(<?= $p['id'] ?>,'<?= clean($p['full_name']) ?>','<?= clean($p['fname']) ?>')" class="btn btn-xs btn-warning" title="Remove/Change Family Link"><i class="fas fa-user-times"></i></button>
                        <?php else: ?>
                        <button onclick="showLinkModal(<?= $p['id'] ?>,'<?= addslashes(clean($p['full_name'])) ?>')" class="btn btn-xs btn-blue" title="Link Family Member"><i class="fas fa-link"></i> Link</button>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- LINK FAMILY MODAL -->
<div class="moverlay" id="linkModal">
    <div class="mbox">
        <div class="mhd">
            <div><h3><i class="fas fa-link"></i> Link to Family Member</h3><p>Select a registered family account for this patient</p></div>
            <button class="mbtn-close" onclick="closeM('linkModal')"><i class="fas fa-times"></i></button>
        </div>
        <form action="link_family.php" method="POST">
            <div class="mbd">
                <input type="hidden" name="action" value="link">
                <input type="hidden" name="eid" id="linkEid">

                <div style="background:rgba(22,163,74,.07);border:1px solid rgba(22,163,74,.2);border-radius:10px;padding:13px 15px;margin-bottom:18px;display:flex;align-items:center;gap:10px">
                    <i class="fas fa-user-injured" style="color:var(--green);font-size:17px;flex-shrink:0"></i>
                    <div>
                        <div style="font-size:.72rem;color:var(--muted);font-weight:700;text-transform:uppercase;margin-bottom:2px">Patient to link</div>
                        <div style="font-weight:700;font-size:.95rem" id="linkPatientName">—</div>
                    </div>
                </div>

                <div class="fg">
                    <label class="fl">Search Family Member</label>
                    <input type="text" id="familySearch" class="fc" placeholder="Type name or email to filter..." style="margin-bottom:8px">
                    <div id="familyList" style="max-height:250px;overflow-y:auto;border:2px solid var(--border);border-radius:9px">
                        <?php $family_users->data_seek(0); $fcount = 0; while ($fu = $family_users->fetch_assoc()): $fcount++; ?>
                        <label class="family-opt" style="display:flex;align-items:center;gap:11px;padding:11px 14px;cursor:pointer;border-bottom:1px solid var(--border);transition:background .15s"
                            data-name="<?= strtolower(clean($fu['full_name'])) ?>"
                            data-email="<?= strtolower(clean($fu['email'])) ?>">
                            <input type="radio" name="family_id" value="<?= $fu['id'] ?>" required style="flex-shrink:0;width:16px;height:16px;accent-color:var(--green)">
                            <div style="width:36px;height:36px;border-radius:9px;background:linear-gradient(135deg,#7c3aed,#5b21b6);display:flex;align-items:center;justify-content:center;color:#fff;font-size:13px;font-weight:700;flex-shrink:0"><?= strtoupper(substr($fu['full_name'],0,1)) ?></div>
                            <div style="min-width:0">
                                <div style="font-weight:600;font-size:.88rem"><?= clean($fu['full_name']) ?></div>
                                <div style="font-size:.73rem;color:var(--muted)"><?= clean($fu['email']) ?><?= $fu['phone'] ? ' · '.clean($fu['phone']) : '' ?></div>
                            </div>
                        </label>
                        <?php endwhile; ?>
                        <?php if ($fcount === 0): ?>
                        <div style="padding:28px;text-align:center;color:var(--muted)">
                            <i class="fas fa-users-slash" style="font-size:32px;opacity:.15;display:block;margin-bottom:10px"></i>
                            <div style="font-weight:600;margin-bottom:5px">No family accounts found</div>
                            <small>Family members must first register at the main login page before they can be linked.</small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="a-warning" style="margin-top:4px">
                    <i class="fas fa-exclamation-triangle" style="flex-shrink:0"></i>
                    <div style="font-size:.82rem">The selected family member will immediately gain access to this patient's health dashboard, vitals, medications, appointments and progress notes.</div>
                </div>
            </div>
            <div class="mft">
                <button type="button" class="btn btn-secondary" onclick="closeM('linkModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-link"></i> Link Family Member</button>
            </div>
        </form>
    </div>
</div>

<!-- UNLINK CONFIRM MODAL -->
<div class="moverlay" id="unlinkModal">
    <div class="mbox" style="max-width:420px">
        <div class="mhd" style="background:linear-gradient(135deg,#f97316,#ea580c)">
            <div><h3><i class="fas fa-unlink"></i> Remove Family Link</h3></div>
            <button class="mbtn-close" onclick="closeM('unlinkModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="mbd">
            <p style="margin-bottom:16px;color:var(--muted)">You are about to remove the family connection between:</p>
            <div style="background:var(--bg);border-radius:11px;padding:14px;margin-bottom:16px">
                <div style="display:flex;align-items:center;gap:9px;margin-bottom:9px">
                    <div class="pat-av" style="width:32px;height:32px;font-size:12px;background:var(--grad-green,linear-gradient(135deg,#16a34a,#0f766e))">P</div>
                    <div><div style="font-size:.72rem;color:var(--muted)">Patient</div><div style="font-weight:700" id="ulPatient">—</div></div>
                </div>
                <div style="display:flex;align-items:center;gap:9px">
                    <div class="pat-av" style="width:32px;height:32px;font-size:12px;background:linear-gradient(135deg,#7c3aed,#5b21b6)">F</div>
                    <div><div style="font-size:.72rem;color:var(--muted)">Family Member</div><div style="font-weight:700" id="ulFamily">—</div></div>
                </div>
            </div>
            <p style="font-size:.85rem;color:var(--muted)">The family member will lose access to this patient's data immediately. You can re-link them at any time.</p>
        </div>
        <div class="mft">
            <button type="button" class="btn btn-secondary" onclick="closeM('unlinkModal')">Cancel</button>
            <a id="unlinkBtn" href="#" class="btn btn-danger"><i class="fas fa-unlink"></i> Remove Link</a>
        </div>
    </div>
</div>

<script>
function showLinkModal(eid, name) {
    document.getElementById('linkEid').value = eid;
    document.getElementById('linkPatientName').textContent = name;
    document.getElementById('familySearch').value = '';
    document.querySelectorAll('.family-opt').forEach(o => { o.style.display='flex'; o.style.background=''; });
    document.querySelectorAll('input[name=family_id]').forEach(r => r.checked = false);
    openM('linkModal');
}
function confirmUnlink(eid, pname, fname) {
    document.getElementById('ulPatient').textContent = pname;
    document.getElementById('ulFamily').textContent = fname;
    document.getElementById('unlinkBtn').href = 'patients.php?unlink=1&eid=' + eid;
    openM('unlinkModal');
}
document.getElementById('familySearch').addEventListener('input', function(){
    const q = this.value.toLowerCase();
    document.querySelectorAll('.family-opt').forEach(opt => {
        opt.style.display = (opt.dataset.name.includes(q) || opt.dataset.email.includes(q)) ? 'flex' : 'none';
    });
});
document.querySelectorAll('input[name=family_id]').forEach(r => {
    r.addEventListener('change', function(){
        document.querySelectorAll('.family-opt').forEach(o => o.style.background = '');
        this.closest('.family-opt').style.background = 'rgba(22,163,74,.08)';
    });
});
</script>
<?php include '../includes/foot.php'; ?>
