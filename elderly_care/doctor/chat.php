<?php
require_once '../includes/config.php';
requireLogin();
$role=myRole(); $uid=myId(); $db=db();
$pageTitle='Messages';

if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['send'])){
    $to=(int)$_POST['to']; $msg=trim($_POST['msg']??'');
    $att=null; $att_type=null;
    if(!empty($_FILES['attachment']['tmp_name'])){
        $att=handleUpload($_FILES['attachment'],'chat');
        if($att){
            $ext=strtolower(pathinfo($_FILES['attachment']['name'],PATHINFO_EXTENSION));
            $att_type=in_array($ext,['jpg','jpeg','png','gif'])?'image':'file';
        }
    }
    if($to&&($msg||$att)){
        $st=$db->prepare("INSERT INTO messages (sender_id,receiver_id,message,attachment,attachment_type) VALUES (?,?,?,?,?)");
        $st->bind_param('iisss',$uid,$to,$msg,$att,$att_type);
        $st->execute();
    }
    header("Location: chat.php?with=$to"); exit;
}

$with=(int)($_GET['with']??0);
if($with) $db->query("UPDATE messages SET is_read=1 WHERE sender_id=$with AND receiver_id=$uid");

$users=$db->query("SELECT id,full_name,role,last_login FROM users WHERE id!=$uid AND is_active=1 ORDER BY role,full_name");
$chat_user=$with?$db->query("SELECT * FROM users WHERE id=$with LIMIT 1")->fetch_assoc():null;

$conv=[];
if($with){
    $r=$db->query("SELECT m.*,u.full_name sname,u.role srole FROM messages m JOIN users u ON m.sender_id=u.id WHERE (m.sender_id=$uid AND m.receiver_id=$with) OR (m.sender_id=$with AND m.receiver_id=$uid) ORDER BY m.sent_at ASC");
    while($m=$r->fetch_assoc()) $conv[]=$m;
}

$unread_map=[];
$ur=$db->query("SELECT sender_id,COUNT(*) c FROM messages WHERE receiver_id=$uid AND is_read=0 GROUP BY sender_id");
while($u_row=$ur->fetch_assoc()) $unread_map[$u_row['sender_id']]=$u_row['c'];

$role_colors=['admin'=>'#1a2e2a','doctor'=>'#0c2d5e','caregiver'=>'#14532d','family'=>'#3b1f6e'];
include '../includes/head.php';
?>
<div style="height:calc(100vh - 128px);display:flex;gap:0;background:var(--card);border-radius:var(--radius);border:1px solid var(--border);overflow:hidden">

<!-- Contacts sidebar -->
<div style="width:270px;border-right:1px solid var(--border);display:flex;flex-direction:column;flex-shrink:0">
    <div style="padding:14px 16px;border-bottom:1px solid var(--border)">
        <h4 style="font-weight:700;font-family:'Fraunces',serif;margin-bottom:9px">Conversations</h4>
        <input type="text" class="fc" id="usrSrch" placeholder="Search users..." style="font-size:.82rem">
    </div>
    <div style="overflow-y:auto;flex:1">
        <?php while($u_row=$users->fetch_assoc()):
            $unr=$unread_map[$u_row['id']]??0; $isA=($with==$u_row['id']);
            $rc=$role_colors[$u_row['role']]??'#333';?>
        <a href="chat.php?with=<?=$u_row['id']?>" data-name="<?=strtolower(clean($u_row['full_name']))?>" class="usr-row" style="display:flex;align-items:center;gap:11px;padding:12px 15px;border-bottom:1px solid var(--border);text-decoration:none;color:inherit;transition:background .15s;background:<?=$isA?'rgba(22,163,74,.07)':'transparent'?>">
            <div style="width:38px;height:38px;border-radius:10px;background:<?=$rc?>;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:14px;flex-shrink:0"><?=strtoupper(substr($u_row['full_name'],0,1))?></div>
            <div style="flex:1;min-width:0"><div style="font-weight:600;font-size:.86rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?=clean($u_row['full_name'])?></div><div style="font-size:.7rem;color:<?=$rc?>;font-weight:700"><?=ucfirst($u_row['role'])?></div></div>
            <?php if($unr):?><span style="background:#ef4444;color:#fff;border-radius:50%;width:19px;height:19px;display:flex;align-items:center;justify-content:center;font-size:.67rem;font-weight:700;flex-shrink:0"><?=$unr?></span><?php endif;?>
        </a>
        <?php endwhile;?>
    </div>
</div>

<!-- Chat area -->
<div style="flex:1;display:flex;flex-direction:column">
<?php if($chat_user): $crc=$role_colors[$chat_user['role']]??'#333';?>
<div style="padding:14px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px;background:var(--card)">
    <div style="width:38px;height:38px;border-radius:10px;background:<?=$crc?>;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;flex-shrink:0"><?=strtoupper(substr($chat_user['full_name'],0,1))?></div>
    <div><div style="font-weight:700"><?=clean($chat_user['full_name'])?></div><div style="font-size:.75rem;color:<?=$crc?>;font-weight:700"><?=ucfirst($chat_user['role'])?></div></div>
</div>

<div style="flex:1;overflow-y:auto;padding:18px;display:flex;flex-direction:column;gap:10px" id="msgArea">
<?php foreach($conv as $m):
    $mine=($m['sender_id']==$uid);
    $bg=$mine?'var(--green)':'var(--bg)'; $cl=$mine?'#fff':'var(--text)'; $align=$mine?'flex-end':'flex-start';?>
<div style="display:flex;flex-direction:column;align-items:<?=$align?>;max-width:72%">
    <?php if(!$mine):?><div style="font-size:.7rem;color:var(--muted);margin-bottom:3px"><?=clean($m['sname'])?></div><?php endif;?>
    <div style="background:<?=$bg?>;color:<?=$cl?>;padding:10px 14px;border-radius:<?=$mine?'14px 14px 4px 14px':'14px 14px 14px 4px'?>;font-size:.87rem;line-height:1.55;word-break:break-word">
        <?php if($m['message']):?><?=nl2br(clean($m['message']))?><?php endif;?>
        <?php if($m['attachment']):
            $aurl=UPLOAD_URL.$m['attachment'];
            if($m['attachment_type']==='image'):?>
            <div style="margin-top:<?=$m['message']?'8px':'0'?>"><img src="<?=$aurl?>" alt="attachment" style="max-width:220px;max-height:180px;border-radius:8px;display:block;cursor:pointer" onclick="window.open('<?=$aurl?>','_blank')"></div>
            <?php else:?>
            <div style="margin-top:<?=$m['message']?'8px':'0'?>"><a href="<?=$aurl?>" target="_blank" style="color:<?=$mine?'rgba(255,255,255,.85)':'var(--blue)'?>;display:flex;align-items:center;gap:6px;font-size:.82rem"><i class="fas fa-paperclip"></i><?=basename($m['attachment'])?></a></div>
            <?php endif;?>
        <?php endif;?>
    </div>
    <div style="font-size:.67rem;color:var(--muted);margin-top:3px"><?=date('h:i A',strtotime($m['sent_at']))?></div>
</div>
<?php endforeach;?>
</div>

<div style="padding:14px 18px;border-top:1px solid var(--border);background:var(--card)">
    <!-- Attachment preview -->
    <div id="attPreview" style="display:none;margin-bottom:9px;padding:8px 12px;background:var(--bg);border-radius:8px;font-size:.82rem;display:none;align-items:center;gap:8px">
        <i class="fas fa-paperclip" style="color:var(--green)"></i>
        <span id="attName"></span>
        <button type="button" onclick="clearAtt()" style="margin-left:auto;background:none;border:none;cursor:pointer;color:var(--red)"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST" enctype="multipart/form-data" id="chatForm">
        <input type="hidden" name="send" value="1">
        <input type="hidden" name="to" value="<?=$with?>">
        <div style="display:flex;gap:9px;align-items:center">
            <label style="width:38px;height:38px;border-radius:9px;background:var(--bg);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--muted);flex-shrink:0;transition:all .2s" title="Attach file or image" onmouseover="this.style.background='var(--green)';this.style.color='#fff'" onmouseout="this.style.background='var(--bg)';this.style.color='var(--muted)'">
                <i class="fas fa-paperclip"></i>
                <input type="file" name="attachment" id="attInput" style="display:none" accept="image/*,.pdf,.doc,.docx,.txt" onchange="previewAtt(this)">
            </label>
            <input type="text" name="msg" id="msgInput" class="fc" placeholder="Type a message..." style="flex:1;margin-bottom:0" autocomplete="off">
            <button type="submit" class="btn btn-primary" style="width:42px;height:42px;padding:0;border-radius:9px;flex-shrink:0"><i class="fas fa-paper-plane"></i></button>
        </div>
    </form>
</div>
<?php else:?>
<div style="flex:1;display:flex;align-items:center;justify-content:center;color:var(--muted)">
    <div style="text-align:center"><i class="fas fa-comment-dots" style="font-size:48px;opacity:.15;display:block;margin-bottom:14px"></i><div style="font-weight:600;font-size:1rem">Select a conversation</div><p style="font-size:.85rem;margin-top:6px">Choose a user from the left to start messaging</p></div>
</div>
<?php endif;?>
</div>
</div>

<script>
const ma=document.getElementById('msgArea');
if(ma) ma.scrollTop=ma.scrollHeight;
document.getElementById('msgInput')?.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();document.getElementById('chatForm').submit();}});
document.getElementById('usrSrch')?.addEventListener('input',function(){const q=this.value.toLowerCase();document.querySelectorAll('.usr-row').forEach(r=>{r.style.display=r.dataset.name?.includes(q)?'flex':'none';});});
function previewAtt(input){
    const f=input.files[0];
    if(f){const p=document.getElementById('attPreview');p.style.display='flex';document.getElementById('attName').textContent=f.name;}
}
function clearAtt(){
    document.getElementById('attInput').value='';
    document.getElementById('attPreview').style.display='none';
}
// Auto-refresh every 5s
<?php if($with):?>
setInterval(()=>{
    fetch('chat_poll.php?with=<?=$with?>&last=<?=!empty($conv)?end($conv)['id']:0?>')
    .then(r=>r.json()).then(msgs=>{
        if(msgs.length){location.reload();}
    }).catch(()=>{});
},5000);
<?php endif;?>
</script>
<?php include '../includes/foot.php';?>
