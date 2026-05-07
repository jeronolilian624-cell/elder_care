<?php
require_once '../includes/config.php';
requireRole('admin');
$db=db();
$type=$_GET['type']??'patients';

function csvRow($arr){ return implode(',',array_map(fn($v)=>'"'.str_replace('"','""',$v).'"',$arr))."\n"; }

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="eldercare_'.$type.'_'.date('Y-m-d').'.csv"');
$out=fopen('php://output','w');

if($type==='patients'){
    fwrite($out,csvRow(['ID','Full Name','DOB','Age','Gender','Blood Type','Room','Admission','Status','Doctor','Caregiver','Medical Conditions','Allergies']));
    $r=$db->query("SELECT e.*,d.full_name dname,c.full_name cname FROM elderly e LEFT JOIN users d ON e.assigned_doctor_id=d.id LEFT JOIN users c ON e.assigned_caregiver_id=c.id ORDER BY e.full_name");
    while($row=$r->fetch_assoc()) fwrite($out,csvRow([$row['id'],$row['full_name'],$row['date_of_birth'],age($row['date_of_birth']),$row['gender'],$row['blood_type']??'',$row['room_number']??'',$row['admission_date']??'',$row['status'],$row['dname']??'',$row['cname']??'',$row['medical_conditions']??'',$row['allergies']??'']));
}
elseif($type==='vitals'){
    fwrite($out,csvRow(['ID','Patient','BP Sys','BP Dia','Heart Rate','Glucose','Temperature','O2 Sat','Weight','Alert Level','Recorded At']));
    $r=$db->query("SELECT v.*,e.full_name pname FROM vitals v JOIN elderly e ON v.elderly_id=e.id ORDER BY v.recorded_at DESC");
    while($row=$r->fetch_assoc()) fwrite($out,csvRow([$row['id'],$row['pname'],$row['bp_systolic']??'',$row['bp_diastolic']??'',$row['heart_rate']??'',$row['glucose_level']??'',$row['temperature']??'',$row['oxygen_saturation']??'',$row['weight']??'',$row['alert_level'],$row['recorded_at']]));
}
elseif($type==='medications'){
    fwrite($out,csvRow(['ID','Patient','Medication','Dosage','Frequency','Route','Start Date','End Date','Active','Prescribed By']));
    $r=$db->query("SELECT m.*,e.full_name pname,u.full_name dname FROM medications m JOIN elderly e ON m.elderly_id=e.id JOIN users u ON m.prescribed_by=u.id ORDER BY e.full_name");
    while($row=$r->fetch_assoc()) fwrite($out,csvRow([$row['id'],$row['pname'],$row['name'],$row['dosage']??'',$row['frequency']??'',$row['route'],$row['start_date']??'',$row['end_date']??'',$row['is_active']?'Yes':'No',$row['dname']]));
}
elseif($type==='appointments'){
    fwrite($out,csvRow(['ID','Patient','Doctor','Title','Date & Time','Type','Status','Duration','Outcome']));
    $r=$db->query("SELECT ap.*,e.full_name pname,u.full_name dname FROM appointments ap JOIN elderly e ON ap.elderly_id=e.id JOIN users u ON ap.doctor_id=u.id ORDER BY ap.appointment_datetime DESC");
    while($row=$r->fetch_assoc()) fwrite($out,csvRow([$row['id'],$row['pname'],$row['dname'],$row['title'],$row['appointment_datetime'],$row['type'],$row['status'],$row['duration_mins'].' mins',$row['outcome']??'']));
}
elseif($type==='doctor_performance'){
    fwrite($out,csvRow(['Doctor','Email','Specialization','Patients','Completed Appts','Pending Alerts','Resolved Alerts','Treatments','Last Login']));
    $r=$db->query("SELECT u.id,u.full_name,u.email,u.specialization,u.last_login,(SELECT COUNT(*) FROM elderly e WHERE e.assigned_doctor_id=u.id) pc,(SELECT COUNT(*) FROM appointments a WHERE a.doctor_id=u.id AND a.status='Completed') ca,(SELECT COUNT(*) FROM alerts al JOIN elderly e2 ON al.elderly_id=e2.id WHERE e2.assigned_doctor_id=u.id AND al.is_resolved=0) pa,(SELECT COUNT(*) FROM alerts al2 JOIN elderly e3 ON al2.elderly_id=e3.id WHERE e3.assigned_doctor_id=u.id AND al2.is_resolved=1) ra,(SELECT COUNT(*) FROM treatments t WHERE t.doctor_id=u.id) tc FROM users u WHERE u.role='doctor' ORDER BY u.full_name");
    while($row=$r->fetch_assoc()) fwrite($out,csvRow([$row['full_name'],$row['email'],$row['specialization']??'',$row['pc'],$row['ca'],$row['pa'],$row['ra'],$row['tc'],$row['last_login']??'Never']));
}
elseif($type==='users'){
    fwrite($out,csvRow(['ID','Full Name','Email','Role','Phone','Active','Created At','Last Login']));
    $r=$db->query("SELECT id,full_name,email,role,phone,is_active,created_at,last_login FROM users ORDER BY role,full_name");
    while($row=$r->fetch_assoc()) fwrite($out,csvRow([$row['id'],$row['full_name'],$row['email'],$row['role'],$row['phone']??'',$row['is_active']?'Yes':'No',$row['created_at'],$row['last_login']??'Never']));
}

fclose($out); exit;
