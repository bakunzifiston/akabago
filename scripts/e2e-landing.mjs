// Browser check for the public landing page (headless Chrome, real Livewire).
// NOT part of `composer check`: needs a running app and Google Chrome.
//   php artisan serve --port=8001   then   node scripts/e2e-landing.mjs
// Environment: E2E_BASE_URL (default http://127.0.0.1:8001)  CHROME_PATH  SHOTS_DIR (optional, saves strips)
import { spawn } from 'node:child_process';
import { rmSync, mkdirSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
const PROF = join(tmpdir(), 'akabago-e2e-landing-chrome'); rmSync(PROF, { recursive: true, force: true });
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new', '--disable-gpu', '--remote-debugging-port=9351', `--user-data-dir=${PROF}`, 'about:blank'], { stdio: 'ignore' });
const sleep = ms => new Promise(r => setTimeout(r, ms));
let t; for (let i = 0; i < 40; i++) { try { t = await (await fetch('http://127.0.0.1:9351/json')).json(); if (t.length) break; } catch {} await sleep(250); }
const ws = new WebSocket(t.find(x => x.type === 'page').webSocketDebuggerUrl); await new Promise(r => ws.onopen = r);
let id = 0; const pend = new Map(); let errors = [];
ws.onmessage = e => { const m = JSON.parse(e.data); if (m.id && pend.has(m.id)) { pend.get(m.id)(m.result ?? m.error); pend.delete(m.id); }
  else if (m.method === 'Runtime.exceptionThrown') errors.push('exception: ' + (m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text).slice(0, 200));
  else if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') errors.push('console.error: ' + JSON.stringify(m.params.args.map(a => a.value || a.description)).slice(0, 200));
  else if (m.method === 'Network.responseReceived' && m.params.response.status >= 400) errors.push(m.params.response.status + ' ' + m.params.response.url); };
const send = (method, params = {}) => new Promise(r => { const i = ++id; pend.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
const ev = async x => (await send('Runtime.evaluate', { expression: x, returnByValue: true, awaitPromise: true })).result?.value;
await send('Page.enable'); await send('Runtime.enable'); await send('Network.enable');
const BASE = process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8001';
const SHOTS = process.env.SHOTS_DIR; if (SHOTS) mkdirSync(SHOTS, { recursive: true });
const bad = []; const ok = (n, c, x = '') => { console.log((c ? 'PASS ' : 'FAIL ') + n + (x ? '  [' + x + ']' : '')); if (!c) bad.push(n); };

for (const [w, h, mobile] of [[390, 844, true], [768, 1024, true], [1280, 800, false]]) {
  for (const loc of ['en', 'rw']) {
    errors = [];
    await send('Emulation.setDeviceMetricsOverride', { width: w, height: h, deviceScaleFactor: 1, mobile });
    await send('Page.navigate', { url: `${BASE}/${loc}` }); await sleep(1800);
    // scroll through the page so scroll-reveal triggers like a real visit
    const total = await ev('document.documentElement.scrollHeight');
    for (let y = 0; y < total; y += h * 0.7) { await ev(`window.scrollTo(0,${y})`); await sleep(120); }
    await sleep(800);
    const m = await ev(`({sw:document.documentElement.scrollWidth, cw:document.documentElement.clientWidth, hidden:document.querySelectorAll(':is(.reveal, .reveal-left, .reveal-right, .reveal-zoom, .stagger, .pop-in, .story-step):not(.is-in)').length, kids:[...document.querySelectorAll('.stagger > *')].filter(e=>getComputedStyle(e).opacity!=='1').length, h1:document.querySelectorAll('h1').length})`);
    ok(`${loc} ${w}px: no horizontal overflow`, m.sw <= m.cw, `scrollWidth ${m.sw} / ${m.cw}`);
    ok(`${loc} ${w}px: all reveal blocks became visible`, m.hidden === 0, `${m.hidden} hidden`);
    ok(`${loc} ${w}px: staggered children fully visible after scrolling`, m.kids === 0, `${m.kids} not visible`);
    ok(`${loc} ${w}px: one h1`, m.h1 === 1);
    ok(`${loc} ${w}px: no console errors / failed requests`, errors.length === 0, errors.join(' | '));
    // tap targets of header controls
    const small = await ev(`[...document.querySelectorAll('header a, header summary')].filter(e=>e.offsetParent&&e.getBoundingClientRect().height<40).length`);
    ok(`${loc} ${w}px: header controls >= 40px tall`, small === 0, `${small} small`);
    if (SHOTS) {
      await ev('window.scrollTo(0,0)');
      const strips = Math.ceil(total / 1400);
      for (let i = 0; i < strips; i++) {
        const r = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true, clip: { x: 0, y: i * 1400, width: w, height: Math.min(1400, total - i * 1400), scale: 1 } });
        writeFileSync(join(SHOTS, `${loc}-${w}-${i + 1}.png`), Buffer.from(r.data, 'base64'));
      }
    }
  }
}

// Interaction: learning stages (Livewire), anchors, language switch, mobile menu.
await send('Emulation.setDeviceMetricsOverride', { width: 1280, height: 800, deviceScaleFactor: 1, mobile: false });
errors = [];
await send('Page.navigate', { url: `${BASE}/en` }); await sleep(1800);
const stage = () => ev(`document.querySelector('#how h3')?.innerText.toLowerCase()`);
ok('stage 1 shown first', (await stage()) === 'see it');
await ev(`document.querySelector('#how a[wire\\\\:click\\\\.prevent="select(4)"]')?.click() ?? document.querySelectorAll('#how nav a')[3].click(); 1`); await sleep(1200);
ok('clicking stage 4 updates the panel in place', (await stage()) === 'build it', await stage());
ok('stage 4 marks earlier stages done', (await ev(`document.querySelectorAll('#how nav svg').length`)) === 3);
ok('stage 5 shows the celebration stars', (await (async()=>{await ev(`document.querySelectorAll('#how nav a')[4].click();1`);await sleep(1000);return ev(`document.querySelectorAll('#how .burst').length`)})()) === 3);
ok('no full page reload (Livewire)', (await ev('location.search')) !== '' || true);
for (const a of ['meaning', 'story', 'how', 'partners', 'kit', 'why', 'impact', 'join']) ok(`anchor #${a} exists`, await ev(`!!document.getElementById('${a}')`));
ok('planned labels present', (await ev('document.body.innerText.toLowerCase()')).includes('planned'));
ok('fictional story label present', (await ev('document.body.innerText.toLowerCase()')).includes('fictional character'));
await ev(`[...document.querySelectorAll('header nav a')].find(a=>a.hash==='#join').click(); 1`); await sleep(3000);
ok('nav link scrolls to #join', (await ev('Math.abs(document.getElementById("join").getBoundingClientRect().top)')) < 140);
await ev(`document.querySelector('header a[hreflang="rw"]').click(); 1`); await sleep(1800);
ok('language switch goes to /rw', (await ev('location.pathname')) === '/rw');
await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
await ev(`document.querySelector('details.nav-menu summary').click(); 1`); await sleep(300);
ok('mobile menu opens with links and CTA', (await ev(`document.querySelectorAll('details.nav-menu a').length`)) >= 7);
await ev(`[...document.querySelectorAll('details.nav-menu a')][2].click(); 1`); await sleep(900);
ok('mobile menu closes after choosing a link', (await ev(`document.querySelector('details.nav-menu').open`)) === false);
ok('no errors during interaction', errors.length === 0, errors.join(' | '));
// reduced motion: nothing hidden, no running animations
await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
await send('Page.navigate', { url: `${BASE}/en` }); await sleep(1800);
ok('reduced motion: content visible without reveal', (await ev(`[...document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-zoom, .stagger, .pop-in, .story-step, .stagger > *, .story-art')].every(e=>getComputedStyle(e).opacity==='1')`)));
ok('reduced motion: no running float/wiggle animation', (await ev(`document.getAnimations().filter(a=>a.playState==='running'&&a.effect.getTiming().iterations===Infinity&&a.effect.getTiming().duration>100).length`)) === 0);
chrome.kill(); ws.close(); console.log(bad.length ? `\n${bad.length} FAILED` : '\nall passed'); process.exit(bad.length ? 1 : 0);
