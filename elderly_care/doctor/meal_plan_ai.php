<?php
require_once '../includes/config.php';
require_once '../includes/groq.php';
requireRole('doctor');
$db = db(); $uid = myId();
$pageTitle = 'AI Meal Plan Recommender';

$pts = $db->query("SELECT id, full_name, medical_conditions FROM elderly WHERE assigned_doctor_id=$uid ORDER BY full_name");

$eid      = (int)($_GET['eid'] ?? $_POST['eid'] ?? 0);
$patient  = null;
$vitals   = [];
$meds     = [];
$aiResult = null;
$aiError  = null;
$savedOk  = false;
$parsed   = null;

if ($eid) {
    $patient = $db->query("SELECT * FROM elderly WHERE id=$eid AND assigned_doctor_id=$uid LIMIT 1")->fetch_assoc();
}

// ── Handle POST ───────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    // --- Generate ---
    if ($act === 'generate' && $patient) {
        $vr = $db->query("SELECT * FROM vitals WHERE elderly_id=$eid ORDER BY recorded_at DESC LIMIT 7");
        while ($v = $vr->fetch_assoc()) $vitals[] = $v;
        $mr = $db->query("SELECT name,dosage,frequency,route FROM medications WHERE elderly_id=$eid AND is_active=1");
        while ($m = $mr->fetch_assoc()) $meds[] = $m;

        $context  = buildPatientContext($patient, $vitals, $meds, []);
        $duration = clean($_POST['plan_duration'] ?? '7-day');
        $extra    = clean($_POST['extra_notes']   ?? '');

        $systemPrompt = <<<SYS
You are a registered dietitian and clinical nutritionist specialising in geriatric care in Kenya.
Your role is to create personalised, medically-appropriate meal plans for elderly patients based on their health data.

CRITICAL RULES:
1. Tailor every meal recommendation to the patient's specific conditions (diabetes → low GI, hypertension → low sodium, etc.).
2. Use foods commonly available in Kenya (ugali, sukuma wiki, beans, tilapia, millet, sorghum, etc.).
3. Consider drug-nutrient interactions with current medications (e.g. warfarin & leafy greens, metformin & B12).
4. Ensure adequate protein for muscle maintenance (elderly need ~1.2g/kg/day).
5. Address hydration needs specific to the patient.
6. Provide calorie targets appropriate for age, weight and activity level.
7. Flag any foods the patient should AVOID based on their conditions or medications.
8. Make meals practical, affordable and culturally appropriate for Kenya.

RESPONSE FORMAT (use these exact section headers with ##):
## Nutritional Assessment
Brief analysis of the patient's nutritional needs based on their health data.

## Daily Calorie & Macro Targets
Table format: Calories | Protein | Carbohydrates | Fats | Fibre

## {duration} Meal Plan
For each day use:
**Day [N] — [Brief theme e.g. "Heart-Healthy Focus"]**
- Breakfast: [detailed meal with portions]
- Mid-Morning Snack: [snack]
- Lunch: [detailed meal with portions]
- Afternoon Snack: [snack]
- Dinner: [detailed meal with portions]
- Hydration: [water/fluid target and suggestions]

## Foods to Avoid
List specific foods and reasons why, based on patient conditions.

## Supplements Recommended
Any vitamin/mineral supplements needed (e.g. Vitamin D, Calcium, B12 for elderly).

## Meal Preparation Tips
Practical tips for caregiver preparing meals (texture modifications if needed, etc.).

## Nutritional Disclaimer
Standard disclaimer.
SYS;

        $userMsg = "Please create a $duration meal plan for this patient:\n\n$context\n\nDoctor's dietary notes: " . ($extra ?: 'None provided.');

        try {
            $aiResult = groqChat($systemPrompt, $userMsg, 2500);
            $_SESSION['ai_meal_result_' . $eid] = $aiResult;
            // Try to parse structured data for saving
            $parsed = parseMealPlan($aiResult);
        } catch (RuntimeException $e) {
            $aiError = $e->getMessage();
        }
    }

    // --- Save meal plan ---
    if ($act === 'save_plan' && $patient) {
        $pdate      = $_POST['plan_date']   ?? date('Y-m-d');
        $breakfast  = clean($_POST['breakfast']  ?? '');
        $lunch      = clean($_POST['lunch']      ?? '');
        $dinner     = clean($_POST['dinner']     ?? '');
        $snacks     = clean($_POST['snacks']     ?? '');
        $diet_notes = clean($_POST['diet_notes'] ?? '');
        $calories   = (int)($_POST['calories']   ?? 0);

        $st = $db->prepare("INSERT INTO meal_plans (elderly_id,created_by,plan_date,breakfast,lunch,dinner,snacks,dietary_notes,calories_target) VALUES (?,?,?,?,?,?,?,?,?)");
        $st->bind_param('iissssssi', $eid, $uid, $pdate, $breakfast, $lunch, $dinner, $snacks, $diet_notes, $calories);
        $st->execute();
        logAct($uid, 'AI Meal Plan Saved', "Elderly $eid");
        $savedOk  = true;
        $aiResult = $_SESSION['ai_meal_result_' . $eid] ?? null;
        if ($aiResult) $parsed = parseMealPlan($aiResult);
    }
}

// Restore from session on GET
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $eid) {
    $aiResult = $_SESSION['ai_meal_result_' . $eid] ?? null;
    if ($aiResult) $parsed = parseMealPlan($aiResult);
}

// Re-fetch for display
if ($patient) {
    $vr = $db->query("SELECT * FROM vitals WHERE elderly_id=$eid ORDER BY recorded_at DESC LIMIT 7");
    while ($v = $vr->fetch_assoc()) $vitals[] = $v;
    $mr = $db->query("SELECT name,dosage,frequency,route FROM medications WHERE elderly_id=$eid AND is_active=1");
    while ($m = $mr->fetch_assoc()) $meds[] = $m;
}

// Previous plans
$prevPlans = $eid ? $db->query("SELECT * FROM meal_plans WHERE elderly_id=$eid ORDER BY plan_date DESC LIMIT 5") : null;

// ── Parse meal plan for save form ────────────────────────────────────────────
function parseMealPlan(string $text): array {
    $data = ['breakfast'=>'','lunch'=>'','dinner'=>'','snacks'=>'','calories'=>0,'notes'=>''];
    // Extract first day's meals
    if (preg_match('/breakfast:\s*(.+)/i',      $text, $m)) $data['breakfast'] = trim($m[1]);
    if (preg_match('/lunch:\s*(.+)/i',           $text, $m)) $data['lunch']     = trim($m[1]);
    if (preg_match('/dinner:\s*(.+)/i',          $text, $m)) $data['dinner']    = trim($m[1]);
    if (preg_match('/snack[s]?:\s*(.+)/i',       $text, $m)) $data['snacks']    = trim($m[1]);
    if (preg_match('/(\d{3,4})\s*(?:kcal|calories)/i', $text, $m)) $data['calories'] = (int)$m[1];
    // Grab foods to avoid section
    if (preg_match('/## Foods to Avoid\s*\n([\s\S]+?)(?=##|$)/i', $text, $m)) {
        $data['notes'] = 'Foods to avoid: ' . trim(strip_tags(str_replace(['**','-','•'], '', $m[1])));
    }
    return $data;
}

// Reuse renderAI from medication_ai — replicate here
function renderAI(string $text): string {
    $text = preg_replace_callback('/^## (.+)$/m', function($m) {
        $icons = [
            'Nutritional Assessment'   => 'fa-notes-medical',
            'Daily Calorie'            => 'fa-calculator',
            'Meal Plan'                => 'fa-utensils',
            'Foods to Avoid'           => 'fa-ban',
            'Supplements'              => 'fa-capsules',
            'Meal Preparation'         => 'fa-blender',
            'Disclaimer'               => 'fa-shield-alt',
        ];
        $icon = 'fa-utensils';
        foreach ($icons as $k => $v) { if (stripos($m[1], $k) !== false) { $icon = $v; break; } }
        $colors = [
            'fa-notes-medical'=>'#3b82f6','fa-calculator'=>'#8b5cf6','fa-utensils'=>'#16a34a',
            'fa-ban'=>'#ef4444','fa-capsules'=>'#f59e0b','fa-blender'=>'#0f766e','fa-shield-alt'=>'#64748b',
        ];
        $c = $colors[$icon] ?? '#16a34a';
        return "<div style='margin:20px 0 8px;padding:8px 14px;background:{$c}12;border-left:3px solid {$c};border-radius:0 8px 8px 0'>"
             . "<strong style='color:{$c};font-size:.9rem'><i class='fas {$icon}' style='margin-right:7px'></i>{$m[1]}</strong></div>";
    }, $text);
    $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text);
    $text = preg_replace('/^- (.+)$/m', '<div style="display:flex;gap:7px;margin:3px 0;font-size:.86rem"><span style="color:var(--green);margin-top:2px">•</span><span>$1</span></div>', $text);
    $text = nl2br($text);
    return $text;
}

include '../includes/head.php';
?>

<!-- ── Page header ─────────────────────────────────────────────────────────── -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px">
    <div>
        <h3 style="font-family:'Fraunces',serif;font-size:1.3rem;display:flex;align-items:center;gap:10px">
            <span style="width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#f59e0b,#d97706);display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:16px"><i class="fas fa-utensils"></i></span>
            Meal Plan Recommender
        </h3>
        <p style="color:var(--muted);font-size:.84rem;margin-top:3px">
            Powered by Groq &nbsp;·&nbsp; Culturally-appropriate, condition-specific nutrition plans
        </p>
    </div>
    <a href="medication_ai.php<?= $eid ? '?eid='.$eid : '' ?>" class="btn btn-secondary">
        <i class="fas fa-robot"></i> Medication Recommender
    </a>
</div>

<div class="a-info mb22" style="border-radius:12px">
    <i class="fas fa-info-circle" style="flex-shrink:0;font-size:18px"></i>
    <div>
        Meal plans are generated based on the patient's vitals, medical conditions, allergies and current medications.
        They use locally available Kenyan foods and follow clinical dietary guidelines for the elderly.
        Always review with a registered dietitian for complex cases.
    </div>
</div>

<div style="display:grid;grid-template-columns:300px 1fr;gap:20px;align-items:start">

<!-- ── LEFT panel ────────────────────────────────────────────────────────────── -->
<div style="display:flex;flex-direction:column;gap:16px">

    <!-- Patient selector -->
    <div class="card">
        <div class="card-hd"><h3><i class="fas fa-user-injured"></i> Select Patient</h3></div>
        <div class="card-bd" style="padding:14px">
            <form method="GET">
                <div class="fg" style="margin-bottom:0">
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

    <?php if ($patient):
        $age = (int)date_diff(date_create($patient['date_of_birth']), date_create('today'))->y;
        $lv  = $vitals[0] ?? [];
        $bmi = (!empty($lv['weight']) && !empty($lv['height'])) ? round($lv['weight'] / pow($lv['height']/100, 2), 1) : null;
        $gc  = $patient['gender'] === 'Female' ? 'linear-gradient(135deg,#f43f5e,#be123c)' : 'linear-gradient(135deg,#3b82f6,#1d4ed8)';
        $av  = $patient['profile_photo'] ? '<img src="'.UPLOAD_URL.$patient['profile_photo'].'" style="width:100%;height:100%;object-fit:cover">' : strtoupper(substr($patient['full_name'],0,1));
    ?>

    <!-- Patient info -->
    <div class="card">
        <div class="card-hd"><h3><i class="fas fa-id-card"></i> Patient Info</h3></div>
        <div class="card-bd" style="padding:14px">
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px">
                <div style="width:46px;height:46px;border-radius:12px;background:<?= $gc ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:18px;flex-shrink:0;overflow:hidden"><?= $av ?></div>
                <div>
                    <div style="font-weight:700;font-size:.95rem"><?= clean($patient['full_name']) ?></div>
                    <div style="font-size:.75rem;color:var(--muted)"><?= $age ?> yrs · <?= $patient['gender'] ?></div>
                </div>
            </div>
            <div style="font-size:.8rem;display:flex;flex-direction:column;gap:7px">
                <div><span style="color:var(--muted);font-weight:700;text-transform:uppercase;font-size:.68rem">Conditions</span><div style="margin-top:2px;line-height:1.5"><?= clean($patient['medical_conditions'] ?? 'None') ?></div></div>
                <div><span style="color:var(--muted);font-weight:700;text-transform:uppercase;font-size:.68rem">Allergies</span><div style="margin-top:2px;color:#ef4444;font-weight:600"><?= clean($patient['allergies'] ?? 'None known') ?></div></div>
            </div>
        </div>
    </div>

    <!-- Nutritional indicators -->
    <?php if ($lv): ?>
    <div class="card">
        <div class="card-hd"><h3><i class="fas fa-weight"></i> Nutritional Indicators</h3></div>
        <div class="card-bd" style="padding:14px">
            <div style="display:flex;flex-direction:column;gap:8px;font-size:.83rem">
                <?php if ($bmi !== null):
                    $bmiCat = $bmi < 18.5 ? 'Underweight' : ($bmi < 25 ? 'Normal' : ($bmi < 30 ? 'Overweight' : 'Obese'));
                    $bmiClr = $bmi < 18.5 ? '#3b82f6' : ($bmi < 25 ? '#16a34a' : ($bmi < 30 ? '#f59e0b' : '#ef4444'));
                ?>
                <div style="padding:10px;background:var(--bg);border-radius:8px;text-align:center">
                    <div style="font-size:1.6rem;font-weight:700;color:<?= $bmiClr ?>;font-family:'Fraunces',serif"><?= $bmi ?></div>
                    <div style="font-size:.72rem;font-weight:700;color:<?= $bmiClr ?>"><?= $bmiCat ?></div>
                    <div style="font-size:.68rem;color:var(--muted)">BMI</div>
                </div>
                <?php endif; ?>
                <?php foreach ([
                    ['Weight', ($lv['weight']??'—').' kg', 'fa-weight', '#64748b'],
                    ['Blood Glucose', ($lv['glucose_level']??'—').' mg/dL', 'fa-tint', '#f59e0b'],
                    ['Blood Pressure', ($lv['bp_systolic']??'—').'/'.($lv['bp_diastolic']??'—').' mmHg', 'fa-heart', '#ef4444'],
                ] as [$lbl,$val,$ico,$clr]):?>
                <div style="display:flex;align-items:center;justify-content:space-between;padding:7px 10px;background:var(--bg);border-radius:8px">
                    <span style="display:flex;align-items:center;gap:7px;color:var(--muted)">
                        <i class="fas <?= $ico ?>" style="color:<?= $clr ?>;width:14px;text-align:center"></i><?= $lbl ?>
                    </span>
                    <strong><?= $val ?></strong>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Previous meal plans -->
    <?php if ($prevPlans && $prevPlans->num_rows > 0): ?>
    <div class="card">
        <div class="card-hd"><h3><i class="fas fa-history"></i> Previous Plans</h3></div>
        <div class="card-bd" style="padding:0">
        <?php while ($pp = $prevPlans->fetch_assoc()): ?>
            <div style="padding:10px 14px;border-bottom:1px solid var(--border);font-size:.82rem">
                <div style="font-weight:700;color:var(--green)"><?= fDate($pp['plan_date']) ?></div>
                <div style="color:var(--muted);margin-top:2px">B: <?= clean(substr($pp['breakfast']??'—',0,40)) ?>…</div>
                <?php if ($pp['calories_target']): ?>
                <div style="font-size:.72rem;color:var(--muted)"><?= $pp['calories_target'] ?> kcal target</div>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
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
        <div class="card-hd" style="background:linear-gradient(135deg,#f59e0b,#d97706);border-radius:var(--radius) var(--radius) 0 0">
            <h3 style="color:#fff"><i class="fas fa-utensils"></i> Generate Meal Plan</h3>
            <span style="font-size:.75rem;color:rgba(255,255,255,.85)">via Groq</span>
        </div>
        <div class="card-bd">
            <form method="POST" id="genForm">
                <input type="hidden" name="action" value="generate">
                <input type="hidden" name="eid"    value="<?= $eid ?>">
                <div class="fr2">
                    <div class="fg">
                        <label class="fl">Plan Duration</label>
                        <select name="plan_duration" class="fc">
                            <option value="3-day">3-Day Plan</option>
                            <option value="7-day" selected>7-Day Plan</option>
                            <option value="14-day">14-Day Plan</option>
                            <option value="1-day">Single Day</option>
                        </select>
                    </div>
                    <div class="fg">
                        <label class="fl">Dietary Preference</label>
                        <select name="diet_pref" class="fc">
                            <option value="standard">Standard Kenyan Diet</option>
                            <option value="soft">Soft/Easy-to-Chew Diet</option>
                            <option value="liquid">Liquid/Semi-Liquid</option>
                            <option value="high-protein">High Protein Focus</option>
                            <option value="low-sodium">Low Sodium Focus</option>
                            <option value="diabetic">Diabetic-Friendly</option>
                        </select>
                    </div>
                </div>
                <div class="fg">
                    <label class="fl">Additional Dietary Notes (optional)</label>
                    <textarea name="extra_notes" class="fc" rows="2"
                              placeholder="Food preferences, religious restrictions, budget constraints, texture requirements..."></textarea>
                </div>
                <button type="submit" class="btn btn-lg" id="genBtn" onclick="startGen()"
                        style="width:100%;background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;box-shadow:0 4px 14px rgba(245,158,11,.3)">
                    <i class="fas fa-utensils"></i> Generate Meal Plan
                </button>
            </form>
        </div>
    </div>

    <?php if ($savedOk): ?>
    <div class="a-success mb22"><i class="fas fa-check-circle" style="flex-shrink:0"></i><div><strong>Meal plan saved successfully!</strong> It has been added to the patient's meal plans.</div></div>
    <?php endif; ?>

    <?php if ($aiError): ?>
    <div class="a-danger mb22">
        <i class="fas fa-times-circle" style="flex-shrink:0"></i>
        <div><strong>AI Error:</strong> <?= clean($aiError) ?><br><small>Check your internet connection and try again.</small></div>
    </div>
    <?php endif; ?>

    <?php if ($aiResult): ?>

    <!-- AI Result display -->
    <div class="card mb22">
        <div class="card-hd">
            <h3><i class="fas fa-utensils" style="color:#f59e0b"></i> Meal Plan — <?= clean($patient['full_name']) ?></h3>
            <div style="display:flex;gap:8px">
                <span style="font-size:.75rem;background:rgba(245,158,11,.1);color:#d97706;padding:4px 10px;border-radius:50px;font-weight:700;display:flex;align-items:center;gap:5px">
                    <i class="fas fa-robot"></i> Generated
                </span>
                <button onclick="window.print()" class="btn btn-sm btn-secondary"><i class="fas fa-print"></i> Print</button>
            </div>
        </div>
        <div class="card-bd" style="line-height:1.8;color:var(--text)">
            <?= renderAI($aiResult) ?>
        </div>
    </div>

    <!-- Quick save form -->
    <div class="card">
        <div class="card-hd" style="background:linear-gradient(135deg,#16a34a,#0f766e);border-radius:var(--radius) var(--radius) 0 0">
            <h3 style="color:#fff"><i class="fas fa-save"></i> Save to Meal Plans</h3>
            <span style="font-size:.75rem;color:rgba(255,255,255,.75)">Save today's plan to the patient's record</span>
        </div>
        <div class="card-bd">
            <p style="color:var(--muted);font-size:.85rem;margin-bottom:18px">
                Edit the fields below (pre-filled from recommendor output) then save to the patient's meal plan record.
            </p>
            <form method="POST">
                <input type="hidden" name="action" value="save_plan">
                <input type="hidden" name="eid"    value="<?= $eid ?>">
                <div class="fr2">
                    <div class="fg">
                        <label class="fl">Plan Date</label>
                        <input type="date" name="plan_date" class="fc" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="fg">
                        <label class="fl">Calorie Target (kcal)</label>
                        <input type="number" name="calories" class="fc" value="<?= $parsed['calories'] ?? 1800 ?>" min="800" max="4000">
                    </div>
                </div>
                <div class="fg">
                    <label class="fl">Breakfast</label>
                    <textarea name="breakfast" class="fc" rows="2"><?= clean($parsed['breakfast'] ?? '') ?></textarea>
                </div>
                <div class="fg">
                    <label class="fl">Lunch</label>
                    <textarea name="lunch" class="fc" rows="2"><?= clean($parsed['lunch'] ?? '') ?></textarea>
                </div>
                <div class="fg">
                    <label class="fl">Dinner</label>
                    <textarea name="dinner" class="fc" rows="2"><?= clean($parsed['dinner'] ?? '') ?></textarea>
                </div>
                <div class="fg">
                    <label class="fl">Snacks</label>
                    <textarea name="snacks" class="fc" rows="2"><?= clean($parsed['snacks'] ?? '') ?></textarea>
                </div>
                <div class="fg">
                    <label class="fl">Dietary Notes (foods to avoid, restrictions)</label>
                    <textarea name="diet_notes" class="fc" rows="2"><?= clean($parsed['notes'] ?? '') ?></textarea>
                </div>
                <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:6px">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save"></i> Save Meal Plan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php endif; // $aiResult ?>

    <?php elseif (!$eid): ?>
    <div class="card" style="text-align:center;padding:60px 30px">
        <div style="width:72px;height:72px;border-radius:18px;background:linear-gradient(135deg,#f59e0b,#d97706);display:flex;align-items:center;justify-content:center;color:#fff;font-size:28px;margin:0 auto 18px">
            <i class="fas fa-utensils"></i>
        </div>
        <h3 style="font-family:'Fraunces',serif;font-size:1.3rem;margin-bottom:8px">Meal Plan Recommender</h3>
        <p style="color:var(--muted);font-size:.9rem;max-width:420px;margin:0 auto">
            Select a patient from the left panel to generate a personalised, medically-appropriate meal plan using locally available Kenyan foods.
        </p>
    </div>
    <?php endif; ?>
</div>
</div>

<!-- Loading overlay -->
<div id="loadingOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:9999;align-items:center;justify-content:center;flex-direction:column;gap:18px;backdrop-filter:blur(4px)">
    <div style="background:#fff;border-radius:20px;padding:36px 44px;text-align:center;box-shadow:0 30px 80px rgba(0,0,0,.2)">
        <div style="width:64px;height:64px;border:4px solid var(--border);border-top-color:#f59e0b;border-radius:50%;animation:spin 1s linear infinite;margin:0 auto 18px"></div>
        <div style="font-family:'Fraunces',serif;font-size:1.15rem;font-weight:700;margin-bottom:6px">Creating personalised meal plan…</div>
        <div style="color:var(--muted);font-size:.86rem" id="loadingMsg">Analysing patient vitals and medical conditions</div>
    </div>
</div>

<style>
@keyframes spin { to { transform: rotate(360deg); } }
@media print { .sidebar,.topbar,.card-hd button,.btn,.a-info { display:none !important; } }
</style>

<script>
function startGen() {
    document.getElementById('loadingOverlay').style.display = 'flex';
    const msgs = [
        'Analysing patient vitals and medical conditions…',
        'Checking drug-nutrient interactions…',
        'Selecting appropriate Kenyan foods…',
        'Calculating calorie and macro targets…',
        'Finalising your personalised meal plan…',
    ];
    let i = 0;
    setInterval(() => {
        i = (i + 1) % msgs.length;
        document.getElementById('loadingMsg').textContent = msgs[i];
    }, 2500);
}
</script>

<?php include '../includes/foot.php'; ?>
