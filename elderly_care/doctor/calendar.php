<?php
require_once '../includes/config.php';
requireRole('doctor');
$db = db(); $uid = myId();
$pageTitle = 'Calendar';

// ── Handle POST actions ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $act = $_POST['action'];

    if ($act === 'create') {
        $eid  = (int)$_POST['elderly_id'];
        $t    = clean($_POST['title']);
        $dt   = $_POST['datetime'];
        $type = $_POST['type'];
        $nt   = clean($_POST['notes']);
        $dur  = (int)($_POST['duration'] ?? 30);
        $st   = $db->prepare("INSERT INTO appointments (elderly_id,doctor_id,scheduled_by,title,appointment_datetime,duration_mins,type,notes) VALUES (?,?,?,?,?,?,?,?)");
        $st->bind_param('iiisssss', $eid, $uid, $uid, $t, $dt, $dur, $type, $nt);
        $st->execute();
        $appt_id = $db->insert_id;
        logAct($uid, 'Appointment Created (Calendar)', "Elderly $eid: $t");
        sendAppointmentReminder($appt_id);
        header('Location: calendar.php?msg=Appointment+scheduled&t=ok&month=' . date('m', strtotime($dt)) . '&year=' . date('Y', strtotime($dt)));
        exit;
    }

    if ($act === 'outcome') {
        $aid     = (int)$_POST['appt_id'];
        $outcome = clean($_POST['outcome']);
        $status  = $_POST['status'];
        $db->query("UPDATE appointments SET outcome='$outcome',status='$status',outcome_recorded_at=NOW() WHERE id=$aid AND doctor_id=$uid");
        logAct($uid, 'Outcome Recorded', "Appt $aid");
        $back = $_POST['back_month'] ?? date('m');
        $backy = $_POST['back_year'] ?? date('Y');
        header("Location: calendar.php?msg=Outcome+saved&t=ok&month=$back&year=$backy");
        exit;
    }

    if ($act === 'cancel') {
        $aid = (int)$_POST['appt_id'];
        $db->query("UPDATE appointments SET status='Cancelled' WHERE id=$aid AND doctor_id=$uid");
        header('Location: calendar.php?msg=Appointment+cancelled&t=ok&month=' . ($_POST['back_month'] ?? date('m')) . '&year=' . ($_POST['back_year'] ?? date('Y')));
        exit;
    }

    if ($act === 'send_reminder') {
        $aid = (int)$_POST['appt_id'];
        sendAppointmentReminder($aid);
        header('Location: calendar.php?msg=Reminder+sent&t=ok&month=' . ($_POST['back_month'] ?? date('m')) . '&year=' . ($_POST['back_year'] ?? date('Y')));
        exit;
    }
}

// ── Calendar navigation ──────────────────────────────────────────────────────
$cm = isset($_GET['month']) ? max(1, min(12, (int)$_GET['month'])) : (int)date('m');
$cy = isset($_GET['year'])  ? (int)$_GET['year'] : (int)date('Y');

$prevM = $cm == 1 ? ['m' => 12, 'y' => $cy - 1] : ['m' => $cm - 1, 'y' => $cy];
$nextM = $cm == 12 ? ['m' => 1,  'y' => $cy + 1] : ['m' => $cm + 1, 'y' => $cy];

$monthName  = date('F', mktime(0, 0, 0, $cm, 1, $cy));
$firstDow   = (int)date('w', mktime(0, 0, 0, $cm, 1, $cy));   // 0=Sun
$daysInMonth = (int)date('t', mktime(0, 0, 0, $cm, 1, $cy));

$today  = (int)date('j');
$todayM = (int)date('m');
$todayY = (int)date('Y');

// ── Fetch appointments for this month ────────────────────────────────────────
$monthAppts = $db->query("
    SELECT ap.*, e.full_name pname, e.id eid
    FROM appointments ap
    JOIN elderly e ON ap.elderly_id = e.id
    WHERE ap.doctor_id = $uid
      AND YEAR(ap.appointment_datetime)  = $cy
      AND MONTH(ap.appointment_datetime) = $cm
    ORDER BY ap.appointment_datetime ASC
");

$calEvents = [];          // day => [ appt, ... ]
$allAppts  = [];          // flat list for sidebar
while ($a = $monthAppts->fetch_assoc()) {
    $d = (int)date('j', strtotime($a['appointment_datetime']));
    $calEvents[$d][] = $a;
    $allAppts[] = $a;
}

// ── Upcoming across all months (next 30 days) ─────────────────────────────
$upcoming = $db->query("
    SELECT ap.*, e.full_name pname
    FROM appointments ap
    JOIN elderly e ON ap.elderly_id = e.id
    WHERE ap.doctor_id = $uid
      AND ap.status = 'Scheduled'
      AND ap.appointment_datetime BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 30 DAY)
    ORDER BY ap.appointment_datetime ASC
    LIMIT 8
");

// ── Patient list for the schedule modal ──────────────────────────────────────
$pts = $db->query("SELECT id, full_name FROM elderly WHERE assigned_doctor_id = $uid ORDER BY full_name");

// ── Stats for this month ─────────────────────────────────────────────────────
$stat_total     = count($allAppts);
$stat_scheduled = count(array_filter($allAppts, fn($a) => $a['status'] === 'Scheduled'));
$stat_completed = count(array_filter($allAppts, fn($a) => $a['status'] === 'Completed'));
$stat_missed    = count(array_filter($allAppts, fn($a) => $a['status'] === 'No-show'));

// Status → colour mapping
function apptColor(string $status): string {
    return match ($status) {
        'Completed' => '#16a34a',
        'Cancelled' => '#94a3b8',
        'No-show'   => '#ef4444',
        default     => '#3b82f6',   // Scheduled
    };
}

include '../includes/head.php';
?>

<!-- ── Page header ─────────────────────────────────────────────────────────── -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px">
    <div>
        <h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Appointment Calendar</h3>
        <p style="color:var(--muted);font-size:.84rem">
            Schedule, track and manage all patient appointments
        </p>
    </div>
    <div style="display:flex;gap:9px">
        <a href="appointments.php" class="btn btn-secondary btn-sm">
            <i class="fas fa-list"></i> List View
        </a>
        <button onclick="openM('addAppt')" class="btn btn-primary">
            <i class="fas fa-plus"></i> Schedule Appointment
        </button>
    </div>
</div>

<!-- ── Month stats ────────────────────────────────────────────────────────── -->
<div class="stats mb22" style="grid-template-columns:repeat(4,1fr)">
    <div class="scard gc">
        <div class="scard-icon ic-b"><i class="fas fa-calendar-alt"></i></div>
        <div class="scard-val"><?= $stat_total ?></div>
        <div class="scard-lbl">Total This Month</div>
    </div>
    <div class="scard bc">
        <div class="scard-icon ic-g"><i class="fas fa-clock"></i></div>
        <div class="scard-val"><?= $stat_scheduled ?></div>
        <div class="scard-lbl">Scheduled</div>
    </div>
    <div class="scard gc">
        <div class="scard-icon ic-g"><i class="fas fa-check-circle"></i></div>
        <div class="scard-val"><?= $stat_completed ?></div>
        <div class="scard-lbl">Completed</div>
    </div>
    <div class="scard rc">
        <div class="scard-icon ic-r"><i class="fas fa-user-slash"></i></div>
        <div class="scard-val"><?= $stat_missed ?></div>
        <div class="scard-lbl">No-shows</div>
    </div>
</div>

<!-- ── Main layout: calendar + sidebar ───────────────────────────────────── -->
<div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start">

    <!-- ── CALENDAR ──────────────────────────────────────────────────────── -->
    <div class="card">

        <!-- Calendar header / navigation -->
        <div class="card-hd" style="gap:0">
            <div style="display:flex;align-items:center;gap:12px">
                <a href="calendar.php?month=<?= $prevM['m'] ?>&year=<?= $prevM['y'] ?>"
                   class="btn btn-sm btn-secondary" title="Previous month">
                    <i class="fas fa-chevron-left"></i>
                </a>
                <h3 style="font-family:'Fraunces',serif;font-size:1.2rem;min-width:175px;text-align:center;margin:0">
                    <?= $monthName ?> <?= $cy ?>
                </h3>
                <a href="calendar.php?month=<?= $nextM['m'] ?>&year=<?= $nextM['y'] ?>"
                   class="btn btn-sm btn-secondary" title="Next month">
                    <i class="fas fa-chevron-right"></i>
                </a>
                <a href="calendar.php?month=<?= date('m') ?>&year=<?= date('Y') ?>"
                   class="btn btn-sm btn-secondary" title="Go to today">
                    Today
                </a>
            </div>
            <!-- Legend -->
            <div style="display:flex;gap:14px;font-size:.73rem;font-weight:600">
                <?php foreach ([
                    ['#3b82f6', 'Scheduled'],
                    ['#16a34a', 'Completed'],
                    ['#ef4444', 'No-show'],
                    ['#94a3b8', 'Cancelled'],
                ] as [$c, $l]): ?>
                <span style="display:flex;align-items:center;gap:5px">
                    <span style="width:10px;height:10px;border-radius:3px;background:<?= $c ?>;flex-shrink:0"></span>
                    <?= $l ?>
                </span>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Day-of-week headers -->
        <div style="display:grid;grid-template-columns:repeat(7,1fr);border-bottom:1px solid var(--border)">
            <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dw): ?>
            <div style="padding:10px 6px;text-align:center;font-size:.7rem;font-weight:700;
                        text-transform:uppercase;letter-spacing:.5px;color:var(--muted);background:var(--bg)">
                <?= $dw ?>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Day cells -->
        <?php
        $totalCells = $firstDow + $daysInMonth;
        $rows       = (int)ceil($totalCells / 7);
        $day        = 1;
        for ($row = 0; $row < $rows; $row++):
        ?>
        <div style="display:grid;grid-template-columns:repeat(7,1fr)">
            <?php for ($col = 0; $col < 7; $col++):
                $cell = $row * 7 + $col;
            ?>

            <?php if ($cell < $firstDow || $day > $daysInMonth): ?>
            <!-- Empty cell -->
            <div style="min-height:110px;border:1px solid var(--border);
                        background:rgba(0,0,0,.015)"></div>

            <?php else:
                $isToday   = ($day === $today && $cm === $todayM && $cy === $todayY);
                $hasEvents = isset($calEvents[$day]);
                $isSun     = ($col === 0);
                $isSat     = ($col === 6);
            ?>
            <!-- Day cell -->
            <div style="min-height:110px;border:1px solid var(--border);padding:7px 6px;
                        background:<?= $isToday ? 'rgba(22,163,74,.05)' : 'var(--card)' ?>;
                        transition:background .15s;position:relative"
                 <?php if (!$hasEvents): ?>
                 onmouseover="this.style.background='rgba(22,163,74,.03)'"
                 onmouseout="this.style.background='<?= $isToday ? 'rgba(22,163,74,.05)' : 'var(--card)' ?>'"
                 <?php endif; ?>>

                <!-- Day number -->
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:5px">
                    <span style="
                        <?= $isToday
                            ? 'background:var(--green);color:#fff;width:24px;height:24px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;'
                            : 'color:' . ($isSun || $isSat ? 'var(--red)' : 'var(--muted)') . ';'
                        ?>
                        font-size:.78rem;font-weight:<?= $isToday ? '700' : '500' ?>">
                        <?= $day ?>
                    </span>
                    <!-- Quick-add button -->
                    <?php
                    $clickDate = sprintf('%04d-%02d-%02d', $cy, $cm, $day);
                    $clickDT   = $clickDate . 'T09:00';
                    ?>
                    <button onclick="quickAdd('<?= $clickDT ?>')"
                            style="background:none;border:none;cursor:pointer;color:var(--border);font-size:13px;line-height:1;padding:2px 3px;border-radius:5px;transition:color .15s"
                            onmouseover="this.style.color='var(--green)'"
                            onmouseout="this.style.color='var(--border)'"
                            title="Schedule appointment on <?= $clickDate ?>">
                        <i class="fas fa-plus-circle"></i>
                    </button>
                </div>

                <!-- Appointment pills -->
                <?php if ($hasEvents):
                    $shown = 0;
                    foreach ($calEvents[$day] as $ev):
                        if ($shown >= 3) break;
                        $ec = apptColor($ev['status']);
                        $shown++;
                ?>
                <div onclick="showDetail(<?= htmlspecialchars(json_encode($ev), ENT_QUOTES) ?>)"
                     title="<?= clean($ev['title']) ?> — <?= clean($ev['pname']) ?> (<?= $ev['status'] ?>)"
                     style="font-size:.65rem;background:<?= $ec ?>18;color:<?= $ec ?>;
                            border-left:2px solid <?= $ec ?>;padding:3px 6px;border-radius:4px;
                            margin-bottom:3px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;
                            cursor:pointer;transition:opacity .15s"
                     onmouseover="this.style.opacity='.75'"
                     onmouseout="this.style.opacity='1'">
                    <i class="fas fa-circle" style="font-size:.45rem;vertical-align:middle;margin-right:2px"></i>
                    <?= date('H:i', strtotime($ev['appointment_datetime'])) ?>
                    <?= clean($ev['pname']) ?>
                </div>
                <?php endforeach;

                $extra = count($calEvents[$day]) - 3;
                if ($extra > 0): ?>
                <div onclick="showDayPanel(<?= $day ?>)"
                     style="font-size:.63rem;color:var(--muted);cursor:pointer;padding:1px 6px;
                            font-weight:700;transition:color .15s"
                     onmouseover="this.style.color='var(--green)'"
                     onmouseout="this.style.color='var(--muted)'">
                    +<?= $extra ?> more
                </div>
                <?php endif; endif; ?>

            </div>
            <?php $day++; endif; ?>
            <?php endfor; ?>
        </div>
        <?php endfor; ?>

    </div><!-- /calendar card -->

    <!-- ── SIDEBAR ───────────────────────────────────────────────────────── -->
    <div style="display:flex;flex-direction:column;gap:16px">

        <!-- Upcoming appointments -->
        <div class="card">
            <div class="card-hd">
                <h3><i class="fas fa-clock"></i> Upcoming (30 days)</h3>
            </div>
            <div style="overflow-y:auto;max-height:340px">
            <?php if ($upcoming->num_rows === 0): ?>
                <div style="padding:24px;text-align:center;color:var(--muted)">
                    <i class="fas fa-calendar-check" style="font-size:28px;opacity:.15;display:block;margin-bottom:8px"></i>
                    <span style="font-size:.83rem">No upcoming appointments</span>
                </div>
            <?php else: ?>
                <?php while ($ap = $upcoming->fetch_assoc()):
                    $dc = apptColor($ap['status']);
                    $daysLeft = (int)ceil((strtotime($ap['appointment_datetime']) - time()) / 86400);
                ?>
                <div onclick="showDetail(<?= htmlspecialchars(json_encode($ap), ENT_QUOTES) ?>)"
                     style="display:flex;gap:11px;padding:11px 16px;border-bottom:1px solid var(--border);
                            cursor:pointer;transition:background .15s"
                     onmouseover="this.style.background='var(--bg)'"
                     onmouseout="this.style.background=''">
                    <!-- Date badge -->
                    <div style="flex-shrink:0;width:42px;text-align:center;background:<?= $dc ?>18;
                                border-radius:9px;padding:6px 4px;border:1px solid <?= $dc ?>30">
                        <div style="font-size:.65rem;font-weight:700;color:<?= $dc ?>;text-transform:uppercase">
                            <?= date('M', strtotime($ap['appointment_datetime'])) ?>
                        </div>
                        <div style="font-size:1.2rem;font-weight:700;color:<?= $dc ?>;line-height:1">
                            <?= date('j', strtotime($ap['appointment_datetime'])) ?>
                        </div>
                    </div>
                    <div style="flex:1;min-width:0">
                        <div style="font-weight:600;font-size:.84rem;white-space:nowrap;
                                    overflow:hidden;text-overflow:ellipsis">
                            <?= clean($ap['title']) ?>
                        </div>
                        <div style="font-size:.75rem;color:var(--muted);margin-top:2px">
                            <?= clean($ap['pname']) ?> · <?= date('h:i A', strtotime($ap['appointment_datetime'])) ?>
                        </div>
                        <div style="font-size:.7rem;margin-top:3px">
                            <span style="color:<?= $dc ?>;font-weight:700"><?= $ap['type'] ?></span>
                            <?php if ($daysLeft === 0): ?>
                            <span style="color:#ef4444;font-weight:700;margin-left:6px">Today!</span>
                            <?php elseif ($daysLeft === 1): ?>
                            <span style="color:#f59e0b;font-weight:700;margin-left:6px">Tomorrow</span>
                            <?php else: ?>
                            <span style="color:var(--muted);margin-left:6px">in <?= $daysLeft ?> days</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>
            </div>
        </div>

        <!-- This-month list -->
        <div class="card">
            <div class="card-hd">
                <h3><i class="fas fa-list-ul"></i> <?= $monthName ?> Appointments</h3>
                <span class="badge badge-info"><?= $stat_total ?></span>
            </div>
            <div style="overflow-y:auto;max-height:300px">
            <?php if (empty($allAppts)): ?>
                <div style="padding:20px;text-align:center;color:var(--muted);font-size:.83rem">
                    No appointments this month.
                </div>
            <?php else:
                usort($allAppts, fn($a,$b) => strtotime($a['appointment_datetime']) - strtotime($b['appointment_datetime']));
                foreach ($allAppts as $ap):
                    $dc = apptColor($ap['status']);
                    $sc = match($ap['status']) {
                        'Completed' => 'badge-success',
                        'Cancelled' => 'badge-secondary',
                        'No-show'   => 'badge-danger',
                        default     => 'badge-warning',
                    };
            ?>
                <div onclick="showDetail(<?= htmlspecialchars(json_encode($ap), ENT_QUOTES) ?>)"
                     style="padding:9px 16px;border-bottom:1px solid var(--border);cursor:pointer;
                            transition:background .15s;border-left:3px solid <?= $dc ?>"
                     onmouseover="this.style.background='var(--bg)'"
                     onmouseout="this.style.background=''">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                        <div style="font-size:.82rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;flex:1">
                            <?= clean($ap['title']) ?>
                        </div>
                        <span class="badge <?= $sc ?>" style="flex-shrink:0"><?= $ap['status'] ?></span>
                    </div>
                    <div style="font-size:.73rem;color:var(--muted);margin-top:2px">
                        <?= clean($ap['pname']) ?> ·
                        <?= date('M j, H:i', strtotime($ap['appointment_datetime'])) ?>
                    </div>
                </div>
            <?php endforeach; endif; ?>
            </div>
        </div>

    </div><!-- /sidebar -->
</div><!-- /grid -->


<!-- ════════════════════════════════════════════════════════════════════════════
     MODALS
════════════════════════════════════════════════════════════════════════════ -->

<!-- Schedule Appointment Modal -->
<div class="moverlay" id="addAppt">
    <div class="mbox">
        <div class="mhd">
            <div>
                <h3><i class="fas fa-calendar-plus"></i> Schedule Appointment</h3>
            </div>
            <button class="mbtn-close" onclick="closeM('addAppt')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" id="addApptForm">
            <input type="hidden" name="action" value="create">
            <div class="mbd">
                <div class="fg">
                    <label class="fl">Patient</label>
                    <select name="elderly_id" class="fc" required>
                        <option value="">Select patient...</option>
                        <?php $pts->data_seek(0); while ($pt = $pts->fetch_assoc()): ?>
                        <option value="<?= $pt['id'] ?>"><?= clean($pt['full_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="fg">
                    <label class="fl">Appointment Title</label>
                    <input type="text" name="title" id="newApptTitle" class="fc" required
                           placeholder="e.g. Monthly BP Review">
                </div>
                <div class="fr2">
                    <div class="fg">
                        <label class="fl">Date &amp; Time</label>
                        <input type="datetime-local" name="datetime" id="newApptDT" class="fc" required>
                    </div>
                    <div class="fg">
                        <label class="fl">Duration (mins)</label>
                        <input type="number" name="duration" class="fc" value="30" min="10" max="240">
                    </div>
                </div>
                <div class="fg">
                    <label class="fl">Type</label>
                    <select name="type" class="fc">
                        <option>Checkup</option>
                        <option>Follow-up</option>
                        <option>Emergency</option>
                        <option>Specialist</option>
                        <option>Other</option>
                    </select>
                </div>
                <div class="fg">
                    <label class="fl">Notes</label>
                    <textarea name="notes" class="fc" rows="2"
                              placeholder="Preparation notes, instructions..."></textarea>
                </div>
                <div class="a-info">
                    <i class="fas fa-envelope" style="flex-shrink:0"></i>
                    <div style="font-size:.82rem">
                        An email reminder will automatically be sent to the doctor, caregiver and family.
                    </div>
                </div>
            </div>
            <div class="mft">
                <button type="button" class="btn btn-secondary" onclick="closeM('addAppt')">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-calendar-plus"></i> Schedule
                </button>
            </div>
        </form>
    </div>
</div>


<!-- Appointment Detail / Action Modal -->
<div class="moverlay" id="detailModal">
    <div class="mbox" style="max-width:500px">
        <div class="mhd" id="detailHeader">
            <div>
                <h3 id="detailTitle">Appointment Detail</h3>
                <p id="detailSub" style="color:rgba(255,255,255,.75);font-size:.82rem;margin:4px 0 0"></p>
            </div>
            <button class="mbtn-close" onclick="closeM('detailModal')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="mbd" id="detailBody" style="padding:22px">
            <!-- filled by JS -->
        </div>
    </div>
</div>


<!-- Record Outcome Modal -->
<div class="moverlay" id="outcomeModal">
    <div class="mbox" style="max-width:460px">
        <div class="mhd" style="background:linear-gradient(135deg,#16a34a,#0f766e)">
            <div>
                <h3><i class="fas fa-clipboard-check"></i> Record Outcome</h3>
                <p id="outcomeSubtitle" style="color:rgba(255,255,255,.75);font-size:.82rem;margin:4px 0 0"></p>
            </div>
            <button class="mbtn-close" onclick="closeM('outcomeModal')">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST">
            <input type="hidden" name="action"     value="outcome">
            <input type="hidden" name="appt_id"    id="outcomeApptId">
            <input type="hidden" name="back_month" value="<?= $cm ?>">
            <input type="hidden" name="back_year"  value="<?= $cy ?>">
            <div class="mbd">
                <div class="fg">
                    <label class="fl">Final Status</label>
                    <select name="status" class="fc">
                        <option value="Completed">Completed</option>
                        <option value="No-show">No-show</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="fg">
                    <label class="fl">Outcome / Summary</label>
                    <textarea name="outcome" class="fc" rows="4" required
                              placeholder="Findings, next steps, instructions given..."></textarea>
                </div>
            </div>
            <div class="mft">
                <button type="button" class="btn btn-secondary" onclick="closeM('outcomeModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Outcome
                </button>
            </div>
        </form>
    </div>
</div>


<!-- Day panel Modal (for "X more" click) -->
<div class="moverlay" id="dayPanel">
    <div class="mbox" style="max-width:460px">
        <div class="mhd">
            <h3 id="dayPanelTitle"><i class="fas fa-calendar-day"></i> Appointments</h3>
            <button class="mbtn-close" onclick="closeM('dayPanel')"><i class="fas fa-times"></i></button>
        </div>
        <div id="dayPanelBody" class="mbd" style="padding:14px 22px">
            <!-- filled by JS -->
        </div>
    </div>
</div>


<!-- ════════════════════════════════════════════════════════════════════════════
     JAVASCRIPT
════════════════════════════════════════════════════════════════════════════ -->
<script>
// All events for JS use
const CAL_EVENTS = <?= json_encode($calEvents, JSON_HEX_TAG) ?>;
const MONTH_NAME = '<?= $monthName ?>';
const CUR_MONTH  = <?= $cm ?>;
const CUR_YEAR   = <?= $cy ?>;

// Status colour map
function statusColor(s) {
    const map = { Completed:'#16a34a', Cancelled:'#94a3b8', 'No-show':'#ef4444' };
    return map[s] || '#3b82f6';
}
function statusBadgeStyle(s) {
    const c = statusColor(s);
    return `background:${c}18;color:${c};padding:3px 10px;border-radius:50px;font-size:.72rem;font-weight:700`;
}

// Quick-add: pre-fill datetime in the schedule modal
function quickAdd(dt) {
    document.getElementById('newApptDT').value = dt;
    document.getElementById('newApptTitle').value = '';
    openM('addAppt');
}

// Show detail modal
function showDetail(ev) {
    const c  = statusColor(ev.status);
    const dt = new Date(ev.appointment_datetime.replace(' ', 'T'));
    const fmt = dt.toLocaleDateString('en-KE', { weekday:'long', year:'numeric', month:'long', day:'numeric' });
    const tm  = dt.toLocaleTimeString('en-KE', { hour:'2-digit', minute:'2-digit' });

    // Header colour
    document.getElementById('detailHeader').style.background = `linear-gradient(135deg,${c},${c}cc)`;
    document.getElementById('detailTitle').textContent = ev.title;
    document.getElementById('detailSub').textContent   = ev.pname;

    let html = `
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:18px">
        <div style="background:var(--bg);border-radius:9px;padding:12px">
          <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Patient</div>
          <div style="font-weight:700">${ev.pname}</div>
        </div>
        <div style="background:var(--bg);border-radius:9px;padding:12px">
          <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Status</div>
          <span style="${statusBadgeStyle(ev.status)}">${ev.status}</span>
        </div>
        <div style="background:var(--bg);border-radius:9px;padding:12px">
          <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Date</div>
          <div style="font-weight:600;font-size:.85rem">${fmt}</div>
        </div>
        <div style="background:var(--bg);border-radius:9px;padding:12px">
          <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Time / Duration</div>
          <div style="font-weight:700;color:${c}">${tm} · ${ev.duration_mins} min</div>
        </div>
        <div style="background:var(--bg);border-radius:9px;padding:12px">
          <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Type</div>
          <div>${ev.type}</div>
        </div>
      </div>`;

    if (ev.notes) {
        html += `<div style="background:rgba(59,130,246,.06);border:1px solid rgba(59,130,246,.15);border-radius:9px;padding:12px;margin-bottom:14px">
          <div style="font-size:.72rem;font-weight:700;color:#2563eb;text-transform:uppercase;margin-bottom:5px"><i class="fas fa-sticky-note"></i> Notes</div>
          <div style="font-size:.86rem;line-height:1.6">${ev.notes}</div>
        </div>`;
    }

    if (ev.outcome) {
        html += `<div style="background:rgba(22,163,74,.06);border:1px solid rgba(22,163,74,.15);border-radius:9px;padding:12px;margin-bottom:14px">
          <div style="font-size:.72rem;font-weight:700;color:var(--green);text-transform:uppercase;margin-bottom:5px"><i class="fas fa-clipboard-check"></i> Outcome</div>
          <div style="font-size:.86rem;line-height:1.6">${ev.outcome}</div>
        </div>`;
    }

    // Action buttons
    html += `<div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:6px">`;

    if (ev.status === 'Scheduled') {
        html += `
          <button onclick="openOutcome(${ev.id},'${ev.title.replace(/'/g,"\\'")}','${ev.pname.replace(/'/g,"\\'")}'); closeM('detailModal')"
                  style="flex:1;background:rgba(22,163,74,.1);color:var(--green);border:none;padding:9px 14px;border-radius:9px;cursor:pointer;font-weight:600;font-size:.83rem;display:flex;align-items:center;justify-content:center;gap:6px">
            <i class="fas fa-check"></i> Record Outcome
          </button>
          <form method="POST" style="flex:1">
            <input type="hidden" name="action"     value="send_reminder">
            <input type="hidden" name="appt_id"    value="${ev.id}">
            <input type="hidden" name="back_month" value="${CUR_MONTH}">
            <input type="hidden" name="back_year"  value="${CUR_YEAR}">
            <button type="submit" style="width:100%;background:rgba(59,130,246,.1);color:#2563eb;border:none;padding:9px 14px;border-radius:9px;cursor:pointer;font-weight:600;font-size:.83rem;display:flex;align-items:center;justify-content:center;gap:6px">
              <i class="fas fa-envelope"></i> Send Reminder
            </button>
          </form>
          <form method="POST" style="flex:1" onsubmit="return confirm('Cancel this appointment?')">
            <input type="hidden" name="action"     value="cancel">
            <input type="hidden" name="appt_id"    value="${ev.id}">
            <input type="hidden" name="back_month" value="${CUR_MONTH}">
            <input type="hidden" name="back_year"  value="${CUR_YEAR}">
            <button type="submit" style="width:100%;background:rgba(239,68,68,.1);color:#ef4444;border:none;padding:9px 14px;border-radius:9px;cursor:pointer;font-weight:600;font-size:.83rem;display:flex;align-items:center;justify-content:center;gap:6px">
              <i class="fas fa-times"></i> Cancel
            </button>
          </form>`;
    }

    html += `<a href="patient_detail.php?id=${ev.eid}" style="flex:1;background:var(--bg);color:var(--text);border:1px solid var(--border);padding:9px 14px;border-radius:9px;cursor:pointer;font-weight:600;font-size:.83rem;display:flex;align-items:center;justify-content:center;gap:6px;text-decoration:none">
        <i class="fas fa-eye"></i> View Patient
      </a>`;

    html += `</div>`;

    document.getElementById('detailBody').innerHTML = html;
    openM('detailModal');
}

// Open outcome modal
function openOutcome(id, title, patient) {
    document.getElementById('outcomeApptId').value        = id;
    document.getElementById('outcomeSubtitle').textContent = `${title} — ${patient}`;
    openM('outcomeModal');
}

// Show day panel for "X more"
function showDayPanel(day) {
    const evs = CAL_EVENTS[day] || [];
    const dateStr = new Date(CUR_YEAR, CUR_MONTH - 1, day)
        .toLocaleDateString('en-KE', { weekday:'long', month:'long', day:'numeric' });

    document.getElementById('dayPanelTitle').innerHTML =
        `<i class="fas fa-calendar-day"></i> ${dateStr}`;

    let html = '';
    evs.forEach(ev => {
        const c  = statusColor(ev.status);
        const tm = new Date(ev.appointment_datetime.replace(' ', 'T'))
            .toLocaleTimeString('en-KE', { hour:'2-digit', minute:'2-digit' });
        html += `
          <div onclick="showDetail(${JSON.stringify(ev).replace(/"/g,'&quot;')}); closeM('dayPanel')"
               style="display:flex;gap:12px;padding:11px 0;border-bottom:1px solid var(--border);cursor:pointer;transition:opacity .15s"
               onmouseover="this.style.opacity='.75'" onmouseout="this.style.opacity='1'">
            <div style="width:4px;border-radius:4px;background:${c};flex-shrink:0"></div>
            <div>
              <div style="font-weight:700;font-size:.86rem">${ev.title}</div>
              <div style="font-size:.75rem;color:var(--muted);margin-top:2px">${ev.pname} · ${tm}</div>
              <div style="margin-top:4px"><span style="${statusBadgeStyle(ev.status)}">${ev.status}</span></div>
            </div>
          </div>`;
    });

    document.getElementById('dayPanelBody').innerHTML = html || '<p style="color:var(--muted)">No appointments.</p>';
    openM('dayPanel');
}
</script>

<?php include '../includes/foot.php'; ?>