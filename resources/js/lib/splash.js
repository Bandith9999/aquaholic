/* Back-to-top drop: water burst and splash sound (made in the browser, no audio file).
   The clip is 1.1 s of quiet, then the splash, so it lands as the drop reaches the top.
   The tap starts the clip right away (Safari only allows sound that starts inside a tap). */
export const SPLASH_LEAD = 1.1; // as long as ttDropRise in app.css
const rnd = (a, b) => a + Math.random() * (b - a);
const splashGain = () => (matchMedia('(pointer: coarse)').matches ? 4 : 0.1); // louder on phones: small speakers

/* Water burst where the drop pops */
export function splashAt(x, y) {
  const s = document.createElement('div');
  s.className = 'drop-splash';
  s.setAttribute('aria-hidden', 'true');
  s.style.left = x + 'px';
  s.style.top = y + 'px';
  s.innerHTML = '<i class="ds-flash"></i><i class="ds-ring"></i><i class="ds-ring ds-ring2"></i><i class="ds-ring ds-ring3"></i>';
  const put = (el, props) => { for (const k in props) el.style.setProperty(k, props[k]); s.appendChild(el); };
  for (let i = 0; i < 12; i++) {
    const l = document.createElement('i');
    l.className = 'ds-line';
    put(l, { '--a': ((360 / 12) * i + rnd(-8, 8)).toFixed(0) + 'deg', '--len': rnd(26, 46).toFixed(0) + 'px' });
  }
  for (let i = 0; i < 24; i++) {
    const a = rnd(-25, 205) * Math.PI / 180;
    const dist = rnd(80, 170);
    const d = document.createElement('i');
    d.className = 'ds-drop';
    d.style.animationDelay = rnd(0, 70).toFixed(0) + 'ms';
    d.style.animationDuration = rnd(950, 1250).toFixed(0) + 'ms';
    put(d, { '--dx': (Math.cos(a) * dist * 1.15).toFixed(1) + 'px', '--dy': (Math.sin(a) * dist * 0.75 + 12).toFixed(1) + 'px',
      '--fall': rnd(70, 140).toFixed(0) + 'px', '--r': (a * 180 / Math.PI + 90).toFixed(0) + 'deg', '--sz': rnd(10, 22).toFixed(1) + 'px' });
  }
  for (let i = 0; i < 18; i++) {
    const a = rnd(-20, 200) * Math.PI / 180, dist = rnd(50, 220);
    const b = document.createElement('i');
    b.className = 'ds-dot';
    b.style.animationDelay = rnd(30, 140).toFixed(0) + 'ms';
    put(b, { '--dx': (Math.cos(a) * dist).toFixed(1) + 'px', '--dy': (Math.sin(a) * dist * 0.7 + 30).toFixed(1) + 'px', '--d': rnd(5, 10).toFixed(1) + 'px' });
  }
  document.body.appendChild(s);
  setTimeout(() => s.remove(), 1600);
}

function buildSplash(ctx, t, volume) {
  const out = ctx.createGain();
  out.gain.value = volume;
  const hp = ctx.createBiquadFilter(); hp.type = 'highpass'; hp.frequency.value = 450;
  const lp = ctx.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 3200;
  out.connect(hp); hp.connect(lp); lp.connect(ctx.destination);

  // light spray
  const len = 0.75;
  const buf = ctx.createBuffer(1, Math.floor(ctx.sampleRate * len), ctx.sampleRate);
  const data = buf.getChannelData(0);
  let flick = 1;
  for (let i = 0; i < data.length; i++) {
    if (i % 220 === 0) flick = 0.35 + Math.random() * 0.65;
    data[i] = (Math.random() * 2 - 1) * flick;
  }
  const spray = ctx.createBufferSource();
  spray.buffer = buf;
  const sf = ctx.createBiquadFilter();
  sf.type = 'bandpass'; sf.Q.value = 0.7;
  sf.frequency.setValueAtTime(3000, t);
  sf.frequency.exponentialRampToValueAtTime(1600, t + len);
  const sg = ctx.createGain();
  sg.gain.setValueAtTime(0.0001, t);
  sg.gain.exponentialRampToValueAtTime(0.14, t + 0.09);
  sg.gain.exponentialRampToValueAtTime(0.0001, t + len);
  spray.connect(sf); sf.connect(sg); sg.connect(out);
  spray.start(t); spray.stop(t + len);

  // bubbles
  for (let i = 0; i < 32; i++) {
    const at = t + Math.pow(Math.random(), 1.8) * 0.7;
    const f0 = rnd(700, 2600);
    const dur = rnd(0.025, 0.07);
    const o = ctx.createOscillator(), g = ctx.createGain();
    o.type = 'sine';
    o.frequency.setValueAtTime(f0, at);
    o.frequency.exponentialRampToValueAtTime(f0 * rnd(1.4, 2.2), at + dur);
    const peak = rnd(0.025, 0.06) * (1 - (at - t) / 0.9);
    g.gain.setValueAtTime(0.0001, at);
    g.gain.exponentialRampToValueAtTime(Math.max(peak, 0.002), at + 0.004);
    g.gain.exponentialRampToValueAtTime(0.0001, at + dur);
    o.connect(g); g.connect(out);
    o.start(at); o.stop(at + dur + 0.01);
  }
}

function toWav(buffer) {
  const d = buffer.getChannelData(0), n = d.length, sr = buffer.sampleRate;
  const ab = new ArrayBuffer(44 + n * 2), v = new DataView(ab);
  const w = (o, s) => { for (let i = 0; i < s.length; i++) v.setUint8(o + i, s.charCodeAt(i)); };
  w(0, 'RIFF'); v.setUint32(4, 36 + n * 2, true); w(8, 'WAVEfmt '); v.setUint32(16, 16, true);
  v.setUint16(20, 1, true); v.setUint16(22, 1, true); v.setUint32(24, sr, true);
  v.setUint32(28, sr * 2, true); v.setUint16(32, 2, true); v.setUint16(34, 16, true);
  w(36, 'data'); v.setUint32(40, n * 2, true);
  for (let i = 0; i < n; i++) v.setInt16(44 + i * 2, Math.max(-1, Math.min(1, d[i])) * 32767, true);
  return new Blob([ab], { type: 'audio/wav' });
}

let splashClip = null;
let prepared = false;
export function prepareSplash() {
  if (prepared) return;
  prepared = true;
  const OAC = window.OfflineAudioContext || window.webkitOfflineAudioContext;
  if (!OAC) return;
  try {
    const sr = 44100, off = new OAC(1, Math.ceil(sr * (SPLASH_LEAD + 0.9)), sr);
    buildSplash(off, SPLASH_LEAD, splashGain());
    const done = rendered => {
      const d = rendered.getChannelData(0); let peak = 0;
      for (let i = 0; i < d.length; i++) peak = Math.max(peak, Math.abs(d[i]));
      if (peak > 0.6) for (let i = 0; i < d.length; i++) d[i] *= 0.6 / peak;
      splashClip = new Audio(URL.createObjectURL(toWav(rendered)));
      splashClip.preload = 'auto';
      splashClip.setAttribute('playsinline', '');
    };
    const p = off.startRendering();
    if (p && p.then) p.then(done).catch(() => {});
    else off.oncomplete = e => done(e.renderedBuffer);
  } catch (e) { /* no sound */ }
}

let splashCtx = null;
function liveSplash() {
  const AC = window.AudioContext || window.webkitAudioContext;
  if (!AC) return;
  try {
    if (!splashCtx) splashCtx = new AC();
    if (splashCtx.state !== 'running') splashCtx.resume();
    buildSplash(splashCtx, splashCtx.currentTime + SPLASH_LEAD, splashGain());
  } catch (e) { /* no sound */ }
}

/* call inside the tap */
export function playSplashTap() {
  try { if (navigator.audioSession) navigator.audioSession.type = 'playback'; } catch (e) { /* older browsers */ }
  if (splashClip) {
    try {
      splashClip.currentTime = 0;
      const p = splashClip.play();
      if (p && p.catch) p.catch(liveSplash);
      return;
    } catch (e) { /* fall back */ }
  }
  liveSplash();
}
