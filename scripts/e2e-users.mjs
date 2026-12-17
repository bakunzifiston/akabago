// End-to-end browser check of the guardian's data download: the child page offers it, the password is asked first,
// and the file then downloads. Needs a guardian with a child: E2E_GUARDIAN = guardian email.
//
// Browser check: platform staff find, suspend and reactivate an account on the real People page (headless Chrome, real Livewire).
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
const PROF=join(tmpdir(),'akabago-e2e-users-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9355',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9355/json')).json(); if(t.length) break;}catch{} await sleep(250); }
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




const P=process.env.E2E_PLATFORM ?? 'platform@example.test', T='disposable-e2e@example.test';
const act=(name)=>ev(`[...document.querySelectorAll('li')].find(l=>l.innerText.includes('${T}')).querySelectorAll('button')[0]?.click(); 1`);
const confirm=()=>ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='confirm').querySelector('button[type=submit]').click(); 1`);
const pickReason=(v)=>ev(`(s=>{s.value='${v}';s.dispatchEvent(new Event('change',{bubbles:true}));return 1})(document.querySelector('#reason'))`);
await login('admin-one@example.test'); await go('/app/users');
ok('a school administrator is refused', await forbidden());
await logout();
await login(P); await go('/app/users');
ok('platform staff can open the People page', (await path())==='/app/users' && !(await forbidden()));
await setField('#search','disposable-e2e'); await sleep(1500);
ok('searching finds the account and hides others', (await text()).includes(T) && !(await text()).includes('admin-one@example.test'));
await act(); await sleep(1000);
await pickReason('security-concern'); await setField('#confirm_password','wrong-password'); await confirm(); await sleep(1500);
ok('a wrong password is refused and the account stays active', (await text()).includes('not correct') && (await text()).toLowerCase().includes('active'));
await setField('#confirm_password','demo-password-123'); await confirm(); await sleep(2000);
ok('with the right password the account is suspended', (await text()).toLowerCase().includes('suspended and signed out'));
ok('the list now shows it as Suspended', /suspended/i.test(await ev(`[...document.querySelectorAll('li')].find(l=>l.innerText.includes('${T}')).innerText`)));
await logout();
await go('/login'); await setField('#email',T); await setField('#password','demo-password-123'); await click('form[action$="/login"] button[type=submit]'); await sleep(2000);
ok('the suspended account cannot sign in', (await path())==='/login');
await login(P); await go('/app/users'); await setField('#search','disposable-e2e'); await sleep(1500);
await act(); await sleep(1000);
await pickReason('requested-by-user'); await setField('#confirm_password','demo-password-123'); await confirm(); await sleep(2000);
ok('reactivating works', (await text()).toLowerCase().includes('active again'));
ok('no 5xx responses and no JavaScript errors', failedReq.length===0 && errors.length===0, [...failedReq,...errors].join(' | '));
const bad=results.filter(r=>r.startsWith('FAIL')); console.log(`\n${results.length-bad.length}/${results.length} passed`);
chrome.kill(); ws.close(); process.exit(bad.length?1:0);
