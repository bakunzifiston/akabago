// End-to-end browser check of two-factor sign-in for staff: forced setup, QR code under the CSP, confirmation with a
// real one-time code, recovery codes, and the sign-in challenge.
// Run the server with TWO_FACTOR_ENFORCE=true and pass a FRESH staff user (one without an authenticator): E2E_STAFF=email.
//
// NOT part of `composer check`: needs a running app, the demo data and Google Chrome.
//
//   php artisan db:seed --class=DevelopmentSeeder
//   php artisan serve --port=8765
//   node scripts/e2e-twofactor.mjs     (from the project root)
//
// Environment: E2E_BASE_URL (default http://127.0.0.1:8001)   CHROME_PATH (default: macOS Google Chrome)
// Local environment only. Creates one FICTIONAL item per run (it stays in the dev database). Requires Node 22+.
import { spawn } from 'node:child_process';
import { rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { writeFileSync, mkdirSync } from 'node:fs';
import { deflateSync } from 'node:zlib';
const PROF=join(tmpdir(),'akabago-e2e-twofactor-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9346',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9346/json')).json(); if(t.length) break;}catch{} await sleep(250); }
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




import { createHmac } from 'node:crypto';
const b32=s=>{const A='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';let bits='';for(const c of s.replace(/=+$/,''))bits+=A.indexOf(c).toString(2).padStart(5,'0');const out=[];for(let i=0;i+8<=bits.length;i+=8)out.push(parseInt(bits.slice(i,i+8),2));return Buffer.from(out);};
const totp=(secret,ahead=0)=>{const c=Math.floor(Date.now()/30000)+ahead;const buf=Buffer.alloc(8);buf.writeBigUInt64BE(BigInt(c));const h=createHmac('sha1',b32(secret)).update(buf).digest();const o=h[19]&15;const n=((h[o]&127)<<24|h[o+1]<<16|h[o+2]<<8|h[o+3])%1000000;return String(n).padStart(6,'0');};
const submitForm=(name)=>ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='${name}').querySelector('button[type=submit]').click(); 1`);
const E=process.env.E2E_STAFF; if(!E){console.error('Set E2E_STAFF');process.exit(2);}
await login(E);
ok('staff without an authenticator is sent to the setup page', (await path())==='/app/security', await path());
await go('/app/content'); ok('other pages stay closed until it is set up', (await path())==='/app/security', await path());
ok('the page explains why', (await text()).includes('needs an authenticator app'));
await setField('#current_password','demo-password-123'); await ev(`[...document.querySelectorAll('button')].find(b=>b.getAttribute('wire:click')==='enable').click(); 1`); await sleep(2500);
ok('the QR code renders under the content security policy', await ev(`!!document.querySelector('svg') && document.querySelector('[aria-label="QR code for your authenticator app"] svg')?.getBoundingClientRect().width>50`));
const secret=(await ev(`document.querySelector('span.font-mono')?.innerText`))||'';
ok('a manual key is shown', secret.length>=16, String(secret.length));
await setField('#code','000000'); await submitForm('confirm'); await sleep(1800);
ok('a wrong code does not switch it on', !(await text()).toLowerCase().includes('switched on.') || (await text()).toLowerCase().includes('not switched on'));
await setField('#code',totp(secret)); await submitForm('confirm'); await sleep(2500);
const tx=await text(); ok('the right code switches it on and shows recovery codes once', /authenticator app switched on/i.test(tx) && /recovery codes/i.test(tx) && (await ev(`document.querySelectorAll('ul.font-mono li').length`))===8);
await go('/app'); ok('the portal now opens', (await path())==='/app', await path());
await go('/app/security'); ok('recovery codes are not shown again', (await ev(`document.querySelectorAll('ul.font-mono li').length`))===0);
ok('a required role has no switch-off button', !/switch off/i.test(await text()));
await logout(); await login(E);
ok('signing in again asks for the code', (await path())==='/two-factor-challenge', await path());
await setField('#code','000000'); await ev(`document.querySelector('form[action$="/two-factor-challenge"] button[type=submit]').click(); 1`); await sleep(1800);
ok('a wrong code is refused', (await path())==='/two-factor-challenge');
await setField('#code',totp(secret,1)); await ev(`document.querySelector('form[action$="/two-factor-challenge"] button[type=submit]').click(); 1`); await sleep(2500);
ok('the right code signs in', (await path())==='/app', await path());
ok('no 5xx responses and no JavaScript errors', failedReq.length===0 && errors.length===0, [...failedReq,...errors].join(' | '));
const bad=results.filter(r=>r.startsWith('FAIL')); console.log(`\n${results.length-bad.length}/${results.length} passed`);
chrome.kill(); ws.close(); process.exit(bad.length?1:0);
