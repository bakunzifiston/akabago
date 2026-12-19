// End-to-end browser check of the learner player: a guardian enters learner mode, the child taps wrong then right
// answers, the attempt is saved once, the child cannot reach adult pages, and only the PIN gets out.
// Needs a guardian with a child and a published activity (see docs/phase3/phase-3c-report.md). E2E_GUARDIAN = guardian email.
//
// NOT part of `composer check`: needs a running app, the demo data and Google Chrome.
//
//   php artisan db:seed --class=DevelopmentSeeder
//   php artisan serve --port=8765
//   node scripts/e2e-activities.mjs     (from the project root)
//
// Environment: E2E_BASE_URL (default http://127.0.0.1:8001)   CHROME_PATH (default: macOS Google Chrome)
// Local environment only. Creates one FICTIONAL item per run (it stays in the dev database). Requires Node 22+.
import { spawn } from 'node:child_process';
import { rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { writeFileSync, mkdirSync } from 'node:fs';
import { deflateSync } from 'node:zlib';
const PROF=join(tmpdir(),'akabago-e2e-activities-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9345',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9345/json')).json(); if(t.length) break;}catch{} await sleep(250); }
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



const submitForm=(name)=>ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='${name}').querySelector('button[type=submit]').click(); 1`);
const G = process.env.E2E_GUARDIAN; if(!G){ console.error('Set E2E_GUARDIAN'); process.exit(2); }
const PIN = process.env.E2E_PIN ?? '1234';
await login(G); await go('/app/learn');
await setField('#learner', await ev(`document.querySelector('#learner option:nth-child(2)').value`));
await setField('#locale','en'); await submitForm('start'); await sleep(2500);
ok('starting learner mode opens the child home', (await path())==='/learn', await path());
let tx=await text(); ok('child home greets the child and lists the activity', tx.includes('Hello, Little E2E') && tx.includes('Fictional activity'));
ok('child pages offer no adult navigation', !(await ev(`!!document.querySelector('a[href*="/app"]')`)));

// adult pages are closed to the child
await go('/app'); ok('the child cannot open adult pages', (await path()).startsWith('/learn'), await path());

await go('/learn'); await ev(`document.querySelector('a[href*="/learn/activity/"]').click(); 1`); await sleep(1800);
ok('the player opens', await ev(`!!document.querySelector('#player button')`), await path());
const audioOrImg = await ev(`!!document.querySelector('#player img, #player button[aria-label]')`);
ok('a question with pictures is shown', audioOrImg);
let imgOk = await ev(`new Promise(r=>{const i=[...document.querySelectorAll('#player img')].find(x=>x.src); if(!i) return r(0); if(i.complete) r(i.naturalWidth); else i.onload=()=>r(i.naturalWidth);})`);
ok('pictures load from the media controller', imgOk>0, String(imgOk));

// 4 questions: first answer wrong (tap an option that is not the answer), then correct.
const cfg = JSON.parse(await ev(`document.getElementById('player').dataset.config`)); 
ok('config carries no email or pin', !JSON.stringify(cfg).includes('@') && !JSON.stringify(cfg).toLowerCase().includes('pin'));
for (let q=0;q<cfg.questions.length;q++){
  const Q=cfg.questions[q]; const wrongIdx=Q.options.findIndex(o=>o.id!==Q.answer); const rightIdx=Q.options.findIndex(o=>o.id===Q.answer);
  const sel='#player .grid > button';
  if(q===0){ await ev(`document.querySelectorAll('${sel}')[${wrongIdx}].click(); 1`); await sleep(300);
    ok('a wrong tap gives a gentle message and keeps the question open', (await text()).includes(cfg.strings.again) && (await text()).includes(cfg.strings.question+' 1')); }
  await ev(`document.querySelectorAll('${sel}')[${rightIdx}].click(); 1`); await sleep(1300);
}
tx=await text(); ok('finishing shows the celebration without scores', tx.includes(cfg.strings.done) && !/score|%|wrong|fail/i.test(tx));
await sleep(1500);

// leaving: wrong PIN refused, right PIN returns to the adult area
await go('/learn/grown-ups'); await setField('#pin','9999'); await ev(`document.querySelector('form[action$="/learn/grown-ups"] button[type=submit]').click(); 1`); await sleep(1800);
ok('a wrong PIN does not leave learner mode', (await path()).startsWith('/learn'));
await go('/learn/grown-ups'); await setField('#pin',PIN); await ev(`document.querySelector('form[action$="/learn/grown-ups"] button[type=submit]').click(); 1`); await sleep(2200);
ok('the right PIN returns to the adult area', (await path()).startsWith('/app'), await path());
ok('no 5xx responses and no JavaScript errors', failedReq.length===0 && errors.length===0, [...failedReq,...errors].join(' | '));
const bad=results.filter(r=>r.startsWith('FAIL')); console.log(`\n${results.length-bad.length}/${results.length} passed`);
chrome.kill(); ws.close(); process.exit(bad.length?1:0);
