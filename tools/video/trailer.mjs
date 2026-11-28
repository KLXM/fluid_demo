#!/usr/bin/env node
/**
 * Trailer „fluid für REDAXO 6“ (≈ 40 s, ohne Ton) im Auftritt von fluid.klxm.de: Vorlage „Oranje“, Wortmarken mit Tropfen.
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
    @keyframes tr-word{from{opacity:0;transform:translateY(36px);filter:blur(8px)}to{opacity:1;transform:none;filter:none}}`;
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
  await card(page, `<img src="${MARK.fluid}" alt=""><h2>${words('Bearbeiten. Direkt auf der')} <em>${words('Seite.')}</em></h2><p>${words('Für REDAXO 6.')}</p>`, 2600);

  // 1. Storytelling der Website (Kit NativeCSS): Scrollytelling, gestapelte Karten, Querlauf
  await shot(page, 3, { de: 'Kit NativeCSS – Storytelling beim Scrollen', en: 'Kit NativeCSS – storytelling on scroll' }, async () => {
    const y = async (sel) => page.evaluate((q) => { const e = document.querySelector(q); return e ? e.getBoundingClientRect().top + scrollY : null; }, sel);
    for (const [sel, len] of [['.sec--scrolly', 1400], ['.ncss-stack-section', 3000], ['.ncss-scroll-horizontal', 2200]]) {
      const top = await y(sel);
      if (null === top) continue;
      await page.evaluate((t) => scrollTo({ top: t - 80, behavior: 'instant' }), top);
      await sleep(350);
      await scrollSmooth(page, len, 30, 85);
      await sleep(250);
    }
  });

  // 2. Text direkt auf der Seite
  await goto(page, `${SITE}/plus?fluid_edit=1`);
  await shot(page, 1.4, { de: 'Text anklicken. Tippen.', en: 'Click a text. Type.' }, async () => {
    const t = page.locator('section[data-type="hero"] [data-edit="text"]').first();
    await moveTo(page, t, { offset: [80, 16] });
    await page.keyboard.press('End');
    await page.keyboard.type(' Einfach so.', { delay: 70 });
    await sleep(900);
  });

  // 3. Element-Formular mit Reitern
  await goto(page, `${SITE}/fluid?fluid_edit=1`);
  await shot(page, 2.2, { de: 'Seitenleiste: Inhalt, Darstellung, Abschnitt', en: 'Sidebar: content, appearance, section' }, async () => {
    const s = page.locator('section[data-type="features"]').first();
    await s.scrollIntoViewIfNeeded();
    await page.evaluate(() => scrollBy(0, -220));
    await moveTo(page, s, { click: false, offset: [640, 140] });
    await moveTo(page, ui(page).locator('[data-bb-edit]').first());
    await sleep(900);
    for (const tab of ['design', 'section', 'content']) {
      await moveTo(page, ui(page).locator(`[data-blocks-tab="${tab}"]`).first());
      await sleep(700);
    }
  });

  // 4. Design-Vorlagen live
  await goto(page, `${SITE}/plus?fluid_edit=1`);
  await shot(page, 2.6, { de: 'Design-Vorlagen – live umschalten', en: 'Design presets – switch live' }, async () => {
    await moveTo(page, ui(page).locator('[data-design-open]'));
    await sleep(700);
    for (const p of ['native', 'handwerk', 'kanzlei', 'oranje']) {
      const b = ui(page).locator(`[data-preset="${p}"]`);
      if (await b.count()) { await moveTo(page, b, { steps: 8 }); await sleep(1100); }
    }
  });

  // 5. Seitenbaum und News
  await goto(page, `${SITE}/news?fluid_edit=1`);
  await shot(page, 2, { de: 'Seitenbaum und News', en: 'Page tree and news' }, async () => {
    await scrollSmooth(page, 700, 8);
    await page.evaluate(() => scrollTo({ top: 0 }));
    await moveTo(page, ui(page).locator('[data-more]').first());
    await sleep(400);
    const open = ui(page).locator('[data-tree-open]:visible').first();
    if (await open.count()) await moveTo(page, open);
    await sleep(900);
    const toggle = ui(page).locator('[data-tree-toggle]:visible').first();
    if (await toggle.count()) await moveTo(page, toggle);
    await sleep(1200);
  });

  // fluid plus
  await card(page, `<img src="${MARK.plus}" alt=""><h2>${words('Die ganze')} <em>${words('Website.')}</em></h2><p>${words('Kits · News · Formulare · Suche · Domains')}</p>`, 2600);

  // 6. Suche mit Tippfehlern
  await goto(page, `${SITE}/suche`);
  await shot(page, 1.8, { de: 'Suche – auch mit Tippfehlern', en: 'Search – typos included' }, async () => {
    const q = page.locator('.sec--search input[type="search"], .sec--search input[name="q"]').first();
    await moveTo(page, q);
    await page.keyboard.type('fluud elemnte', { delay: 70 });
    const go = page.locator('.sec--search button[type="submit"]').first();
    await moveTo(page, go, { click: false });
    await Promise.all([page.waitForURL(/[?&]q=/), go.click()]);
    await page.waitForLoadState('networkidle').catch(() => {});
    await sleep(500);
    await scrollSmooth(page, 300, 4, 160);
    await sleep(700);
  });

  // Abspann
  await card(page, `<img src="${MARK.fluid}" alt=""><h2>${words('fluid.klxm.de')}</h2><p>${words('Open Source · MIT · github.com/KLXM/fluid')}</p>`, 3000);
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
execFileSync(FFMPEG, ['-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', path.join(WORK, 'frames.txt'),
  // frames are JPEGs (full range): convert to limited range yuv420p, H.264 High 4.1 – plays everywhere
  '-vf', 'scale=1920:1080:flags=lanczos:in_range=full:out_range=tv,format=yuv420p', '-r', '30', '-fps_mode', 'cfr',
  '-c:v', 'libx264', '-preset', 'slow', '-crf', '19', '-profile:v', 'high', '-level', '4.1', '-pix_fmt', 'yuv420p', '-color_range', 'tv',
  '-movflags', '+faststart', '-an', mp4], { stdio: 'inherit' });
execFileSync(FFMPEG, ['-y', '-loglevel', 'error', '-ss', '1.6', '-i', mp4, '-frames:v', '1', '-q:v', '3', path.join(OUT, NAME + '.jpg')]);

const ts = (x) => { const ms = Math.max(0, Math.round(x * 1000)); return `${String(Math.floor(ms / 3600000)).padStart(2, '0')}:${String(Math.floor(ms / 60000) % 60).padStart(2, '0')}:${String(Math.floor(ms / 1000) % 60).padStart(2, '0')}.${String(ms % 1000).padStart(3, '0')}`; };
const labelled = timeline.filter((s) => cues.some((c) => c.from === s.from));
for (const lang of ['de', 'en']) {
  const vtt = 'WEBVTT\n\n' + labelled.map((s, i) => `${i + 1}\n${ts(s.start)} --> ${ts(s.end)}\n${cues.find((c) => c.from === s.from)[lang]}\n`).join('\n');
  fs.writeFileSync(path.join(OUT, `${NAME}.${lang}.vtt`), vtt);
}
console.log(`${frames.length} Bilder, ${out.toFixed(1)} s → ${mp4}`);
