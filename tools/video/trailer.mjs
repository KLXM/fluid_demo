#!/usr/bin/env node
/**
 * Trailer „fluid für REDAXO 6“ (≈ 75 s; Ton nur im Outro: FOR-Logo mit Vierklang) im Auftritt von fluid.klxm.de: Vorlage „Oranje“, Wortmarken mit Tropfen.
 * Kurze Einstellungen, beschleunigt geschnitten, Titelkarten mit bewegter Schrift, Etiketten im Bild; Untertitel als VTT
 * (de, en).
 *
 *   SITE=https://fluid-minimal.localhost LOGIN_USER=… LOGIN_PASS=… node tools/video/trailer.mjs [--headed]
 *   → tools/video/out/fluid-trailer.{mp4,jpg,de.vtt,en.vtt}
 *   Weitere Umgebung: PLAYWRIGHT (Pfad zum Paket playwright), FFMPEG
 *
 * NUR gegen eine lokale Testinstallation mit fluid plus und dem Demo-Set (fluid:demo --set=redaxo6, fluid-demo:brand).
 * Die Aufnahme speichert nichts: Tippen und Design-Vorschau werden nicht übernommen.
 *
 * Aufnahme per CDP Page.startScreencast (1280 × 720, Faktor 1,5 → 1920 × 1080). Schnitt: Jede Einstellung („shot“) hat eine
 * Geschwindigkeit; nur Bilder innerhalb der Einstellungen kommen ins Video (ffmpeg concat mit Dauer je Bild).
 */
import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { createRequire } from 'node:module';

const DIR = path.dirname(fileURLToPath(import.meta.url));
const BRAND = path.join(DIR, '..', '..', 'assets', 'brand');
const OUT = path.join(DIR, 'out');
const WORK = path.join(DIR, '.work');
const SITE = process.env.SITE || 'https://fluid-minimal.localhost';
const FFMPEG = process.env.FFMPEG || (fs.existsSync('/opt/homebrew/bin/ffmpeg') ? '/opt/homebrew/bin/ffmpeg' : 'ffmpeg');
const require = createRequire(import.meta.url);
const { chromium } = require(process.env.PLAYWRIGHT || 'playwright');
const NAME = 'fluid-trailer';
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const now = () => Date.now() / 1000;
const svg = (f) => 'data:image/svg+xml;base64,' + fs.readFileSync(path.join(BRAND, f)).toString('base64');
const MARK = { fluid: svg('fluid-wordmark-light.svg'), plus: svg('fluid-plus-wordmark-light.svg') };

if (!process.env.LOGIN_USER || !process.env.LOGIN_PASS) {
  console.error('LOGIN_USER und LOGIN_PASS setzen (Test-Benutzer der lokalen Installation).');
  process.exit(1);
}
fs.rmSync(WORK, { recursive: true, force: true });
fs.mkdirSync(path.join(WORK, 'frames'), { recursive: true });
fs.mkdirSync(OUT, { recursive: true });

// ------------------------------------------------------------------ Ebene in der Seite: Zeiger, Etikett, Titelkarten

const OVERLAY = () => {
  if (window.__tr) return;
  window.__tr = true;
  const css = `
    #tr-cursor{position:fixed;z-index:2147483647;left:0;top:0;width:22px;height:22px;margin:-3px 0 0 -3px;pointer-events:none;transition:transform .05s linear}
    #tr-cursor svg{width:22px;height:22px;filter:drop-shadow(0 2px 3px rgba(0,0,0,.35))}
    #tr-cursor.is-down::after{content:"";position:absolute;left:-14px;top:-14px;width:44px;height:44px;border-radius:50%;background:rgba(249,115,22,.35);animation:tr-rip .45s ease-out forwards}
    @keyframes tr-rip{from{transform:scale(.4);opacity:1}to{transform:scale(1.5);opacity:0}}
    #tr-label{position:fixed;z-index:2147483646;left:32px;bottom:32px;padding:13px 22px 13px 18px;border-radius:10px;background:#1C1410;color:#fff;
      font:700 28px/1.15 Inter,system-ui,sans-serif;letter-spacing:-.01em;box-shadow:0 18px 50px rgba(0,0,0,.3);pointer-events:none;
      border-left:7px solid #F97316;transform-origin:left center}
    #tr-label.in{animation:tr-in .45s cubic-bezier(.2,.9,.2,1) both}
    #tr-label[hidden]{display:none}
    @keyframes tr-in{from{opacity:0;transform:translateX(-40px) scale(.96)}to{opacity:1;transform:none}}
    #tr-card{position:fixed;inset:0;z-index:2147483647;display:grid;place-items:center;text-align:center;padding:48px;overflow:hidden;color:#1F1A17;
      background:radial-gradient(800px 520px at 18% 12%,#FFEDD5 0%,transparent 60%),radial-gradient(900px 640px at 88% 92%,#FED7AA 0%,transparent 65%),linear-gradient(135deg,#FFFFFF,#FFF7ED);
      font-family:Inter,system-ui,sans-serif}
    #tr-card[hidden]{display:none}
    #tr-card img{display:block;margin:0 auto;height:120px;width:auto;opacity:0;animation:tr-word .7s cubic-bezier(.2,.9,.2,1) forwards}
    #tr-card h2{margin:30px 0 0;font-size:64px;line-height:1.04;font-weight:800;letter-spacing:-.035em}
    #tr-card p{margin:18px 0 0;font-size:28px;font-weight:500;color:#3D3631}
    #tr-card .w{display:inline-block;opacity:0;animation:tr-word .55s cubic-bezier(.2,.9,.2,1) forwards}
    #tr-card em{font-style:normal;color:#C2410C}
    @keyframes tr-word{from{opacity:0;transform:translateY(36px);filter:blur(8px)}to{opacity:1;transform:none;filter:none}}
    #tr-term{position:fixed;inset:0;z-index:2147483645;display:grid;place-items:center;
      background:radial-gradient(800px 520px at 18% 12%,#FFEDD5 0%,transparent 60%),linear-gradient(135deg,#FFFFFF,#FFF7ED)}
    #tr-term[hidden]{display:none}
    #tr-term .win{width:1000px;border-radius:14px;overflow:hidden;background:#1C1410;box-shadow:0 30px 80px -10px rgba(154,52,18,.35)}
    #tr-term .bar{display:flex;gap:8px;padding:14px 16px;background:#2A201A}#tr-term .bar i{width:12px;height:12px;border-radius:50%;background:#4A3B31;display:block}
    #tr-term .tt{all:initial;display:block;margin:0;padding:22px 26px 28px;min-height:360px;background:#1C1410;color:#F7F2EC;font:500 21px/1.55 "IBM Plex Mono",ui-monospace,SFMono-Regular,Menlo,monospace;white-space:pre-wrap}
    #tr-term .tt span{all:unset;font:inherit;white-space:inherit}#tr-term .tt .cmd{color:#F7F2EC}
    #tr-term .tt .p{color:#FB923C}#tr-term .tt .o{color:#A89E94}#tr-term .tt .ok{color:#86EFAC}
    #tr-term .tt .c{display:inline-block;width:.6em;background:#FB923C;animation:tr-blink 1s steps(1) infinite}
    @keyframes tr-blink{50%{opacity:0}}`;
  const add = () => {
    const st = document.createElement('style');
    st.textContent = css;
    document.head.append(st);
    const c = document.createElement('div');
    c.id = 'tr-cursor';
    c.innerHTML = '<svg viewBox="0 0 24 24"><path d="M4 2l16 9-7 1.6L9.8 20z" fill="#fff" stroke="#111" stroke-width="1.6" stroke-linejoin="round"/></svg>';
    document.body.append(c);
    const pos = JSON.parse(sessionStorage.getItem('tr-pos') || '[640,360]');
    c.style.transform = `translate(${pos[0]}px,${pos[1]}px)`;
    addEventListener('mousemove', (e) => { c.style.transform = `translate(${e.clientX}px,${e.clientY}px)`; sessionStorage.setItem('tr-pos', JSON.stringify([e.clientX, e.clientY])); }, true);
    addEventListener('mousedown', () => { c.classList.remove('is-down'); void c.offsetWidth; c.classList.add('is-down'); }, true);
    const l = document.createElement('div');
    l.id = 'tr-label';
    l.hidden = true;
    document.body.append(l);
    const t = sessionStorage.getItem('tr-label');
    if (t) { l.textContent = t; l.hidden = false; }
  };
  if (document.body) add(); else addEventListener('DOMContentLoaded', add);
};

// ------------------------------------------------------------------ Drehbuch-Werkzeuge

const shots = [];   // { from, to, speed }
const cues = [];    // { from, to, de, en }
const ui = (page) => page.locator('#blocks-ui');

async function label(page, text) {
  await page.evaluate((t) => {
    sessionStorage.setItem('tr-label', t || '');
    const l = document.getElementById('tr-label');
    if (!l) return;
    l.hidden = !t;
    l.textContent = t || '';
    l.classList.remove('in'); void l.offsetWidth; l.classList.add('in');
  }, text);
}

/** Einstellung aufnehmen: Etikett zeigen, Handlung ausführen, im Schnitt mit `speed` abspielen */
async function shot(page, speed, text, fn) {
  if (text) await label(page, text.de);
  const from = now();
  await fn();
  const to = now();
  shots.push({ from, to, speed });
  if (text) cues.push({ from, to, ...text });
}

/** Titelkarte mit bewegter Schrift (Echtzeit) */
async function card(page, html, ms) {
  await label(page, '');
  await page.evaluate((h) => {
    let c = document.getElementById('tr-card');
    if (!c) { c = document.createElement('div'); c.id = 'tr-card'; document.body.append(c); }
    c.innerHTML = `<div>${h}</div>`;
    c.querySelectorAll('.w').forEach((w, i) => { w.style.animationDelay = `${0.25 + i * 0.09}s`; });
    c.hidden = false;
  }, html);
  const from = now();
  await sleep(ms);
  shots.push({ from, to: now(), speed: 1 });
  await page.evaluate(() => { const c = document.getElementById('tr-card'); if (c) c.hidden = true; });
}
/** Konsole: Befehle werden getippt, darunter die Ausgabe (Echtzeit) */
async function terminal(page, lines, text) {
  await label(page, text.de);
  await page.evaluate(() => {
    let t = document.getElementById('tr-term');
    if (!t) { t = document.createElement('div'); t.id = 'tr-term'; t.innerHTML = '<div class="win"><div class="bar"><i></i><i></i><i></i></div><div class="tt"></div></div>'; document.body.append(t); }
    t.querySelector('.tt').innerHTML = '<span class="c">&nbsp;</span>';
    t.hidden = false;
  });
  const from = now();
  for (const [cmd, out] of lines) {
    await page.evaluate(() => { const pre = document.querySelector('#tr-term .tt'); pre.querySelector('.c')?.remove(); pre.insertAdjacentHTML('beforeend', '<span class="p">$ </span><span class="cmd"></span><span class="c">&nbsp;</span>'); });
    for (const ch of cmd) {
      await page.evaluate((c) => { const all = document.querySelectorAll('#tr-term .cmd'); all[all.length - 1].textContent += c; }, ch);
      await sleep(38);
    }
    await sleep(450);
    await page.evaluate((o) => { const pre = document.querySelector('#tr-term .tt'); pre.querySelector('.c')?.remove(); pre.insertAdjacentHTML('beforeend', '\n<span class="' + (o.startsWith('[OK]') ? 'ok' : 'o') + '">' + o.replace(/</g, '&lt;') + '</span>\n<span class="c">&nbsp;</span>'); }, out);
    await sleep(900);
  }
  await sleep(1200);
  shots.push({ from, to: now(), speed: 1 });
  cues.push({ from, to: now(), ...text });
  await page.evaluate(() => { document.getElementById('tr-term').hidden = true; });
}
const words = (s) => s.split(' ').map((w) => `<span class="w">${w}</span>`).join(' ');

async function moveTo(page, locator, { click = true, offset = null, steps = 14 } = {}) {
  await locator.scrollIntoViewIfNeeded();
  const box = await locator.boundingBox();
  if (!box) throw new Error('Element nicht sichtbar: ' + locator);
  const x = box.x + (offset ? offset[0] : box.width / 2);
  const y = box.y + (offset ? offset[1] : Math.min(box.height / 2, 24));
  await page.mouse.move(x, y, { steps });
  await sleep(150);
  if (click) await page.mouse.click(x, y);
  await sleep(200);
}
const goto = async (page, url) => { await page.goto(url); await page.waitForLoadState('networkidle').catch(() => {}); await sleep(400); };
async function scrollSmooth(page, px, steps = 10, pause = 90) {
  for (let i = 0; i < steps; i++) { await page.mouse.wheel(0, px / steps); await sleep(pause); }
}

// ------------------------------------------------------------------ Aufnahme

const browser = await chromium.launch({ headless: !process.argv.includes('--headed') });
const context = await browser.newContext({ viewport: { width: 1280, height: 720 }, deviceScaleFactor: 1.5, locale: 'de-DE', ignoreHTTPSErrors: true });
await context.addInitScript(OVERLAY);
const page = await context.newPage();
page.on('dialog', (d) => d.accept().catch(() => {}));

// Anmelden (Login-Formular des Backends)
await goto(page, `${SITE}/redaxo/`);
await page.locator('input[type=text], input[name*=login]').first().fill(process.env.LOGIN_USER);
await page.locator('input[type=password]').first().fill(process.env.LOGIN_PASS);
await Promise.all([page.waitForLoadState('networkidle'), page.locator('button[type=submit], input[type=submit]').first().click()]);
await sleep(800);

const frames = [];
let t0 = 0;
const session = await context.newCDPSession(page);
session.on('Page.screencastFrame', async (f) => {
  try { await session.send('Page.screencastFrameAck', { sessionId: f.sessionId }); } catch {}
  const file = path.join(WORK, 'frames', String(frames.length).padStart(6, '0') + '.jpg');
  fs.writeFileSync(file, Buffer.from(f.data, 'base64'));
  frames.push({ file, ts: f.metadata.timestamp });
  if (!t0) t0 = f.metadata.timestamp;
});
await session.send('Page.startScreencast', { format: 'jpeg', quality: 92, maxWidth: 1920, maxHeight: 1080, everyNthFrame: 1 });

try {
  await goto(page, `${SITE}/`);
  while (!t0) await sleep(50);

  // Auftakt
  await card(page, `<img src="${MARK.fluid}" alt=""><h2>${words('Bearbeiten. Direkt auf der')} <em>${words('Seite.')}</em></h2><p>${words('Für REDAXO 6.')}</p>`, 3600);

  // 1. Installation in der Konsole
  await terminal(page, [
    ['composer create-project redaxo/project mein-projekt', 'Installing redaxo/core (6.x) … done'],
    ['cd mein-projekt && composer require klxm/fluid_plus', 'Installing klxm/fluid, klxm/routes, klxm/tiptap, klxm/fluid_plus … done'],
    ['php bin/console migrate', '[OK] Migration completed.'],
    ['php bin/console fluid:demo --set=redaxo6 --media', '[OK] 34 pages with 229 blocks created.'],
  ], { de: 'Installieren: Composer und Konsole', en: 'Install: Composer and the console' });

  // 2. Im Backend – alles wie gewohnt
  await goto(page, `${SITE}/redaxo/index.php?page=structure`);
  await shot(page, 1, { de: 'Im Backend: Struktur wie immer', en: 'In the backend: the structure as always' }, async () => {
    await sleep(1600);
    await scrollSmooth(page, 300, 6, 160);
    await sleep(1200);
  });
  await goto(page, `${SITE}/redaxo/index.php?page=content/edit&article_id=${process.env.BACKEND_ARTICLE || 13}&clang=1`);
  await shot(page, 1.1, { de: 'Jedes Element ist ein Slice – auch in Spalten', en: 'Every element is a slice – in columns too' }, async () => {
    const g = page.locator('.fluid-be-grid').first();
    if (await g.count()) {
      await g.scrollIntoViewIfNeeded();
      await page.evaluate(() => scrollBy(0, -170));
    }
    await sleep(2400);
    await scrollSmooth(page, 500, 10, 140);
    await sleep(1400);
  });

  // 3. Website aufrufen, „Bearbeiten“
  await goto(page, `${SITE}/plus`);
  await shot(page, 1, { de: 'Website aufrufen – „Bearbeiten“ antippen', en: 'Open the website – tap “Bearbeiten”' }, async () => {
    await sleep(1400);
    const edit = ui(page).locator('[data-mode="edit"]').first();
    if (await edit.count()) {
      await moveTo(page, edit, { click: false, steps: 22 });
      await sleep(500);
      await Promise.all([page.waitForURL(/fluid_edit=1/).catch(() => {}), edit.click()]);
      await page.waitForLoadState('networkidle').catch(() => {});
    } else {
      await goto(page, `${SITE}/plus?fluid_edit=1`);
    }
    await sleep(1600);
  });

  // 4. Text direkt auf der Seite
  await shot(page, 1, { de: 'Text anklicken. Tippen.', en: 'Click a text. Type.' }, async () => {
    const t = page.locator('section[data-type="hero"] [data-edit="text"]').first();
    await moveTo(page, t, { offset: [80, 16], steps: 22 });
    await page.keyboard.press('End');
    await page.keyboard.type(' Einfach so.', { delay: 120 });
    await sleep(1800);
  });

  // 5. Element-Formular mit Reitern
  await goto(page, `${SITE}/fluid?fluid_edit=1`);
  await shot(page, 1.15, { de: 'Seitenleiste: Inhalt, Darstellung, Abschnitt', en: 'Sidebar: content, appearance, section' }, async () => {
    const s = page.locator('section[data-type="features"]').first();
    await s.scrollIntoViewIfNeeded();
    await page.evaluate(() => scrollBy(0, -220));
    await moveTo(page, s, { click: false, offset: [640, 140], steps: 20 });
    await sleep(700);
    await moveTo(page, ui(page).locator('[data-bb-edit]').first(), { steps: 20 });
    await sleep(1500);
    for (const tab of ['design', 'section', 'content']) {
      await moveTo(page, ui(page).locator(`[data-blocks-tab="${tab}"]`).first(), { steps: 16 });
      await sleep(1300);
    }
  });

  // 6. Design-Vorlagen live
  await goto(page, `${SITE}/plus?fluid_edit=1`);
  await shot(page, 1.3, { de: 'Design-Vorlagen – live umschalten', en: 'Design presets – switch live' }, async () => {
    await moveTo(page, ui(page).locator('[data-design-open]'), { steps: 20 });
    await sleep(1200);
    for (const p of ['native', 'handwerk', 'kanzlei', 'oranje']) {
      const b = ui(page).locator(`[data-preset="${p}"]`);
      if (await b.count()) { await moveTo(page, b, { steps: 14 }); await sleep(1700); }
    }
  });

  // 7. Storytelling der Website (Kit NativeCSS)
  await goto(page, `${SITE}/`);
  await shot(page, 1.6, { de: 'Kit NativeCSS – Storytelling beim Scrollen', en: 'Kit NativeCSS – storytelling on scroll' }, async () => {
    const y = async (sel) => page.evaluate((q) => { const e = document.querySelector(q); return e ? e.getBoundingClientRect().top + scrollY : null; }, sel);
    for (const [sel, len] of [['.sec--scrolly', 1400], ['.ncss-stack-section', 3000], ['.nv-statement', 700], ['.ncss-scroll-horizontal', 2200]]) {
      const top = await y(sel);
      if (null === top) continue;
      await page.evaluate((t) => scrollTo({ top: t - 80, behavior: 'instant' }), top);
      await sleep(450);
      await scrollSmooth(page, len, 34, 95);
      await sleep(400);
    }
  });

  // 8. Seitenbaum und News
  await goto(page, `${SITE}/news?fluid_edit=1`);
  await shot(page, 1.15, { de: 'Seitenbaum und News', en: 'Page tree and news' }, async () => {
    await scrollSmooth(page, 700, 10, 130);
    await page.evaluate(() => scrollTo({ top: 0 }));
    await moveTo(page, ui(page).locator('[data-more]').first(), { steps: 18 });
    await sleep(700);
    const open = ui(page).locator('[data-tree-open]:visible').first();
    if (await open.count()) await moveTo(page, open, { steps: 16 });
    await sleep(1400);
    const toggle = ui(page).locator('[data-tree-toggle]:visible').first();
    if (await toggle.count()) await moveTo(page, toggle, { steps: 16 });
    await sleep(1800);
  });

  // fluid plus
  await card(page, `<img src="${MARK.plus}" alt=""><h2>${words('Die ganze')} <em>${words('Website.')}</em></h2><p>${words('Kits · News · Formulare · Suche · Domains')}</p>`, 3600);

  // 9. Suche mit Tippfehlern
  await goto(page, `${SITE}/suche`);
  await shot(page, 1, { de: 'Suche – auch mit Tippfehlern', en: 'Search – typos included' }, async () => {
    const q = page.locator('.sec--search input[type="search"], .sec--search input[name="q"]').first();
    await moveTo(page, q, { steps: 18 });
    await page.keyboard.type('fluud elemnte', { delay: 110 });
    const go = page.locator('.sec--search button[type="submit"]').first();
    await moveTo(page, go, { click: false, steps: 14 });
    await Promise.all([page.waitForURL(/[?&]q=/), go.click()]);
    await page.waitForLoadState('networkidle').catch(() => {});
    await sleep(1200);
    await scrollSmooth(page, 300, 6, 180);
    await sleep(1400);
  });

  // Abspann
  await card(page, `<img src="${MARK.fluid}" alt=""><h2>${words('fluid.klxm.de')}</h2><p>${words('Open Source · MIT · github.com/KLXM/fluid')}</p>`, 3800);
} finally {
  await session.send('Page.stopScreencast').catch(() => {});
  await browser.close();
}

// ------------------------------------------------------------------ Schnitt

let list = '';
let out = 0;
const timeline = [];
for (const s of shots) {
  const inShot = frames.filter((f) => f.ts >= s.from && f.ts < s.to);
  const before = [...frames].reverse().find((f) => f.ts < s.from);
  const seq = before ? [{ ...before, ts: s.from }, ...inShot] : inShot;
  const start = out;
  seq.forEach((f, i) => {
    const next = seq[i + 1]?.ts ?? s.to;
    const d = Math.max(0.001, (next - f.ts) / s.speed);
    list += `file '${f.file}'\nduration ${d.toFixed(4)}\n`;
    out += d;
  });
  timeline.push({ ...s, start, end: out });
}
list += `file '${frames.at(-1).file}'\n`;
fs.writeFileSync(path.join(WORK, 'frames.txt'), list);

const mp4 = path.join(OUT, NAME + '.mp4');
const body = path.join(WORK, 'body.mp4');
execFileSync(FFMPEG, ['-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', path.join(WORK, 'frames.txt'),
  '-f', 'lavfi', '-i', 'anullsrc=channel_layout=stereo:sample_rate=48000',
  // frames are JPEGs (full range): convert to limited range yuv420p, H.264 High 4.1 – plays everywhere
  '-vf', 'scale=1920:1080:flags=lanczos:in_range=full:out_range=tv,format=yuv420p', '-r', '30', '-fps_mode', 'cfr',
  '-c:v', 'libx264', '-preset', 'slow', '-crf', '19', '-profile:v', 'high', '-level', '4.1', '-pix_fmt', 'yuv420p', '-color_range', 'tv',
  '-c:a', 'aac', '-b:a', '160k', '-ar', '48000', '-shortest', body], { stdio: 'inherit' });
// Outro: Logo „A project by Friends Of REDAXO“ mit Vierklang (assets/video/for-outro.mp4)
const outro = path.join(DIR, '..', '..', 'assets', 'video', 'for-outro.mp4');
execFileSync(FFMPEG, ['-y', '-loglevel', 'error', '-i', body, '-i', outro,
  '-filter_complex', '[0:v][0:a][1:v][1:a]concat=n=2:v=1:a=1[v][a]', '-map', '[v]', '-map', '[a]',
  '-c:v', 'libx264', '-preset', 'slow', '-crf', '19', '-profile:v', 'high', '-level', '4.1', '-pix_fmt', 'yuv420p', '-color_range', 'tv', '-r', '30',
  '-c:a', 'aac', '-b:a', '160k', '-ar', '48000', '-movflags', '+faststart', mp4], { stdio: 'inherit' });
execFileSync(FFMPEG, ['-y', '-loglevel', 'error', '-ss', '1.6', '-i', mp4, '-frames:v', '1', '-q:v', '3', path.join(OUT, NAME + '.jpg')]);

const ts = (x) => { const ms = Math.max(0, Math.round(x * 1000)); return `${String(Math.floor(ms / 3600000)).padStart(2, '0')}:${String(Math.floor(ms / 60000) % 60).padStart(2, '0')}:${String(Math.floor(ms / 1000) % 60).padStart(2, '0')}.${String(ms % 1000).padStart(3, '0')}`; };
const labelled = timeline.filter((s) => cues.some((c) => c.from === s.from));
for (const lang of ['de', 'en']) {
  const vtt = 'WEBVTT\n\n' + labelled.map((s, i) => `${i + 1}\n${ts(s.start)} --> ${ts(s.end)}\n${cues.find((c) => c.from === s.from)[lang]}\n`).join('\n');
  fs.writeFileSync(path.join(OUT, `${NAME}.${lang}.vtt`), vtt);
}
console.log(`${frames.length} Bilder, ${out.toFixed(1)} s → ${mp4}`);
