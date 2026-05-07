  </div><!-- /page -->
</div><!-- /main -->

<div class="toasts" id="toasts"></div>

<script>
function toast(msg,type='ok'){
  const d=document.createElement('div');
  const ic={ok:'check-circle',err:'times-circle',warn:'exclamation-triangle'};
  d.className=`toast ${type}`;
  d.innerHTML=`<i class="fas fa-${ic[type]||'info-circle'}" style="font-size:17px;flex-shrink:0"></i><span>${msg}</span>`;
  document.getElementById('toasts').appendChild(d);
  setTimeout(()=>{d.style.opacity='0';d.style.transform='translateX(110%)';d.style.transition='.3s';setTimeout(()=>d.remove(),300)},4500);
}
function openM(id){document.getElementById(id).classList.add('on')}
function closeM(id){document.getElementById(id).classList.remove('on')}
document.querySelectorAll('.moverlay').forEach(o=>o.addEventListener('click',e=>{if(e.target===o)o.classList.remove('on')}));

// Dark mode
function toggleDark(){
  fetch('../auth/set_pref.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=dark&redirect='})
    .then(()=>location.reload());
}
// Apply dark mode CSS vars instantly
if(document.documentElement.dataset.dark==='1'){
  document.documentElement.style.setProperty('--bg','#0f172a');
  document.documentElement.style.setProperty('--card','#1e293b');
  document.documentElement.style.setProperty('--border','#334155');
  document.documentElement.style.setProperty('--text','#f1f5f9');
  document.documentElement.style.setProperty('--muted','#94a3b8');
}
</script>
</body>
</html>
