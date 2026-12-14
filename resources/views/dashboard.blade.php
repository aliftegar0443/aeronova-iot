<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>AeroNova IoT Dashboard</title>
<link rel="icon" type="image/svg+xml" href="{{ asset('aeronova-favicon.svg') }}">
<link rel="stylesheet" href="{{ asset('aeronova-logo.css') }}">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');
body{background:#0b1120;color:#fff;font-family:'Poppins',sans-serif;padding:25px;margin:0;transition:background 0.5s;}
@keyframes siren { 0% {box-shadow:inset 0 0 0 rgba(239,68,68,0);} 50% {box-shadow:inset 0 0 80px rgba(239,68,68,0.4);} 100% {box-shadow:inset 0 0 0 rgba(239,68,68,0);} }
.danger-mode { animation: siren 1s infinite; background:#1a0f14; border:1px solid #ef4444!important;}
@keyframes spin { 100% { transform: rotate(360deg); } }
.spin-on svg { animation: spin 0.3s linear infinite; color: #10b981; }
.spin-off svg { color: #ef4444; }
.wrap{max-width:900px;margin:auto;}
.h1{color:#2dd4bf;font-size:26px;font-weight:700;margin-bottom:5px;display:flex;justify-content:space-between;align-items:center;}
.header-actions{display:flex;align-items:center;gap:14px;}
.dashboard-brand{display:flex;align-items:center;gap:10px;}
.dashboard-brand .aeronova-logo{width:36px;height:36px;}
.logout-btn{background:transparent;border:1px solid #ef4444;border-radius:7px;color:#ef4444;padding:7px 12px;font:inherit;font-size:12px;font-weight:600;cursor:pointer;transition:0.2s;}
.logout-btn:hover{background:#ef4444;color:#fff;}
.sub{color:#94a3b8;font-size:12px;margin-bottom:25px;}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:15px;}
.card{background:#111827;border:1px solid #1f2937;border-radius:12px;padding:20px;box-shadow:0 4px 6px rgba(0,0,0,0.3);text-align:left;transition:0.3s;}
.c-tit{font-size:13px;color:#94a3b8;font-weight:600;margin-bottom:10px;}
.val{font-size:32px;font-weight:700;margin-bottom:10px;color:#f8fafc;}
.st{font-size:12px;font-weight:600;display:flex;align-items:center;margin-bottom:15px;}
.dot{width:10px;height:10px;border-radius:50%;margin:0 8px;box-shadow:0 0 8px currentColor;}
.time{font-size:11px;color:#64748b;padding-top:10px;border-top:1px solid #1f2937;}
.btn{background:#2dd4bf;color:#0b1120;border:none;padding:16px;border-radius:8px;font-weight:bold;width:100%;cursor:pointer;margin-top:20px;font-size:14px;transition:0.3s;}
.btn.off{background:#ef4444;color:#fff;}
#log{font-size:12px;color:#cbd5e1;margin-top:10px;}
.log-item{border-bottom:1px solid #1f2937;padding:8px 0;display:flex;justify-content:space-between;align-items:center;}
</style></head><body id="bd">
<div class="wrap">
  <div class="h1">
    <span class="dashboard-brand"><x-aeronova-logo aria-hidden="true" />Dashboard Kipas AeroNova</span>
    <div class="header-actions">
      <div id="fan-wrap" class="spin-off"><svg width="35" height="35" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 12c-3-2.5-5-7-1-9 4 2 2 6.5 1 9z"></path><path d="M12 12c2.5-3 7-5 9-1-2 4-6.5-2-9 1z"></path><path d="M12 12c3 2.5 5 7 1 9-4-2-2-6.5-1-9z"></path><path d="M12 12c-2.5 3-7 5-9 1 2-4 6.5-2 9-1z"></path><circle cx="12" cy="12" r="2"></circle></svg></div>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="logout-btn" type="submit">Logout</button>
      </form>
    </div>
  </div>
  <div class="sub">Projek IoT Real-time System - Laravel Server (Team ZERO)</div>
  <div class="grid">
    <div class="card" id="c-gas"><div class="c-tit" style="color:#facc15;">Polusi Udara (MQ-2)</div><div class="val" id="g">-- ppm</div><div class="st"><span>Status:</span><div class="dot" id="gdot"></div><span id="gst">--</span></div><div class="time">Update: <span class="clk">--</span></div></div>
    <div class="card"><div class="c-tit">Sensor Suhu</div><div class="val" id="t">-- &deg;C</div><div class="st"><span>Status:</span><div class="dot" id="tdot"></div><span id="tst">--</span></div><div class="time">Update: <span class="clk">--</span></div></div>
    <div class="card"><div class="c-tit">Kelembaban</div><div class="val" id="h">-- %</div><div class="st"><span>Status:</span><div class="dot" id="hdot"></div><span id="hst">--</span></div><div class="time">Update: <span class="clk">--</span></div></div>
    <div class="card"><div class="c-tit">Jarak Pandang</div><div class="val" id="d">-- cm</div><div class="st"><span>Status:</span><div class="dot" id="ddot"></div><span id="dst">--</span></div><div class="time">Update: <span class="clk">--</span></div></div>
    <div class="card" style="grid-column: 1 / -1;"><div class="c-tit">Grafik Fluktuasi Suhu & Kelembaban</div><canvas id="myChart" height="80"></canvas></div>
  </div>
  <button id="tg" class="btn" onclick="T()">MEMUAT DATA...</button>
  <div class="card" style="margin-top:20px;"><div class="c-tit" style="color:#2dd4bf;">Riwayat Aktivitas Kipas (Max 5 Data)</div><div id="log"><div style="color:#64748b;font-style:italic;">Memuat riwayat dari Server...</div></div></div>
</div>
<script>
let ctx = document.getElementById('myChart').getContext('2d');
let myChart = new Chart(ctx, {
  type: 'line',
  data: { labels: [], datasets: [
      { label: 'Suhu (°C)', borderColor: '#ef4444', backgroundColor: 'rgba(239, 68, 68, 0.1)', data: [], tension: 0.4, fill: true },
      { label: 'Kelembaban (%)', borderColor: '#38bdf8', backgroundColor: 'rgba(56, 189, 248, 0.1)', data: [], tension: 0.4, fill: true }
    ]
  },
  options: { responsive: true, animation: {duration: 0}, plugins: { legend: { labels: { color: '#94a3b8' } } }, scales: { x: { ticks: { color: '#64748b' }, grid: { color: '#1f2937' } }, y: { ticks: { color: '#64748b' }, grid: { color: '#1f2937' } } } }
});
let isO = false;
let lastUpdateStr = "";

function upD(dt){
  if (!dt) return;
  
  let opt={hour:'2-digit',minute:'2-digit',second:'2-digit'};
  let timeStr=new Date().toLocaleTimeString('id-ID',opt).replace(/\./g,':');
  document.querySelectorAll('.clk').forEach(e=>e.innerHTML=timeStr);
  
  document.getElementById('t').innerHTML=dt.t+' &deg;C'; 
  document.getElementById('h').innerHTML=dt.h+' %'; 
  document.getElementById('d').innerHTML=dt.d+' cm'; 
  document.getElementById('g').innerHTML=dt.g;
  
  // CEGAH SPAM GRAFIK: Hanya tambah data jika waktu detik berubah
  if (timeStr !== lastUpdateStr) {
      if (myChart.data.labels.length > 15) { 
          myChart.data.labels.shift(); 
          myChart.data.datasets[0].data.shift(); 
          myChart.data.datasets[1].data.shift(); 
      }
      myChart.data.labels.push(timeStr); 
      myChart.data.datasets[0].data.push(dt.t); 
      myChart.data.datasets[1].data.push(dt.h); 
      myChart.update();
      lastUpdateStr = timeStr;
  }
  
  document.getElementById('fan-wrap').className = (dt.r == 1) ? 'spin-on' : 'spin-off';
  let gs=document.getElementById('gst'), gd=document.getElementById('gdot'), cg=document.getElementById('c-gas'), bd=document.getElementById('bd');
  if(dt.g > 1500) { gs.innerHTML='ASAP TERDETEKSI!'; gs.style.color=gd.style.background='#ef4444'; cg.className='card danger-mode'; bd.className='danger-mode'; } else { gs.innerHTML='UDARA BERSIH'; gs.style.color=gd.style.background='#10b981'; cg.className='card'; bd.className=''; }
  let ts=document.getElementById('tst'), td=document.getElementById('tdot');
  if(dt.t < 24) { ts.innerHTML='DINGIN'; ts.style.color=td.style.background='#38bdf8'; } else if(dt.t <= 30) { ts.innerHTML='NORMAL'; ts.style.color=td.style.background='#10b981'; } else { ts.innerHTML='PANAS'; ts.style.color=td.style.background='#ef4444'; }
  let hs=document.getElementById('hst'), hd=document.getElementById('hdot');
  if(dt.h < 40) { hs.innerHTML='KERING'; hs.style.color=hd.style.background='#facc15'; } else if(dt.h <= 70) { hs.innerHTML='NORMAL'; hs.style.color=hd.style.background='#10b981'; } else { hs.innerHTML='LEMBAB'; hs.style.color=hd.style.background='#38bdf8'; }
  let ds=document.getElementById('dst'), dd=document.getElementById('ddot');
  if(dt.d <= 2 && dt.d > 0) { ds.innerHTML='BAHAYA'; ds.style.color=dd.style.background='#ef4444'; } else { ds.innerHTML='AMAN'; ds.style.color=dd.style.background='#10b981'; }
  
  // Render Logs dari Backend
  let lg = document.getElementById('log');
  if(dt.logs && dt.logs.length > 0){
    let htm = '';
    dt.logs.forEach(x => {
      let stTxt = (x.relay_status == 1) ? '<span style="color:#10b981;font-weight:bold;">🟢 MENYALA</span>' : '<span style="color:#ef4444;font-weight:bold;">🔴 MATI</span>';
      let exInfo = '<span style="color:#94a3b8;font-size:11px;margin-left:8px;">(' + x.temperature + '°C, ' + x.humidity + '%, Udara: ' + x.gas_level + ')</span>';
      let logTime = new Date(x.created_at).toLocaleTimeString('id-ID', opt);
      htm += '<div class="log-item"><div style="display:flex;align-items:center;">Kipas ' + stTxt + exInfo + '</div><span>' + logTime + '</span></div>';
    }); lg.innerHTML = htm;
  }
  
  // Update Tombol Web
  let b=document.getElementById('tg'); 
  isO=(dt.r==1);
  if(isO){ 
      b.className='btn off'; b.innerHTML='MATIKAN KIPAS (SAAT INI: MENYALA)'; 
  } else { 
      b.className='btn'; b.innerHTML='HIDUPKAN KIPAS (SAAT INI: MATI)'; 
  }
}

// AMBIL DATA DARI BACKEND
function L(){ 
    fetch('/api/sensor/latest')
    .then(r=>r.json())
    .then(upD)
    .catch(e=>console.log(e)); 
}
setInterval(L, 1500);

// FUNGSI TOMBOL YANG DIPERBAIKI (Tidak melakukan spam reload grafik)
function T(){ 
  let targetState = !isO; // Kebalikan dari status saat ini
  let b = document.getElementById('tg');
  b.innerHTML = 'MENGIRIM PERINTAH...'; // Feedback visual saat diklik
  
  fetch('/api/relay/toggle', { 
    method: 'POST', 
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, 
    body: JSON.stringify({ state: targetState }) 
  }).catch(e=>console.log("Error tombol:", e)); 
}
</script></body></html>
