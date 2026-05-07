<?php
require_once '../includes/config.php';
requireRole('family');
$db = db(); $uid = myId();
$pageTitle = 'Family Dashboard';

$elderly = $db->query("
    SELECT e.*,
        d.full_name dname, d.phone dphone, d.email demail, d.id did,
        c.full_name cname, c.phone cphone, c.id cid
    FROM elderly e
    LEFT JOIN users d ON e.assigned_doctor_id = d.id
    LEFT JOIN users c ON e.assigned_caregiver_id = c.id
    WHERE e.family_user_id = $uid
    LIMIT 1
")->fetch_assoc();

// ── NOT LINKED STATE ─────────────────────────────────────────────────────────
if (!$elderly) {
    include '../includes/head.php';
?>
<div style="min-height:65vh;display:flex;align-items:center;justify-content:center">
    <div style="max-width:560px;width:100%;text-align:center">

        <!-- Big illustration -->
        <div style="width:110px;height:110px;background:linear-gradient(135deg,rgba(139,92,246,.15),rgba(139,92,246,.05));border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 22px;border:3px solid rgba(139,92,246,.2)">
            <i class="fas fa-heart-broken" style="font-size:42px;color:#8b5cf6;opacity:.6"></i>
        </div>

        <h2 style="font-family:'Fraunces',serif;font-size:1.7rem;color:var(--text);margin-bottom:11px">Not Connected Yet</h2>
        <p style="color:var(--muted);font-size:.96rem;line-height:1.75;margin-bottom:32px">
            Your family account has not been linked to your loved one's profile yet.<br>
            Your <strong>caregiver</strong> needs to connect your account from the <em>Family Links</em> section in their dashboard.
        </p>

        <!-- Steps -->
        <div style="background:#fff;border-radius:16px;border:1px solid var(--border);padding:24px;margin-bottom:26px;text-align:left">
            <div style="font-weight:700;font-size:.88rem;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:16px">How to get connected</div>
            <div style="display:flex;flex-direction:column;gap:13px">
                <div style="display:flex;align-items:flex-start;gap:12px">
                    <div style="width:28px;height:28px;border-radius:50%;background:var(--grad-green,linear-gradient(135deg,#16a34a,#0f766e));color:#fff;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;flex-shrink:0">1</div>
                    <div style="font-size:.88rem;padding-top:4px">Contact your <strong>caregiver</strong> and share your registered email address: <strong style="color:var(--green)"><?= clean($_SESSION['email']) ?></strong></div>
                </div>
                <div style="display:flex;align-items:flex-start;gap:12px">
                    <div style="width:28px;height:28px;border-radius:50%;background:var(--grad-green,linear-gradient(135deg,#16a34a,#0f766e));color:#fff;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;flex-shrink:0">2</div>
                    <div style="font-size:.88rem;padding-top:4px">Ask the caregiver to go to <strong>My Patients → Link</strong> or <strong>Family Links</strong> in their dashboard and select your account.</div>
                </div>
                <div style="display:flex;align-items:flex-start;gap:12px">
                    <div style="width:28px;height:28px;border-radius:50%;background:var(--grad-green,linear-gradient(135deg,#16a34a,#0f766e));color:#fff;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;flex-shrink:0">3</div>
                    <div style="font-size:.88rem;padding-top:4px">Once linked, <strong>refresh this page</strong> — you'll immediately see your loved one's full health dashboard.</div>
                </div>
            </div>
        </div>

        <!-- Quick info card -->
        <div style="background:rgba(139,92,246,.06);border:1px solid rgba(139,92,246,.2);border-radius:12px;padding:16px;margin-bottom:26px;text-align:left">
            <div style="display:flex;align-items:center;gap:9px;margin-bottom:8px">
                <i class="fas fa-id-card" style="color:#7c3aed;font-size:16px"></i>
                <span style="font-weight:700;font-size:.86rem;color:#7c3aed">Your Account Details</span>
            </div>
            <div style="font-size:.85rem;display:grid;grid-template-columns:auto 1fr;gap:5px 12px">
                <span style="color:var(--muted);font-weight:600">Name:</span><span><?= clean($_SESSION['name']) ?></span>
                <span style="color:var(--muted);font-weight:600">Email:</span><span style="color:var(--green);font-weight:600"><?= clean($_SESSION['email']) ?></span>
                <span style="color:var(--muted);font-weight:600">Role:</span><span>Family Member</span>
            </div>
        </div>

        <div style="display:flex;gap:11px;justify-content:center;flex-wrap:wrap">
            <a href="chat.php" class="btn btn-primary btn-lg"><i class="fas fa-comment-dots"></i> Message Care Team</a>
            <a href="javascript:location.reload()" class="btn btn-secondary btn-lg"><i class="fas fa-sync"></i> Refresh</a>
        </div>
    </div>
</div>
<?php
    include '../includes/foot.php';
    exit;
}

// ── LINKED: FULL DASHBOARD ───────────────────────────────────────────────────
$eid        = $elderly['id'];
$latest     = $db->query("SELECT * FROM vitals WHERE elderly_id=$eid ORDER BY recorded_at DESC LIMIT 1")->fetch_assoc();
$meds       = $db->query("SELECT * FROM medications WHERE elderly_id=$eid AND is_active=1");
$meds_count = $db->query("SELECT COUNT(*) c FROM medications WHERE elderly_id=$eid AND is_active=1")->fetch_assoc()['c'];
$appts      = $db->query("SELECT ap.*,d.full_name dname FROM appointments ap JOIN users d ON ap.doctor_id=d.id WHERE ap.elderly_id=$eid AND ap.appointment_datetime>=NOW() AND ap.status='Scheduled' ORDER BY ap.appointment_datetime LIMIT 3");
$appts_cnt  = $db->query("SELECT COUNT(*) c FROM appointments WHERE elderly_id=$eid AND appointment_datetime>=NOW() AND status='Scheduled'")->fetch_assoc()['c'];
$note       = $db->query("SELECT pn.*,u.full_name cg FROM progress_notes pn JOIN users u ON pn.caregiver_id=u.id WHERE pn.elderly_id=$eid ORDER BY pn.created_at DESC LIMIT 1")->fetch_assoc();
$alts_cnt   = $db->query("SELECT COUNT(*) c FROM alerts WHERE elderly_id=$eid AND is_resolved=0")->fetch_assoc()['c'];
$vitals_7d  = $db->query("SELECT COUNT(*) c FROM vitals WHERE elderly_id=$eid AND recorded_at>=DATE_SUB(NOW(),INTERVAL 7 DAY)")->fetch_assoc()['c'];
// Latest meal plan (today first, then most recent)
$meal_plan  = $db->query("SELECT * FROM meal_plans WHERE elderly_id=$eid ORDER BY ABS(DATEDIFF(plan_date,CURDATE())),plan_date DESC LIMIT 1")->fetch_assoc();

// Chart data
$cv = $db->query("SELECT * FROM vitals WHERE elderly_id=$eid ORDER BY recorded_at ASC LIMIT 14");
$vl = $vbp = $vgl = $vo2 = [];
while ($r = $cv->fetch_assoc()) {
    $vl[]  = date('M d', strtotime($r['recorded_at']));
    $vbp[] = $r['bp_systolic'];
    $vgl[] = $r['glucose_level'];
    $vo2[] = $r['oxygen_saturation'];
}

$ag = age($elderly['date_of_birth']);
$sb = statusBadge($elderly['status']);
include '../includes/head.php';
?>

<!-- Welcome banner -->
<div style="background:linear-gradient(135deg,#3b1f6e,#7c3aed);border-radius:var(--radius);padding:22px 26px;margin-bottom:22px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px">
    <div style="display:flex;align-items:center;gap:16px">
        <div style="width:54px;height:54px;border-radius:14px;background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;font-family:'Fraunces',serif;font-size:22px;font-weight:700;color:#fff;flex-shrink:0"><?= strtoupper(substr($elderly['full_name'],0,1)) ?></div>
        <div>
            <div style="color:rgba(255,255,255,.7);font-size:.76rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px">You are viewing</div>
            <div style="color:#fff;font-family:'Fraunces',serif;font-size:1.4rem;font-weight:700;line-height:1.2"><?= clean($elderly['full_name']) ?></div>
            <div style="display:flex;gap:12px;margin-top:5px;font-size:.8rem;color:rgba(255,255,255,.7)">
                <span>Age <?= $ag ?></span>
                <span>·</span>
                <span><?= $elderly['gender'] ?></span>
                <span>·</span>
                <span>Room <?= $elderly['room_number']?:'N/A' ?></span>
                <span>·</span>
                <span class="badge <?= $sb ?>"><?= $elderly['status'] ?></span>
            </div>
        </div>
    </div>
    <div style="display:flex;gap:9px;flex-wrap:wrap">
        <?php if ($elderly['cid']): ?><a href="chat.php?with=<?= $elderly['cid'] ?>" class="btn btn-sm" style="background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.25)"><i class="fas fa-comment"></i> Caregiver</a><?php endif; ?>
        <?php if ($elderly['did']): ?><a href="chat.php?with=<?= $elderly['did'] ?>" class="btn btn-sm" style="background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.25)"><i class="fas fa-user-md"></i> Doctor</a><?php endif; ?>
    </div>
</div>

<?php if ($alts_cnt > 0): ?>
<div class="a-danger mb22">
    <i class="fas fa-exclamation-triangle" style="flex-shrink:0;font-size:18px"></i>
    <div>
        <strong><?= $alts_cnt ?> unresolved health alert<?= $alts_cnt > 1 ? 's' : '' ?></strong> — The care team has been notified and is monitoring the situation.
        <a href="health.php" style="color:inherit;font-weight:700;margin-left:8px">View health details →</a>
    </div>
</div>
<?php endif; ?>

<!-- Stats row -->
<div class="stats mb22" style="grid-template-columns:repeat(4,1fr)">
    <div class="scard gc">
        <div class="scard-icon ic-g"><i class="fas fa-heartbeat"></i></div>
        <div class="scard-val"><?= $vitals_7d ?></div>
        <div class="scard-lbl">Vitals (7 days)</div>
        <span class="scard-tag tag-up"><i class="fas fa-chart-line"></i> Tracked</span>
    </div>
    <div class="scard bc">
        <div class="scard-icon ic-b"><i class="fas fa-pills"></i></div>
        <div class="scard-val"><?= $meds_count ?></div>
        <div class="scard-lbl">Active Medications</div>
    </div>
    <div class="scard oc">
        <div class="scard-icon ic-o"><i class="fas fa-calendar-check"></i></div>
        <div class="scard-val"><?= $appts_cnt ?></div>
        <div class="scard-lbl">Upcoming Appts</div>
    </div>
    <div class="scard <?= $alts_cnt > 0 ? 'rc' : 'gc' ?>">
        <div class="scard-icon <?= $alts_cnt > 0 ? 'ic-r' : 'ic-g' ?>"><i class="fas fa-bell"></i></div>
        <div class="scard-val"><?= $alts_cnt ?></div>
        <div class="scard-lbl">Active Alerts</div>
        <?php if ($alts_cnt > 0): ?><span class="scard-tag tag-dn"><i class="fas fa-exclamation"></i> Review</span><?php else: ?><span class="scard-tag tag-up"><i class="fas fa-check"></i> All clear</span><?php endif; ?>
    </div>
</div>

<!-- Latest vitals panel -->
<?php if ($latest):
    $vc = match($latest['alert_level']) { 'critical'=>'#ef4444', 'warning'=>'#d97706', default=>'#16a34a' };
?>
<div class="card mb22">
    <div class="card-hd">
        <h3><i class="fas fa-heartbeat"></i> Latest Vital Signs</h3>
        <div style="display:flex;align-items:center;gap:9px">
            <span class="badge <?= $latest['alert_level']==='critical'?'badge-danger':($latest['alert_level']==='warning'?'badge-warning':'badge-success') ?>"><?= ucfirst($latest['alert_level']) ?></span>
            <span style="font-size:.78rem;color:var(--muted)"><?= fDate($latest['recorded_at'],'M d, Y H:i') ?></span>
        </div>
    </div>
    <div class="card-bd">
        <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:14px">
            <?php
            $vitals_display = [
                ['fas fa-heart',     'Blood Pressure', $latest['bp_systolic'].'/'.$latest['bp_diastolic'].' mmHg', '#ef4444'],
                ['fas fa-heartbeat', 'Heart Rate',     $latest['heart_rate'].' bpm',                               '#3b82f6'],
                ['fas fa-tint',      'Blood Glucose',  $latest['glucose_level'].' mg/dL',                          '#f59e0b'],
                ['fas fa-thermometer-half', 'Temperature', $latest['temperature'].'°C',                            '#0f766e'],
                ['fas fa-lungs',     'Oxygen (SpO₂)',  $latest['oxygen_saturation'].'%',                           '#8b5cf6'],
            ];
            foreach ($vitals_display as [$ico, $lbl, $val, $clr]):
            ?>
            <div style="text-align:center;padding:15px 10px;background:<?= $clr ?>11;border-radius:12px;border:1px solid <?= $clr ?>33">
                <i class="<?= $ico ?>" style="font-size:22px;color:<?= $clr ?>;display:block;margin-bottom:8px"></i>
                <div style="font-weight:700;font-size:1rem;color:<?= $vc ?>"><?= $val ?></div>
                <div style="font-size:.7rem;color:var(--muted);margin-top:3px"><?= $lbl ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Charts + side info -->
<div class="g21 mb22">
    <div class="card">
        <div class="card-hd"><h3><i class="fas fa-chart-line"></i> Health Trend (Last 14 Readings)</h3><a href="health.php" class="btn btn-sm btn-secondary">Full History</a></div>
        <div class="card-bd"><canvas id="healthChart" height="210"></canvas></div>
    </div>
    <div style="display:flex;flex-direction:column;gap:16px">
        <!-- Care team card -->
        <div class="card">
            <div class="card-hd"><h3><i class="fas fa-stethoscope"></i> Care Team</h3></div>
            <div class="card-bd" style="padding:13px">
                <?php if ($elderly['dname']): ?>
                <div style="display:flex;align-items:center;gap:10px;padding:10px;background:rgba(59,130,246,.05);border-radius:9px;margin-bottom:9px;border:1px solid rgba(59,130,246,.12)">
                    <div style="width:38px;height:38px;border-radius:9px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);display:flex;align-items:center;justify-content:center;color:#fff;flex-shrink:0"><i class="fas fa-user-md"></i></div>
                    <div style="flex:1;min-width:0">
                        <div style="font-weight:700;font-size:.85rem">Dr. <?= clean($elderly['dname']) ?></div>
                        <div style="font-size:.72rem;color:var(--muted)">Attending Doctor</div>
                        <?php if ($elderly['dphone']): ?><div style="font-size:.72rem;color:#3b82f6"><?= clean($elderly['dphone']) ?></div><?php endif; ?>
                    </div>
                    <a href="chat.php?with=<?= $elderly['did'] ?>" class="btn btn-xs btn-blue" title="Message"><i class="fas fa-comment"></i></a>
                </div>
                <?php endif; ?>
                <?php if ($elderly['cname']): ?>
                <div style="display:flex;align-items:center;gap:10px;padding:10px;background:rgba(22,163,74,.05);border-radius:9px;border:1px solid rgba(22,163,74,.12)">
                    <div style="width:38px;height:38px;border-radius:9px;background:var(--grad-green,linear-gradient(135deg,#16a34a,#0f766e));display:flex;align-items:center;justify-content:center;color:#fff;flex-shrink:0"><i class="fas fa-hands-helping"></i></div>
                    <div style="flex:1;min-width:0">
                        <div style="font-weight:700;font-size:.85rem"><?= clean($elderly['cname']) ?></div>
                        <div style="font-size:.72rem;color:var(--muted)">Caregiver</div>
                        <?php if ($elderly['cphone']): ?><div style="font-size:.72rem;color:var(--green)"><?= clean($elderly['cphone']) ?></div><?php endif; ?>
                    </div>
                    <a href="chat.php?with=<?= $elderly['cid'] ?>" class="btn btn-xs btn-success" title="Message"><i class="fas fa-comment"></i></a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <!-- Upcoming appointments -->
        <div class="card">
            <div class="card-hd"><h3><i class="fas fa-calendar-check"></i> Next Appointments</h3><a href="appointments.php" class="btn btn-xs btn-secondary">All</a></div>
            <div class="card-bd" style="padding:12px">
                <?php $appts->data_seek(0); $appt_shown = 0; while ($ap = $appts->fetch_assoc()): $appt_shown++; ?>
                <div style="display:flex;gap:9px;padding:9px;background:var(--bg);border-radius:9px;margin-bottom:7px">
                    <div style="width:36px;height:36px;background:rgba(59,130,246,.1);border-radius:8px;display:flex;align-items:center;justify-content:center;color:#3b82f6;flex-shrink:0"><i class="fas fa-calendar-day"></i></div>
                    <div style="min-width:0">
                        <div style="font-weight:600;font-size:.83rem"><?= clean($ap['title']) ?></div>
                        <div style="font-size:.72rem;color:var(--muted)">Dr. <?= clean($ap['dname']) ?></div>
                        <div style="font-size:.73rem;color:#3b82f6;font-weight:600"><?= fDate($ap['appointment_datetime'],'M d, Y H:i') ?></div>
                    </div>
                </div>
                <?php endwhile; if ($appt_shown === 0): ?>
                <div style="text-align:center;padding:14px;color:var(--muted);font-size:.84rem"><i class="fas fa-calendar" style="opacity:.3;display:block;font-size:24px;margin-bottom:6px"></i>No upcoming appointments</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Medications + latest note -->
<div class="g2 mb22">
    <div class="card">
        <div class="card-hd"><h3><i class="fas fa-pills"></i> Active Medications</h3><a href="medications.php" class="btn btn-sm btn-secondary">All</a></div>
        <div class="card-bd" style="padding:12px">
            <?php $meds->data_seek(0); $med_shown = 0; while ($m = $meds->fetch_assoc()): $med_shown++; ?>
            <div style="display:flex;align-items:center;gap:10px;padding:10px;background:var(--bg);border-radius:9px;margin-bottom:8px">
                <div style="width:36px;height:36px;background:rgba(245,158,11,.1);border-radius:9px;display:flex;align-items:center;justify-content:center;color:#d97706;flex-shrink:0"><i class="fas fa-capsules"></i></div>
                <div style="flex:1;min-width:0">
                    <div style="font-weight:700;font-size:.85rem;color:var(--green)"><?= clean($m['name']) ?></div>
                    <div style="font-size:.74rem;color:var(--muted)"><?= clean($m['dosage']) ?> · <?= clean($m['frequency']) ?> · <?= $m['route'] ?></div>
                    <?php if ($m['instructions']): ?><div style="font-size:.72rem;color:var(--text);margin-top:2px;opacity:.7"><?= clean(substr($m['instructions'],0,70)) ?></div><?php endif; ?>
                </div>
            </div>
            <?php endwhile; if ($med_shown === 0): ?>
            <div style="text-align:center;padding:16px;color:var(--muted);font-size:.84rem">No active medications recorded</div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($note): ?>
    <div class="card">
        <div class="card-hd">
            <h3><i class="fas fa-clipboard"></i> Latest Caregiver Note</h3>
            <span style="font-size:.76rem;color:var(--muted)"><?= fDate($note['created_at'],'M d, Y H:i') ?></span>
        </div>
        <div class="card-bd">
            <div style="display:flex;gap:7px;flex-wrap:wrap;margin-bottom:13px">
                <span class="badge badge-info">😊 <?= $note['mood'] ?></span>
                <span class="badge badge-success">🍽️ <?= $note['appetite'] ?></span>
                <span class="badge badge-warning">😴 <?= $note['sleep_quality'] ?></span>
                <span class="badge badge-secondary">🏃 <?= $note['activity_level'] ?></span>
                <?php if ($note['pain_level'] > 0): ?><span class="badge badge-danger">Pain <?= $note['pain_level'] ?>/10</span><?php endif; ?>
            </div>
            <p style="font-size:.9rem;line-height:1.72;color:var(--text)"><?= nl2br(clean($note['notes'])) ?></p>
            <div style="margin-top:10px;font-size:.78rem;color:var(--muted)">Recorded by <?= clean($note['cg']) ?></div>
        </div>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="card-hd"><h3><i class="fas fa-clipboard"></i> Caregiver Notes</h3></div>
        <div class="card-bd" style="text-align:center;padding:36px;color:var(--muted)">
            <i class="fas fa-clipboard" style="font-size:36px;opacity:.15;display:block;margin-bottom:10px"></i>
            No caregiver notes yet today
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Meal Plan Section -->
<?php if($meal_plan): 
  $isToday = $meal_plan['plan_date'] === date('Y-m-d');
  $isPast  = $meal_plan['plan_date'] < date('Y-m-d');
  $planLabel = $isToday ? "Today's Meal Plan" : ($isPast ? 'Latest Meal Plan · '.fDate($meal_plan['plan_date']) : 'Upcoming Meal Plan · '.fDate($meal_plan['plan_date']));
?>
<div class="card mb22" style="<?= $isToday ? 'border-color:rgba(245,158,11,.35);box-shadow:0 0 0 3px rgba(245,158,11,.07)' : '' ?>">
    <div class="card-hd" style="<?= $isToday ? 'background:linear-gradient(135deg,#f59e0b,#d97706)' : '' ?>">
        <h3 style="<?= $isToday ? 'color:#fff' : '' ?>">
            <i class="fas fa-utensils" style="color:<?= $isToday ? '#fff' : '#f59e0b' ?>"></i>
            <?= $planLabel ?>
        </h3>
        <?php if($meal_plan['calories_target']): ?>
        <span style="font-size:.8rem;font-weight:700;<?= $isToday ? 'color:rgba(255,255,255,.9)' : 'color:#d97706' ?>">
            <i class="fas fa-fire"></i> <?= $meal_plan['calories_target'] ?> kcal daily target
        </span>
        <?php endif; ?>
    </div>
    <div class="card-bd">

        <!-- 4 meal cards -->
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:<?= $meal_plan['dietary_notes'] ? '14px' : '0' ?>">
            <?php foreach([
                ['🌅','Breakfast',$meal_plan['breakfast'],'#f59e0b','rgba(245,158,11,.08)'],
                ['☀️','Lunch',$meal_plan['lunch'],'#16a34a','rgba(22,163,74,.08)'],
                ['🌙','Dinner',$meal_plan['dinner'],'#3b82f6','rgba(59,130,246,.08)'],
                ['🍎','Snacks',$meal_plan['snacks'],'#8b5cf6','rgba(139,92,246,.08)'],
            ] as [$emoji,$label,$food,$clr,$bg]): ?>
            <div style="background:<?= $bg ?>;border-radius:12px;padding:14px;border:1px solid <?= $clr ?>22;position:relative;overflow:hidden">
                <div style="position:absolute;top:-10px;right:-8px;font-size:36px;opacity:.07"><?= $emoji ?></div>
                <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:<?= $clr ?>;margin-bottom:7px;display:flex;align-items:center;gap:5px">
                    <span><?= $emoji ?></span> <?= $label ?>
                </div>
                <div style="font-size:.85rem;line-height:1.6;color:var(--text)">
                    <?= $food ? clean($food) : '<span style="color:var(--muted);font-style:italic">Not specified</span>' ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if($meal_plan['dietary_notes']): ?>
        <!-- Dietary restrictions / notes -->
        <div style="padding:12px 14px;background:rgba(239,68,68,.05);border:1px solid rgba(239,68,68,.18);border-radius:10px;display:flex;gap:10px;align-items:flex-start">
            <div style="width:32px;height:32px;background:rgba(239,68,68,.1);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <i class="fas fa-exclamation-circle" style="color:#ef4444"></i>
            </div>
            <div>
                <div style="font-size:.74rem;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#ef4444;margin-bottom:4px">Dietary Notes &amp; Restrictions</div>
                <div style="font-size:.86rem;line-height:1.6;color:var(--text)"><?= clean($meal_plan['dietary_notes']) ?></div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>
<?php else: ?>
<div class="card mb22">
    <div class="card-hd"><h3><i class="fas fa-utensils" style="color:#f59e0b"></i> Meal Plan</h3></div>
    <div class="card-bd" style="text-align:center;padding:28px;color:var(--muted)">
        <i class="fas fa-utensils" style="font-size:32px;opacity:.15;display:block;margin-bottom:10px"></i>
        <div style="font-weight:600;margin-bottom:4px">No meal plan yet</div>
        <div style="font-size:.83rem">The doctor has not created a meal plan for <?= clean($elderly['full_name']) ?> yet.</div>
    </div>
</div>
<?php endif; ?>

<!-- Patient info summary -->
<div class="card">
    <div class="card-hd"><h3><i class="fas fa-id-card-alt"></i> Patient Profile</h3><a href="elderly_view.php" class="btn btn-sm btn-secondary">Full Profile</a></div>
    <div class="card-bd">
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;font-size:.86rem">
            <div><div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:5px">Date of Birth</div><?= fDate($elderly['date_of_birth'],'M d, Y') ?></div>
            <div><div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:5px">Blood Type</div><?= $elderly['blood_type']?:'Unknown' ?></div>
            <div><div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:5px">Admitted</div><?= fDate($elderly['admission_date']) ?></div>
            <div><div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:5px">Emergency Contact</div><?= clean($elderly['emergency_contact_name']??'—') ?><br><span style="color:var(--muted)"><?= clean($elderly['emergency_contact_phone']??'') ?></span></div>
            <div style="grid-column:span 2"><div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:5px">Medical Conditions</div><?= clean($elderly['medical_conditions']??'None') ?></div>
            <div style="grid-column:span 2"><div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:5px">Allergies</div><span style="color:#ef4444"><?= clean($elderly['allergies']??'None known') ?></span></div>
        </div>
    </div>
</div>

<script>
new Chart(document.getElementById('healthChart').getContext('2d'), {
    type: 'line',
    data: {
        labels: <?= json_encode($vl ?: ['No data']) ?>,
        datasets: [
            { label:'BP Systolic', data:<?= json_encode($vbp ?: [0]) ?>, borderColor:'#ef4444', backgroundColor:'rgba(239,68,68,.07)', tension:.4, fill:true, pointRadius:3 },
            { label:'Glucose mg/dL', data:<?= json_encode($vgl ?: [0]) ?>, borderColor:'#f59e0b', backgroundColor:'rgba(245,158,11,.07)', tension:.4, fill:true, pointRadius:3 },
            { label:'O₂ Sat %', data:<?= json_encode($vo2 ?: [0]) ?>, borderColor:'#8b5cf6', backgroundColor:'rgba(139,92,246,.07)', tension:.4, fill:true, pointRadius:3 }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend:{ position:'bottom', labels:{ boxWidth:10, padding:12, font:{ size:11 }}}},
        scales: { y:{ grid:{ color:'rgba(0,0,0,.04)'}}, x:{ grid:{ display:false }}}
    }
});
</script>
<?php include '../includes/foot.php'; ?>