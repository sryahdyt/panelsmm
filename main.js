// SURYA PANEL - main.js v1.0
function toast(msg){
  let t=document.getElementById('toast');
  if(!t){t=document.createElement('div');t.id='toast';t.className='toast';document.body.appendChild(t);}
  t.innerText=msg; t.style.display='block';
  setTimeout(()=>t.style.display='none',3000);
}
function showPopup(msg){
  let p=document.getElementById('popup');
  if(!p) return alert(msg);
  document.getElementById('popupText').innerText=msg;
  p.style.display='flex';
}
function closePopup(){let p=document.getElementById('popup'); if(p) p.style.display='none';}
function hitungHarga(){
  let sel=document.getElementById('layananSelect')||document.getElementById('service');
  let jmlEl=document.getElementById('jumlah');
  let totalEl=document.getElementById('totalHarga')||document.getElementById('total');
  let perEl=document.getElementById('per1000');
  if(!sel||!jmlEl||!totalEl) return 0;
  let harga=parseFloat(sel.options[sel.selectedIndex]?.dataset?.harga || sel.value || 15);
  let jml=parseInt(jmlEl.value||0);
  let total=harga*jml/1000;
  if(perEl) perEl.innerText='Rp '+harga.toLocaleString('id-ID')+' / 1000';
  totalEl.innerText='Rp '+total.toLocaleString('id-ID');
  return total;
}
function hitungLanding(){
  let sel=document.getElementById('landLayanan');
  let jmlEl=document.getElementById('landJumlah');
  if(!sel||!jmlEl) return;
  let harga=parseFloat(sel.value||15);
  let jml=parseInt(jmlEl.value||0);
  let perEl=document.getElementById('landPer1000');
  let totalEl=document.getElementById('landTotal');
  if(perEl) perEl.innerText='Rp '+harga.toLocaleString('id-ID')+' / 1000';
  if(totalEl) totalEl.innerText='Rp '+(harga*jml/1000).toLocaleString('id-ID');
}
function hitungDeposit(){
  let n=parseInt(document.getElementById('nominal')?.value||0);
  let metode=document.getElementById('metode')?.value||'';
  let bonus=metode.includes('QRIS')?Math.floor(n*0.10):0;
  let b=document.getElementById('bonusText');
  let t=document.getElementById('totalDeposit');
  let q=document.getElementById('qrNominal');
  if(b) b.innerText='+ Rp '+bonus.toLocaleString('id-ID');
  if(t) t.innerText='Rp '+(n+bonus).toLocaleString('id-ID');
  if(q) q.innerText='Rp '+n.toLocaleString('id-ID');
  return {n,bonus};
}
function setNominal(n){let el=document.getElementById('nominal'); if(el) el.value=n; hitungDeposit();}
function copyText(text,msg){
  if(navigator.clipboard){navigator.clipboard.writeText(text).then(()=>toast(msg||'Dicopy!'));}
  else{let tmp=document.createElement('textarea');tmp.value=text;document.body.appendChild(tmp);tmp.select();document.execCommand('copy');document.body.removeChild(tmp);toast(msg||'Dicopy!');}
}
function toggleSwitch(el){el.classList.toggle('on');toast(el.classList.contains('on')?'Notifikasi WA AKTIF ✅':'Notifikasi WA NONAKTIF');}
function showPage(id,el){
  document.querySelectorAll('.page').forEach(p=>p.classList.remove('active'));
  let target=document.getElementById('page-'+id);
  if(target) target.classList.add('active');
  document.querySelectorAll('.menu').forEach(m=>m.classList.remove('active'));
  if(el) el.classList.add('active');
  window.scrollTo({top:0,behavior:'smooth'});
}
function startOnlineCounter(){
  let el=document.getElementById('onlineCount');
  if(!el) return;
  setInterval(()=>{el.innerText=(2100+Math.floor(Math.random()*150)).toLocaleString('id-ID')},3000);
}
document.addEventListener('DOMContentLoaded',()=>{
  startOnlineCounter();
  let j=document.getElementById('jumlah'); if(j) j.addEventListener('input',hitungHarga);
  let nom=document.getElementById('nominal'); if(nom) nom.addEventListener('input',hitungDeposit);
  let met=document.getElementById('metode'); if(met) met.addEventListener('change',hitungDeposit);
  hitungHarga(); hitungDeposit(); hitungLanding();
});