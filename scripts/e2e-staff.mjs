// End-to-end browser check of the guardian's data download: the child page offers it, the password is asked first,
// and the file then downloads. Needs a guardian with a child: E2E_GUARDIAN = guardian email.
//
// Browser check: a school administrator adds and removes a teacher on the real Staff page (headless Chrome, real Livewire).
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
const PROF=join(tmpdir(),'akabago-e2e-staff-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9354',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9354/json')).json(); if(t.length) break;}catch{} await sleep(250); }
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




const A=process.env.E2E_ADMIN ?? 'admin-one@example.test';
await login(A); await go('/app/school/staff');
ok('the staff page opens for a school administrator', (await path())==='/app/school/staff' && !(await forbidden()), await path());
ok('the menu has a Staff entry', await ev(`[...document.querySelectorAll('#app-sidebar nav a')].some(a=>a.getAttribute('href')?.endsWith('/app/school/staff'))`));
ok('the admin role is not offered to a school administrator', !(await ev(`!!document.querySelector('#type')`)));
const email=`e2e-teacher-${Date.now()}@example.test`;
const submit=()=>ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='invite').querySelector('button[type=submit]').click(); 1`);
await setField('#name','E2E Teacher'); await setField('#email','not-an-email'); await submit(); await sleep(1500);
ok('an invalid address is refused and nobody is added', !(await text()).includes('not-an-email') && !(await text()).toLowerCase().includes('invitation sent'));
await setField('#email',email); await submit(); await sleep(2000);
ok('a valid invitation succeeds and the teacher is listed', (await text()).toLowerCase().includes('invitation sent') && (await text()).includes(email));
await setField('#name','Again'); await setField('#email',email); await submit(); await sleep(1500);
ok('inviting the same address again is refused', (await text()).toLowerCase().includes('cannot be invited here'));
const own=await ev(`[...document.querySelectorAll('li')].filter(l=>l.innerText.includes('(you)')).map(l=>!!l.querySelector('button')).join()`);
ok('there is no remove button next to yourself', own==='false', own);
await ev(`[...document.querySelectorAll('li')].find(l=>l.innerText.includes('${email}')).querySelectorAll('button')[0].parentElement.querySelectorAll('button').length && [...[...document.querySelectorAll('li')].find(l=>l.innerText.includes('${email}')).querySelectorAll('button')].find(b=>(b.getAttribute('wire:click')||'').startsWith('end(')).click(); 1`); await sleep(2000);
ok('removing the teacher works and they disappear from the list', !(await text()).includes(email) && (await text()).toLowerCase().includes('removed from this school'));
ok('no 5xx responses and no JavaScript errors', failedReq.length===0 && errors.length===0, [...failedReq,...errors].join(' | '));
const bad=results.filter(r=>r.startsWith('FAIL')); console.log(`\n${results.length-bad.length}/${results.length} passed`);
chrome.kill(); ws.close(); process.exit(bad.length?1:0);
