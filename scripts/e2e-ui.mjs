// End-to-end browser check of the guardian's data download: the child page offers it, the password is asked first,
// and the file then downloads. Needs a guardian with a child: E2E_GUARDIAN = guardian email.
//
// UI check + screenshots: every role at desktop, tablet and phone size. Sidebar, drawer, user menu, keyboard, overflow, errors. Needs the demo seed. Output: SHOTS_DIR (default docs/ui-review).
//
//   php artisan db:seed --class=DevelopmentSeeder
//   php artisan serve --port=8765
//   node scripts/e2e-export.mjs     (from the project root)
//
// Environment: E2E_BASE_URL (default http://127.0.0.1:8001)   CHROME_PATH (default: macOS Google Chrome)
// Local environment only. Creates one FICTIONAL item per run (it stays in the dev database). Requires Node 22+.
import { spawn } from 'node:child_process';
import { rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { writeFileSync, mkdirSync } from 'node:fs';
import { deflateSync } from 'node:zlib';
const PROF=join(tmpdir(),'akabago-e2e-ui-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9362',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9362/json')).json(); if(t.length) break;}catch{} await sleep(250); }
const ws = new WebSocket(t.find(x=>x.type==='page').webSocketDebuggerUrl); await new Promise(r=>ws.onopen=r);
let id=0; const pend=new Map(); const errors=[]; const failedReq=[];
ws.onmessage=e=>{const m=JSON.parse(e.data); if(m.id&&pend.has(m.id)){pend.get(m.id)(m.result??m.error);pend.delete(m.id);}
  else if(m.method==='Runtime.exceptionThrown') errors.push('exception: '+JSON.stringify(m.params.exceptionDetails.text+' '+(m.params.exceptionDetails.exception?.description||'')).slice(0,200));
  else if(m.method==='Runtime.consoleAPICalled'&&m.params.type==='error') errors.push('console.error: '+JSON.stringify(m.params.args.map(a=>a.value||a.description)).slice(0,200));
  else if(m.method==='Network.responseReceived'&&m.params.response.status>=500) failedReq.push(m.params.response.status+' '+m.params.response.url);};
const send=(method,params={})=>new Promise(r=>{const i=++id;pend.set(i,r);ws.send(JSON.stringify({id:i,method,params}));});
const ev=async x=>{const r=await send('Runtime.evaluate',{expression:x,returnByValue:true,awaitPromise:true}); return r.result?.value;};
await send('Page.enable');
ws.addEventListener('message',e=>{const m=JSON.parse(e.data); if(m.method==='Page.javascriptDialogOpening'){ send('Page.handleJavaScriptDialog',{accept:true}); }});await send('Runtime.enable');await send('Network.enable');
const BASE=process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8001';
const go=async p=>{await send('Page.navigate',{url:BASE+p}); await sleep(1800);};
const text=()=>ev('document.body.innerText');
const path=()=>ev('location.pathname');
const results=[]; const ok=(name,cond,extra='')=>{const line=(cond?'PASS ':'FAIL ')+name+(extra?'  ['+extra+']':''); results.push(line); console.log(line);};
const setField=(sel,val)=>ev(`(()=>{const e=document.querySelector('${sel}');e.value=${JSON.stringify(val)};e.dispatchEvent(new Event('input',{bubbles:true}));e.dispatchEvent(new Event('change',{bubbles:true}));return !!e})()`);
const click=sel=>ev(`document.querySelector('${sel}').click(); 1`);
async function login(email){ await go('/login'); await setField('#email',email); await setField('#password','demo-password-123'); await click('form[action$="/login"] button[type=submit]'); await sleep(2000); }
async function logout(){ await go('/app'); await click('form[action$="/logout"] button'); await sleep(1500); }
const forbidden=async()=> (await ev('document.title'))==='Forbidden';
const submitCreate=()=>ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='create').querySelector('button[type=submit]').click(); 1`);




import { execSync } from 'node:child_process';
import { writeFileSync as wf, mkdirSync as mk } from 'node:fs';
const SHOTS=process.env.SHOTS_DIR ?? 'docs/ui-review'; mk(SHOTS,{recursive:true});
const accounts=JSON.parse(execSync(`php -r 'require "vendor/autoload.php"; use Database\\Seeders\\Demo\\DemoDirectory as D; $o=[]; foreach(D::accounts() as $k=>$a){$o[$k]=["email"=>D::email($k),"password"=>D::password($k)];} echo json_encode($o);'`,{encoding:'utf8'}));
const VPS={desktop:[1280,800,false], tablet:[820,1100,true], mobile:[390,844,true]};
const setVp=async(name)=>{ const [w,h,m]=VPS[name]; await send('Emulation.setDeviceMetricsOverride',{width:w,height:h,deviceScaleFactor:1,mobile:m}); };
const shot=async(name,full=false,vp='desktop')=>{
  // Full-page: make the window as tall as the page, so sticky/100vh parts lay out exactly as on a tall screen.
  if (full) { const h=await ev('Math.ceil(document.documentElement.scrollHeight)'); const [w,,m]=VPS[vp]; await send('Emulation.setDeviceMetricsOverride',{width:w,height:Math.min(h,6000),deviceScaleFactor:1,mobile:m}); await sleep(250); }
  const r=await send('Page.captureScreenshot',{format:'png'}); wf(`${SHOTS}/${name}.png`,Buffer.from(r.data,'base64'));
  if (full) await setVp(vp);
};
const vis=(sel)=>ev(`(e=>!!e&&e.getBoundingClientRect().width>0&&getComputedStyle(e).visibility!=='hidden')(document.querySelector('${sel}'))`);
const overflow=()=>ev(`document.documentElement.scrollWidth-document.documentElement.clientWidth`);
const press=async(key)=>{ for (const type of ['keyDown','keyUp']) await send('Input.dispatchKeyEvent',{type,key,code:key==='Escape'?'Escape':key,windowsVirtualKeyCode:key==='Escape'?27:9}); };

// ---------- authentication pages ----------
for (const vp of ['desktop','tablet','mobile']) {
  await setVp(vp); await go('/login'); await sleep(600);
  ok(`login (${vp}): no sideways scroll`, (await overflow())<=0);
  ok(`login (${vp}): illustration panel ${vp==='desktop'?'shown':'hidden'}`, (await vis('aside[aria-hidden]'))===(vp==='desktop'));
  await shot(`login-${vp}`);
}
await setVp('desktop'); await go('/login');
ok('login: email, password, remember-me and forgot link are present', await ev(`!!document.querySelector('#email')&&!!document.querySelector('#password')&&!!document.querySelector('input[name=remember]')&&!!document.querySelector('a[href$="/forgot-password"]')`));
await setField('#password','secret-value-1'); await click('[data-toggle-password]');
ok('login: the eye button shows the password', (await ev(`document.querySelector('#password').type`))==='text');
await click('[data-toggle-password]');
ok('login: and hides it again', (await ev(`document.querySelector('#password').type`))==='password');
await setField('#email','nobody@demo.akabago.test'); await setField('#password','wrong-password-123');
await click('form[action$="/login"] button[type=submit]'); await sleep(1800);
ok('login: a wrong password shows a clear error and stays on the page', (await path())==='/login' && await ev(`!!document.querySelector('[role=alert]')`) && (await ev(`document.querySelector('#email').getAttribute('aria-invalid')`))==='true');
await shot('login-error-desktop');
await go('/forgot-password'); ok('forgot password page renders', await ev(`!!document.querySelector('#email')`)); await shot('forgot-password-desktop');

// ---------- every role ----------
// The app limits sign-ins to 5 a minute per account (by design). This script signs in many times, so it clears the local rate-limit cache first.
const resetLimits=()=>execSync('php artisan cache:clear',{stdio:'ignore'});
resetLimits();
const ROLES={ platform:'platform', content:'author', school:'a.admin', teacher:'a.teacher1', guardian:'a.guardian1', caregiver:'a.caregiver1', multi:'multi' };
for (const [role,key] of Object.entries(ROLES)) {
  const a=accounts[key]; resetLimits();
  for (const vp of ['desktop','tablet','mobile']) {
    await setVp(vp); await go('/login'); await setField('#email',a.email); await setField('#password',a.password); await click('form[action$="/login"] button[type=submit]'); await sleep(2200);
    await go('/app'); await sleep(900);
    const label=`${role} ${vp}`;
    ok(`${label}: signed in and on the home page`, (await path())==='/app');
    ok(`${label}: no sideways scroll`, (await overflow())<=0, String(await overflow()));
    ok(`${label}: exactly one h1`, (await ev(`document.querySelectorAll('h1').length`))===1);
    const sidebarVisible=await vis('#app-sidebar');
    if (vp==='desktop') {
      ok(`${label}: sidebar is shown with the role badge and navigation`, sidebarVisible && await ev(`!!document.querySelector('#app-sidebar nav a[aria-current=page]')`) && (await text()).length>0);
      await shot(`${role}-desktop`, true, 'desktop');
      // collapse to icons, remember, expand
      await click('[data-sidebar-collapse]'); await sleep(400);
      const w=await ev(`document.querySelector('#app-sidebar').getBoundingClientRect().width`);
      ok(`${label}: sidebar collapses to icons`, w<100, String(w));
      if (role==='school') await shot(`${role}-desktop-collapsed`);
      await go('/app'); await sleep(500);
      ok(`${label}: the collapsed state is remembered after reload`, (await ev(`document.querySelector('#app-sidebar').getBoundingClientRect().width`))<100);
      await click('[data-sidebar-collapse]'); await sleep(300);
      ok(`${label}: and expands again`, (await ev(`document.querySelector('#app-sidebar').getBoundingClientRect().width`))>200);
    } else {
      ok(`${label}: sidebar is hidden until the menu button is used`, !sidebarVisible && await vis('[data-sidebar-open]'));
      await shot(`${role}-${vp}`, true, vp);
      await click('[data-sidebar-open]'); await sleep(450);
      ok(`${label}: the drawer opens with navigation`, await vis('#app-sidebar') && (await ev(`document.querySelector('[data-sidebar-open]').getAttribute('aria-expanded')`))==='true');
      const small=await ev(`[...document.querySelectorAll('#app-sidebar nav a')].filter(a=>a.getBoundingClientRect().height<40).length`);
      ok(`${label}: drawer links are finger-sized`, small===0, String(small));
      if (role==='guardian' || role==='school') await shot(`${role}-${vp}-drawer`);
      await press('Escape'); await sleep(450);
      ok(`${label}: Escape closes the drawer`, !(await vis('#app-sidebar')));
    }
    // user menu
    await ev(`document.querySelector('details.user-menu > summary').click();1`); await sleep(250);
    ok(`${label}: user menu opens with Sign out`, await ev(`!!document.querySelector('details.user-menu[open] form[action$="/logout"] button')`));
    if (vp==='desktop' && role==='guardian') await shot(`${role}-desktop-user-menu`);
    await press('Escape'); await sleep(200);
    ok(`${label}: Escape closes the user menu`, !(await ev(`document.querySelector('details.user-menu').open`)));
    await ev(`document.querySelector('details.user-menu > summary').click();1`); await sleep(200);
    await click('details.user-menu[open] form[action$="/logout"] button'); await sleep(1500);
  }
}
// Inner (module) pages: each role's own pages at desktop (screenshot) and phone (overflow). Class and child pages are found from the home page links.
const PAGES={
  platform:['/app/schools','/app/users','/app/reports','/app/audit','/app/curriculum','/app/content','/app/activities','/app/languages','/app/notifications','/app/account','/app/security'],
  content:['/app/content','/app/activities','/app/curriculum/manage'],
  school:['/app/school/years','/app/school/classes','/app/school/staff','/app/reports','/app/class:first'],
  teacher:['/app/classes','/app/class:first'],
  guardian:['/app/children','/app/learn','/app/child:first'],
};
const PAGE_ACCOUNTS={platform:'platform',content:'author',school:'a.admin',teacher:'a.teacher1',guardian:'a.guardian1'};
for (const [role,list] of Object.entries(PAGES)) {
  const a=accounts[PAGE_ACCOUNTS[role]]; resetLimits();
  await setVp('desktop'); await go('/login'); await setField('#email',a.email); await setField('#password',a.password); await click('form[action$="/login"] button[type=submit]'); await sleep(2200);
  for (const pg of list) {
    let url=pg;
    if (pg.includes(':first')) { await go(pg.includes('class')?(role==='teacher'?'/app/classes':'/app/school/classes'):'/app'); const kind=pg.includes('class')?'/app/school/classes/':'/app/children/'; url=await ev(`(a=>a?a.getAttribute('href'):'')([...document.querySelectorAll('main a')].find(a=>(a.getAttribute('href')||'').includes('${kind}')))`); url=url.replace(BASE,''); if(!url) { ok(`${role} ${pg}: found a link`, false); continue; } }
    const name=`page-${role}-${url.replace(/[^a-z0-9]+/gi,'-').replace(/^-|-$/g,'').slice(0,40)}`;
    for (const vp of ['desktop','mobile']) {
      await setVp(vp); await go(url); await sleep(600);
      const label=`${role} ${url} ${vp}`;
      ok(`${label}: opens`, !(await forbidden()) && (await ev('document.querySelectorAll("main h1").length'))>=1);
      ok(`${label}: no sideways scroll`, (await overflow())<=0, String(await overflow()));
      if (vp==='desktop') await shot(name,true,'desktop');
    }
  }
  await setVp('desktop'); await go('/app'); await ev(`document.querySelector('details.user-menu > summary').click();1`); await sleep(200);
  await click('details.user-menu[open] form[action$="/logout"] button'); await sleep(1500);
}
// keyboard: the first Tab reaches the skip link
await send('Emulation.setFocusEmulationEnabled',{enabled:true});
await setVp('desktop'); await go('/login');
ok('keyboard: the very first focusable element is the "skip to content" link, and it appears when focused', await ev(`(()=>{const f=[...document.querySelectorAll('a[href],button,input,select,textarea,summary')].find(e=>e.offsetParent!==null||e.classList.contains('sr-only')); f.focus(); const r=f.getBoundingClientRect(); return f.getAttribute('href')==='#main' && r.width>1 && r.height>1;})()`));
ok('no 5xx responses and no JavaScript errors', failedReq.length===0 && errors.length===0, [...failedReq,...errors].join(' | '));
const bad=results.filter(r=>r.startsWith('FAIL')); console.log(`\n${results.length-bad.length}/${results.length} passed`);
chrome.kill(); ws.close(); process.exit(bad.length?1:0);
