<?php
require_once '../includes/config.php';
requireRole('caregiver');
$db = db(); $uid = myId();
$pageTitle = 'Family Links';

// ── Handle POST: link or unlink ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'link') {
        $eid       = (int)$_POST['eid'];
        $family_id = (int)$_POST['family_id'];

        // Verify the elderly belongs to this caregiver
        $check = $db->query("SELECT id,full_name FROM elderly WHERE id=$eid AND assigned_caregiver_id=$uid LIMIT 1")->fetch_assoc();
        if (!$check) {
            header('Location: link_family.php?msg=Patient+not+found&t=err');
            exit;
        }
        // Check the chosen family user is not already linked to ANOTHER patient
        $already = $db->query("SELECT id,full_name FROM elderly WHERE family_user_id=$family_id AND id!=$eid LIMIT 1")->fetch_assoc();
        if ($already) {
            header('Location: link_family.php?msg=That+family+member+is+already+linked+to+'.urlencode($already['full_name']).'&t=err');
            exit;
        }
        $db->query("UPDATE elderly SET family_user_id=$family_id WHERE id=$eid AND assigned_caregiver_id=$uid");
        // Get family member name for nice success message
        $fn = $db->query("SELECT full_name FROM users WHERE id=$family_id LIMIT 1")->fetch_assoc()['full_name'] ?? 'Family member';
        logAct($uid, 'Linked Family', "Elderly $eid → Family user $family_id");
        header('Location: link_family.php?msg='.urlencode($fn).'+'.'linked+successfully+to+'.urlencode($check['full_name']).'&t=ok');
        exit;
    }

    if ($action === 'unlink') {
        $eid = (int)$_POST['eid'];
        $db->query("UPDATE elderly SET family_user_id=NULL WHERE id=$eid AND assigned_caregiver_id=$uid");
        logAct($uid, 'Unlinked Family', "Elderly $eid");
        header('Location: link_family.php?msg=Family+link+removed&t=ok');
        exit;
    }
}

// ── Load data ────────────────────────────────────────────────────────────────
$my_patients = $db->query("
    SELECT e.*, f.full_name fname, f.email femail, f.phone fphone, f.id fid
    FROM elderly e
    LEFT JOIN users f ON e.family_user_id = f.id
    WHERE e.assigned_caregiver_id = $uid
    ORDER BY e.full_name
");

$family_users = $db->query("
    SELECT u.*, 
        (SELECT e2.full_name FROM elderly e2 WHERE e2.family_user_id=u.id LIMIT 1) linked_to
    FROM users u
    WHERE u.role='family' AND u.is_active=1
    ORDER BY u.full_name
");

$linked_count   = $db->query("SELECT COUNT(*) c FROM elderly WHERE assigned_caregiver_id=$uid AND family_user_id IS NOT NULL")->fetch_assoc()['c'];
$unlinked_count = $db->query("SELECT COUNT(*) c FROM elderly WHERE assigned_caregiver_id=$uid AND family_user_id IS NULL")->fetch_assoc()['c'];
$total_family   = $db->query("SELECT COUNT(*) c FROM users WHERE role='family' AND is_active=1")->fetch_assoc()['c'];

include '../includes/head.php';
?>

<?php if (isset($_GET['msg'])): ?>
<script>document.addEventListener('DOMContentLoaded',()=>toast('<?= addslashes(clean($_GET['msg'])) ?>','<?= $_GET['t']??'ok' ?>'));</script>
<?php endif; ?>

<!-- Page header -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px">
    <div>
        <h3 style="font-family:'Fraunces',serif;font-size:1.35rem">Family Member Links</h3>
        <p style="color:var(--muted);font-size:.84rem">Connect elderly patients to their registered family accounts</p>
    </div>
    <a href="patients.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back to Patients</a>
</div>

<!-- Stats -->
<div class="stats mb22" style="grid-template-columns:repeat(3,1fr)">
    <div class="scard gc">
        <div class="scard-icon ic-g"><i class="fas fa-link"></i></div>
        <div class="scard-val"><?= $linked_count ?></div>
        <div class="scard-lbl">Patients Linked</div>
        <span class="scard-tag tag-up"><i class="fas fa-check"></i> Connected</span>
    </div>
    <div class="scard oc">
        <div class="scard-icon ic-o"><i class="fas fa-unlink"></i></div>
        <div class="scard-val"><?= $unlinked_count ?></div>
        <div class="scard-lbl">Not Yet Linked</div>
        <?php if ($unlinked_count > 0): ?><span class="scard-tag tag-dn"><i class="fas fa-clock"></i> Pending</span><?php else: ?><span class="scard-tag tag-up"><i class="fas fa-check"></i> All linked!</span><?php endif; ?>
    </div>
    <div class="scard bc">
        <div class="scard-icon ic-b"><i class="fas fa-users"></i></div>
        <div class="scard-val"><?= $total_family ?></div>
        <div class="scard-lbl">Registered Family Accounts</div>
    </div>
</div>

<?php if ($unlinked_count > 0): ?>
<div class="a-warning mb22">
    <i class="fas fa-exclamation-triangle" style="flex-shrink:0"></i>
    <div><?= $unlinked_count ?> patient<?= $unlinked_count > 1 ? 's are' : ' is' ?> not yet linked to a family account. Use the <strong>Link</strong> button below to connect them so their family can monitor their health.</div>
</div>
<?php endif; ?>

<!-- ─── PATIENT → FAMILY LINK TABLE ───────────────────────────────────────── -->
<div class="card mb26">
    <div class="card-hd">
        <h3><i class="fas fa-user-injured"></i> Patient–Family Connections</h3>
        <span style="font-size:.8rem;color:var(--muted)">Click Link / Change to connect or update</span>
    </div>
    <div class="card-bd" style="padding:0">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Age / Sex</th>
                    <th>Status</th>
                    <th>Family Member</th>
                    <th>Contact</th>
                    <th>Link Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php $my_patients->data_seek(0); while ($p = $my_patients->fetch_assoc()):
                $linked = !empty($p['family_user_id']);
            ?>
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:9px">
                        <div class="pat-av" style="background:<?= $p['gender']==='Female'?'linear-gradient(135deg,#f43f5e,#be123c)':'linear-gradient(135deg,#3b82f6,#1d4ed8)' ?>"><?= strtoupper(substr($p['full_name'],0,1)) ?></div>
                        <div>
                            <div style="font-weight:600;font-size:.88rem"><?= clean($p['full_name']) ?></div>
                            <div style="font-size:.7rem;color:var(--muted)">Room <?= $p['room_number']?:'N/A' ?></div>
                        </div>
                    </div>
                </td>
                <td><?= age($p['date_of_birth']) ?> / <?= $p['gender'] ?></td>
                <td><span class="badge <?= statusBadge($p['status']) ?>"><?= $p['status'] ?></span></td>

                <!-- Family info -->
                <td>
                    <?php if ($linked): ?>
                    <div style="display:flex;align-items:center;gap:8px">
                        <div style="width:33px;height:33px;border-radius:8px;background:linear-gradient(135deg,#7c3aed,#5b21b6);display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px;font-weight:700;flex-shrink:0"><?= strtoupper(substr($p['fname'],0,1)) ?></div>
                        <div>
                            <div style="font-weight:600;font-size:.86rem"><?= clean($p['fname']) ?></div>
                            <div style="font-size:.72rem;color:#7c3aed">Family Account</div>
                        </div>
                    </div>
                    <?php else: ?>
                    <span style="color:var(--muted);font-size:.83rem;font-style:italic">—</span>
                    <?php endif; ?>
                </td>
                <td style="font-size:.8rem">
                    <?php if ($linked): ?>
                    <div><?= clean($p['femail']) ?></div>
                    <?php if ($p['fphone']): ?><div style="color:var(--muted)"><?= clean($p['fphone']) ?></div><?php endif; ?>
                    <?php else: ?>
                    <span style="color:var(--muted)">—</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($linked): ?>
                    <span class="badge badge-success"><i class="fas fa-link"></i> Linked</span>
                    <?php else: ?>
                    <span class="badge badge-danger"><i class="fas fa-unlink"></i> Unlinked</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="display:flex;gap:5px">
                        <button onclick="showLinkModal(<?= $p['id'] ?>,'<?= addslashes(clean($p['full_name'])) ?>','<?= $p['fid']??0 ?>')" class="btn btn-xs btn-blue">
                            <i class="fas fa-<?= $linked?'exchange-alt':'link' ?>"></i> <?= $linked?'Change':'Link' ?>
                        </button>
                        <?php if ($linked): ?>
                        <button onclick="showUnlinkModal(<?= $p['id'] ?>,'<?= addslashes(clean($p['full_name'])) ?>','<?= addslashes(clean($p['fname'])) ?>')" class="btn btn-xs btn-danger">
                            <i class="fas fa-unlink"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ─── ALL FAMILY ACCOUNTS TABLE ─────────────────────────────────────────── -->
<div class="card">
    <div class="card-hd">
        <h3><i class="fas fa-users"></i> Registered Family Accounts</h3>
        <span style="font-size:.8rem;color:var(--muted)">All family members registered in the system</span>
    </div>
    <div class="card-bd" style="padding:0">
        <?php $family_users->data_seek(0); if ($family_users->num_rows === 0): ?>
        <div style="padding:40px;text-align:center;color:var(--muted)">
            <i class="fas fa-users-slash" style="font-size:40px;opacity:.15;display:block;margin-bottom:12px"></i>
            <div style="font-weight:600;margin-bottom:6px">No family accounts registered yet</div>
            <p style="font-size:.85rem">Family members need to register at the main page using the Family portal. Once registered they will appear here for linking.</p>
        </div>
        <?php else: ?>
        <table class="tbl">
            <thead>
                <tr><th>Name</th><th>Email</th><th>Phone</th><th>Registered</th><th>Linked To Patient</th></tr>
            </thead>
            <tbody>
            <?php while ($fu = $family_users->fetch_assoc()): ?>
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:8px">
                        <div style="width:32px;height:32px;border-radius:8px;background:linear-gradient(135deg,#7c3aed,#5b21b6);display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px;font-weight:700"><?= strtoupper(substr($fu['full_name'],0,1)) ?></div>
                        <span style="font-weight:600;font-size:.87rem"><?= clean($fu['full_name']) ?></span>
                    </div>
                </td>
                <td style="font-size:.83rem"><?= clean($fu['email']) ?></td>
                <td style="font-size:.83rem"><?= clean($fu['phone']??'—') ?></td>
                <td style="font-size:.78rem"><?= fDate($fu['created_at'],'M d, Y') ?></td>
                <td>
                    <?php if ($fu['linked_to']): ?>
                    <span class="badge badge-success"><i class="fas fa-link"></i> <?= clean($fu['linked_to']) ?></span>
                    <?php else: ?>
                    <span class="badge badge-secondary">Not linked yet</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- ===== LINK MODAL ===== -->
<div class="moverlay" id="linkModal">
    <div class="mbox">
        <div class="mhd">
            <div><h3><i class="fas fa-link"></i> Link Family Member</h3><p>Choose a family account for this patient</p></div>
            <button class="mbtn-close" onclick="closeM('linkModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <div class="mbd">
                <input type="hidden" name="action" value="link">
                <input type="hidden" name="eid" id="linkEid">

                <!-- Patient info banner -->
                <div style="background:rgba(22,163,74,.07);border:1px solid rgba(22,163,74,.2);border-radius:10px;padding:13px 15px;margin-bottom:18px;display:flex;align-items:center;gap:10px">
                    <i class="fas fa-user-injured" style="color:var(--green);font-size:18px;flex-shrink:0"></i>
                    <div>
                        <div style="font-size:.72rem;color:var(--muted);font-weight:700;text-transform:uppercase;margin-bottom:2px">Patient</div>
                        <div style="font-weight:700;font-size:.95rem" id="lmPatientName">—</div>
                    </div>
                </div>

                <label class="fl">Search &amp; Select Family Member</label>
                <input type="text" id="lmSearch" class="fc" placeholder="Type name or email to filter..." style="margin-bottom:8px">

                <div id="lmList" style="max-height:260px;overflow-y:auto;border:2px solid var(--border);border-radius:9px">
                    <?php $family_users->data_seek(0); $fc2 = 0; while ($fu = $family_users->fetch_assoc()): $fc2++; ?>
                    <label class="fm-opt" style="display:flex;align-items:center;gap:12px;padding:11px 14px;cursor:pointer;border-bottom:1px solid var(--border);transition:background .15s"
                        data-name="<?= strtolower(clean($fu['full_name'])) ?>"
                        data-email="<?= strtolower(clean($fu['email'])) ?>"
                        data-id="<?= $fu['id'] ?>">
                        <input type="radio" name="family_id" value="<?= $fu['id'] ?>" required style="flex-shrink:0;width:16px;height:16px;accent-color:var(--green)">
                        <div style="width:38px;height:38px;border-radius:9px;background:linear-gradient(135deg,#7c3aed,#5b21b6);display:flex;align-items:center;justify-content:center;color:#fff;font-size:14px;font-weight:700;flex-shrink:0"><?= strtoupper(substr($fu['full_name'],0,1)) ?></div>
                        <div style="flex:1;min-width:0">
                            <div style="font-weight:600;font-size:.88rem"><?= clean($fu['full_name']) ?></div>
                            <div style="font-size:.73rem;color:var(--muted)"><?= clean($fu['email']) ?><?= $fu['phone'] ? ' · '.clean($fu['phone']) : '' ?></div>
                            <?php if ($fu['linked_to']): ?>
                            <div style="font-size:.7rem;color:#d97706;margin-top:2px"><i class="fas fa-link"></i> Currently linked to <?= clean($fu['linked_to']) ?></div>
                            <?php endif; ?>
                        </div>
                    </label>
                    <?php endwhile; ?>
                    <?php if ($fc2 === 0): ?>
                    <div style="padding:28px;text-align:center;color:var(--muted)">
                        <i class="fas fa-users-slash" style="font-size:32px;opacity:.15;display:block;margin-bottom:10px"></i>
                        <div>No registered family accounts found.</div>
                        <small>Ask the family member to register at the main login page first.</small>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="a-info" style="margin-top:12px">
                    <i class="fas fa-info-circle" style="flex-shrink:0"></i>
                    <div style="font-size:.82rem">Once linked, the family member will immediately see all health data, vitals, medications and caregiver notes for this patient.</div>
                </div>
            </div>
            <div class="mft">
                <button type="button" class="btn btn-secondary" onclick="closeM('linkModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-link"></i> Confirm Link</button>
            </div>
        </form>
    </div>
</div>

<!-- ===== UNLINK MODAL ===== -->
<div class="moverlay" id="unlinkModal">
    <div class="mbox" style="max-width:430px">
        <div class="mhd" style="background:linear-gradient(135deg,#ef4444,#dc2626)">
            <div><h3><i class="fas fa-unlink"></i> Remove Family Link</h3></div>
            <button class="mbtn-close" onclick="closeM('unlinkModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="unlink">
            <input type="hidden" name="eid" id="ulEid">
            <div class="mbd">
                <p style="margin-bottom:16px">Are you sure you want to remove this connection?</p>
                <div style="background:var(--bg);border-radius:11px;padding:15px;margin-bottom:16px">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
                        <div class="pat-av" style="width:34px;height:34px;font-size:13px">P</div>
                        <div>
                            <div style="font-size:.72rem;color:var(--muted)">Patient</div>
                            <div style="font-weight:700" id="ulPatient">—</div>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:10px">
                        <div style="width:34px;height:34px;border-radius:8px;background:linear-gradient(135deg,#7c3aed,#5b21b6);display:flex;align-items:center;justify-content:center;color:#fff;font-size:13px;font-weight:700">F</div>
                        <div>
                            <div style="font-size:.72px;color:var(--muted)">Family Member</div>
                            <div style="font-weight:700" id="ulFamily">—</div>
                        </div>
                    </div>
                </div>
                <p style="font-size:.85rem;color:var(--muted)">The family member will immediately lose access to this patient's health dashboard. You can re-link them at any time.</p>
            </div>
            <div class="mft">
                <button type="button" class="btn btn-secondary" onclick="closeM('unlinkModal')">Cancel</button>
                <button type="submit" class="btn btn-danger"><i class="fas fa-unlink"></i> Remove Link</button>
            </div>
        </form>
    </div>
</div>

<script>
function showLinkModal(eid, pname, currentFid) {
    document.getElementById('linkEid').value = eid;
    document.getElementById('lmPatientName').textContent = pname;
    document.getElementById('lmSearch').value = '';
    document.querySelectorAll('.fm-opt').forEach(o => { o.style.display='flex'; o.style.background=''; });
    // Pre-select current family if already linked
    document.querySelectorAll('input[name=family_id]').forEach(r => {
        r.checked = (currentFid && r.value == currentFid);
        if (r.checked) r.closest('.fm-opt').style.background = 'rgba(22,163,74,.08)';
    });
    openM('linkModal');
}
function showUnlinkModal(eid, pname, fname) {
    document.getElementById('ulEid').value = eid;
    document.getElementById('ulPatient').textContent = pname;
    document.getElementById('ulFamily').textContent = fname;
    openM('unlinkModal');
}
document.addEventListener('DOMContentLoaded', function() {
    var lmSearch = document.getElementById('lmSearch');
    if (lmSearch) {
        lmSearch.addEventListener('input', function(){
            const q = this.value.toLowerCase();
            document.querySelectorAll('.fm-opt').forEach(o => {
                o.style.display = (o.dataset.name.includes(q)||o.dataset.email.includes(q)) ? 'flex' : 'none';
            });
        });
    }
    document.querySelectorAll('input[name=family_id]').forEach(r => {
        r.addEventListener('change', function(){
            document.querySelectorAll('.fm-opt').forEach(o => o.style.background='');
            this.closest('.fm-opt').style.background = 'rgba(22,163,74,.08)';
        });
    });
});
</script>
<?php include '../includes/foot.php'; ?>