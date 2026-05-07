<?php
requireLogin();
$_uid=$uid_h=myId(); $_role=myRole(); $_name=myName();
$_umsgs=unreadMsgs($_uid); $_ualerts=unreadAlerts($_uid,$_role);
$_db=db(); $_file=basename($_SERVER['PHP_SELF']);
$_dark=isDark();
$_lang=$_SESSION['lang']??'en';

$navs=[
 'admin'=>[
  ['fa-th-large',t('dashboard'),'dashboard.php'],
  ['fa-users','Manage Users','users.php'],
  ['fa-user-injured',t('patients'),'patients.php'],
  ['fa-bell',t('alerts'),'alerts.php',true],
  ['fa-comment-dots',t('messages'),'chat.php',true],
  ['fa-chart-bar','Doctor Performance','doctor_performance.php'],
  ['fa-chart-bar',t('reports'),'reports.php'],
  ['fa-history','Activity Logs','logs.php'],
  ['fa-shield-alt','Permissions','permissions.php'],
  ['fa-cog',t('settings'),'settings.php'],
 ],
 'doctor'=>[
  ['fa-th-large',t('dashboard'),'dashboard.php'],
  ['fa-user-injured','My Patients','patients.php'],
  ['fa-plus-circle','Register Patient','register_elderly.php'],
  ['fa-heartbeat',t('vitals'),'vitals.php'],
  ['fa-bell',t('alerts'),'alerts.php',true],
  ['fa-calendar-alt','Calendar','calendar.php'],
  ['fa-sign-out-alt','Discharge / Transfer','discharge.php'],
  ['fa-calendar-check',t('appointments'),'appointments.php'],
  ['fa-chart-line',t('analytics'),'analytics.php'],
  ['fa-robot','AI Medications','medication_ai.php'],
  ['fa-utensils','AI Meal Planner','meal_plan_ai.php'],
  ['fa-file-medical',t('reports'),'reports.php'],
  ['fa-comment-dots',t('messages'),'chat.php',true],
 ],
 'caregiver'=>[
  ['fa-th-large',t('dashboard'),'dashboard.php'],
  ['fa-user-injured','My Elderly','patients.php'],
  ['fa-heartbeat','Record Vitals','record_vitals.php'],
  ['fa-clipboard','Progress Notes','progress.php'],
  ['fa-pills',t('medications'),'medications.php'],
  ['fa-calendar-check',t('appointments'),'appointments.php'],
  ['fa-link','Family Links','link_family.php'],
  ['fa-comment-dots',t('messages'),'chat.php',true],
  ['fa-file-medical',t('reports'),'reports.php'],
 ],
 'family'=>[
  ['fa-th-large',t('dashboard'),'dashboard.php'],
  ['fa-heart','My Loved One','elderly_view.php'],
  ['fa-heartbeat','Health Status','health.php'],
  ['fa-pills',t('medications'),'medications.php'],
  ['fa-calendar-check',t('appointments'),'appointments.php'],
  ['fa-eye','Observations','observations.php'],
  ['fa-door-open','Visit Log','visit_log.php'],
  ['fa-comment-dots',t('messages'),'chat.php',true],
  ['fa-file-medical',t('reports'),'reports.php'],
 ],
];

$roleColors=['admin'=>'#1a2e2a','doctor'=>'#0c2d5e','caregiver'=>'#0d3d25','family'=>'#3b1f6e'];
$rc=$roleColors[$_role]??'#0d1f18';
?>
<!DOCTYPE html>
<html lang="<?=$_lang?>" <?=$_dark?'data-dark="1"':''?>>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=clean($pageTitle??'Dashboard')?> – ElderCare Pro</title>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@400;600;700;900&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="../assets/css/dashboard.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<style>.sidebar{background:<?=$rc?>}</style>
</head>
<body class="<?=$_dark?'dark':''?>">

<aside class="sidebar">
  <a href="../index.php" class="sb-brand">
    <div class="sb-logo"><i class="fas fa-heartbeat"></i></div>
    <div><div class="sb-name">Elder<span>Care</span></div><div class="sb-sub">Management System</div></div>
  </a>
  <div class="sb-user">
    <?php
    $__photo='';
    $__ur=db()->query("SELECT profile_photo FROM users WHERE id=$_uid LIMIT 1");
    if($__ur&&$__row=$__ur->fetch_assoc()&&!empty($__row['profile_photo'])){
      $__photo=UPLOAD_URL.$__row['profile_photo'];
    }
    ?>
    <div class="sb-avatar"><?php if($__photo):?><img src="<?=$__photo?>" alt=""><?php else:?><?=strtoupper(substr($_name,0,1))?><?php endif;?></div>
    <div><div class="sb-uname"><?=clean($_name)?></div><div class="sb-urole"><?=ucfirst($_role)?></div></div>
  </div>
  <nav class="sb-nav">
    <div class="sb-section">Navigation</div>
    <?php foreach($navs[$_role] as $n):
      $active=$_file===$n[2]?'active':'';
      $hasBadge=!empty($n[3]); $cnt=0;
      if($hasBadge&&str_contains($n[2],'chat')) $cnt=$_umsgs;
      if($hasBadge&&str_contains($n[2],'alerts')) $cnt=$_ualerts;
    ?>
    <a href="<?=$n[2]?>" class="sb-link <?=$active?>">
      <i class="fas <?=$n[0]?>"></i><span><?=$n[1]?></span>
      <?php if($cnt>0):?><span class="sb-badge"><?=$cnt?></span><?php endif;?>
    </a>
    <?php endforeach;?>
  </nav>
  <div class="sb-footer">
    <a href="profile.php" class="sb-link"><i class="fas fa-user-circle"></i><span><?=t('profile')?></span></a>
    <a href="../auth/logout.php" class="sb-link" style="color:rgba(255,100,100,.8)"><i class="fas fa-sign-out-alt"></i><span><?=t('logout')?></span></a>
  </div>
</aside>

<div class="main">
  <header class="topbar">
    <div class="topbar-left">
      <h2><?=clean($pageTitle??'Dashboard')?></h2>
      <p><?=date('l, F j, Y')?></p>
    </div>
    <div class="topbar-right">
      <!-- Dark mode toggle -->
      <button class="tb-btn" title="Toggle Dark Mode" onclick="toggleDark()" id="darkBtn">
        <i class="fas <?=$_dark?'fa-sun':'fa-moon'?>"></i>
      </button>
      <!-- Language toggle -->
      <form method="POST" action="../auth/set_pref.php" style="display:inline">
        <input type="hidden" name="action" value="lang">
        <input type="hidden" name="lang" value="<?=$_lang==='en'?'sw':'en'?>">
        <input type="hidden" name="redirect" value="<?=htmlspecialchars($_SERVER['REQUEST_URI'])?>">
        <button type="submit" class="tb-btn" title="Switch Language: <?=$_lang==='en'?'Kiswahili':'English'?>">
          <span style="font-size:.72rem;font-weight:700"><?=$_lang==='en'?'SW':'EN'?></span>
        </button>
      </form>
      <a href="chat.php" class="tb-btn" title="Messages">
        <i class="fas fa-comment-dots"></i>
        <?php if($_umsgs>0):?><span class="tb-dot"></span><?php endif;?>
      </a>
      <?php if(in_array($_role,['doctor','admin'])):?>
      <a href="alerts.php" class="tb-btn" title="Alerts">
        <i class="fas fa-bell"></i>
        <?php if($_ualerts>0):?><span class="tb-dot"></span><?php endif;?>
      </a>
      <?php endif;?>
      <a href="profile.php" class="tb-btn" title="Profile"><i class="fas fa-user"></i></a>
    </div>
  </header>
  <div class="page">
<?php if(isset($_GET['msg'])):?>
<script>document.addEventListener('DOMContentLoaded',()=>toast('<?=addslashes(clean($_GET['msg']))?>','<?=$_GET['t']??'ok'?>'));</script>
<?php endif;?>