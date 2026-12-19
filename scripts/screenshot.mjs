import { spawn } from 'node:child_process';
import { rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { execFileSync } from 'node:child_process';
const PROF=join(tmpdir(),'akabago-shot-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9343',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9343/json')).json(); if(t.length) break;}catch{} await sleep(250); }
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
const results=[]; const ok=(name,cond,extra='')=>{const l=(cond?'PASS ':'FAIL ')+name+(extra?'  ['+extra+']':''); results.push(l); console.log(l);};
const setField=(sel,val)=>ev(`(()=>{const e=document.querySelector('${sel}');e.value=${JSON.stringify(val)};e.dispatchEvent(new Event('input',{bubbles:true}));e.dispatchEvent(new Event('change',{bubbles:true}));return !!e})()`);
const click=sel=>ev(`document.querySelector('${sel}').click(); 1`);
async function login(email, pw='demo-password-123'){ await go('/login'); await setField('#email',email); await setField('#password',pw); await click('form[action$="/login"] button[type=submit]'); await sleep(2000); }
async function logout(){ await go('/app'); await click('form[action$="/logout"] button'); await sleep(1500); }
const forbidden=async()=> (await ev('document.title'))==='Forbidden';

// Takes screenshots of a page: node scripts/screenshot.mjs /en 1280 out.png [full] [clickSelector...]. Local helper for design review.
import { writeFileSync as wfs } from 'node:fs';
const [pathArg='/en', widthArg='1280', outArg='/tmp/shot.png', fullArg='', ...clicks]=process.argv.slice(2);
const W=Number(widthArg); const mobile=W<700;
await send('Emulation.setDeviceMetricsOverride',{width:W,height:mobile?844:900,deviceScaleFactor:1,mobile});
await go(pathArg); await sleep(1200);
await ev(`window.scrollTo({top:document.body.scrollHeight,behavior:'instant'}); 1`); await sleep(700); await ev(`window.scrollTo({top:0,behavior:'instant'}); 1`); await sleep(700);
for (const c of clicks) { await ev(`document.querySelector(${JSON.stringify(c)})?.click(); 1`); await sleep(900); }
if (fullArg==='full') { const h=await ev('Math.ceil(document.documentElement.scrollHeight)'); await send('Emulation.setDeviceMetricsOverride',{width:W,height:Math.min(h,5000),deviceScaleFactor:1,mobile}); await sleep(500); }
const r=await send('Page.captureScreenshot',{format:'png'}); wfs(outArg,Buffer.from(r.data,'base64'));
console.log('saved',outArg);
chrome.kill(); ws.close(); process.exit(0);
