<?php
// ================================================
// ELDERLY CARE MANAGEMENT SYSTEM - Config UPDATED
// ================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'elderly_care_db');
define('ADMIN_CODE',    'ADMIN2024');
define('DOCTOR_CODE',   'DOC2024');
define('CAREGIVER_CODE','CARE2024');
define('BASE_URL', 'http://localhost/elderly_care/');
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
define('UPLOAD_URL',  BASE_URL . 'assets/uploads/');

if (session_status() === PHP_SESSION_NONE) session_start();

function db() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) die('<div style="padding:40px;background:#fee;color:#c00"><h2>DB Error</h2><pre>'.$conn->connect_error.'</pre></div>');
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}
function requireLogin() { if (!isset($_SESSION['uid'])) { header('Location: '.BASE_URL.'index.php'); exit; } }
function requireRole($role) { requireLogin(); if ($_SESSION['role'] !== $role) { header('Location: '.BASE_URL.'index.php?err=unauthorized'); exit; } }
function loggedIn()  { return isset($_SESSION['uid']); }
function myId()      { return (int)($_SESSION['uid']  ?? 0); }
function myRole()    { return $_SESSION['role'] ?? ''; }
function myName()    { return $_SESSION['name'] ?? ''; }
function clean($v)   { return htmlspecialchars(strip_tags(trim($v ?? ''))); }
function fDate($d, $fmt='M d, Y') { return $d ? date($fmt, strtotime($d)) : '—'; }
function age($dob)   { return (int) date_diff(date_create($dob), date_create('today'))->y; }
function sevColor($s){ return match($s){'critical'=>'#ef4444','high'=>'#f97316','medium'=>'#eab308','low'=>'#22c55e',default=>'#64748b'}; }
function statusBadge($s){ return match($s){'Critical'=>'badge-danger','Stable'=>'badge-success','Active'=>'badge-info','Discharged'=>'badge-secondary',default=>'badge-secondary'}; }
function logAct($uid,$action,$detail='') { try { $db=db(); $ip=$_SERVER['REMOTE_ADDR']??'unknown'; $st=$db->prepare("INSERT INTO activity_logs (user_id,action,details,ip_address) VALUES (?,?,?,?)"); $st->bind_param('isss',$uid,$action,$detail,$ip); $st->execute(); } catch(Exception $e){} }
function unreadMsgs($uid) { $r=db()->query("SELECT COUNT(*) c FROM messages WHERE receiver_id=$uid AND is_read=0"); return $r?(int)$r->fetch_assoc()['c']:0; }
function unreadAlerts($uid,$role) { if($role==='doctor'){$r=db()->query("SELECT COUNT(*) c FROM alerts a JOIN elderly e ON a.elderly_id=e.id WHERE e.assigned_doctor_id=$uid AND a.is_read=0 AND a.is_resolved=0");}elseif($role==='admin'){$r=db()->query("SELECT COUNT(*) c FROM alerts WHERE is_read=0 AND is_resolved=0");}else return 0; return $r?(int)$r->fetch_assoc()['c']:0; }
function isDark()    { return (bool)($_SESSION['dark_mode'] ?? 0); }
function calcBMI($w,$h) { if(!$w||!$h||$h<=0) return null; $hm=$h/100; return round($w/($hm*$hm),1); }
function bmiCategory($b) { if($b===null)return '—'; if($b<18.5)return 'Underweight'; if($b<25)return 'Normal'; if($b<30)return 'Overweight'; return 'Obese'; }
function bmiColor($b) { if($b===null)return '#64748b'; if($b<18.5)return '#3b82f6'; if($b<25)return '#16a34a'; if($b<30)return '#f59e0b'; return '#ef4444'; }

function canDo($key) {
    $role=myRole(); if($role==='admin') return true;
    $r=db()->query("SELECT is_enabled FROM role_permissions WHERE role='$role' AND permission_key='".addslashes($key)."' LIMIT 1");
    if(!$r||!($row=$r->fetch_assoc())) return true;
    return (bool)$row['is_enabled'];
}
function getSetting($key) {
    $r=db()->query("SELECT setting_value FROM system_settings WHERE setting_key='".addslashes($key)."' LIMIT 1");
    return ($r&&$row=$r->fetch_assoc())?$row['setting_value']:null;
}
function handleUpload($file,$subdir='misc') {
    if(!isset($file['tmp_name'])||empty($file['tmp_name'])) return null;
    $dir=UPLOAD_PATH.$subdir.'/';
    if(!is_dir($dir)) mkdir($dir,0755,true);
    $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
    $allowed=['jpg','jpeg','png','gif','pdf','doc','docx','txt'];
    if(!in_array($ext,$allowed)) return null;
    $name=uniqid().'_'.time().'.'.$ext;
    if(move_uploaded_file($file['tmp_name'],$dir.$name)) return $subdir.'/'.$name;
    return null;
}
function emailTemplate($title,$body) {
    return "<!DOCTYPE html><html><body style='font-family:sans-serif;background:#f1f5f2;padding:30px'><div style='max-width:600px;margin:0 auto;background:#fff;border-radius:14px;overflow:hidden;border:1px solid #d1e0d5'><div style='background:linear-gradient(135deg,#16a34a,#0f766e);padding:24px 28px'><h2 style='color:#fff;margin:0'>&#x1F3E5; ElderCare Pro</h2><p style='color:rgba(255,255,255,.75);margin:5px 0 0;font-size:.85rem'>{$title}</p></div><div style='padding:28px'>{$body}</div><div style='padding:16px 28px;background:#f8faf9;border-top:1px solid #d1e0d5;font-size:.78rem;color:#5a7a65'>Automated message from ElderCare Pro. Do not reply.</div></div></body></html>";
}
function sendMail($to,$subject,$body) {
    $from=getSetting('smtp_user')?:'noreply@eldercare.local';
    $fromName=getSetting('smtp_from_name')?:'ElderCare Pro';
    $headers="MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: {$fromName} <{$from}>\r\n";
    return @mail($to,$subject,$body,$headers);
}
function sendAlertEmail($elderly_id,$alerts) {
    if(!getSetting('email_alerts_enabled')) return;
    $db=db();
    $el=$db->query("SELECT e.*,u.email,u.notify_alerts FROM elderly e JOIN users u ON e.assigned_doctor_id=u.id WHERE e.id=$elderly_id LIMIT 1")->fetch_assoc();
    if(!$el||!$el['notify_alerts']) return;
    $list=implode('',array_map(fn($a)=>"<li><strong style='color:#ef4444'>{$a[0]}</strong>: {$a[2]}</li>",$alerts));
    $body="<h3>Critical Alert: {$el['full_name']}</h3><ul>{$list}</ul><a href='".BASE_URL."doctor/patients.php' style='display:inline-block;background:#16a34a;color:#fff;padding:10px 22px;border-radius:8px;text-decoration:none;margin-top:10px'>View Patient</a>";
    sendMail($el['email'],"Critical Alert: {$el['full_name']}",emailTemplate("Health Alert",$body));
}
function sendAppointmentReminder($appt_id) {
    if(!getSetting('email_appointments_enabled')) return;
    $db=db();
    $ap=$db->query("SELECT ap.*,e.full_name pname,u.email dname,f.email femail,f.notify_appointments fnotify,c.email cemail,c.notify_appointments cnotify FROM appointments ap JOIN elderly e ON ap.elderly_id=e.id JOIN users u ON ap.doctor_id=u.id LEFT JOIN users f ON e.family_user_id=f.id LEFT JOIN users c ON e.assigned_caregiver_id=c.id WHERE ap.id=$appt_id LIMIT 1")->fetch_assoc();
    if(!$ap) return;
    $dt=date('l, F j, Y \a\t h:i A',strtotime($ap['appointment_datetime']));
    $body="<h3>Appointment Reminder</h3><p><strong>Patient:</strong> {$ap['pname']}</p><p><strong>Appointment:</strong> {$ap['title']}</p><p><strong>Date:</strong> <span style='color:#3b82f6'>{$dt}</span></p>";
    $html=emailTemplate("Appointment Reminder",$body);
    sendMail($ap['email'],"Appointment Reminder: {$ap['pname']}",$html);
    if($ap['femail']&&$ap['fnotify']) sendMail($ap['femail'],"Appointment Reminder: {$ap['pname']}",$html);
    if($ap['cemail']&&$ap['cnotify']) sendMail($ap['cemail'],"Appointment Reminder: {$ap['pname']}",$html);
    $db->query("UPDATE appointments SET reminder_sent=1 WHERE id=$appt_id");
}
function checkVitals($eid,$vid,$data) {
    $db=db(); $a=[];
    $s=$data['bp_sys']??0; $d=$data['bp_dia']??0; $hr=$data['hr']??0;
    $gl=$data['gl']??0; $tm=$data['temp']??0; $o2=$data['o2']??0;
    if($s>160||$d>100)     $a[]=['Hypertensive Crisis','critical',"BP {$s}/{$d} mmHg - critically elevated!"];
    elseif($s>140||$d>90)  $a[]=['High Blood Pressure','high',"BP {$s}/{$d} mmHg - elevated above normal"];
    elseif($s<90&&$s>0)    $a[]=['Low Blood Pressure','high',"BP {$s}/{$d} mmHg - below normal range"];
    if($hr>120)            $a[]=['Severe Tachycardia','critical',"Heart rate {$hr} bpm - critically high!"];
    elseif($hr>100)        $a[]=['High Heart Rate','medium',"Heart rate {$hr} bpm - above normal"];
    elseif($hr<50&&$hr>0)  $a[]=['Low Heart Rate','high',"Heart rate {$hr} bpm - dangerously low"];
    if($gl>200)            $a[]=['Severe Hyperglycemia','critical',"Glucose {$gl} mg/dL - dangerously high!"];
    elseif($gl>140)        $a[]=['High Blood Glucose','medium',"Glucose {$gl} mg/dL - above normal (70-140)"];
    elseif($gl<70&&$gl>0)  $a[]=['Hypoglycemia','critical',"Glucose {$gl} mg/dL - critically low!"];
    if($tm>38.5)           $a[]=['High Fever','high',"Temperature {$tm}°C - high fever"];
    elseif($tm>37.5)       $a[]=['Fever','medium',"Temperature {$tm}°C - above normal"];
    elseif($tm<36.0&&$tm>0)$a[]=['Hypothermia','high',"Temperature {$tm}°C - below normal"];
    if($o2<90&&$o2>0)      $a[]=['Critical Low O₂','critical',"Oxygen {$o2}% - critically low!"];
    elseif($o2<95&&$o2>0)  $a[]=['Low Oxygen Saturation','high',"Oxygen {$o2}% - below safe range"];
    foreach($a as [$type,$sev,$msg]) { $st=$db->prepare("INSERT INTO alerts (elderly_id,vital_id,alert_type,severity,message) VALUES (?,?,?,?,?)"); $st->bind_param('iisss',$eid,$vid,$type,$sev,$msg); $st->execute(); }
    if(!empty($a)&&in_array('critical',array_column($a,1))) sendAlertEmail($eid,$a);
    return count($a);
}
function runBackup() {
    $dir=__DIR__.'/../'.(getSetting('backup_path')?:'backups/');
    if(!is_dir($dir)) mkdir($dir,0755,true);
    $fname=$dir.'backup_'.date('Y-m-d_H-i-s').'.sql';
    $pw=DB_PASS?'--password='.escapeshellarg(DB_PASS):'';
    $cmd=sprintf('mysqldump --host=%s --user=%s %s %s > %s 2>&1',escapeshellarg(DB_HOST),escapeshellarg(DB_USER),$pw,escapeshellarg(DB_NAME),escapeshellarg($fname));
    exec($cmd,$out,$ret);
    if($ret===0){ db()->query("UPDATE system_settings SET setting_value='".date('Y-m-d H:i:s')."' WHERE setting_key='backup_last_run'"); return ['success'=>true,'file'=>basename($fname),'size'=>filesize($fname)]; }
    return ['success'=>false,'error'=>implode("\n",$out)];
}

// Language support
$_LANG_DATA = [];
function loadLang($lang='en') { global $_LANG_DATA; $f=__DIR__.'/../lang/'.$lang.'.php'; if(file_exists($f)) $_LANG_DATA=include $f; }
function t($key) { global $_LANG_DATA; return $_LANG_DATA[$key]??$key; }
if(isset($_SESSION['uid'])) loadLang($_SESSION['lang']??'en');