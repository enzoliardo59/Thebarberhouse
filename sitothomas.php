<?php header('Content-Type: text/html; charset=utf-8'); ?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>The Barber House ✂️</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
body{margin:0;padding:14px;font-family:'Roboto',sans-serif;background:#121212;color:#f0f0f0;display:flex;flex-direction:column;align-items:center;min-height:100vh}
h1{margin:8px 0 16px;color:#f07167;text-align:center}
.container{background:#1e1e1e;border-radius:12px;padding:18px;width:100%;max-width:420px;box-shadow:0 4px 12px rgba(240,113,103,.35)}
label{display:block;margin-top:12px;font-weight:700}
input[type=text],input[type=email],input[type=password],input[type=date],select{width:100%;padding:10px;margin-top:6px;border-radius:6px;border:none;background:#2a2a2a;color:#f0f0f0}
button{margin-top:16px;width:100%;background:#f07167;color:#fff;font-weight:700;font-size:1.05rem;padding:12px;border:none;border-radius:8px;cursor:pointer;transition:filter .2s}
button:hover{filter:brightness(1.05)}
.link-btn{background:none;border:none;color:#f07167;cursor:pointer;padding:0;margin-top:10px;font-size:.95rem;text-decoration:underline;width:auto}
#logout-btn{background:#994433}
.error{color:#ff6464} .success{color:#7dfc7d}
.times{margin-top:14px;display:grid;grid-template-columns:repeat(2,1fr);gap:10px}
.time-slot{background:#292929;border-radius:8px;padding:12px 0;text-align:center;font-weight:700;cursor:pointer;user-select:none;transition:box-shadow .2s,background .2s}
.time-slot:hover:not(.booked):not(.disabled){box-shadow:0 0 10px #f07167;background:#383838}
.booked{background:#5a1e1e;color:#ccc;cursor:not-allowed}
#my-bookings{margin-top:18px;background:#222;border-radius:10px;padding:12px;max-height:160px;overflow-y:auto}
#my-bookings h3{margin:0 0 8px;color:#f07167}
#barber-bookings-table{margin-top:10px;width:100%;border-collapse:collapse}
#barber-bookings-table th,#barber-bookings-table td{border:1px solid #444;padding:8px 6px;text-align:left;font-size:.9rem}
#barber-bookings-table th{background:#333}
.btn-delete{background:#a93030;border:none;padding:6px 10px;border-radius:6px;color:#fff;cursor:pointer}
.flex{display:flex;gap:8px}
.small{font-size:.9rem;color:#bbb}
</style>
</head>
<body>
<h1>The Barber House ✂️</h1>
<div class="container">

  <!-- AUTH -->
  <div id="auth-section">
    <div id="auth-message" role="alert"></div>

    <div id="register-form" style="display:none;">
      <h2>Registrati</h2>
      <label for="reg-name">Nome Completo</label>
      <input type="text" id="reg-name" autocomplete="name" />
      <label for="reg-email">Email</label>
      <input type="email" id="reg-email" autocomplete="email" />
      <label for="reg-password">Password</label>
      <input type="password" id="reg-password" autocomplete="new-password" minlength="6" />
      <button id="register-btn">Registrati</button>
      <button class="link-btn" id="to-login-btn">Ho già un account</button>
    </div>

    <div id="login-form">
      <h2>Accedi</h2>
      <label for="login-email">Email o Username</label>
      <input type="text" id="login-email" autocomplete="username" />
      <label for="login-password">Password</label>
      <input type="password" id="login-password" autocomplete="current-password" />
      <button id="login-btn">Accedi</button>
      <button class="link-btn" id="to-register-btn">Non hai un account? Registrati</button>
      <div class="small">Admin predefinito: utente/email <b>thomas</b>, password <b>thomas223</b></div>
    </div>
  </div>

  <!-- APP -->
  <div id="booking-section" style="display:none;">
    <div id="welcome-msg"></div>
    <button id="logout-btn">Esci</button>

    <!-- Cliente -->
    <div id="user-interface" style="display:none;">
      <label for="booking-date">Giorno</label>
      <input type="date" id="booking-date" min="" />

      <label for="booking-service">Servizio</label>
      <select id="booking-service">
        <option value="Taglio capelli">Taglio capelli</option>
        <option value="Barba">Barba</option>
        <option value="Taglio + Barba">Taglio + Barba</option>
        <option value="Altro">Altro</option>
      </select>

      <label for="booking-barbiere">Barbiere</label>
      <select id="booking-barbiere"></select>

      <div class="times" id="time-slots"></div>

      <div id="my-bookings" style="display:none;">
        <h3>Le tue prenotazioni</h3>
        <ul id="bookings-list"></ul>
      </div>

      <div id="booking-message" role="alert"></div>
    </div>

    <!-- Admin/Barbiere -->
    <div id="barber-interface" style="display:none;">
      <label for="barber-date">Prenotazioni del giorno</label>
      <input type="date" id="barber-date" min="" />

      <table id="barber-bookings-table" aria-label="Lista prenotazioni">
        <thead><tr><th>Orario</th><th>Barbiere</th><th>Cliente</th><th>Email</th><th>Servizio</th><th>Action</th></tr></thead>
        <tbody id="barber-bookings-body"></tbody>
      </table>
      <div class="small">Nota: limite negozio = 2 clienti per orario. Ogni barbiere può avere 1 cliente per slot.</div>

      <hr style="margin:16px 0;border:0;border-top:1px solid #333">
      <h3>Gestione Barbieri</h3>
      <div class="flex">
        <input type="text" id="new-barber-name" placeholder="Nome" />
        <input type="email" id="new-barber-email" placeholder="Email (facoltativo)" />
        <input type="text" id="new-barber-tel" placeholder="Telefono (facoltativo)" />
      </div>
      <button id="add-barber-btn">Aggiungi Barbiere</button>
      <ul id="barber-list"></ul>

      <div id="barber-message" role="alert" style="margin-top:10px;"></div>
    </div>
  </div>
</div>

<script>
(async function(){
  "use strict";

  const API = 'api.php';
  const ORARI_AVAILABLE = ["08:30","09:00","09:30","10:00","10:30","11:00","11:30","12:00","12:30","13:00","15:30","16:00","16:30","17:00","17:30","18:00","18:30","19:00","19:30","20:00","20:30"];

  // DOM refs
  const authSection = document.getElementById('auth-section');
  const registerForm = document.getElementById('register-form');
  const loginForm = document.getElementById('login-form');
  const authMessage = document.getElementById('auth-message');
  const registerBtn = document.getElementById('register-btn');
  const loginBtn = document.getElementById('login-btn');
  const toRegisterBtn = document.getElementById('to-register-btn');
  const toLoginBtn = document.getElementById('to-login-btn');

  const bookingSection = document.getElementById('booking-section');
  const welcomeMsg = document.getElementById('welcome-msg');
  const logoutBtn = document.getElementById('logout-btn');

  const userInterface = document.getElementById('user-interface');
  const bookingDateInput = document.getElementById('booking-date');
  const bookingServiceSel = document.getElementById('booking-service');
  const bookingBarbiereSel = document.getElementById('booking-barbiere');
  const timeSlotsContainer = document.getElementById('time-slots');
  const bookingMessage = document.getElementById('booking-message');
  const myBookingsDiv = document.getElementById('my-bookings');
  const bookingsList = document.getElementById('bookings-list');

  const barberInterface = document.getElementById('barber-interface');
  const barberDateInput = document.getElementById('barber-date');
  const barberBookingsBody = document.getElementById('barber-bookings-body');
  const barberList = document.getElementById('barber-list');
  const addBarberBtn = document.getElementById('add-barber-btn');
  const barberMessage = document.getElementById('barber-message');

  let currentUser = null;
  let isAdmin = false;
  let selectedDateUser = null;
  let selectedDateBarber = null;
  let lastDayBookings = []; // cache prenotazioni giorno per contare slot

  function showMessage(el,msg,cls=''){ el.textContent = msg; el.className = cls; }
  function todayStr(){ return new Date().toISOString().split('T')[0]; }

  // Switch forms
  toRegisterBtn.addEventListener('click', e => { e.preventDefault(); loginForm.style.display='none'; registerForm.style.display='block'; authMessage.textContent=''; });
  toLoginBtn.addEventListener('click', e => { e.preventDefault(); registerForm.style.display='none'; loginForm.style.display='block'; authMessage.textContent=''; });

  // Register
  registerBtn.addEventListener('click', async e => {
    e.preventDefault();
    const nome = document.getElementById('reg-name').value.trim();
    const email = document.getElementById('reg-email').value.trim().toLowerCase();
    const password = document.getElementById('reg-password').value;
    if (!nome || !email || !password) { showMessage(authMessage,'Compila tutti i campi.','error'); return; }
    if (password.length < 6) { showMessage(authMessage,'Password minima 6 caratteri.','error'); return; }
    const res = await fetch(API,{ method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'register', nome, email, password })});
    const data = await res.json();
    if (data.success) { showMessage(authMessage,'Registrazione ok. Accedi.','success'); registerForm.style.display='none'; loginForm.style.display='block'; }
    else showMessage(authMessage,data.error || 'Errore','error');
  });

  // Login
  loginBtn.addEventListener('click', async e => {
    e.preventDefault();
    const email = document.getElementById('login-email').value.trim();
    const password = document.getElementById('login-password').value;
    if (!email || !password) { showMessage(authMessage,'Inserisci credenziali.','error'); return; }
    const res = await fetch(API,{ method:'POST', headers:{'Content-Type':'application/json' }, body: JSON.stringify({ action:'login', email, password }) });
    const data = await res.json();
    if (data.success) {
      currentUser = data.user;
      isAdmin = (currentUser.email === 'thomas' || currentUser.nome.toLowerCase().includes('thomas'));
      showApp();
    } else showMessage(authMessage, data.error || 'Errore login','error');
  });

  logoutBtn.addEventListener('click', ()=>{ currentUser=null; isAdmin=false; bookingSection.style.display='none'; authSection.style.display='block'; showMessage(authMessage,'Sei uscito.','success'); });

  function showApp(){
    authSection.style.display='none';
    bookingSection.style.display='block';
    welcomeMsg.textContent = `Benvenuto, ${currentUser.nome}!`;
    const t = todayStr();
    // cliente
    userInterface.style.display = isAdmin ? 'none' : 'block';
    bookingDateInput.min = t; bookingDateInput.value = t; selectedDateUser = t;
    // admin
    barberInterface.style.display = isAdmin ? 'block' : 'none';
    barberDateInput.min = t; barberDateInput.value = t; selectedDateBarber = t;
    // init data
    loadBarbieri().then(()=>{ renderTimeSlots(); });
    renderMyBookings();
    renderBarberBookings(t);
  }

  bookingDateInput.addEventListener('change', ()=>{ selectedDateUser = bookingDateInput.value || todayStr(); renderTimeSlots(); bookingMessage.textContent=''; });
  barberDateInput.addEventListener('change', ()=>{ selectedDateBarber = barberDateInput.value || todayStr(); renderBarberBookings(selectedDateBarber); barberMessage.textContent=''; });

  /* ===== Barbieri ===== */
  async function loadBarbieri(){
    const res = await fetch(API,{ method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'lista_barbieri' })});
    const data = await res.json();
    // select cliente
    bookingBarbiereSel.innerHTML='';
    (data.barbieri||[]).forEach(b=>{
      const opt=document.createElement('option'); opt.value=b.id; opt.textContent=b.nome; bookingBarbiereSel.appendChild(opt);
    });
    // lista admin
    if (isAdmin){
      barberList.innerHTML='';
      (data.barbieri||[]).forEach(b=>{
        const li=document.createElement('li');
        li.textContent = b.nome + ' ';
        const btn=document.createElement('button'); btn.className='btn-delete'; btn.textContent='Elimina';
        btn.onclick = ()=>deleteBarber(b.id);
        li.appendChild(btn);
        barberList.appendChild(li);
      });
    }
  }

  document.getElementById('add-barber-btn').addEventListener('click', addBarber);
  async function addBarber(){
    const nome=document.getElementById('new-barber-name').value.trim();
    const email=document.getElementById('new-barber-email').value.trim();
    const tel=document.getElementById('new-barber-tel').value.trim();
    if(!nome){ alert('Inserisci il nome'); return; }
    const res=await fetch(API,{ method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'aggiungi_barbiere', nome, email, telefono: tel })});
    const data=await res.json();
    if(data.success){ alert('Barbiere aggiunto'); document.getElementById('new-barber-name').value=''; document.getElementById('new-barber-email').value=''; document.getElementById('new-barber-tel').value=''; await loadBarbieri(); renderTimeSlots(); }
    else alert(data.error||'Errore');
  }

  async function deleteBarber(id){
    if(!confirm('Eliminare questo barbiere? Verranno rimosse anche le sue prenotazioni future.')) return;
    const res=await fetch(API,{ method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'elimina_barbiere', id })});
    const data=await res.json();
    if(data.success){ await loadBarbieri(); renderTimeSlots(); renderBarberBookings(selectedDateBarber); }
    else alert(data.error||'Errore');
  }

  /* ===== Prenotazioni ===== */
  async function fetchDayBookings(dateStr){
    const res = await fetch(API,{ method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'prenotazioni_giorno', data: dateStr })});
    const data = await res.json();
    if (data.success){ lastDayBookings = data.prenotazioni || []; } else { lastDayBookings = []; }
  }

  async function renderTimeSlots(){
    timeSlotsContainer.innerHTML='';
    const d = selectedDateUser;
    if (!d) return;
    await fetchDayBookings(d);
    // calcola contatori globali per slot
    const counts = {};
    (lastDayBookings||[]).forEach(p=>{
      const key = (p.orario||'').slice(0,5);
      counts[key] = (counts[key]||0)+1;
    });
    ORARI_AVAILABLE.forEach(orario=>{
      const div=document.createElement('div'); div.className='time-slot';
      const cnt = counts[orario] || 0;
      div.textContent = orario + (cnt>0 ? ` (${cnt}/2)` : '');
      if (cnt >= 2) { div.classList.add('booked'); }
      else { div.addEventListener('click', ()=> attemptBooking(orario)); }
      timeSlotsContainer.appendChild(div);
    });
  }

  async function attemptBooking(orario){
    if (!currentUser){ showMessage(bookingMessage,'Devi essere loggato per prenotare.','error'); return; }
    const servizio = bookingServiceSel.value;
    const barbiere_id = bookingBarbiereSel.value;
    const res = await fetch(API,{ method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'prenota', user_id: currentUser.id, data: selectedDateUser, orario, servizio, barbiere_id })});
    const data = await res.json();
    if (data.success){
      showMessage(bookingMessage, `Prenotazione confermata per ${selectedDateUser} alle ${orario} (${servizio}) con ${bookingBarbiereSel.options[bookingBarbiereSel.selectedIndex]?.text}.`, 'success');
      await renderTimeSlots();
      await renderMyBookings();
    } else {
      showMessage(bookingMessage, data.error || 'Errore prenotazione', 'error');
      await renderTimeSlots();
    }
  }

  async function renderMyBookings(){
    bookingsList.innerHTML=''; myBookingsDiv.style.display='none';
    if (!currentUser) return;
    const res = await fetch(API,{ method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'mie_prenotazioni', user_id: currentUser.id })});
    const data = await res.json();
    if (data.success && data.prenotazioni.length>0){
      myBookingsDiv.style.display='block';
      const arr = data.prenotazioni.slice().sort((a,b)=> a.data.localeCompare(b.data) || a.orario.localeCompare(b.orario));
      for (const p of arr){
        const li=document.createElement('li');
        const hhmm=(p.orario||'').slice(0,5);
        li.textContent = `${p.data} • ${hhmm} • ${p.servizio} • ${p.barbiere}`;
        bookingsList.appendChild(li);
      }
    }
  }

  async function renderBarberBookings(date){
    barberBookingsBody.innerHTML='';
    const res = await fetch(API,{ method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'prenotazioni_giorno', data: date })});
    const data = await res.json();
    if (!data.success || (data.prenotazioni||[]).length === 0){
      const tr=document.createElement('tr'); const td=document.createElement('td');
      td.colSpan=6; td.style.textAlign='center'; td.textContent='Nessuna prenotazione per questo giorno.'; tr.appendChild(td); barberBookingsBody.appendChild(tr); return;
    }
    const grouped = {};
    data.prenotazioni.forEach(p=>{
      const hhmm = (p.orario||'').slice(0,5);
      grouped[hhmm] = grouped[hhmm] || [];
      grouped[hhmm].push(p);
    });
    const times = Object.keys(grouped).sort();
    for (const t of times){
      for (const p of grouped[t]){
        const tr=document.createElement('tr');
        tr.innerHTML = `<td>${t}</td><td>${p.barbiere}</td><td>${p.nome||'-'}</td><td>${p.email||'-'}</td><td>${p.servizio||'-'}</td>`;
        const tdAct=document.createElement('td');
        const btn=document.createElement('button'); btn.className='btn-delete'; btn.textContent='Cancella';
        btn.onclick = async ()=>{
          if(!confirm(`Cancellare prenotazione ${date} ${t} (${p.barbiere})?`)) return;
          const r = await fetch(API,{ method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'cancella', data: date, orario: t, barbiere_id: p.barbiere_id })});
          const d = await r.json();
          if (d.success){ barberMessage.textContent='Prenotazione cancellata.'; renderBarberBookings(date); }
          else barberMessage.textContent = d.error || 'Errore';
        };
        tdAct.appendChild(btn); tr.appendChild(tdAct);
        barberBookingsBody.appendChild(tr);
      }
    }
  }

  // init
  loginForm.style.display='block';
})();
</script>
</body>
</html>
