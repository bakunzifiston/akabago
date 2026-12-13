// End-to-end browser check of curriculum management: registering a source, a real CSV upload, the
// two-person review rule, activation, browsing as an ordinary user, language fallback, retirement.
//
// NOT part of `composer check`: needs a running app, the demo data and Google Chrome.
//
//   php artisan db:seed --class=DevelopmentSeeder
//   php artisan serve --port=8765
//   node scripts/e2e-curriculum.mjs     (from the project root)
//
// Environment: E2E_BASE_URL (default http://127.0.0.1:8765)   CHROME_PATH (default: macOS Google Chrome)
// Local environment only. Uses FICTIONAL data (docs/phase3/examples/fictional-sample.csv). Requires Node 22+.
import { spawn } from 'node:child_process';
import { rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
const PROF=join(tmpdir(),'akabago-e2e-curriculum-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9340',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9340/json')).json(); if(t.length) break;}catch{} await sleep(250); }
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


import { writeFileSync } from 'node:fs';
const CSV=fileURLToPath(new URL('../docs/phase3/examples/fictional-sample.csv', import.meta.url));
const shot=async(file,w,h)=>{ await send('Emulation.setDeviceMetricsOverride',{width:w,height:900,deviceScaleFactor:1,mobile:w<700}); await sleep(500);
  const full=await ev('document.documentElement.scrollHeight'); const r=await send('Page.captureScreenshot',{format:'png',clip:{x:0,y:0,width:w,height:Math.min(full,h),scale:1}}); writeFileSync(file,Buffer.from(r.data,'base64')); };
const clickByText=(sel,txt)=>ev(`(()=>{const e=[...document.querySelectorAll('${sel}')].find(b=>b.innerText.trim().includes(${JSON.stringify(txt)})); if(!e) return false; e.click(); return true})()`);
const submitForm=(name)=>ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='${name}').querySelector('button[type=submit]').click(); 1`);

// ---- nothing is pre-loaded
await login('teacher-one@example.test');
await go('/app/curriculum'); let tx = await text();
ok('with nothing published, the browser says so', tx.includes('No curriculum has been published yet'));
await go('/app/curriculum/manage'); ok('a teacher cannot open the management page', await forbidden());
await logout();

// ---- content admin one prepares a framework
await login('content-one@example.test');
await go('/app/curriculum/manage');
await setField('#doc_title','DEMO fictional document'); await setField('#doc_issuer','DEMO issuer'); await setField('#doc_edition','e2e-'+Date.now());
await submitForm('createSource'); await sleep(2200);
tx = await text(); ok('source document registered, awaiting a second reviewer', tx.includes('DEMO fictional document') && tx.toLowerCase().includes('awaiting review'));
ok('the author has no review button for their own document', !(await ev(`[...document.querySelectorAll('button')].some(b=>b.innerText.includes('Mark as reviewed'))`)));
const srcId = await ev(`document.querySelector('#fw_source option:not([value=""])').value`);
await setField('#fw_name','DEMO fictional framework'); await setField('#fw_issuer','DEMO issuer'); await setField('#fw_version','e2e-'+Date.now());
await setField('#fw_source',srcId);
await submitForm('createFramework'); await sleep(2200);
tx = await text(); ok('draft framework created', tx.includes('DEMO fictional framework') && tx.includes('Draft'));

// real file upload through the browser
const doc = await send('DOM.getDocument'); const node = await send('DOM.querySelector',{nodeId:doc.root.nodeId,selector:'input[type=file]'});
await send('DOM.setFileInputFiles',{files:[CSV],nodeId:node.nodeId}); await sleep(2500);
await clickByText('button','Import'); await sleep(2800);
tx = await text(); ok('CSV upload imported and counts are reported', tx.includes('Imported 1 learning area') && tx.includes('2 skill'), (tx.match(/Imported[^.]*\./)||[''])[0]);
ok('names are flagged as unreviewed drafts', tx.includes('unreviewed'));

// activation is refused until the source is reviewed
await clickByText('button','Make live'); await sleep(2200);
tx = await text(); ok('activation refused while the source is unreviewed', tx.includes('has not been reviewed'));
await logout();

// ---- content admin two reviews the source
await login('content-two@example.test'); await go('/app/curriculum/manage');
ok('the second person can review', await clickByText('button','Mark as reviewed')); await sleep(2200);
tx = await text(); ok('source shows as reviewed by them', tx.toLowerCase().includes('reviewed by demo content admin two'));
await logout();

// ---- content admin one publishes
await login('content-one@example.test'); await go('/app/curriculum/manage');
await clickByText('button','Make live'); await sleep(2500);
tx = await text(); ok('framework is now live', tx.includes('Framework is now live') && tx.toLowerCase().includes('active'));
await logout();

// ---- an ordinary user browses it
await login('teacher-one@example.test'); await go('/app/curriculum');
tx = await text();
ok('teacher sees the live framework and its content', tx.includes('DEMO fictional framework') && tx.includes('DEMO fictional skill one') && tx.includes('DEMO fictional outcome'));
ok('unreviewed wording is visibly marked', tx.includes('draft wording'));
ok('teacher sees no management link', !tx.includes('Manage curriculum'));
await shot(join(tmpdir(),'akabago-e2e-curriculum.png'),1000,900);
await go('/app/curriculum/manage'); ok('teacher still forbidden from management', await forbidden());
await go('/app/curriculum');
await click('a[href$="/language/rw"]'); await sleep(1800); await go('/app/curriculum');
tx=await text();
ok('page switches to Kinyarwanda (labels fall back to English where no translation exists)', tx.includes('Integanyanyigisho') && tx.includes('DEMO fictional skill one'));

// ---- tidy up so the script can be run again: the content admin retires the framework through the UI
await click('a[href$="/language/en"]'); await sleep(1500); await logout();
await login('content-one@example.test'); await go('/app/curriculum/manage');
await clickByText('button','Retire'); await sleep(2200);
ok('the framework can be retired again (keeps the script repeatable)', (await text()).includes('Framework retired'));

console.log(results.join('\n'));
console.log('console/JS errors:', errors.length?errors:'none');
console.log('HTTP 5xx responses:', failedReq.length?failedReq:'none');
ws.close(); chrome.kill();
process.exit(results.some(r=>r.startsWith('FAIL'))||errors.length||failedReq.length?1:0);
