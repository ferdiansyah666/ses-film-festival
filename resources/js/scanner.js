import jsQR from 'jsqr';

const $ = id => document.getElementById(id);
const csrf = document.querySelector('meta[name=csrf-token]').content;
const studioSel = $('studio');
const video = $('video');
const canvas = $('canvas');
const ctx = canvas.getContext('2d', { willReadFrequently: true });
const modes = [...document.querySelectorAll('[name=mode]')];

let busy = false;
let lastToken = '';
let lastAt = 0;
let pending = ''; // tiket yang sedang menunggu tombol ditekan: scan ulang QR yang sama diabaikan

// pos (Entry/Snack) dan pintu studio diingat di HP ini supaya tidak dipilih ulang tiap buka
const mode = () => modes.find(m => m.checked)?.value || 'entry';
const applyMode = () => { $('door').hidden = mode() === 'snack'; pending = ''; idle(); };
try {
  studioSel.value = localStorage.getItem('sffDoor') || '0';
  const m = modes.find(x => x.value === localStorage.getItem('sffMode')); if (m) m.checked = true;
} catch {}
studioSel.onchange = () => { try { localStorage.setItem('sffDoor', studioSel.value); } catch {} };
modes.forEach(m => m.onchange = () => { try { localStorage.setItem('sffMode', mode()); } catch {} applyMode(); });

function idle() {
  const box = $('result');
  box.className = 'res';
  box.replaceChildren(Object.assign(document.createElement('span'), {
    textContent: mode() === 'snack' ? 'Snack station: point the camera at the ticket QR code.' : 'Point the camera at the ticket QR code.',
  }));
}

function show(kind, message, t, token) {
  const snack = mode() === 'snack';
  const box = $('result');
  box.className = 'res ' + kind;
  box.replaceChildren();
  const add = (tag, text, cls) => { const e = document.createElement(tag); e.textContent = text; if (cls) e.className = cls; box.append(e); return e; };
  add('b', {
    READY: snack ? 'SNACK AVAILABLE' : 'VALID TICKET', OK: snack ? 'SNACK GIVEN' : 'ADMITTED', AGAIN: 'ALREADY CHECKED IN',
    SNACK_TAKEN: 'SNACK ALREADY TAKEN', NOT_PAID: 'INVALID', INVALID: 'INVALID', WRONG_STUDIO: 'WRONG STUDIO', ERR: 'ERROR',
  }[kind] || '', 'head');
  add('span', message);
  if (t) {
    add('strong', `Seat ${t.seat} · ${t.studio}`, 'seat');
    add('span', `${t.holder} · ${t.type} · ${t.code}`, 'sub');
    if (t.entered) add('span', `Checked in at ${t.entered}`, 'sub');
    if (t.snack) add('span', `Snack taken at ${t.snack}`, 'sub');
  }
  // tercatat hanya setelah petugas menekan tombol
  pending = kind === 'READY' || kind === 'AGAIN' ? token : '';
  if (pending) {
    const b = add('button', snack ? 'Give snack' : 'Check in', 'btn act');
    b.type = 'button';
    b.onclick = () => { b.disabled = true; send(token, true); };
  }
  navigator.vibrate?.(kind === 'OK' || kind === 'READY' ? 80 : [120, 60, 120]);
}

function showStats(stats) {
  $('stats').replaceChildren(...stats.map(s => {
    const d = document.createElement('div');
    const n = document.createElement('small'); n.textContent = s.name;
    const b = document.createElement('b'); b.textContent = `${s.used} / ${s.sold}`;
    const k = document.createElement('small'); k.textContent = `Snack ${s.snack}`;
    d.append(n, b, k);
    return d;
  }));
}

// Kode booking (QR tidak terbaca): daftar kursi order itu, tiap kursi punya tombol sendiri.
function showOrder(d, note) {
  const snack = mode() === 'snack';
  pending = '';
  const box = $('result');
  box.className = 'res ORDER';
  box.replaceChildren();
  const add = (parent, tag, text, cls) => { const e = document.createElement(tag); e.textContent = text; if (cls) e.className = cls; parent.append(e); return e; };
  add(box, 'b', `BOOKING ${d.code}`, 'head');
  add(box, 'span', note ? note.text : d.message, note?.ok ? 'sub done' : 'sub');
  const list = add(box, 'div', '', 'tix');
  d.tickets.forEach(t => {
    const row = add(list, 'div', '');
    add(row, 'b', `Seat ${t.seat} · ${t.type}`);
    if (t.result === 'READY' || t.result === 'AGAIN') {
      const b = add(row, 'button', snack ? 'Give snack' : 'Check in', 'btn act');
      b.type = 'button';
      b.onclick = () => { b.disabled = true; send(t.token, true, d.code); };
    } else {
      add(row, 'span', { NOT_PAID: 'Not paid', WRONG_STUDIO: `For ${t.studio}`, SNACK_TAKEN: 'Snack taken' }[t.result] || t.result, 'no');
    }
    add(row, 'small', [t.holder, t.studio, t.entered && `In ${t.entered}`, t.snack && `Snack ${t.snack}`].filter(Boolean).join(' · '));
  });
}

async function send(token, confirm, back = '', note = null) {
  busy = true;
  let hold = 0;
  try {
    const r = await fetch('/checkin/scan', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify({ token, studio_id: +studioSel.value || null, mode: mode(), confirm }),
    });
    if (r.status === 403 || r.status === 419) { lastToken = ''; show('ERR', 'Session expired. Reload the page and enter the PIN again.'); return; }
    if (!r.ok) { lastToken = ''; show('ERR', 'Could not check the ticket. Please try again.'); return; }
    const d = await r.json();
    showStats(d.stats);
    // tombol dari daftar kode booking: muat ulang daftarnya supaya kursi berikutnya bisa langsung diproses
    if (back) return await send(back, false, '', { ok: d.result === 'OK', text: `Seat ${d.ticket?.seat ?? ''}: ${d.message}` });
    if (d.result === 'ORDER') showOrder(d, note);
    else show(d.result, d.message, d.ticket, token);
    if (d.result === 'OK') hold = 6000; // biar layar hijau tidak langsung tertimpa kalau QR masih di depan kamera
  } catch {
    lastToken = '';
    show('ERR', 'No connection. Please try again.');
  } finally {
    lastAt = Date.now() + hold; // QR yang sama masih di depan kamera: jangan langsung terbaca lagi
    setTimeout(() => { busy = false; }, 800);
  }
}

function check(raw) {
  const token = raw.trim();
  if (!token || busy || token === pending) return;
  if (token === lastToken && Date.now() - lastAt < 4000) return; // QR yang sama masih di depan kamera
  lastToken = token; lastAt = Date.now();
  send(token, false);
}

function tick() {
  if (!busy && video.readyState === video.HAVE_ENOUGH_DATA) {
    const w = 480, h = Math.round(video.videoHeight / video.videoWidth * w);
    canvas.width = w; canvas.height = h;
    ctx.drawImage(video, 0, 0, w, h);
    const code = jsQR(ctx.getImageData(0, 0, w, h).data, w, h, { inversionAttempts: 'dontInvert' });
    if (code) check(code.data);
  }
  requestAnimationFrame(tick);
}

$('start').onclick = async () => {
  try {
    video.srcObject = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
    await video.play();
    $('start').hidden = true;
    tick();
  } catch {
    show('ERR', 'The camera could not be opened. Allow camera access (the site must use HTTPS) or use the ticket code field below.');
  }
};

$('manual').onsubmit = e => { e.preventDefault(); const i = $('token'); lastToken = ''; pending = ''; check(i.value); i.value = ''; };

applyMode();
