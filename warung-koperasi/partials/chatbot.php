<?php
// Widget chatbot. Include sebelum </body> di dashboard karyawan/admin.
// Tidak butuh variabel apa-apa; deteksi role sendiri lewat session di API.
?>
<style>
/* ===== CHATBOT WIDGET ===== */
.cb-fab { position:fixed; bottom:22px; right:22px; z-index:4000; width:60px; height:60px; border:none; border-radius:50%;
    background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; font-size:26px; cursor:pointer;
    box-shadow:0 8px 26px rgba(26,115,232,0.5); display:flex; align-items:center; justify-content:center; transition:all .3s; }
.cb-fab:hover { transform:scale(1.08) translateY(-3px); box-shadow:0 12px 32px rgba(26,115,232,0.65); }
.cb-fab::after { content:''; position:absolute; inset:-6px; border-radius:50%; border:2px solid rgba(14,165,233,0.5); animation:cbPulse 2s infinite; }
@keyframes cbPulse { 0%{transform:scale(.9);opacity:.8;} 100%{transform:scale(1.4);opacity:0;} }

.cb-panel { position:fixed; bottom:94px; right:22px; z-index:4000; width:360px; max-width:calc(100vw - 32px); height:520px; max-height:calc(100vh - 120px);
    background:rgba(10,22,40,0.92); backdrop-filter:blur(20px); -webkit-backdrop-filter:blur(20px);
    border:1px solid rgba(255,255,255,0.12); border-radius:20px; box-shadow:0 20px 60px rgba(0,0,0,0.5);
    display:flex; flex-direction:column; overflow:hidden; opacity:0; transform:translateY(20px) scale(.96); pointer-events:none; transition:all .3s ease; }
.cb-panel.open { opacity:1; transform:translateY(0) scale(1); pointer-events:auto; }

.cb-head { padding:16px 18px; background:linear-gradient(135deg,#1e3a8a,#0ea5e9); color:#fff; display:flex; align-items:center; gap:12px; flex-shrink:0; }
.cb-head .av { width:42px; height:42px; border-radius:50%; object-fit:contain; background:rgba(255,255,255,0.18); border:2px solid rgba(255,255,255,0.4); padding:5px; }
.cb-head .t { font-weight:800; font-size:15px; }
.cb-head .s { font-size:11px; opacity:.85; display:flex; align-items:center; gap:6px; }
.cb-head .s .dot { width:8px; height:8px; background:#4ade80; border-radius:50%; animation:cbPulse2 1.6s infinite; }
@keyframes cbPulse2 { 0%,100%{opacity:1;} 50%{opacity:.3;} }
.cb-close { margin-left:auto; background:rgba(255,255,255,0.15); border:none; color:#fff; width:30px; height:30px; border-radius:8px; cursor:pointer; font-size:16px; transition:all .2s; }
.cb-close:hover { background:rgba(255,255,255,0.3); }

.cb-body { flex:1; overflow-y:auto; padding:16px; display:flex; flex-direction:column; gap:12px; }
.cb-body::-webkit-scrollbar { width:5px; } .cb-body::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.2); border-radius:3px; }
.cb-msg { max-width:82%; padding:11px 14px; border-radius:16px; font-size:13.5px; line-height:1.55; animation:cbIn .3s ease; }
@keyframes cbIn { from{opacity:0; transform:translateY(8px);} to{opacity:1; transform:translateY(0);} }
.cb-msg.bot { align-self:flex-start; background:rgba(255,255,255,0.1); color:#e2e8f0; border-bottom-left-radius:4px; }
.cb-msg.user { align-self:flex-end; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; border-bottom-right-radius:4px; }
.cb-msg.bot b { color:#22d3ee; }

.cb-quick { display:flex; flex-wrap:wrap; gap:8px; padding:0 16px 12px; }
.cb-quick button { background:rgba(34,211,238,0.12); border:1px solid rgba(34,211,238,0.35); color:#22d3ee; padding:7px 12px; border-radius:20px; font-size:12px; font-weight:600; cursor:pointer; transition:all .2s; }
.cb-quick button:hover { background:rgba(34,211,238,0.25); transform:translateY(-2px); }

.cb-typing { align-self:flex-start; background:rgba(255,255,255,0.1); padding:12px 16px; border-radius:16px; display:flex; gap:5px; }
.cb-typing span { width:7px; height:7px; background:#22d3ee; border-radius:50%; animation:cbDot 1.2s infinite; }
.cb-typing span:nth-child(2){animation-delay:.2s;} .cb-typing span:nth-child(3){animation-delay:.4s;}
@keyframes cbDot { 0%,60%,100%{transform:translateY(0);opacity:.4;} 30%{transform:translateY(-6px);opacity:1;} }

.cb-foot { padding:12px 14px; border-top:1px solid rgba(255,255,255,0.1); display:flex; gap:8px; flex-shrink:0; }
.cb-foot input { flex:1; padding:11px 14px; border:1.5px solid rgba(255,255,255,0.15); border-radius:12px; background:rgba(255,255,255,0.08); color:#fff; font-size:13.5px; outline:none; }
.cb-foot input::placeholder { color:rgba(255,255,255,0.4); }
.cb-foot input:focus { border-color:#22d3ee; }
.cb-send { width:44px; height:44px; border:none; border-radius:12px; background:linear-gradient(135deg,#1a73e8,#0ea5e9); color:#fff; font-size:18px; cursor:pointer; flex-shrink:0; transition:all .2s; }
.cb-send:hover { transform:scale(1.06); }

@media (max-width:480px) {
    .cb-panel { right:8px; left:8px; bottom:80px; width:auto; max-width:none; height:75vh; }
    .cb-fab { bottom:14px; right:14px; width:54px; height:54px; font-size:22px; }
}
</style>

<button class="cb-fab" id="cbFab" onclick="cbToggle()" title="Chatbot Bantuan">💬</button>

<div class="cb-panel" id="cbPanel">
    <div class="cb-head">
        <img src="../assets/img/logo-warung.jpeg" class="av" alt="bot">
        <div>
            <div class="t">Asisten Koperasi</div>
            <div class="s"><span class="dot"></span> Online · siap bantu</div>
        </div>
        <button class="cb-close" onclick="cbToggle()">✕</button>
    </div>
    <div class="cb-body" id="cbBody"></div>
    <div class="cb-quick" id="cbQuick"></div>
    <div class="cb-foot">
        <input type="text" id="cbInput" placeholder="Ketik pertanyaanmu..." autocomplete="off">
        <button class="cb-send" onclick="cbSend()">➤</button>
    </div>
</div>

<script>
let cbOpen=false, cbBusy=false;
const cbBody=document.getElementById('cbBody'), cbQuick=document.getElementById('cbQuick'), cbInput=document.getElementById('cbInput');

function cbToggle(){ cbOpen=!cbOpen; document.getElementById('cbPanel').classList.toggle('open',cbOpen);
    if(cbOpen && !cbBody.dataset.init){ cbBody.dataset.init='1'; cbBot("Halo! 👋 Aku <b>Asisten Warung Koperasi</b> PT. Induro Internasional. Ada yang bisa kubantu?", ['Cara belanja','Cek limit saya','Status pesanan','Lupa password']); }
    if(cbOpen) cbInput.focus();
}
function cbBot(html,quick){ const d=document.createElement('div'); d.className='cb-msg bot'; d.innerHTML=html; cbBody.appendChild(d); cbScroll(); cbSetQuick(quick||[]); }
function cbUser(t){ const d=document.createElement('div'); d.className='cb-msg user'; d.textContent=t; cbBody.appendChild(d); cbScroll(); }
function cbScroll(){ cbBody.scrollTop=cbBody.scrollHeight; }
function cbSetQuick(arr){ cbQuick.innerHTML=''; arr.forEach(q=>{ const b=document.createElement('button'); b.textContent=q; b.onclick=()=>cbSend(q); cbQuick.appendChild(b); }); }
function cbTyping(){ const d=document.createElement('div'); d.className='cb-typing'; d.id='cbTyping'; d.innerHTML='<span></span><span></span><span></span>'; cbBody.appendChild(d); cbScroll(); }
function cbStopTyping(){ const t=document.getElementById('cbTyping'); if(t) t.remove(); }

function cbSend(pre){
    if(cbBusy) return;
    const text=(pre!==undefined?pre:cbInput.value).trim();
    if(!text) return;
    cbUser(text); cbInput.value=''; cbSetQuick([]);
    cbBusy=true; cbTyping();
    fetch('../chatbot/chatbot-api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({message:text})})
    .then(r=>r.json())
    .then(res=>{ cbStopTyping(); cbBot(res.reply||'Maaf, aku belum paham. Coba tanya lain ya 🙂', res.quick||[]); })
    .catch(()=>{ cbStopTyping(); cbBot('⚠️ Koneksi ke asisten gagal. Coba lagi sebentar ya.'); })
    .finally(()=>{ cbBusy=false; });
}
cbInput.addEventListener('keydown',e=>{ if(e.key==='Enter') cbSend(); });
</script>