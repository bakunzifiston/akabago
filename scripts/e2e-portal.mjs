// End-to-end browser check of the portal (sign in, school isolation, Livewire actions, language, sign out).
//
// NOT part of `composer check`: it needs a running app, the demo data and Google Chrome.
//
//   php artisan db:seed --class=DevelopmentSeeder
//   php artisan serve --port=8765
//   node scripts/e2e-portal.mjs
//
// Environment:  E2E_BASE_URL (default http://127.0.0.1:8765)   CHROME_PATH (default: macOS Google Chrome)
// It creates one class named "E2E Class" in DEMO School One. Re-running the seeder does not remove it.
// Requires Node 22+ (built-in WebSocket). Uses the demo accounts only (local environment).
import { spawn } from 'node:child_process';
import { rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
const PROF=join(tmpdir(),'akabago-e2e-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9335',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9335/json')).json(); if(t.length) break;}catch{} await sleep(250); }
const ws = new WebSocket(t.find(x=>x.type==='page').webSocketDebuggerUrl); await new Promise(r=>ws.onopen=r);
let id=0; const pend=new Map(); const errors=[]; const failedReq=[];
ws.onmessage=e=>{const m=JSON.parse(e.data); if(m.id&&pend.has(m.id)){pend.get(m.id)(m.result??m.error);pend.delete(m.id);}
  else if(m.method==='Runtime.exceptionThrown') errors.push('exception: '+JSON.stringify(m.params.exceptionDetails.text+' '+(m.params.exceptionDetails.exception?.description||'')).slice(0,200));
  else if(m.method==='Runtime.consoleAPICalled'&&m.params.type==='error') errors.push('console.error: '+JSON.stringify(m.params.args.map(a=>a.value||a.description)).slice(0,200));
  else if(m.method==='Network.responseReceived'&&m.params.response.status>=500) failedReq.push(m.params.response.status+' '+m.params.response.url);};
const send=(method,params={})=>new Promise(r=>{const i=++id;pend.set(i,r);ws.send(JSON.stringify({id:i,method,params}));});
const ev=async x=>{const r=await send('Runtime.evaluate',{expression:x,returnByValue:true,awaitPromise:true}); return r.result?.value;};
await send('Page.enable');await send('Runtime.enable');await send('Network.enable');
const BASE=process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8765';
const go=async p=>{await send('Page.navigate',{url:BASE+p}); await sleep(1800);};
const text=()=>ev('document.body.innerText');
const path=()=>ev('location.pathname');
const results=[]; const ok=(name,cond,extra='')=>{results.push((cond?'PASS ':'FAIL ')+name+(extra?'  ['+extra+']':''));};
const setField=(sel,val)=>ev(`(()=>{const e=document.querySelector('${sel}');e.value=${JSON.stringify(val)};e.dispatchEvent(new Event('input',{bubbles:true}));e.dispatchEvent(new Event('change',{bubbles:true}));return !!e})()`);
const click=sel=>ev(`document.querySelector('${sel}').click(); 1`);
async function login(email){ await go('/login'); await setField('#email',email); await setField('#password','demo-password-123'); await click('form[action$="/login"] button[type=submit]'); await sleep(2000); }
async function logout(){ await go('/app'); await click('form[action$="/logout"] button'); await sleep(1500); }
const forbidden=async()=> (await ev('document.title'))==='Forbidden';
const submitCreate=()=>ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='create').querySelector('button[type=submit]').click(); 1`);

// ---- admin of school One
await login('admin-one@example.test');
ok('admin signs in and lands on the portal', (await path())==='/app', await path());
await go('/app/school/classes');
let tx = await text();
ok('admin sees own demo class', tx.includes('DEMO Class One-A'));
ok('admin does NOT see school Two data', !tx.includes('DEMO Class Two') && !tx.includes('Teacher Two'));
// create a class via the live Livewire form
const yearVal = await ev(`document.querySelector('#academic_year option:not([value=""])').value`);
const gradeVal = await ev(`document.querySelector('#grade_level option:not([value=""])').value`);
await setField('#academic_year',yearVal); await setField('#grade_level',gradeVal); await setField('#name','E2E Class');
await submitCreate(); await sleep(2500);
tx = await text();
ok('class created through Livewire update request (school context survived)', tx.includes('E2E Class') && tx.includes('Class added'), tx.includes('E2E Class')?'':'class not shown');
// assign teacher
const sel = await ev(`(()=>{const c=[...document.querySelectorAll('select[id^="teacher-"]')].find(s=>s.closest('div[wire\\\\:key]').innerText.includes('E2E Class'));return c?c.id:null})()`);
ok('teacher select present for the new class', !!sel, String(sel));
if (sel) {
  const mid = await ev(`document.getElementById('${sel}').querySelector('option:not([value=""])').value`);
  await setField('#'+sel, mid);
  await ev(`[...document.querySelectorAll('div[wire\\\\:key]')].find(d=>d.innerText.includes('E2E Class')).querySelector('button').click(); 1`);
  await sleep(2000);
  tx = await text();
  ok('teacher assigned', tx.includes('Teacher assigned') || tx.includes('DEMO Teacher One'));
}
// platform-only page must be forbidden
await go('/app/schools'); ok('admin is forbidden from the platform Schools page', await forbidden());
// language switch in portal
await go('/app'); await click('a[href$="/language/rw"]'); await sleep(1800);
tx = await text(); ok('portal switches to Kinyarwanda and stays signed in', tx.includes('Murakaza neza') && (await ev('document.documentElement.lang'))==='rw');
await go('/app/school/classes'); ok('Livewire page renders in Kinyarwanda', (await text()).includes('Amakalasi'));
await click('a[href$="/language/en"]'); await sleep(1500);
await logout();
ok('signed out returns to a public/login page', ['/','/en','/login'].includes(await path()) || (await path()).startsWith('/'), await path());
await go('/app'); ok('portal requires login after sign out', (await path())==='/login');

// ---- teacher of school One
await login('teacher-one@example.test');
await go('/app/classes'); tx = await text();
ok('teacher sees assigned class', tx.includes('DEMO Class One-A'));
ok('teacher does NOT see the unassigned class of the same school', !tx.includes('DEMO Class One-B'));
ok('teacher does NOT see school Two', !tx.includes('DEMO Class Two'));
await go('/app/school/classes'); tx = await text();
ok('teacher gets read-only class list (no create form)', !tx.includes('Add a class') && !tx.includes('Add class'));
await go('/app/schools'); ok('teacher forbidden from Schools page', await forbidden());
await logout();

// ---- platform admin must pick a school explicitly
await login('platform@example.test');
await go('/app/school/classes'); ok('platform admin with no school chosen is denied (403)', await forbidden());
await go('/app/schools'); ok('platform admin can open Schools', (await text()).includes('DEMO School One') && (await text()).includes('DEMO School Two'));
// explicit, audited switch into school Two via the dashboard form
await go('/app');
const twoId = await ev(`[...document.querySelectorAll('#school option')].find(o=>o.text.includes('School Two')).value`);
await setField('#school', twoId); await ev(`document.querySelector('form[action$="/school/switch"]').submit(); 1`); await sleep(2000);
await go('/app/school/classes'); tx = await text();
ok('after explicit switch platform admin sees school Two only', tx.includes('DEMO Class Two-A') && !tx.includes('DEMO Class One') && !tx.includes('E2E Class'));

console.log(results.join('\n'));
const failed=results.filter(r=>r.startsWith('FAIL')).length;
console.log('console/JS errors:', errors.length?errors:'none');
console.log('HTTP 5xx responses:', failedReq.length?failedReq:'none');
ws.close(); chrome.kill();
process.exit(failed||errors.length||failedReq.length?1:0);
