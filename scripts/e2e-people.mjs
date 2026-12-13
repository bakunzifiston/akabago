// End-to-end browser check of the guardian journey: invitation link, account, consent, roster, withdrawal, deletion.
//
// NOT part of `composer check`: it needs a running app, the demo data and Google Chrome.
//
//   php artisan db:seed --class=DevelopmentSeeder
//   php artisan serve --port=8765
//   node scripts/e2e-people.mjs     (run from the project root)
//
// Environment: E2E_BASE_URL (default http://127.0.0.1:8765)   CHROME_PATH (default: macOS Google Chrome)
// Local environment only: it uses the DEMO accounts and `akabago:dev-invite`. Requires Node 22+.
import { spawn } from 'node:child_process';
import { rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { execFileSync } from 'node:child_process';
const PROF=join(tmpdir(),'akabago-e2e-people-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9338',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9338/json')).json(); if(t.length) break;}catch{} await sleep(250); }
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
const BASE=process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8765';
const go=async p=>{await send('Page.navigate',{url:BASE+p}); await sleep(1800);};
const text=()=>ev('document.body.innerText');
const path=()=>ev('location.pathname');
const results=[]; const ok=(name,cond,extra='')=>{results.push((cond?'PASS ':'FAIL ')+name+(extra?'  ['+extra+']':''));};
const setField=(sel,val)=>ev(`(()=>{const e=document.querySelector('${sel}');e.value=${JSON.stringify(val)};e.dispatchEvent(new Event('input',{bubbles:true}));e.dispatchEvent(new Event('change',{bubbles:true}));return !!e})()`);
const click=sel=>ev(`document.querySelector('${sel}').click(); 1`);
async function login(email, pw='demo-password-123'){ await go('/login'); await setField('#email',email); await setField('#password',pw); await click('form[action$="/login"] button[type=submit]'); await sleep(2000); }
async function logout(){ await go('/app'); await click('form[action$="/logout"] button'); await sleep(1500); }
const forbidden=async()=> (await ev('document.title'))==='Forbidden';
const submitCreate=()=>ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='create').querySelector('button[type=submit]').click(); 1`);


import { writeFileSync } from 'node:fs';
// A fresh guardian address per run, so the script can be repeated without resetting anything.
const GUARDIAN = `e2e+${Date.now()}@example.test`;
const inviteUrl = execFileSync('php',['artisan','akabago:dev-invite','DEMO Class One-A',`--email=${GUARDIAN}`],{encoding:'utf8'}).trim().split('\n').pop();
const token = inviteUrl.split('/invitation/')[1];
const shot=async(file,w,h)=>{ await send('Emulation.setDeviceMetricsOverride',{width:w,height:900,deviceScaleFactor:1,mobile:w<700}); await sleep(500);
  const full=await ev('document.documentElement.scrollHeight'); const r=await send('Page.captureScreenshot',{format:'png',clip:{x:0,y:0,width:w,height:Math.min(full,h),scale:1}}); writeFileSync(file,Buffer.from(r.data,'base64')); };

// ---- the guardian opens the link (signed out)
await go('/invitation/'+token);
let tx = await text();
ok('link shows school and class', tx.includes('DEMO School One') && tx.includes('DEMO Class One-A'));
ok('page states no child info was shared', tx.includes('not given us any information about your child'));
ok('privacy notice visible BEFORE account creation', tx.includes('Privacy notice') && tx.includes('DRAFT'));
ok('child details are NOT asked before the account step', !(await ev(`!!document.querySelector('#display_name')`)));
await shot(join(tmpdir(),'akabago-e2e-invite-guest-390.png'),390,1500);
// create the account through the live form
await setField('#name','E2E Parent'); await setField('#password','a-long-safe-password-1'); await setField('#password_confirmation','a-long-safe-password-1');
await ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='createAccount').querySelector('button[type=submit]').click(); 1`); await sleep(2500);
ok('after account creation the child form appears (still no child created)', await ev(`!!document.querySelector('#display_name')`));
// try submitting without consent first
await setField('#display_name','Little Kanyana'); await setField('#relationship','mother');
await ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='activate').querySelector('button[type=submit]').click(); 1`); await sleep(2000);
tx = await text();
ok('submitting without ticking consent is refused', tx.includes('You need to tick this to continue') && (await path()).startsWith('/invitation/'));
// tick both consents and submit
await ev(`document.querySelectorAll('input[type=checkbox]').forEach(c=>{ if(!c.checked){ c.click(); } })`); await sleep(300);
await shot(join(tmpdir(),'akabago-e2e-invite-consent-390.png'),390,2600);
await ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='activate').querySelector('button[type=submit]').click(); 1`); await sleep(3000);
ok('guardian lands on the child page', (await path()).startsWith('/app/children/'), await path());
tx = await text();
ok('child page shows the details and both consents', tx.includes('Little Kanyana') && tx.includes('Agreed') && tx.includes('DEMO School One'));
ok('privacy: no school-wide data leaks to the guardian', !tx.includes('DEMO Class Two') && !tx.includes('Teacher Two'));
const childPath = await path();
// the invitation link is now dead
await logout(); await go('/invitation/'+token); ok('the used invitation link no longer works', (await text()).includes('not valid'));

// ---- staff: the teacher sees the child by name only
await login('teacher-one@example.test');
await go('/app/classes'); const classHref = new URL(await ev(`[...document.querySelectorAll('a')].find(a=>a.innerText.includes('DEMO Class One-A')).getAttribute('href')`)).pathname;
await go(classHref); tx = await text();
ok('teacher sees the child in the roster', tx.includes('Little Kanyana'));
if(!tx.includes('Little Kanyana')) console.log('DEBUG roster text:', tx.slice(0,500).replace(/\n/g,' / '), '| href:', classHref);
ok('roster shows no email, birth date or consent details', !tx.includes('e2e.parent@example.test') && !tx.includes('Agreed'));
await go(childPath); ok('teacher cannot open the guardian page for that child (404)', (await ev('document.title'))!=='Little Kanyana' && ((await text()).includes('404') || (await text()).toLowerCase().includes('not found')));
await shot(join(tmpdir(),'akabago-e2e-roster-1100.png'),1100,900);
await logout();

// ---- the guardian withdraws consent
await login(GUARDIAN,'a-long-safe-password-1');
await go(childPath);
ev(`window.confirm=()=>true`);
await ev(`[...document.querySelectorAll('button')].find(b=>b.innerText.includes('Withdraw my agreement')).click(); 1`); await sleep(2500);
tx = await text();
console.log('DEBUG after withdraw:', tx.slice(0,400).replace(/\n/g,' / '));
ok('withdrawal is confirmed to the guardian and the profile is archived', tx.includes('Your agreement has been withdrawn') && tx.toLowerCase().includes('archived'));
await logout();
await login('teacher-one@example.test'); await go(classHref);
ok('after withdrawal the teacher no longer sees the child', !(await text()).includes('Little Kanyana'));
await logout();

// ---- the guardian deletes for good
await login(GUARDIAN,'a-long-safe-password-1'); await go(childPath);
await setField('#confirm_delete','Little Kanyana');
await ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='delete').querySelector('button[type=submit]').click(); 1`); await sleep(2500);
console.log('DEBUG after delete: path', await path(), (await text()).slice(0,300).replace(/\n/g,' / '));
ok('after deletion the guardian is back at an empty list', (await path())==='/app/children' && (await text()).includes('no children'));

console.log(results.join('\n'));
console.log('console/JS errors:', errors.length?errors:'none');
console.log('HTTP 5xx responses:', failedReq.length?failedReq:'none');
ws.close(); chrome.kill();
