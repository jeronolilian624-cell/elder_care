<?php
require_once '../includes/config.php';
requireRole('doctor');
$db=db(); $uid=myId();
$pageTitle='Register New Patient';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $name=clean($_POST['full_name']); $dob=$_POST['dob']; $gender=$_POST['gender'];
    $blood=$_POST['blood_type']; $addr=clean($_POST['address']); $room=clean($_POST['room_number']);
    $adm=$_POST['admission_date']; $cond=clean($_POST['medical_conditions']); $allerg=clean($_POST['allergies']);
    $ec_name=clean($_POST['ec_name']); $ec_phone=clean($_POST['ec_phone']);
    $cg=(int)$_POST['caregiver_id']; $fam=$_POST['family_user_id']?:(null);
    $wt=$_POST['weight']??null; $ht=$_POST['height']??null;

    $photo=null;
    if(!empty($_FILES['profile_photo']['tmp_name'])) $photo=handleUpload($_FILES['profile_photo'],'patients');

    $st=$db->prepare("INSERT INTO elderly (full_name,date_of_birth,gender,blood_type,address,room_number,admission_date,medical_conditions,allergies,emergency_contact_name,emergency_contact_phone,assigned_doctor_id,assigned_caregiver_id,family_user_id,weight,height,profile_photo) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $st->bind_param('sssssssssssiiidds',$name,$dob,$gender,$blood,$addr,$room,$adm,$cond,$allerg,$ec_name,$ec_phone,$uid,$cg,$fam,$wt,$ht,$photo);
    $st->execute();
    $new_eid=$db->insert_id;
    logAct($uid,'Patient Registered',"Elderly: $name");
    header("Location: patient_detail.php?id=$new_eid&msg=Patient+registered+successfully&t=ok"); exit;
}

$caregivers=$db->query("SELECT id,full_name FROM users WHERE role='caregiver' AND is_active=1 ORDER BY full_name");
$family_users=$db->query("SELECT id,full_name,email FROM users WHERE role='family' AND is_active=1 ORDER BY full_name");
include '../includes/head.php';
?>
<div style="max-width:820px">
<div style="margin-bottom:22px"><h3 style="font-family:'Fraunces',serif;font-size:1.3rem">Register New Patient</h3><p style="color:var(--muted);font-size:.84rem">Fill in the patient's personal and medical details</p></div>

<form method="POST" enctype="multipart/form-data">
<!-- Photo upload -->
<div class="card mb22">
    <div class="card-hd"><h3><i class="fas fa-camera"></i> Patient Photo</h3></div>
    <div class="card-bd" style="display:flex;align-items:center;gap:22px">
        <div id="photoPreview" style="width:90px;height:90px;border-radius:16px;background:linear-gradient(135deg,#16a34a,#0f766e);display:flex;align-items:center;justify-content:center;color:#fff;font-size:32px;overflow:hidden"><i class="fas fa-user"></i></div>
        <div>
            <label class="btn btn-secondary" style="cursor:pointer"><i class="fas fa-upload"></i> Upload Photo<input type="file" name="profile_photo" accept="image/*" style="display:none" onchange="previewPhoto(this)"></label>
            <p style="font-size:.76rem;color:var(--muted);margin-top:7px">JPG, PNG up to 5MB. Photo will appear in the patient's profile and sidebar.</p>
        </div>
    </div>
</div>

<div class="card mb22">
    <div class="card-hd"><h3><i class="fas fa-user"></i> Personal Information</h3></div>
    <div class="card-bd">
        <div class="fg"><label class="fl">Full Name *</label><input type="text" name="full_name" class="fc" required placeholder="Patient's full name"></div>
        <div class="fr2">
            <div class="fg"><label class="fl">Date of Birth *</label><input type="date" name="dob" class="fc" required></div>
            <div class="fg"><label class="fl">Gender *</label><select name="gender" class="fc" required><option value="">Select...</option><option>Male</option><option>Female</option><option>Other</option></select></div>
        </div>
        <div class="fr2">
            <div class="fg"><label class="fl">Blood Type</label><select name="blood_type" class="fc"><option value="">Unknown</option><option>A+</option><option>A-</option><option>B+</option><option>B-</option><option>AB+</option><option>AB-</option><option>O+</option><option>O-</option></select></div>
            <div class="fg"><label class="fl">Room Number</label><input type="text" name="room_number" class="fc" placeholder="e.g. A101"></div>
        </div>
        <div class="fr2">
            <div class="fg"><label class="fl">Weight (kg)</label><input type="number" name="weight" class="fc" step="0.1" placeholder="e.g. 65.5"></div>
            <div class="fg"><label class="fl">Height (cm)</label><input type="number" name="height" class="fc" step="0.1" placeholder="e.g. 165"></div>
        </div>
        <div class="fg"><label class="fl">Address</label><input type="text" name="address" class="fc" placeholder="Home or current address"></div>
        <div class="fg"><label class="fl">Admission Date</label><input type="date" name="admission_date" class="fc" value="<?=date('Y-m-d')?>"></div>
    </div>
</div>

<div class="card mb22">
    <div class="card-hd"><h3><i class="fas fa-heartbeat"></i> Medical Information</h3></div>
    <div class="card-bd">
        <div class="fg"><label class="fl">Medical Conditions</label><textarea name="medical_conditions" class="fc" rows="2" placeholder="List all diagnosed conditions, separated by commas"></textarea></div>
        <div class="fg"><label class="fl">Known Allergies</label><textarea name="allergies" class="fc" rows="2" placeholder="Drug allergies, food allergies, etc. Write 'None known' if none"></textarea></div>
    </div>
</div>

<div class="card mb22">
    <div class="card-hd"><h3><i class="fas fa-phone"></i> Emergency Contact</h3></div>
    <div class="card-bd">
        <div class="fr2">
            <div class="fg"><label class="fl">Contact Name</label><input type="text" name="ec_name" class="fc" placeholder="Next of kin name"></div>
            <div class="fg"><label class="fl">Contact Phone</label><input type="text" name="ec_phone" class="fc" placeholder="+254..."></div>
        </div>
    </div>
</div>

<div class="card mb22">
    <div class="card-hd"><h3><i class="fas fa-users"></i> Care Assignment</h3></div>
    <div class="card-bd">
        <div class="fr2">
            <div class="fg"><label class="fl">Assign Caregiver *</label><select name="caregiver_id" class="fc" required><option value="">Select caregiver...</option><?php while($cg=$caregivers->fetch_assoc()):?><option value="<?=$cg['id']?>"><?=clean($cg['full_name'])?></option><?php endwhile;?></select></div>
            <div class="fg"><label class="fl">Link Family Account (optional)</label><select name="family_user_id" class="fc"><option value="">None — link later</option><?php while($fu=$family_users->fetch_assoc()):?><option value="<?=$fu['id']?>"><?=clean($fu['full_name'])?> (<?=clean($fu['email'])?>)</option><?php endwhile;?></select></div>
        </div>
    </div>
</div>

<div style="text-align:right"><button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-user-plus"></i> Register Patient</button></div>
</form>
</div>

<script>
function previewPhoto(input){
    const f=input.files[0];
    if(f){const r=new FileReader();r.onload=e=>{const p=document.getElementById('photoPreview');p.innerHTML=`<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover">`;};r.readAsDataURL(f);}
}
</script>
<?php include '../includes/foot.php';?>
