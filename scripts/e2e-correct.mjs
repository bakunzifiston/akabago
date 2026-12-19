// End-to-end browser check of the guardian's data download: the child page offers it, the password is asked first,
// and the file then downloads. Needs a guardian with a child: E2E_GUARDIAN = guardian email.
//
// Browser check: a guardian corrects their child's details on the real page (headless Chrome, real Livewire).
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
const PROF=join(tmpdir(),'akabago-e2e-correct-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9353',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9353/json')).json(); if(t.length) break;}catch{} await sleep(250); }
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
async function login(email){ await go('/login'); await setField('#email',email); await setField('#password',process.env.E2E_PASSWORD ?? 'demo-password-123'); await click('form[action$="/login"] button[type=submit]'); await sleep(2000); }
async function logout(){ await go('/app'); await click('form[action$="/logout"] button'); await sleep(1500); }
const forbidden=async()=> (await ev('document.title'))==='Forbidden';
const submitCreate=()=>ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='create').querySelector('button[type=submit]').click(); 1`);




const G=process.env.E2E_GUARDIAN; if(!G){console.error('Set E2E_GUARDIAN');process.exit(2);}
await login(G); await go('/app/children');
const link=await ev(`(a=>a&&new URL(a.href).pathname)(document.querySelector('a[href*="/app/children/"]'))`);
ok('the guardian sees their child', !!link, String(link)); await go(link);
const original=await ev(`document.querySelector('h1').innerText`);
const wire=(m)=>ev(`[...document.querySelectorAll('button')].find(b=>b.getAttribute('wire:click')==='${m}')?.click(); 1`);
ok('a correct-details button is offered', await ev(`[...document.querySelectorAll('button')].some(b=>b.getAttribute('wire:click')==='edit')`));
await wire('edit'); await sleep(900);
ok('the edit form opens pre-filled with the current name', (await ev(`document.querySelector('#display_name')?.value`))===original);
const tmp=original+' B';
await setField('#display_name',tmp); await setField('#birth_year','1999'); await setField('#birth_month','1');
await ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='save').querySelector('button[type=submit]').click(); 1`); await sleep(1500);
ok('an impossible birth year is refused with an error and nothing changes', /\S/.test(await ev(`[...document.querySelectorAll('form p')].map(p=>p.innerText).join(' ')`)) && (await ev(`document.querySelector('h1').innerText`))===original);
await setField('#birth_year',''); await setField('#birth_month','');
await ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='save').querySelector('button[type=submit]').click(); 1`); await sleep(1500);
ok('a valid correction saves in place and shows the new name', (await ev(`document.querySelector('h1').innerText`))===tmp, await ev(`document.querySelector('h1').innerText`));
await go(link); ok('the change persists after a reload', (await ev(`document.querySelector('h1').innerText`))===tmp);
await wire('edit'); await sleep(800); await setField('#display_name',original);
await ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='save').querySelector('button[type=submit]').click(); 1`); await sleep(1500);
ok('the original name is restored (demo data left as found)', (await ev(`document.querySelector('h1').innerText`))===original);
ok('no 5xx responses and no JavaScript errors', failedReq.length===0 && errors.length===0, [...failedReq,...errors].join(' | '));
const bad=results.filter(r=>r.startsWith('FAIL')); console.log(`\n${results.length-bad.length}/${results.length} passed`);
chrome.kill(); ws.close(); process.exit(bad.length?1:0);
