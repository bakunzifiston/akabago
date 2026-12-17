// End-to-end browser check of the guardian's data download: the child page offers it, the password is asked first,
// and the file then downloads. Needs a guardian with a child: E2E_GUARDIAN = guardian email.
//
// Browser check: every signed-in screen at phone width has no sideways scrolling and finger-sized controls (headless Chrome).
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
const PROF=join(tmpdir(),'akabago-e2e-mobile-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9357',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9357/json')).json(); if(t.length) break;}catch{} await sleep(250); }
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




import { writeFileSync as wf } from 'node:fs';
const W=+(process.env.E2E_WIDTH ?? 390), SHOTS=process.env.SHOTS_DIR;
await send('Emulation.setDeviceMetricsOverride',{width:W,height:844,deviceScaleFactor:1,mobile:true});
const GUARD=process.env.E2E_GUARDIAN ?? 'guardian-e2e1797261877@example.test';
const audit=async(label)=>{
  await sleep(900);
  const m=await ev(`(()=>{const vw=document.documentElement.clientWidth;
    const over=document.documentElement.scrollWidth-vw;
    const wide=[...document.querySelectorAll('body *')].filter(e=>{const r=e.getBoundingClientRect();return r.width>0&&r.right>vw+1&&!e.closest('svg')&&getComputedStyle(e).position!=='fixed'}).slice(0,4).map(e=>e.tagName+'.'+String(e.className).slice(0,50)+' r='+Math.round(e.getBoundingClientRect().right));
    const small=[...document.querySelectorAll('main a, main button, main summary, header a, header button, header select, main select, main input:not([type=hidden]):not([type=checkbox]):not([type=radio])')].filter(e=>e.offsetParent&&!e.closest('.sr-only')&&(e.getBoundingClientRect().height<38||e.getBoundingClientRect().width<38)&&getComputedStyle(e).display!=='inline'&&!(e.tagName==='A'&&e.closest('p,li')&&getComputedStyle(e).display==='inline')).slice(0,5).map(e=>(e.innerText||e.getAttribute('aria-label')||e.id||e.tagName).trim().slice(0,30)+' '+Math.round(e.getBoundingClientRect().width)+'x'+Math.round(e.getBoundingClientRect().height));
    return {over,wide,small};})()`);
  ok(`${label}: no sideways scroll`, m.over<=0, m.over>0?`${m.over}px over; ${m.wide.join(' | ')}`:'');
  ok(`${label}: controls are finger-sized`, m.small.length===0, m.small.join(' | '));
  if(SHOTS){ const r=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true}); wf(`${SHOTS}/${label.replace(/[^a-z0-9]+/gi,'-')}-${W}.png`,Buffer.from(r.data,'base64')); }
};
const visit=async(p,label)=>{ await go(p); await audit(label); };
await login(GUARD);
await visit('/app','guardian home'); await visit('/app/children','guardian children');
const child=await ev(`(a=>a&&new URL(a.href).pathname)(document.querySelector('a[href*="/app/children/"]'))`);
if(child){ await visit(child,'guardian child page'); await ev(`[...document.querySelectorAll('button')].find(b=>b.getAttribute('wire:click')==='edit')?.click();1`); await audit('guardian child edit form'); }
await visit('/app/learn','guardian learn'); await visit('/app/security','security');
await logout();
await login('admin-one@example.test');
await visit('/app','school admin home'); await visit('/app/school/classes','classes'); await visit('/app/reports','school reports'); await visit('/app/school/staff','staff'); await visit('/app/school/years','years');
const roster=await ev(`(a=>a&&new URL(a.href).pathname)(document.querySelector('a[href*="/app/school/classes/"]'))`); await go('/app/school/classes');
const r2=await ev(`(a=>a&&new URL(a.href).pathname)(document.querySelector('a[href*="/app/school/classes/"]'))`); if(r2) await visit(r2,'class roster');
await logout();
await login('teacher-one@example.test'); await visit('/app','teacher home'); await visit('/app/classes','my classes'); await visit('/app/notifications','notifications'); await logout();
await login('platform@example.test');
await visit('/app','platform home'); await visit('/app/users','people'); await visit('/app/reports','platform reports'); await visit('/app/account','account'); await visit('/app/audit','audit log'); await visit('/app/schools','schools'); await visit('/app/content','content library'); await visit('/app/curriculum','curriculum'); await visit('/app/activities','activities'); await visit('/app/languages','languages');
ok('no 5xx responses and no JavaScript errors', failedReq.length===0 && errors.length===0, [...failedReq,...errors].join(' | '));
const bad=results.filter(r=>r.startsWith('FAIL')); console.log(`\n${results.length-bad.length}/${results.length} passed`);
chrome.kill(); ws.close(); process.exit(bad.length?1:0);
