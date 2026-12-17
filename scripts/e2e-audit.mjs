// End-to-end browser check of the guardian's data download: the child page offers it, the password is asked first,
// and the file then downloads. Needs a guardian with a child: E2E_GUARDIAN = guardian email.
//
// Browser check: platform staff browse and filter the audit log on the real page; others are refused (headless Chrome, real Livewire).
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
const PROF=join(tmpdir(),'akabago-e2e-audit-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9358',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9358/json')).json(); if(t.length) break;}catch{} await sleep(250); }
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




await login('teacher-one@example.test'); await go('/app/audit');
ok('a teacher is refused', await forbidden()); await logout();
await login('platform@example.test'); await go('/app/audit');
ok('platform staff can open the audit log', (await path())==='/app/audit' && !(await forbidden()));
ok('the menu has an Audit log entry', await ev(`[...document.querySelectorAll('#app-sidebar nav a')].some(a=>a.getAttribute('href')?.endsWith('/app/audit'))`));
const rows=()=>ev(`[...document.querySelectorAll('main li')].filter(l=>(l.getAttribute('wire:key')||'').startsWith('audit-')).length`);
const n=await rows(); ok('entries are listed (up to 50 per page)', n>0 && n<=50, String(n));
await ev(`(s=>{s.value='auth.login';s.dispatchEvent(new Event('change',{bubbles:true}));return 1})(document.querySelector('#f-action'))`); await sleep(1500);
const only=await ev(`[...document.querySelectorAll('main li')].filter(l=>l.getAttribute('wire:key')?.startsWith('audit-')).every(l=>l.querySelector('p.font-extrabold').innerText.trim()==='auth.login')`);
ok('filtering by action shows only that action (and at least one row)', only===true && (await rows())>0, String(await rows()));
await ev(`[...document.querySelectorAll('button')].find(b=>b.getAttribute('wire:click')==='clear')?.click();1`); await sleep(1200);
await setField('#f-learner',"1; DROP TABLE audit_logs"); await sleep(1200);
ok('hostile input is ignored and the page still works', (await rows())>0);
await go('/app/audit'); await sleep(500);
const viewed=await ev(`fetch('/app/audit',{credentials:'include'}).then(r=>r.status)`);
ok('the page reloads fine and no 5xx / JS errors occurred', viewed===200 && failedReq.length===0 && errors.length===0, [...failedReq,...errors].join(' | '));
const bad=results.filter(r=>r.startsWith('FAIL')); console.log(`\n${results.length-bad.length}/${results.length} passed`);
chrome.kill(); ws.close(); process.exit(bad.length?1:0);
