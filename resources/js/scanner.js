import jsQR from 'jsqr';

const $ = id => document.getElementById(id);
const csrf = document.querySelector('meta[name=csrf-token]').content;
const studioSel = $('studio');
const video = $('video');
const canvas = $('canvas');
const ctx = canvas.getContext('2d', { willReadFrequently: true });

let busy = false;
let lastToken = '';
let lastAt = 0;

// pintu studio diingat di HP ini supaya tidak dipilih ulang tiap buka
try { studioSel.value = localStorage.getItem('sffDoor') || '0'; } catch {}
studioSel.onchange = () => { try { localStorage.setItem('sffDoor', studioSel.value); } catch {} };

function show(kind, message, t) {
  const box = $('result');
  box.className = 'res ' + kind;
  box.replaceChildren();
  const add = (tag, text, cls) => { const e = document.createElement(tag); e.textContent = text; if (cls) e.className = cls; box.append(e); };
  add('b', { OK: 'ADMITTED', AGAIN: 'ALREADY CHECKED IN', NOT_PAID: 'INVALID', INVALID: 'INVALID', WRONG_STUDIO: 'WRONG STUDIO', ERR: 'ERROR' }[kind] || '', 'head');
  add('span', message);
  if (t) {
    add('strong', `Seat ${t.seat} · ${t.studio}`, 'seat');
    add('span', `${t.holder} · ${t.type} · ${t.code}`, 'sub');
    if (t.at) add('span', `Checked in at ${t.at}`, 'sub');
  }
  navigator.vibrate?.(kind === 'OK' ? 80 : [120, 60, 120]);
}

function showStats(stats) {
  $('stats').replaceChildren(...stats.map(s => {
    const d = document.createElement('div');
    const n = document.createElement('small'); n.textContent = s.name;
    const b = document.createElement('b'); b.textContent = `${s.used} / ${s.sold}`;
    d.append(n, b);
    return d;
  }));
}

async function check(raw) {
  const token = raw.trim();
  if (!token || busy) return;
  if (token === lastToken && Date.now() - lastAt < 4000) return; // QR yang sama masih di depan kamera
  busy = true; lastToken = token; lastAt = Date.now();
  try {
    const r = await fetch('/checkin/scan', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify({ token, studio_id: +studioSel.value || null }),
    });
    if (r.status === 403 || r.status === 419) { lastToken = ''; show('ERR', 'Session expired. Reload the page and enter the PIN again.'); return; }
    if (!r.ok) { lastToken = ''; show('ERR', 'Could not check the ticket. Please try again.'); return; }
    const d = await r.json();
    show(d.result, d.message, d.ticket);
    showStats(d.stats);
  } catch {
    lastToken = '';
    show('ERR', 'No connection. Please try again.');
  } finally {
    setTimeout(() => { busy = false; }, 1500);
  }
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

$('manual').onsubmit = e => { e.preventDefault(); const i = $('token'); check(i.value); i.value = ''; };
