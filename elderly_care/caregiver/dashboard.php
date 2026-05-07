<?php
require_once '../includes/config.php';
requireRole('caregiver');
$pageTitle='Caregiver Dashboard'; $db=db(); $uid=myId();

$total=$db->query("SELECT COUNT(*) c FROM elderly WHERE assigned_caregiver_id=$uid")->fetch_assoc()['c'];
$pending=$db->query("SELECT COUNT(*) c FROM elderly e WHERE e.assigned_caregiver_id=$uid AND e.id NOT IN (SELECT DISTINCT elderly_id FROM vitals WHERE DATE(recorded_at)=CURDATE())")->fetch_assoc()['c'];
$msgs=unreadMsgs($uid);
$today_meds=$db->query("SELECT COUNT(*) c FROM medications m JOIN elderly e ON m.elderly_id=e.id WHERE e.assigned_caregiver_id=$uid AND m.is_active=1")->fetch_assoc()['c'];

$pts=$db->query("SELECT e.*,v.bp_systolic,v.bp_diastolic,v.heart_rate,v.glucose_level,v.oxygen_saturation,v.alert_level,v.recorded_at,d.full_name dname FROM elderly e LEFT JOIN (SELECT v1.* FROM vitals v1 JOIN (SELECT elderly_id,MAX(id) mid FROM vitals GROUP BY elderly_id) vm ON v1.elderly_id=vm.elderly_id AND v1.id=vm.mid) v ON e.id=v.elderly_id LEFT JOIN users d ON e.assigned_doctor_id=d.id WHERE e.assigned_caregiver_id=$uid ORDER BY e.status DESC");
$meds=$db->query("SELECT m.*,e.full_name pname FROM medications m JOIN elderly e ON m.elderly_id=e.id WHERE e.assigned_caregiver_id=$uid AND m.is_active=1 ORDER BY m.name LIMIT 10");
$mynotes=$db->query("SELECT pn.*,e.full_name pname FROM progress_notes pn JOIN elderly e ON pn.elderly_id=e.id WHERE pn.caregiver_id=$uid ORDER BY pn.created_at DESC LIMIT 5");
// Meal plans for all patients under this caregiver (today first, then latest)
$meal_plans=$db->query("SELECT mp.*,e.full_name pname FROM meal_plans mp JOIN elderly e ON mp.elderly_id=e.id WHERE e.assigned_caregiver_id=$uid ORDER BY ABS(DATEDIFF(mp.plan_date,CURDATE())),mp.plan_date DESC LIMIT 4");

include '../includes/head.php';
?>

<div class="stats mb22">
  <div class="scard gc"><div class="scard-icon ic-g"><i class="fas fa-user-injured"></i></div><div class="scard-val"><?=$total?></div><div class="scard-lbl">My Elderly</div></div>
  <div class="scard oc"><div class="scard-icon ic-o"><i class="fas fa-heartbeat"></i></div><div class="scard-val"><?=$pending?></div><div class="scard-lbl">Vitals Pending</div><?php if($pending>0):?><span class="scard-tag tag-dn"><i class="fas fa-clock"></i> Record now</span><?php else:?><span class="scard-tag tag-up"><i class="fas fa-check"></i> All done!</span><?php endif;?></div>
  <div class="scard bc"><div class="scard-icon ic-b"><i class="fas fa-pills"></i></div><div class="scard-val"><?=$today_meds?></div><div class="scard-lbl">Active Medications</div></div>
  <div class="scard rc"><div class="scard-icon ic-r"><i class="fas fa-comment"></i></div><div class="scard-val"><?=$msgs?></div><div class="scard-lbl">Unread Messages</div></div>
</div>

<?php if($pending>0):?><div class="a-warning mb22"><i class="fas fa-clock" style="flex-shrink:0"></i><div><strong>Reminder:</strong> <?=$pending?> patient(s) haven't had vitals recorded today. <a href="record_vitals.php" style="color:inherit;font-weight:700">Record vitals →</a></div></div><?php endif;?>

<div class="g21 mb22">
  <div class="card">
    <div class="card-hd"><h3><i class="fas fa-user-injured"></i> My Patients</h3><a href="patients.php" class="btn btn-sm btn-secondary">All</a></div>
    <div class="card-bd" style="padding:0">
      <table class="tbl">
        <thead><tr><th>Patient</th><th>Last BP</th><th>Glucose</th><th>Status</th><th>Doctor</th><th>Actions</th></tr></thead>
        <tbody>
        <?php $pts->data_seek(0); while($p=$pts->fetch_assoc()):
          $ac=match($p['alert_level']??'normal'){'critical'=>'vital-critical','warning'=>'vital-warning',default=>''};
          $sb=statusBadge($p['status']);
        ?>
        <tr>
          <td><div style="display:flex;align-items:center;gap:8px"><div class="pat-av"><?=strtoupper(substr($p['full_name'],0,1))?></div><div><div style="font-weight:600;font-size:.87rem"><?=clean($p['full_name'])?></div><div style="font-size:.7rem;color:var(--muted)">Age <?=age($p['date_of_birth'])?></div></div></div></td>
          <td class="<?=$ac?>"><?=$p['bp_systolic']?$p['bp_systolic'].'/'.$p['bp_diastolic']:'—'?></td>
          <td class="<?=$ac?>"><?=$p['glucose_level']?:'—'?></td>
          <td><span class="badge <?=$sb?>"><?=$p['status']?></span></td>
          <td style="font-size:.8rem"><?=clean($p['dname']??'—')?></td>
          <td><div style="display:flex;gap:4px">
            <a href="record_vitals.php?eid=<?=$p['id']?>" class="btn btn-xs btn-primary" title="Record"><i class="fas fa-heartbeat"></i></a>
            <a href="progress.php?eid=<?=$p['id']?>" class="btn btn-xs btn-success" title="Note"><i class="fas fa-clipboard"></i></a>
            <a href="chat.php?with=<?=$p['assigned_doctor_id']?>" class="btn btn-xs btn-secondary" title="Doctor"><i class="fas fa-comment"></i></a>
          </div></td>
        </tr>
        <?php endwhile;?>
        </tbody>
      </table>
    </div>
  </div>
  <div>
    <div class="card mb18">
      <div class="card-hd"><h3><i class="fas fa-pills"></i> Medication List</h3><a href="medications.php" class="btn btn-sm btn-secondary">All</a></div>
      <div class="card-bd" style="padding:12px">
        <?php while($m=$meds->fetch_assoc()):?>
        <div style="display:flex;align-items:center;gap:9px;padding:9px;background:var(--bg);border-radius:9px;margin-bottom:7px">
          <div style="width:34px;height:34px;background:rgba(245,158,11,.12);border-radius:8px;display:flex;align-items:center;justify-content:center;color:#d97706;flex-shrink:0"><i class="fas fa-capsules"></i></div>
          <div style="min-width:0">
            <div style="font-weight:700;font-size:.82rem"><?=clean($m['name'])?></div>
            <div style="font-size:.73rem;color:var(--muted)"><?=clean($m['pname'])?> · <?=$m['dosage']?> · <?=$m['frequency']?></div>
          </div>
          <a href="log_medication.php?mid=<?=$m['id']?>&eid=<?=$m['elderly_id']?>" class="btn btn-xs btn-success" title="Log Given" style="flex-shrink:0"><i class="fas fa-check"></i></a>
        </div>
        <?php endwhile;?>
      </div>
    </div>
    <div class="card">
      <div class="card-hd"><h3><i class="fas fa-clipboard"></i> My Notes</h3><a href="progress.php" class="btn btn-sm btn-secondary">All</a></div>
      <div class="card-bd" style="padding:12px">
        <?php while($n=$mynotes->fetch_assoc()):?>
        <div style="border-left:3px solid var(--green-lt);padding:9px 11px;margin-bottom:8px;background:var(--bg);border-radius:0 9px 9px 0">
          <div style="font-weight:600;font-size:.83rem"><?=clean($n['pname'])?></div>
          <div style="font-size:.78rem;color:var(--muted)"><?=clean(substr($n['notes']??'',0,80))?></div>
          <div style="font-size:.7rem;color:var(--muted);margin-top:4px"><?=fDate($n['created_at'],'M d H:i')?></div>
        </div>
        <?php endwhile;?>
        <a href="progress.php" class="btn btn-sm btn-secondary btn-block" style="margin-top:6px"><i class="fas fa-plus"></i> Add Progress Note</a>
      </div>
    </div>
  </div>
</div>
<?php
// ── MEAL PLAN SECTION ─────────────────────────────────────────────────────
$meal_plans->data_seek(0);
$has_meals = $meal_plans->num_rows > 0;
?>

<div class="card mb22">
  <div class="card-hd">
    <h3><i class="fas fa-utensils" style="color:#f59e0b"></i> Today's Meal Plans</h3>
    <span style="font-size:.76rem;color:var(--muted)"><?= date('l, F j, Y') ?></span>
  </div>
  <?php if(!$has_meals): ?>
  <div class="card-bd" style="text-align:center;padding:32px;color:var(--muted)">
    <i class="fas fa-utensils" style="font-size:34px;opacity:.15;display:block;margin-bottom:10px"></i>
    <div style="font-weight:600;margin-bottom:5px">No meal plans yet</div>
    <div style="font-size:.83rem">The doctor has not created meal plans for your patients yet.</div>
  </div>
  <?php else: ?>
  <div class="card-bd" style="padding:16px">
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:16px">
    <?php while($mp = $meal_plans->fetch_assoc()):
      $isToday = $mp['plan_date'] === date('Y-m-d');
      $isPast  = $mp['plan_date'] < date('Y-m-d');
    ?>
    <div style="border:1px solid var(--border);border-radius:12px;overflow:hidden;<?= $isToday ? 'border-color:rgba(245,158,11,.4);box-shadow:0 0 0 3px rgba(245,158,11,.08)' : '' ?>">
      <!-- Patient name + date header -->
      <div style="display:flex;align-items:center;justify-content:space-between;padding:11px 14px;background:<?= $isToday ? 'linear-gradient(135deg,#f59e0b,#d97706)' : 'var(--bg)' ?>">
        <div style="display:flex;align-items:center;gap:9px">
          <div style="width:32px;height:32px;border-radius:8px;background:<?= $isToday ? 'rgba(255,255,255,.2)' : 'rgba(245,158,11,.12)' ?>;display:flex;align-items:center;justify-content:center;color:<?= $isToday ? '#fff' : '#d97706' ?>"><i class="fas fa-user"></i></div>
          <div>
            <div style="font-weight:700;font-size:.88rem;color:<?= $isToday ? '#fff' : 'var(--text)' ?>"><?= clean($mp['pname']) ?></div>
            <div style="font-size:.7rem;color:<?= $isToday ? 'rgba(255,255,255,.8)' : 'var(--muted)' ?>">
              <?= $isToday ? '📅 Today\'s Plan' : ($isPast ? '📋 '.fDate($mp['plan_date'],'M d') : '📋 '.fDate($mp['plan_date'],'M d')) ?>
            </div>
          </div>
        </div>
        <?php if($mp['calories_target']): ?>
        <div style="text-align:right">
          <div style="font-size:.75rem;font-weight:700;color:<?= $isToday ? '#fff' : '#d97706' ?>"><?= $mp['calories_target'] ?> kcal</div>
          <div style="font-size:.65rem;color:<?= $isToday ? 'rgba(255,255,255,.7)' : 'var(--muted)' ?>">Daily target</div>
        </div>
        <?php endif; ?>
      </div>

      <!-- Meals grid -->
      <div style="padding:12px;display:grid;grid-template-columns:1fr 1fr;gap:8px">
        <?php foreach([
          ['🌅','Breakfast',$mp['breakfast'],'#f59e0b'],
          ['☀️','Lunch',$mp['lunch'],'#16a34a'],
          ['🌙','Dinner',$mp['dinner'],'#3b82f6'],
          ['🍎','Snacks',$mp['snacks'],'#8b5cf6'],
        ] as [$emoji,$label,$food,$clr]): ?>
        <div style="background:var(--bg);border-radius:9px;padding:9px;border-left:3px solid <?= $clr ?>">
          <div style="font-size:.67rem;font-weight:700;text-transform:uppercase;color:<?= $clr ?>;margin-bottom:4px"><?= $emoji ?> <?= $label ?></div>
          <div style="font-size:.8rem;line-height:1.5;color:var(--text)"><?= $food ? clean($food) : '<span style="color:var(--muted);font-style:italic">Not specified</span>' ?></div>
        </div>
        <?php endforeach; ?>
      </div>

      <?php if($mp['dietary_notes']): ?>
      <div style="margin:0 12px 12px;padding:9px 11px;background:rgba(239,68,68,.05);border:1px solid rgba(239,68,68,.15);border-radius:8px;font-size:.78rem">
        <span style="font-weight:700;color:#ef4444"><i class="fas fa-exclamation-circle"></i> Dietary Notes: </span>
        <span style="color:var(--text)"><?= clean($mp['dietary_notes']) ?></span>
      </div>
      <?php endif; ?>
    </div>
    <?php endwhile; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php include '../includes/foot.php';?>