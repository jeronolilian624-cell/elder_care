<?php
require_once '../includes/config.php';
require_once '../includes/groq.php';
requireRole('doctor');
$db = db(); $uid = myId();
$pageTitle = 'AI Medication Recommender';

// ── Fetch patient list ────────────────────────────────────────────────────────
$pts = $db->query("SELECT id, full_name, medical_conditions FROM elderly WHERE assigned_doctor_id=$uid ORDER BY full_name");

$eid        = (int)($_GET['eid'] ?? $_POST['eid'] ?? 0);
$patient    = null;
$vitals     = [];
$meds       = [];
$aiResult   = null;
$aiError    = null;
$savedOk    = false;
$parsedMeds = [];

if ($eid) {
    $patient = $db->query("SELECT * FROM elderly WHERE id=$eid AND assigned_doctor_id=$uid LIMIT 1")->fetch_assoc();
}

// ── Handle AI generation or save ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    // --- Generate AI recommendation ---
    if ($act === 'generate' && $patient) {
        // Gather vitals (last 7 records)
        $vr = $db->query("SELECT * FROM vitals WHERE elderly_id=$eid ORDER BY recorded_at DESC LIMIT 7");
        while ($v = $vr->fetch_assoc()) $vitals[] = $v;

        // Gather current medications
        $mr = $db->query("SELECT name,dosage,frequency,route FROM medications WHERE elderly_id=$eid AND is_active=1");
        while ($m = $mr->fetch_assoc()) $meds[] = $m;

        $context = buildPatientContext($patient, $vitals, $meds, []);

        $systemPrompt = <<<SYS
You are a senior clinical pharmacist and geriatric medicine specialist AI assistant integrated into ElderCare Pro, a healthcare management system in Kenya.
Your role is to provide evidence-based medication recommendations for elderly patients based on their clinical data.

CRITICAL RULES:
1. Always base recommendations on the patient's specific vitals, conditions and allergies.
2. Flag any dangerous drug interactions with current medications.
3. Consider age-related pharmacokinetics (reduced renal/hepatic function in elderly).
4. Follow WHO and Kenya KEBS Essential Medicines List guidelines where applicable.
5. Always include monitoring parameters for each recommendation.
6. Clearly state this is a decision-support tool and the doctor must use clinical judgment.
7. Structure your response EXACTLY as shown in the format below.
8. Use medications that are commonly available in Kenya.

RESPONSE FORMAT (use these exact section headers with ##):
## Clinical Assessment
Brief assessment of the patient's current health status based on vitals.

## Recommended Medications
For each medication use this format:
**[Drug Name] [Dose]**
- Indication: [why]
- Dosage: [exact dose and frequency]
- Route: [Oral/Injection/etc]
- Duration: [how long]
- Monitoring: [what to watch]
- Precautions: [warnings specific to elderly]

## Drug Interaction Check
List any potential interactions between recommended drugs and current medications.

## Medications to Avoid
List medications contraindicated for this patient and why.

## Monitoring Plan
Key vitals and labs to monitor and frequency.

## Clinical Disclaimer
Standard medical disclaimer.
SYS;

        $userMsg = "Please provide medication recommendations for this patient:\n\n$context\n\nDoctor's notes (if any): " . clean($_POST['doctor_notes'] ?? 'None provided.');

        try {
            $aiResult = groqChat($systemPrompt, $userMsg, 2000);
            // Store in session for display after save
            $_SESSION['ai_med_result_' . $eid] = $aiResult;
        } catch (RuntimeException $e) {
            $aiError = $e->getMessage();
        }
    }

    // --- Save selected medications to prescriptions ---
    if ($act === 'save_meds' && $patient) {
        $names     = $_POST['med_name']     ?? [];
        $dosages   = $_POST['med_dosage']   ?? [];
        $freqs     = $_POST['med_freq']     ?? [];
        $routes    = $_POST['med_route']    ?? [];
        $instrs    = $_POST['med_instr']    ?? [];
        $save_ids  = $_POST['save_med']     ?? [];  // checkboxes

        $saved = 0;
        foreach ($save_ids as $i) {
            $name   = clean($names[$i]   ?? '');
            $dosage = clean($dosages[$i] ?? '');
            $freq   = clean($freqs[$i]   ?? '');
            $route  = $routes[$i] ?? 'Oral';
            $instr  = clean($instrs[$i]  ?? '');
            if (!$name) continue;
            $st = $db->prepare("INSERT INTO medications (elderly_id,prescribed_by,name,dosage,frequency,route,start_date,instructions,is_active) VALUES (?,?,?,?,?,?,CURDATE(),?,1)");
            $st->bind_param('iisssss', $eid, $uid, $name, $dosage, $freq, $route, $instr);
            $st->execute();
            $saved++;
        }
        if ($saved > 0) {
            logAct($uid, 'AI Medications Saved', "Elderly $eid — $saved meds saved from AI recommendation");
            $savedOk = true;
        }
        // reload AI result from session
        $aiResult = $_SESSION['ai_med_result_' . $eid] ?? null;
    }

    // Restore previous AI result if just loading page with eid
    if ($act === '' && $eid) {
        $aiResult = $_SESSION['ai_med_result_' . $eid] ?? null;
    }
}

// Restore from session on GET with eid
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $eid) {
    $aiResult = $_SESSION['ai_med_result_' . $eid] ?? null;
}

// Re-fetch vitals/meds for display
if ($patient) {
    $vr = $db->query("SELECT * FROM vitals WHERE elderly_id=$eid ORDER BY recorded_at DESC LIMIT 7");
    while ($v = $vr->fetch_assoc()) $vitals[] = $v;
    $mr = $db->query("SELECT name,dosage,frequency,route FROM medications WHERE elderly_id=$eid AND is_active=1");
    while ($m = $mr->fetch_assoc()) $meds[] = $m;
}

// ── Parse AI result to extract medication table rows ─────────────────────────
if ($aiResult) {
    // Extract lines like **Drug Name Dose**
    preg_match_all('/\*\*([^*]+?)\*\*/m', $aiResult, $matches);
    foreach ($matches[1] as $i => $line) {
        $line = trim($line);
        if (empty($line) || stripos($line, 'Drug Interaction') !== false
            || stripos($line, 'Clinical') !== false
            || stripos($line, 'Avoid') !== false) continue;
        // Try to split name and dose
        if (preg_match('/^(.+?)\s+([\d\.]+\s*(?:mg|mcg|g|ml|units?|IU|%)[^\s]*)(.*)$/i', $line, $dm)) {
            $parsedMeds[] = [
                'name'   => trim($dm[1]),
                'dosage' => trim($dm[2] . $dm[3]),
                'freq'   => '',
                'route'  => 'Oral',
                'instr'  => '',
            ];
        } else {
            $parsedMeds[] = ['name' => $line, 'dosage' => '', 'freq' => '', 'route' => 'Oral', 'instr' => ''];
        }
    }
}

// ── Render markdown-like AI output to HTML ────────────────────────────────────
function renderAI(string $text): string {
    // Section headers ## → styled divs
    $text = preg_replace_callback('/^## (.+)$/m', function($m) {
        $icons = [
            'Clinical Assessment'   => 'fa-stethoscope',
            'Recommended Medications' => 'fa-pills',
            'Drug Interaction'      => 'fa-exclamation-triangle',
            'Medications to Avoid'  => 'fa-ban',
            'Monitoring Plan'       => 'fa-chart-line',
            'Clinical Disclaimer'   => 'fa-shield-alt',
        ];
        $icon = 'fa-circle';
        foreach ($icons as $k => $v) { if (stripos($m[1], $k) !== false) { $icon = $v; break; } }
        $colors = [
            'fa-stethoscope' => '#3b82f6', 'fa-pills' => '#16a34a',
            'fa-exclamation-triangle' => '#f59e0b', 'fa-ban' => '#ef4444',
            'fa-chart-line' => '#8b5cf6', 'fa-shield-alt' => '#64748b',
        ];
        $c = $colors[$icon] ?? '#64748b';
        return "<div style='margin:20px 0 8px;padding:8px 14px;background:{$c}12;border-left:3px solid {$c};border-radius:0 8px 8px 0'>"
             . "<strong style='color:{$c};font-size:.9rem'><i class='fas {$icon}' style='margin-right:7px'></i>{$m[1]}</strong></div>";
    }, $text);
    // Bold **text**
    $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text);
    // Bullet points
    $text = preg_replace('/^- (.+)$/m', '<div style="display:flex;gap:7px;margin:3px 0;font-size:.86rem"><span style="color:var(--green);margin-top:2px">•</span><span>$1</span></div>', $text);
    // Line breaks
    $text = nl2br($text);
    return $text;
}

include '../includes/head.php';
?>

<!-- ── Page header ─────────────────────────────────────────────────────────── -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px">
    <div>
        <h3 style="font-family:'Fraunces',serif;font-size:1.3rem;display:flex;align-items:center;gap:10px">
            <span style="width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#16a34a,#0f766e);display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:16px"><i class="fas fa-robot"></i></span>
            Medication Recommender
        </h3>
        <p style="color:var(--muted);font-size:.84rem;margin-top:3px">
            Powered by Groq &nbsp;·&nbsp; Evidence-based recommendations from patient vitals &amp; conditions
        </p>
    </div>
    <a href="meal_plan_ai.php<?= $eid ? '?eid='.$eid : '' ?>" class="btn btn-secondary">
        <i class="fas fa-utensils"></i> Meal Planner
    </a>
</div>

<!-- ── Disclaimer banner ─────────────────────────────────────────────────────── -->
<div class="a-warning mb22" style="border-radius:12px">
    <i class="fas fa-exclamation-triangle" style="flex-shrink:0;font-size:18px"></i>
    <div>
        <strong>Clinical Decision Support Tool</strong> — AI recommendations are for informational purposes only.
        Always apply clinical judgment, verify drug availability, check patient-specific contraindications,
        and consult current clinical guidelines before prescribing.
    </div>
</div>

<div style="display:grid;grid-template-columns:300px 1fr;gap:20px;align-items:start">

<!-- ── LEFT: Patient selector + info ─────────────────────────────────────────── -->
<div style="display:flex;flex-direction:column;gap:16px">

    <!-- Patient selector -->
    <div class="card">
        <div class="card-hd"><h3><i class="fas fa-user-injured"></i> Select Patient</h3></div>
        <div class="card-bd" style="padding:14px">
            <form method="GET">
                <div class="fg" style="margin-bottom:10px">
                    <label class="fl">Patient</label>
                    <select name="eid" class="fc" onchange="this.form.submit()">
                        <option value="">— Choose patient —</option>
                        <?php $pts->data_seek(0); while ($pt = $pts->fetch_assoc()): ?>
                        <option value="<?= $pt['id'] ?>" <?= $pt['id'] == $eid ? 'selected' : '' ?>>
                            <?= clean($pt['full_name']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <?php if ($patient): ?>

    <!-- Patient snapshot -->
    <div class="card">
        <div class="card-hd"><h3><i class="fas fa-id-card"></i> Patient Info</h3></div>
        <div class="card-bd" style="padding:14px">
            <?php
            $age = (int)date_diff(date_create($patient['date_of_birth']), date_create('today'))->y;
            $av  = $patient['profile_photo'] ? '<img src="'.UPLOAD_URL.$patient['profile_photo'].'" style="width:100%;height:100%;object-fit:cover">' : strtoupper(substr($patient['full_name'],0,1));
            $gc  = $patient['gender'] === 'Female' ? 'linear-gradient(135deg,#f43f5e,#be123c)' : 'linear-gradient(135deg,#3b82f6,#1d4ed8)';
            ?>
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px">
                <div style="width:46px;height:46px;border-radius:12px;background:<?= $gc ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:18px;flex-shrink:0;overflow:hidden"><?= $av ?></div>
                <div>
                    <div style="font-weight:700;font-size:.95rem"><?= clean($patient['full_name']) ?></div>
                    <div style="font-size:.75rem;color:var(--muted)"><?= $age ?> yrs · <?= $patient['gender'] ?> · <?= $patient['blood_type'] ?? 'Unk' ?></div>
                </div>
            </div>
            <div style="font-size:.8rem;display:flex;flex-direction:column;gap:7px">
                <div><span style="color:var(--muted);font-weight:700;text-transform:uppercase;font-size:.68rem">Conditions</span><div style="margin-top:2px;line-height:1.5"><?= clean($patient['medical_conditions'] ?? 'None') ?></div></div>
                <div><span style="color:var(--muted);font-weight:700;text-transform:uppercase;font-size:.68rem">Allergies</span><div style="margin-top:2px;color:#ef4444;font-weight:600"><?= clean($patient['allergies'] ?? 'None known') ?></div></div>
                <div><span style="color:var(--muted);font-weight:700;text-transform:uppercase;font-size:.68rem">Status</span><div style="margin-top:3px"><span class="badge <?= statusBadge($patient['status']) ?>"><?= $patient['status'] ?></span></div></div>
            </div>
        </div>
    </div>

    <!-- Latest vitals -->
    <?php if (!empty($vitals)): $lv = $vitals[0]; ?>
    <div class="card">
        <div class="card-hd"><h3><i class="fas fa-heartbeat"></i> Latest Vitals</h3></div>
        <div class="card-bd" style="padding:14px">
            <div style="display:flex;flex-direction:column;gap:8px;font-size:.83rem">
                <?php
                $vitalRows = [
                    ['BP', $lv['bp_systolic'].'/'.$lv['bp_diastolic'].' mmHg', 'fa-heart', '#ef4444'],
                    ['Heart Rate', $lv['heart_rate'].' bpm', 'fa-heartbeat', '#3b82f6'],
                    ['Glucose', $lv['glucose_level'].' mg/dL', 'fa-tint', '#f59e0b'],
                    ['Temperature', $lv['temperature'].'°C', 'fa-thermometer-half', '#8b5cf6'],
                    ['O₂ Sat', $lv['oxygen_saturation'].'%', 'fa-lungs', '#0f766e'],
                    ['Weight', ($lv['weight'] ?? '—').' kg', 'fa-weight', '#64748b'],
                ];
                foreach ($vitalRows as [$lbl, $val, $ico, $clr]):
                ?>
                <div style="display:flex;align-items:center;justify-content:space-between;padding:7px 10px;background:var(--bg);border-radius:8px">
                    <span style="display:flex;align-items:center;gap:7px;color:var(--muted)">
                        <i class="fas <?= $ico ?>" style="color:<?= $clr ?>;width:14px;text-align:center"></i><?= $lbl ?>
                    </span>
                    <strong style="color:<?= $lv['alert_level'] === 'critical' && in_array($lbl,['BP','Glucose','O₂ Sat']) ? '#ef4444' : 'var(--text)' ?>"><?= $val ?></strong>
                </div>
                <?php endforeach; ?>
                <div style="font-size:.72rem;color:var(--muted);text-align:right;margin-top:3px">
                    Recorded: <?= fDate($lv['recorded_at'], 'M d, Y H:i') ?>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="a-warning"><i class="fas fa-exclamation-triangle" style="flex-shrink:0"></i><div>No vitals recorded yet. Record vitals first for better AI recommendations.</div></div>
    <?php endif; ?>

    <!-- Current medications -->
    <?php if (!empty($meds)): ?>
    <div class="card">
        <div class="card-hd"><h3><i class="fas fa-pills"></i> Current Meds</h3></div>
        <div class="card-bd" style="padding:14px">
            <div style="display:flex;flex-direction:column;gap:6px">
            <?php foreach ($meds as $m): ?>
                <div style="font-size:.8rem;padding:6px 10px;background:rgba(22,163,74,.05);border-radius:7px;border-left:2px solid var(--green)">
                    <strong><?= clean($m['name']) ?></strong> <?= clean($m['dosage']) ?><br>
                    <span style="color:var(--muted)"><?= clean($m['frequency']) ?> · <?= $m['route'] ?></span>
                </div>
            <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php endif; // $patient ?>
</div>

<!-- ── RIGHT: Generate + Results ─────────────────────────────────────────────── -->
<div>
    <?php if ($patient): ?>

    <!-- Generate form -->
    <div class="card mb22">
        <div class="card-hd" style="background:linear-gradient(135deg,#16a34a,#0f766e);border-radius:var(--radius) var(--radius) 0 0">
            <h3 style="color:#fff"><i class="fas fa-robot"></i> Generate AI Recommendation</h3>
            <span style="font-size:.75rem;color:rgba(255,255,255,.7)">LLaMA 3 70B via Groq</span>
        </div>
        <div class="card-bd">
            <form method="POST" id="genForm">
                <input type="hidden" name="action" value="generate">
                <input type="hidden" name="eid"    value="<?= $eid ?>">
                <div class="fg">
                    <label class="fl">Additional Clinical Notes (optional)</label>
                    <textarea name="doctor_notes" class="fc" rows="2"
                              placeholder="Any specific concerns, recent changes, or clinical notes to include in the AI analysis..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-lg" id="genBtn" onclick="startGen()" style="width:100%">
                    <i class="fas fa-robot"></i> Generate Medication Recommendations
                </button>
            </form>
        </div>
    </div>

    <?php if ($savedOk): ?>
    <div class="a-success mb22"><i class="fas fa-check-circle" style="flex-shrink:0"></i><div><strong>Medications saved successfully!</strong> They have been added to the patient's active prescriptions.</div></div>
    <?php endif; ?>

    <?php if ($aiError): ?>
    <div class="a-danger mb22">
        <i class="fas fa-times-circle" style="flex-shrink:0"></i>
        <div><strong>AI Error:</strong> <?= clean($aiError) ?><br><small>Check your internet connection or try again shortly.</small></div>
    </div>
    <?php endif; ?>

    <?php if ($aiResult): ?>

    <!-- AI Result -->
    <div class="card mb22">
        <div class="card-hd">
            <h3><i class="fas fa-file-medical" style="color:var(--green)"></i> AI Recommendation — <?= clean($patient['full_name']) ?></h3>
            <div style="display:flex;gap:8px">
                <span style="font-size:.75rem;background:rgba(22,163,74,.1);color:var(--green);padding:4px 10px;border-radius:50px;font-weight:700;display:flex;align-items:center;gap:5px">
                    <i class="fas fa-robot"></i> vital record based-Generated
                </span>
                <button onclick="window.print()" class="btn btn-sm btn-secondary"><i class="fas fa-print"></i> Print</button>
            </div>
        </div>
        <div class="card-bd" style="line-height:1.75;color:var(--text)">
            <?= renderAI($aiResult) ?>
        </div>
    </div>

    <!-- Save medications form -->
    <?php if (!empty($parsedMeds)): ?>
    <div class="card">
        <div class="card-hd" style="background:linear-gradient(135deg,#3b82f6,#1d4ed8);border-radius:var(--radius) var(--radius) 0 0">
            <h3 style="color:#fff"><i class="fas fa-save"></i> Save Medications to Prescriptions</h3>
            <span style="font-size:.75rem;color:rgba(255,255,255,.75)">Review &amp; edit before saving</span>
        </div>
        <div class="card-bd">
            <p style="color:var(--muted);font-size:.85rem;margin-bottom:18px">
                Check the medications you want to prescribe. You can edit all fields before saving.
            </p>
            <form method="POST">
                <input type="hidden" name="action" value="save_meds">
                <input type="hidden" name="eid"    value="<?= $eid ?>">
                <div style="display:flex;flex-direction:column;gap:14px">
                <?php foreach ($parsedMeds as $i => $pm): ?>
                <div style="padding:16px;background:var(--bg);border-radius:12px;border:1px solid var(--border)" id="medRow_<?= $i ?>">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px">
                        <input type="checkbox" name="save_med[]" value="<?= $i ?>"
                               id="chk_<?= $i ?>" style="width:18px;height:18px;accent-color:var(--green)">
                        <label for="chk_<?= $i ?>" style="font-weight:700;font-size:.92rem;cursor:pointer;flex:1">
                            Medication #<?= $i + 1 ?>
                        </label>
                        <span style="font-size:.72rem;color:var(--muted)">Uncheck to skip</span>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                        <div class="fg" style="margin-bottom:0">
                            <label class="fl" style="font-size:.75rem">Medication Name *</label>
                            <input type="text" name="med_name[]" class="fc" value="<?= clean($pm['name']) ?>" required placeholder="Drug name">
                        </div>
                        <div class="fg" style="margin-bottom:0">
                            <label class="fl" style="font-size:.75rem">Dosage</label>
                            <input type="text" name="med_dosage[]" class="fc" value="<?= clean($pm['dosage']) ?>" placeholder="e.g. 5mg">
                        </div>
                        <div class="fg" style="margin-bottom:0">
                            <label class="fl" style="font-size:.75rem">Frequency</label>
                            <input type="text" name="med_freq[]" class="fc" value="<?= clean($pm['freq']) ?>" placeholder="e.g. Once daily">
                        </div>
                        <div class="fg" style="margin-bottom:0">
                            <label class="fl" style="font-size:.75rem">Route</label>
                            <select name="med_route[]" class="fc">
                                <option>Oral</option><option>Injection</option><option>Topical</option>
                                <option>Inhaled</option><option>IV</option><option>Other</option>
                            </select>
                        </div>
                        <div class="fg" style="margin-bottom:0;grid-column:span 2">
                            <label class="fl" style="font-size:.75rem">Instructions for Caregiver</label>
                            <input type="text" name="med_instr[]" class="fc" value="" placeholder="e.g. Take with food in the morning">
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                </div>
                <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:18px">
                    <button type="button" class="btn btn-secondary" onclick="toggleAll(true)"><i class="fas fa-check-double"></i> Check All</button>
                    <button type="button" class="btn btn-secondary" onclick="toggleAll(false)"><i class="fas fa-times"></i> Uncheck All</button>
                    <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save"></i> Save Selected to Prescriptions</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php endif; // $aiResult ?>

    <?php elseif (!$eid): ?>
    <!-- No patient selected -->
    <div class="card" style="text-align:center;padding:60px 30px">
        <div style="width:72px;height:72px;border-radius:18px;background:linear-gradient(135deg,#16a34a,#0f766e);display:flex;align-items:center;justify-content:center;color:#fff;font-size:28px;margin:0 auto 18px">
            <i class="fas fa-robot"></i>
        </div>
        <h3 style="font-family:'Fraunces',serif;font-size:1.3rem;margin-bottom:8px">Medication Recommender</h3>
        <p style="color:var(--muted);font-size:.9rem;max-width:400px;margin:0 auto">
            Select a patient from the left panel to generate AI-powered, evidence-based medication recommendations based on their vitals and medical history.
        </p>
    </div>
    <?php endif; ?>
</div>
</div>

<!-- Loading overlay -->
<div id="loadingOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:9999;align-items:center;justify-content:center;flex-direction:column;gap:18px;backdrop-filter:blur(4px)">
    <div style="background:#fff;border-radius:20px;padding:36px 44px;text-align:center;box-shadow:0 30px 80px rgba(0,0,0,.2)">
        <div style="width:64px;height:64px;border:4px solid var(--border);border-top-color:var(--green);border-radius:50%;animation:spin 1s linear infinite;margin:0 auto 18px"></div>
        <div style="font-family:'Fraunces',serif;font-size:1.15rem;font-weight:700;margin-bottom:6px">AI is analysing patient data…</div>
        <div style="color:var(--muted);font-size:.86rem" id="loadingMsg">Reviewing vitals, conditions and current medications</div>
    </div>
</div>

<style>
@keyframes spin { to { transform: rotate(360deg); } }
@media print { .sidebar,.topbar,.card-hd button,.btn,.a-warning { display:none !important; } }
</style>

<script>
function startGen() {
    document.getElementById('loadingOverlay').style.display = 'flex';
    const msgs = [
        'Reviewing vitals, conditions and current medications…',
        'Checking drug interactions and contraindications…',
        'Applying geriatric pharmacology guidelines…',
        'Generating evidence-based recommendations…',
    ];
    let i = 0;
    setInterval(() => {
        i = (i + 1) % msgs.length;
        document.getElementById('loadingMsg').textContent = msgs[i];
    }, 2500);
}
function toggleAll(state) {
    document.querySelectorAll('input[name="save_med[]"]').forEach(c => c.checked = state);
}
</script>

<?php include '../includes/foot.php'; ?>
