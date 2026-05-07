<?php
require_once 'includes/config.php';
$err = $_GET['err'] ?? '';
$errMsgs = [
  'invalid'      => 'Invalid email, password, or role. Please try again.',
  'bad_code'     => 'Incorrect access code for selected role.',
  'email_exists' => 'This email is already registered.',
  'empty'        => 'Please fill in all required fields.',
  'invalid_data' => 'Invalid data. Password must be at least 8 characters and include uppercase, lowercase, a number and a special character.',
  'reg_fail'     => 'Registration failed. Please try again.',
  'unauthorized' => 'Access denied. You do not have permission.',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>ElderCare Pro – Intelligent Elderly Care Management System</title>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,600;0,700;0,900;1,400;1,700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{
  --g:#16a34a;--gl:#22c55e;--gd:#14532d;
  --teal:#0f766e;--accent:#f59e0b;--rose:#f43f5e;
  --blue:#3b82f6;--purple:#8b5cf6;
  --bg:#f0f7f2;--white:#fff;--text:#0a1f10;--muted:#4d7055;
  --border:#c8dece;
  --grad:linear-gradient(135deg,#16a34a,#0f766e);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);overflow-x:hidden}

/* NAV */
nav{position:fixed;top:0;left:0;right:0;z-index:500;height:70px;background:rgba(255,255,255,.96);backdrop-filter:blur(16px);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;padding:0 5%;transition:box-shadow .3s}
nav.scrolled{box-shadow:0 4px 20px rgba(0,0,0,.08)}
.nav-brand{display:flex;align-items:center;gap:11px;text-decoration:none}
.nav-logo{width:42px;height:42px;background:var(--grad);border-radius:11px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:19px}
.nav-title{font-family:'Fraunces',serif;font-size:1.3rem;font-weight:700;color:var(--gd)}
.nav-title em{color:var(--accent);font-style:normal}
.nav-links{display:flex;align-items:center;gap:4px;list-style:none}
.nav-links a{padding:7px 13px;color:var(--muted);text-decoration:none;font-size:.88rem;font-weight:500;border-radius:8px;transition:all .2s}
.nav-links a:hover{background:#e8f5ec;color:var(--g)}
.nav-actions{display:flex;gap:10px}
.btn{display:inline-flex;align-items:center;gap:7px;padding:9px 20px;border-radius:10px;font-size:.88rem;font-weight:600;cursor:pointer;border:none;text-decoration:none;transition:all .2s;font-family:'DM Sans',sans-serif}
.btn-outline{border:2px solid var(--g);color:var(--g);background:transparent}
.btn-outline:hover{background:var(--g);color:#fff}
.btn-solid{background:var(--grad);color:#fff;box-shadow:0 4px 16px rgba(22,163,74,.28)}
.btn-solid:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(22,163,74,.38)}
.btn-accent{background:linear-gradient(135deg,var(--accent),#d97706);color:#fff;box-shadow:0 4px 16px rgba(245,158,11,.28)}
.btn-lg{padding:13px 28px;font-size:.96rem}

/* HERO */
.hero{min-height:100vh;padding:100px 5% 60px;display:flex;align-items:center;position:relative;overflow:hidden}
.hero-bg{position:absolute;inset:0;background:linear-gradient(160deg,#e8f5ec 0%,#f0f7f2 45%,#e0f0fe 100%);z-index:0}
.blob{position:absolute;border-radius:50%;filter:blur(90px);opacity:.22;pointer-events:none}
.blob1{width:650px;height:650px;background:radial-gradient(circle,#22c55e,transparent);top:-180px;right:-80px}
.blob2{width:420px;height:420px;background:radial-gradient(circle,#f59e0b,transparent);bottom:-60px;left:8%}
.blob3{width:350px;height:350px;background:radial-gradient(circle,#3b82f6,transparent);top:30%;right:25%}
.hero-inner{position:relative;z-index:1;display:grid;grid-template-columns:1fr 1fr;gap:60px;align-items:center;max-width:1200px;margin:0 auto;width:100%}
.h-badge{display:inline-flex;align-items:center;gap:8px;background:rgba(120, 211, 16, 0.1);border:1px solid rgba(22,163,74,.25);color:var(--g);padding:6px 14px;border-radius:50px;font-size:.78rem;font-weight:700;margin-bottom:22px;animation:fadeUp .6s ease}
.h-pulse{width:7px;height:7px;background:var(--g);border-radius:50%;animation:pulse 1.8s infinite}
.hero h1{font-family:'Fraunces',serif;font-size:3.4rem;font-weight:900;line-height:1.15;color:var(--gd);margin-bottom:22px;animation:fadeUp .7s ease}
.hero h1 span{background:linear-gradient(135deg,var(--gl),var(--accent));-webkit-background-clip:text;-webkit-text-fill-color:transparent}
.hero-desc{font-size:1.05rem;color:var(--muted);line-height:1.8;margin-bottom:34px;animation:fadeUp .8s ease}
.hero-btns{display:flex;gap:12px;flex-wrap:wrap;animation:fadeUp .9s ease}
.hero-stats{display:flex;gap:28px;margin-top:44px;animation:fadeUp 1s ease}
.hs-item{text-align:center}
.hs-val{font-family:'Fraunces',serif;font-size:1.9rem;font-weight:700;color:var(--g);display:block}
.hs-lbl{font-size:.75rem;color:var(--muted);font-weight:500}
.hero-right{position:relative;animation:fadeRight 1s ease}
.hero-img{border-radius:22px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.15)}
.hero-img img{width:100%;height:460px;object-fit:cover;display:block}
.float-card{position:absolute;background:#fff;border-radius:14px;padding:13px 17px;box-shadow:0 8px 32px rgba(0,0,0,.12);display:flex;align-items:center;gap:11px}
.fc1{top:24px;left:-28px;animation:float 3s ease-in-out infinite}
.fc2{bottom:50px;right:-18px;animation:float 3.5s ease-in-out infinite 1s}
.fc-ico{width:38px;height:38px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0}
.fc-info strong{display:block;font-size:.86rem;font-weight:700}
.fc-info span{font-size:.72rem;color:var(--muted)}

/* PORTALS */
.portals{padding:80px 5%;background:#fff}
.sec-hd{text-align:center;margin-bottom:56px}
.sec-tag{display:inline-block;background:rgba(22,163,74,.1);color:var(--g);padding:5px 13px;border-radius:50px;font-size:.76rem;font-weight:700;margin-bottom:12px}
.sec-title{font-family:'Fraunces',serif;font-size:2.4rem;font-weight:700;color:var(--gd);margin-bottom:14px}
.sec-desc{font-size:.95rem;color:var(--muted);max-width:570px;margin:0 auto;line-height:1.8}
.portal-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:22px;max-width:1160px;margin:0 auto}
.p-card{border-radius:20px;overflow:hidden;text-decoration:none;color:inherit;transition:transform .3s,box-shadow .3s;display:flex;flex-direction:column}
.p-card:hover{transform:translateY(-8px);box-shadow:0 20px 50px rgba(0,0,0,.14)}
.p-body{padding:32px 26px 24px;flex:1}
.p-icon{width:64px;height:64px;border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:26px;color:#fff;margin:0 auto 18px;background:rgba(255,255,255,.2)}
.p-card h3{font-family:'Fraunces',serif;font-size:1.25rem;font-weight:700;text-align:center;margin-bottom:9px}
.p-card p{font-size:.84rem;text-align:center;line-height:1.6;opacity:.85}
.p-foot{padding:14px 26px;background:rgba(0,0,0,.1);display:flex;align-items:center;justify-content:space-between;font-size:.8rem;font-weight:600}
.pc-admin{background:linear-gradient(135deg,#1a2e2a,#2d4a40);color:#fff}
.pc-doctor{background:linear-gradient(135deg,#0c2d5e,#1e4d9e);color:#fff}
.pc-caregiver{background:linear-gradient(135deg,#14532d,#16a34a);color:#fff}
.pc-family{background:linear-gradient(135deg,#3b1f6e,#7c3aed);color:#fff}

/* FEATURES */
.features{padding:80px 5%;background:var(--bg)}
.feat-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;max-width:1160px;margin:0 auto}
.feat-card{background:#fff;border-radius:18px;padding:28px;border:1px solid var(--border);transition:all .3s}
.feat-card:hover{border-color:var(--gl);box-shadow:0 8px 32px rgba(22,163,74,.1);transform:translateY(-3px)}
.feat-ico{width:52px;height:52px;border-radius:13px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:17px}
.feat-card h4{font-size:1rem;font-weight:700;margin-bottom:10px;color:var(--gd)}
.feat-card p{font-size:.86rem;color:var(--muted);line-height:1.7}

/* HOW IT WORKS */
.hiw{padding:80px 5%;background:#fff}
.steps{display:grid;grid-template-columns:repeat(4,1fr);gap:22px;max-width:1060px;margin:0 auto;position:relative}
.steps::before{content:'';position:absolute;top:38px;left:12%;right:12%;height:2px;background:linear-gradient(90deg,var(--g),var(--accent));z-index:0}
.step{text-align:center;padding:20px 16px;position:relative;z-index:1}
.step-n{width:76px;height:76px;background:var(--grad);border-radius:50%;display:flex;align-items:center;justify-content:center;font-family:'Fraunces',serif;font-size:1.7rem;font-weight:700;color:#fff;margin:0 auto 18px;box-shadow:0 8px 24px rgba(22,163,74,.32)}
.step h4{font-weight:700;margin-bottom:9px;color:var(--gd)}
.step p{font-size:.84rem;color:var(--muted);line-height:1.6}

/* ABOUT */
.about{padding:80px 5%;background:var(--bg)}
.about-inner{display:grid;grid-template-columns:1fr 1fr;gap:64px;align-items:center;max-width:1160px;margin:0 auto}
.about-img{border-radius:22px;overflow:hidden;box-shadow:0 20px 56px rgba(0,0,0,.12)}
.about-img img{width:100%;height:440px;object-fit:cover;display:block}
.about-txt .sec-tag{text-align:left}
.about-txt h2{font-family:'Fraunces',serif;font-size:2.1rem;font-weight:700;color:var(--gd);margin-bottom:18px;line-height:1.2}
.about-txt p{color:var(--muted);line-height:1.8;margin-bottom:16px;font-size:.95rem}
.about-list{list-style:none;margin-bottom:28px}
.about-list li{display:flex;align-items:flex-start;gap:11px;padding:7px 0;font-size:.92rem}
.about-list li i{color:var(--gl);margin-top:3px;flex-shrink:0}

/* CONTACT */
.contact{padding:80px 5%;background:#fff}
.contact-inner{display:grid;grid-template-columns:1fr 1fr;gap:60px;max-width:1060px;margin:0 auto}
.contact-info h3{font-family:'Fraunces',serif;font-size:1.8rem;color:var(--gd);margin-bottom:17px}
.contact-info p{color:var(--muted);line-height:1.8;margin-bottom:28px;font-size:.93rem}
.c-det{display:flex;align-items:center;gap:13px;margin-bottom:17px;padding:15px;background:var(--bg);border-radius:12px}
.c-det-ico{width:42px;height:42px;background:var(--grad);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;flex-shrink:0}
.contact-form{background:var(--bg);border-radius:18px;padding:34px}
.fg{margin-bottom:17px}
.fl{display:block;font-size:.82rem;font-weight:600;margin-bottom:6px;color:var(--text)}
.fc{width:100%;padding:10px 13px;border:2px solid var(--border);border-radius:9px;font-size:.9rem;font-family:'DM Sans',sans-serif;color:var(--text);background:#fff;outline:none;transition:border-color .2s}
.fc:focus{border-color:var(--g)}
textarea.fc{resize:vertical;min-height:110px}

/* HELP/FAQ */
.help{padding:80px 5%;background:var(--bg)}
.faq-list{max-width:760px;margin:0 auto}
.faq-item{background:#fff;border-radius:13px;margin-bottom:12px;border:1px solid var(--border);overflow:hidden}
.faq-q{padding:18px 22px;font-weight:600;cursor:pointer;display:flex;justify-content:space-between;align-items:center;color:var(--gd);font-size:.93rem;transition:background .2s}
.faq-q:hover{background:rgba(22,163,74,.04)}
.faq-a{padding:0 22px 17px;color:var(--muted);line-height:1.75;font-size:.9rem;display:none}
.faq-item.open .faq-a{display:block}
.faq-item.open .faq-q i{transform:rotate(180deg)}

/* FOOTER */
footer{background:var(--gd);color:rgba(255,255,255,.75);padding:56px 5% 26px}
.foot-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:40px;max-width:1160px;margin:0 auto 36px}
.foot-brand h3{font-family:'Fraunces',serif;font-size:1.3rem;color:#fff;margin-bottom:11px}
.foot-brand p{font-size:.84rem;line-height:1.7}
.foot-col h4{color:#fff;font-weight:700;margin-bottom:14px;font-size:.9rem}
.foot-col a{display:block;color:rgba(255,255,255,.6);text-decoration:none;font-size:.84rem;padding:3px 0;transition:color .2s}
.foot-col a:hover{color:var(--accent-lt,#fcd34d)}
.foot-bottom{border-top:1px solid rgba(255,255,255,.12);padding-top:22px;text-align:center;font-size:.8rem;color:rgba(255,255,255,.4);max-width:1160px;margin:0 auto}

/* MODAL */
.moverlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);backdrop-filter:blur(4px);z-index:1000;align-items:center;justify-content:center}
.moverlay.on{display:flex}
.mbox{background:#fff;border-radius:20px;width:100%;max-width:460px;max-height:92vh;overflow-y:auto;box-shadow:0 30px 80px rgba(0,0,0,.22);animation:slideUp .3s ease}
.mhd{padding:22px 28px;background:var(--grad);color:#fff;display:flex;align-items:center;justify-content:space-between;border-radius:20px 20px 0 0;position:sticky;top:0}
.mhd h3{font-family:'Fraunces',serif;font-size:1.3rem;font-weight:700}
.mhd p{font-size:.82rem;opacity:.85;margin-top:4px}
.mbtn-close{background:rgba(255,255,255,.2);border:none;color:#fff;width:30px;height:30px;border-radius:7px;cursor:pointer;font-size:14px}
.mbd{padding:28px}
.role-tabs{display:flex;gap:7px;margin-bottom:22px;background:var(--bg);padding:6px;border-radius:11px}
.rtab{flex:1;padding:8px 4px;text-align:center;border-radius:8px;cursor:pointer;font-size:.76rem;font-weight:600;color:var(--muted);transition:all .2s;border:none;background:transparent;font-family:'DM Sans',sans-serif}
.rtab.active{background:#fff;color:var(--g);box-shadow:0 2px 8px rgba(0,0,0,.08)}
.err-msg{background:rgba(239,68,68,.07);color:#b91c1c;border:1px solid rgba(239,68,68,.2);padding:11px 14px;border-radius:9px;font-size:.84rem;margin-bottom:14px}

/* ANIMATIONS */
@keyframes fadeUp{from{opacity:0;transform:translateY(28px)}to{opacity:1;transform:translateY(0)}}
@keyframes fadeRight{from{opacity:0;transform:translateX(28px)}to{opacity:1;transform:translateX(0)}}
@keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-11px)}}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.4}}
@keyframes slideUp{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:translateY(0)}}

/* Scroll reveal */
.reveal{opacity:0;transform:translateY(24px);transition:all .6s ease}
.reveal.shown{opacity:1;transform:translateY(0)}

@media(max-width:920px){
  .hero-inner,.about-inner,.contact-inner{grid-template-columns:1fr}
  .portal-grid,.feat-grid{grid-template-columns:1fr 1fr}
  .steps{grid-template-columns:1fr 1fr}.steps::before{display:none}
  .foot-grid{grid-template-columns:1fr 1fr}
  .nav-links{display:none}
  .hero h1{font-size:2.4rem}
  .hero-right{display:none}
}
</style>
</head>
<body style="background-color: greenyellow;">

<!-- NAV -->
<nav id="navbar">
  <a href="index.php" class="nav-brand">
    <div class="nav-logo"><i class="fas fa-heartbeat"></i></div>
    <span class="nav-title">Elder<em>Care</em> Pro</span>
  </a>
  <ul class="nav-links">
    <li><a href="#home">Home</a></li>
    <li><a href="#portals">Portals</a></li>
    <li><a href="#features">Features</a></li>
    <li><a href="#about">About</a></li>
    <li><a href="#help">Help</a></li>
    <li><a href="#contact">Contact</a></li>
  </ul>
  <div class="nav-actions">
    <?php if (loggedIn()): ?>
      <a href="<?= myRole() ?>/dashboard.php" class="btn btn-solid"><i class="fas fa-th-large"></i> My Dashboard</a>
    <?php else: ?>
      <a href="#" class="btn btn-outline" onclick="openM('loginModal')"><i class="fas fa-sign-in-alt"></i> Login</a>
      <a href="#" class="btn btn-solid" onclick="openM('regModal')"><i class="fas fa-user-plus"></i> Register</a>
    <?php endif; ?>
  </div>
</nav>

<!-- HERO -->
<section class="hero" id="home">
  <div class="hero-bg"></div>
  <div class="blob blob1"></div><div class="blob blob2"></div><div class="blob blob3"></div>
  <div class="hero-inner">
    <div>
      <h1>Smarter Care for<br><span>Every Senior</span><br>Who Matters</h1>
      <p class="hero-desc">ElderCare Pro unifies doctors, caregivers and families on one powerful platform — with real-time vitals tracking, intelligent alerts, medication management, and seamless communication.</p>
      <div class="hero-btns">
        <a href="#" class="btn btn-solid btn-lg" onclick="openM('regModal')"><i class="fas fa-rocket"></i> Get Started Free</a>
        <a href="#portals" class="btn btn-outline btn-lg"><i class="fas fa-th-large"></i> View Portals</a>
      </div>
    </div>
    <div class="hero-right">
      <div class="hero-img">
       <img src="assets/images/elder.jpg" alt="ElderCare Pro - Healthcare Management">
      </div>
    </div>
  </div>
</section>

<!-- PORTALS -->
<section class="portals" id="portals">
  <div class="sec-hd">
    <div class="sec-tag">Access Portals</div>
    <h2 class="sec-title">Choose Your Role</h2>
    <p class="sec-desc">Every stakeholder gets a dedicated, role-optimised dashboard tailored to their specific responsibilities.</p>
  </div>
  <div class="portal-grid">
    <a href="admin/dashboard.php" class="p-card pc-admin reveal">
      <div class="p-body">
        <div class="p-icon"><i class="fas fa-shield-alt"></i></div>
        <h3>Administrator</h3>
        <p>Full system oversight, user management, access control, activity logs, and system configuration.</p>
      </div>
      <div class="p-foot"><span><i class="fas fa-lock"></i> Code: ADMIN2024</span><i class="fas fa-arrow-right"></i></div>
    </a>
    <a href="doctor/dashboard.php" class="p-card pc-doctor reveal">
      <div class="p-body">
        <div class="p-icon"><i class="fas fa-user-md"></i></div>
        <h3>Doctor</h3>
        <p>Monitor all patients, review vitals, prescribe treatments, view analytics with charts and manage medications.</p>
      </div>
      <div class="p-foot"><span><i class="fas fa-key"></i> Code: DOC2024</span><i class="fas fa-arrow-right"></i></div>
    </a>
    <a href="caregiver/dashboard.php" class="p-card pc-caregiver reveal">
      <div class="p-body">
        <div class="p-icon"><i class="fas fa-hands-helping"></i></div>
        <h3>Caregiver</h3>
        <p>Record daily vitals and progress notes, administer medications, and communicate with the medical team.</p>
      </div>
      <div class="p-foot"><span><i class="fas fa-key"></i> Code: CARE2024</span><i class="fas fa-arrow-right"></i></div>
    </a>
    <a href="family/dashboard.php" class="p-card pc-family reveal">
      <div class="p-body">
        <div class="p-icon"><i class="fas fa-home"></i></div>
        <h3>Family Member</h3>
        <p>View your loved one's health status, daily reports, medications, appointments and contact the care team.</p>
      </div>
      <div class="p-foot"><span><i class="fas fa-user-plus"></i> Free Registration</span><i class="fas fa-arrow-right"></i></div>
    </a>
  </div>
</section>

<!-- FEATURES -->
<section class="features" id="features">
  <div class="sec-hd">
    <div class="sec-tag">System Features</div>
    <h2 class="sec-title">Everything You Need</h2>
    <p class="sec-desc">A complete digital care ecosystem designed to transform fragmented elderly care into seamless, intelligent management.</p>
  </div>
  <div class="feat-grid">
    <?php
    $feats = [
      ['fa-chart-line','rgba(22,163,74,.1)','#16a34a','Real-Time Vital Monitoring','Track BP, heart rate, glucose, temperature and oxygen saturation with automatic threshold-based alerts.'],
      ['fa-bell','rgba(239,68,68,.1)','#ef4444','Intelligent Alert System','Automated critical, high, medium and low severity alerts triggered the moment vitals deviate from normal ranges.'],
      ['fa-comments','rgba(59,130,246,.1)','#3b82f6','Built-in Messaging System','Secure real-time chat between doctors, caregivers and family members — all within one unified platform.'],
      ['fa-pills','rgba(245,158,11,.1)','#d97706','Medication Management','Full prescription lifecycle: prescribe, schedule, track administration, and monitor adherence for every patient.'],
      ['fa-chart-bar','rgba(139,92,246,.1)','#7c3aed','Visual Analytics & Charts','Interactive line graphs, bar charts and pie charts showing health trends over 7, 30, 90 and 180 day periods.'],
      ['fa-file-medical','rgba(15,118,110,.1)','#0f766e','Automated Health Reports','Generate comprehensive health summary reports covering vitals, medications and progress notes for any period.'],
      ['fa-utensils','rgba(22,163,74,.1)','#16a34a','Personalised Meal Plans','Dietary plans tailored to each patient\'s conditions — diabetic, cardiac, respiratory and other specific needs.'],
      ['fa-calendar-check','rgba(249,115,22,.1)','#f97316','Appointment Scheduling','Schedule, manage and track medical appointments with type classification and status tracking.'],
      ['fa-user-shield','rgba(59,130,246,.1)','#2563eb','Role-Based Security','Enterprise-grade access control ensuring every user sees only the data relevant to their specific role.'],
    ];
    foreach ($feats as [$ico,$bg,$clr,$title,$desc]): ?>
    <div class="feat-card reveal">
      <div class="feat-ico" style="background:<?=$bg?>;color:<?=$clr?>"><i class="fas <?=$ico?>"></i></div>
      <h4><?=$title?></h4>
      <p><?=$desc?></p>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="hiw">
  <div class="sec-hd">
    <div class="sec-tag">How It Works</div>
    <h2 class="sec-title">Simple. Powerful. Effective.</h2>
  </div>
  <div class="steps">
    <div class="step reveal"><div class="step-n">1</div><h4>Register &amp; Login</h4><p>Create your account with the appropriate role access code and secure your identity.</p></div>
    <div class="step reveal"><div class="step-n">2</div><h4>Setup Patients</h4><p>Doctors register elderly patients with full medical history, conditions and assign care teams.</p></div>
    <div class="step reveal"><div class="step-n">3</div><h4>Monitor &amp; Alert</h4><p>Caregivers record daily vitals; the system analyses data and fires intelligent alerts instantly.</p></div>
    <div class="step reveal"><div class="step-n">4</div><h4>Treat &amp; Report</h4><p>Doctors prescribe treatments based on real-time data while families stay informed via reports.</p></div>
  </div>
</section>

<!-- ABOUT -->
<section class="about" id="about">
  <div class="about-inner">
    <div class="about-img reveal">
      <img src="assets/images/hero.jpg" alt="ElderCare Pro - Healthcare Management">
    </div>
    <div class="about-txt reveal">
      <div class="sec-tag">About This System</div>
      <h2>Built for Kenya's Growing Elderly Population</h2>
      <p>ElderCare Pro was developed as a capstone project at <strong>Meru University of Science and Technology</strong> by <strong>Lilian Jerono</strong> (CT203/109369/22), addressing critical gaps in elderly healthcare management across Kenya.</p>
      <p>The system bridges the divide between fragmented manual care and modern digital health management — providing an affordable, accessible solution tailored to the Kenyan healthcare context under the supervision of Mwenda Gichuru.</p>
      <ul class="about-list">
        <li><i class="fas fa-check-circle"></i> Built with Agile Software Development Methodology</li>
        <li><i class="fas fa-check-circle"></i> Aligned with Kenya Data Protection Act (2019)</li>
        <li><i class="fas fa-check-circle"></i> Three-tier architecture for scalability &amp; security</li>
        <li><i class="fas fa-check-circle"></i> Threshold &amp; trend-based abnormality detection</li>
        <li><i class="fas fa-check-circle"></i> Designed for resource-constrained environments</li>
      </ul>
      <a href="#contact" class="btn btn-solid"><i class="fas fa-envelope"></i> Contact Us</a>
    </div>
  </div>
</section>

<!-- HELP / FAQ -->
<section class="help" id="help">
  <div class="sec-hd">
    <div class="sec-tag">Help Center</div>
    <h2 class="sec-title">Frequently Asked Questions</h2>
  </div>
  <div class="faq-list">
    <?php
    $faqs = [
      ['What are the default login credentials?','Default password for all demo accounts is <b>Password@123</b>. Emails: admin@eldercare.com, doctor@eldercare.com, caregiver@eldercare.com, family@eldercare.com. Access codes are shown on each portal card above.'],
      ['What are the role access codes?','Admin: <b>ADMIN2024</b> | Doctor: <b>DOC2024</b> | Caregiver: <b>CARE2024</b>. Family members register without an access code. These codes must be entered during registration to verify your role.'],
      ['How does the alert system work?','When a caregiver records vital signs, the system automatically compares them against established medical thresholds. Any deviation triggers an alert classified as Low, Medium, High or Critical — visible to the doctor immediately.'],
      ['Can family members see health data?','Yes. Family members register an account and are linked to their elderly relative by the doctor or administrator. They can view health summaries, vitals, medications and communicate with the care team.'],
      ['How do I set up XAMPP to run this?','Import the database.sql file via phpMyAdmin, place the elderly_care folder in your htdocs directory, start Apache and MySQL in XAMPP, then visit http://localhost/elderly_care/ in your browser.'],
      ['Is patient data secure?','Yes. All passwords are bcrypt-hashed, sessions are used for authentication, access is strictly role-based, inputs are sanitised to prevent SQL injection, and each user can only access data relevant to their role.'],
    ];
    foreach ($faqs as [$q,$a]): ?>
    <div class="faq-item" onclick="this.classList.toggle('open')">
      <div class="faq-q"><span><?=$q?></span><i class="fas fa-chevron-down"></i></div>
      <div class="faq-a"><?=$a?></div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- CONTACT -->
<section class="contact" id="contact">
  <div class="sec-hd">
    <div class="sec-tag">Get In Touch</div>
    <h2 class="sec-title">Contact Us</h2>
  </div>
  <div class="contact-inner">
    <div>
      <h3>We're Here to Help</h3>
      <p>Questions about ElderCare Pro? Our support team is ready to help with system setup, technical issues or general enquiries about the platform.</p>
      <div class="c-det"><div class="c-det-ico"><i class="fas fa-map-marker-alt"></i></div><div><strong>Meru University of Science &amp; Technology</strong><div style="font-size:.84rem;color:var(--muted)">P.O. Box 972-60200, Meru, Kenya</div></div></div>
      <div class="c-det"><div class="c-det-ico"><i class="fas fa-envelope"></i></div><div><strong>Email Support</strong><div style="font-size:.84rem;color:var(--muted)">support@eldercare.must.ac.ke</div></div></div>
      <div class="c-det"><div class="c-det-ico"><i class="fas fa-phone"></i></div><div><strong>Phone</strong><div style="font-size:.84rem;color:var(--muted)">+254 700 000 000</div></div></div>
    </div>
    <div class="contact-form">
      <div class="fg"><label class="fl">Full Name</label><input type="text" class="fc" placeholder="Your full name"></div>
      <div class="fg"><label class="fl">Email Address</label><input type="email" class="fc" placeholder="your@email.com"></div>
      <div class="fg"><label class="fl">Subject</label><input type="text" class="fc" placeholder="How can we help?"></div>
      <div class="fg"><label class="fl">Message</label><textarea class="fc" placeholder="Your message..."></textarea></div>
      <button class="btn btn-solid" style="width:100%;justify-content:center" onclick="alert('Message sent! We\'ll respond within 24 hours.')"><i class="fas fa-paper-plane"></i> Send Message</button>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer>
  <div class="foot-grid">
    <div class="foot-brand">
      <h3>ElderCare Pro</h3>
      <p>An intelligent elderly care management system developed at Meru University of Science and Technology. Transforming elderly care in Kenya through digital innovation.</p>
    </div>
    <div class="foot-col"><h4>Portals</h4><a href="admin/dashboard.php">Administrator</a><a href="doctor/dashboard.php">Doctor</a><a href="caregiver/dashboard.php">Caregiver</a><a href="family/dashboard.php">Family Member</a></div>
    <div class="foot-col"><h4>System</h4><a href="#features">Features</a><a href="#about">About</a><a href="#help">Help / FAQ</a><a href="#contact">Contact</a></div>
    <div class="foot-col"><h4>Access Codes</h4><a href="#">Admin: ADMIN2024</a><a href="#">Doctor: DOC2024</a><a href="#">Caregiver: CARE2024</a><a href="#">Family: Free</a></div>
  </div>
  <div class="foot-bottom">&copy; 2024 ElderCare Pro &bull; Meru University of Science and Technology &bull; Lilian Jerono (CT203/109369/22)</div>
</footer>

<!-- LOGIN MODAL -->
<div class="moverlay" id="loginModal">
  <div class="mbox">
    <div class="mhd">
      <div><h3><i class="fas fa-sign-in-alt"></i> Sign In</h3><p>Welcome back to ElderCare Pro</p></div>
      <button class="mbtn-close" onclick="closeM('loginModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="mbd">
      <?php if ($err && $err !== 'unauthorized'): ?><div class="err-msg"><i class="fas fa-exclamation-circle"></i> <?= $errMsgs[$err] ?? 'An error occurred.' ?></div><?php endif; ?>
      <div class="role-tabs">
        <button class="rtab active" onclick="setRole('login','admin',this)"><i class="fas fa-shield-alt"></i> Admin</button>
        <button class="rtab" onclick="setRole('login','doctor',this)"><i class="fas fa-user-md"></i> Doctor</button>
        <button class="rtab" onclick="setRole('login','caregiver',this)"><i class="fas fa-hands-helping"></i> Caregiver</button>
        <button class="rtab" onclick="setRole('login','family',this)"><i class="fas fa-home"></i> Family</button>
      </div>
      <form action="auth/login.php" method="POST">
        <input type="hidden" name="role" id="loginRole" value="admin">
        <div class="fg"><label class="fl">Email Address</label><input type="email" name="email" class="fc" placeholder="Enter your email" required></div>
        <div class="fg"><label class="fl">Password</label><input type="password" name="password" class="fc" placeholder="Enter your password" required></div>
        <button type="submit" class="btn btn-solid" style="width:100%;justify-content:center;padding:13px"><i class="fas fa-sign-in-alt"></i> Sign In</button>
      </form>
      <p style="text-align:center;margin-top:16px;font-size:.84rem;color:var(--muted)">No account? <a href="#" onclick="switchM('loginModal','regModal')" style="color:var(--g);font-weight:700">Register here</a></p>
    </div>
  </div>
</div>

<!-- REGISTER MODAL -->
<div class="moverlay" id="regModal">
  <div class="mbox">
    <div class="mhd">
      <div><h3><i class="fas fa-user-plus"></i> Create Account</h3><p>Join ElderCare Pro today</p></div>
      <button class="mbtn-close" onclick="closeM('regModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="mbd">
      <div class="role-tabs">
        <button class="rtab active" onclick="setRole('reg','admin',this)"><i class="fas fa-shield-alt"></i> Admin</button>
        <button class="rtab" onclick="setRole('reg','doctor',this)"><i class="fas fa-user-md"></i> Doctor</button>
        <button class="rtab" onclick="setRole('reg','caregiver',this)"><i class="fas fa-hands-helping"></i> Caregiver</button>
        <button class="rtab" onclick="setRole('reg','family',this)"><i class="fas fa-home"></i> Family</button>
      </div>
      <form action="auth/register.php" method="POST">
        <input type="hidden" name="role" id="regRole" value="admin">
        <div class="fg"><label class="fl">Full Name</label><input type="text" name="full_name" class="fc" placeholder="Your full name" required></div>
        <div class="fg"><label class="fl">Email Address</label><input type="email" name="email" class="fc" placeholder="your@email.com" required></div>
        <div class="fg"><label class="fl">Phone Number</label><input type="text" name="phone" class="fc" placeholder="+254..."></div>
        <div class="fg" id="specGroup" style="display:none"><label class="fl">Specialization</label><input type="text" name="specialization" class="fc" placeholder="e.g. Geriatric Medicine"></div>
        <div class="fg" id="codeGroup"><label class="fl">Access Code <span style="color:#ef4444">*</span></label><input type="text" name="access_code" id="regCode" class="fc" placeholder="Enter role access code" required><small style="color:var(--muted);font-size:.75rem">Admin: ADMIN2024 | Doctor: DOC2024 | Caregiver: CARE2024</small></div>
        <div class="fg"><label class="fl">Password</label><input type="password" name="password" id="regPassword" class="fc" placeholder="Min. 8 characters" required><small style="color:var(--muted);font-size:.75rem">Min 8 chars — must include uppercase, lowercase, number &amp; special character.</small></div>
        <button type="submit" class="btn btn-solid" style="width:100%;justify-content:center;padding:13px"><i class="fas fa-user-plus"></i> Create Account</button>
      </form>
      <p style="text-align:center;margin-top:16px;font-size:.84rem;color:var(--muted)">Already have an account? <a href="#" onclick="switchM('regModal','loginModal')" style="color:var(--g);font-weight:700">Sign in</a></p>
    </div>
  </div>
</div>

<?php if ($err === 'unauthorized'): ?>
<script>document.addEventListener('DOMContentLoaded',()=>{document.getElementById('loginModal').classList.add('on')})</script>
<?php endif; ?>
<?php if ($err && $err !== 'unauthorized'): ?>
<script>document.addEventListener('DOMContentLoaded',()=>{document.getElementById('loginModal').classList.add('on')})</script>
<?php endif; ?>

<script>
// Register password validation
document.querySelector('#regModal form').addEventListener('submit', function(e) {
  const pw = document.getElementById('regPassword').value;
  if (pw.length < 8) { e.preventDefault(); alert('Password must be at least 8 characters.'); return; }
  if (!/[A-Z]/.test(pw)) { e.preventDefault(); alert('Password must contain at least one uppercase letter.'); return; }
  if (!/[a-z]/.test(pw)) { e.preventDefault(); alert('Password must contain at least one lowercase letter.'); return; }
  if (!/[0-9]/.test(pw)) { e.preventDefault(); alert('Password must contain at least one number.'); return; }
  if (!/[\W_]/.test(pw)) { e.preventDefault(); alert('Password must contain at least one special character (e.g. @, #, $, !).'); return; }
});

// Navbar scroll
window.addEventListener('scroll',()=>document.getElementById('navbar').classList.toggle('scrolled',scrollY>30));

// Smooth scroll
document.querySelectorAll('a[href^="#"]').forEach(a=>{
  a.addEventListener('click',e=>{const t=document.querySelector(a.getAttribute('href'));if(t){e.preventDefault();t.scrollIntoView({behavior:'smooth',block:'start'})}});
});

// Modal helpers
function openM(id){document.getElementById(id).classList.add('on')}
function closeM(id){document.getElementById(id).classList.remove('on')}
function switchM(a,b){closeM(a);openM(b)}
document.querySelectorAll('.moverlay').forEach(o=>o.addEventListener('click',e=>{if(e.target===o)o.classList.remove('on')}));

// Role tab switching
function setRole(form,role,btn){
  document.getElementById(form+'Role').value=role;
  btn.closest('.role-tabs').querySelectorAll('.rtab').forEach(t=>t.classList.remove('active'));
  btn.classList.add('active');
  if(form==='reg'){
    document.getElementById('codeGroup').style.display=role==='family'?'none':'block';
    document.getElementById('regCode').required=role!=='family';
    document.getElementById('specGroup').style.display=role==='doctor'?'block':'none';
  }
}

// Scroll reveal
const ro=new IntersectionObserver(entries=>entries.forEach(e=>{if(e.isIntersecting)e.target.classList.add('shown')}),{threshold:.1});
document.querySelectorAll('.reveal').forEach(el=>ro.observe(el));
</script>
</body>
</html>