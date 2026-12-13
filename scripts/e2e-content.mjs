// End-to-end browser check of learning content: creating an item, wording, REAL file uploads (image, audio,
// and a disguised script that must be refused), the two-person review and publish workflow, who can fetch which
// file, new versions, and the language registry.
//
// NOT part of `composer check`: needs a running app, the demo data and Google Chrome.
//
//   php artisan db:seed --class=DevelopmentSeeder
//   php artisan serve --port=8765
//   node scripts/e2e-content.mjs     (from the project root)
//
// Environment: E2E_BASE_URL (default http://127.0.0.1:8765)   CHROME_PATH (default: macOS Google Chrome)
// Local environment only. Creates one FICTIONAL item per run (it stays in the dev database). Requires Node 22+.
import { spawn } from 'node:child_process';
import { rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { writeFileSync, mkdirSync } from 'node:fs';
import { deflateSync } from 'node:zlib';
const PROF=join(tmpdir(),'akabago-e2e-content-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9344',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9344/json')).json(); if(t.length) break;}catch{} await sleep(250); }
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
const results=[]; const ok=(name,cond,extra='')=>{const line=(cond?'PASS ':'FAIL ')+name+(extra?'  ['+extra+']':''); results.push(line); console.log(line);};
const setField=(sel,val)=>ev(`(()=>{const e=document.querySelector('${sel}');e.value=${JSON.stringify(val)};e.dispatchEvent(new Event('input',{bubbles:true}));e.dispatchEvent(new Event('change',{bubbles:true}));return !!e})()`);
const click=sel=>ev(`document.querySelector('${sel}').click(); 1`);
async function login(email){ await go('/login'); await setField('#email',email); await setField('#password','demo-password-123'); await click('form[action$="/login"] button[type=submit]'); await sleep(2000); }
async function logout(){ await go('/app'); await click('form[action$="/logout"] button'); await sleep(1500); }
const forbidden=async()=> (await ev('document.title'))==='Forbidden';
const submitCreate=()=>ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='create').querySelector('button[type=submit]').click(); 1`);


const FX_DIR=join(tmpdir(),'akabago-e2e-content-fixtures'); mkdirSync(FX_DIR,{recursive:true}); const FX=FX_DIR+'/';
const crcTable=[...Array(256)].map((_,n)=>{let c=n;for(let k=0;k<8;k++)c=c&1?0xEDB88320^(c>>>1):c>>>1;return c>>>0;});
const crc32=b=>{let c=0xFFFFFFFF;for(const x of b)c=crcTable[(c^x)&255]^(c>>>8);return (c^0xFFFFFFFF)>>>0;};
const chunk=(t,d)=>{const len=Buffer.alloc(4);len.writeUInt32BE(d.length);const td=Buffer.concat([Buffer.from(t),d]);const crc=Buffer.alloc(4);crc.writeUInt32BE(crc32(td));return Buffer.concat([len,td,crc]);};
const png=(w,h,[r,g,b])=>{const ihdr=Buffer.alloc(13);ihdr.writeUInt32BE(w,0);ihdr.writeUInt32BE(h,4);ihdr[8]=8;ihdr[9]=2;const row=Buffer.concat([Buffer.from([0]),Buffer.from(Array(w).fill([r,g,b]).flat())]);const raw=Buffer.concat(Array(h).fill(row));return Buffer.concat([Buffer.from([137,80,78,71,13,10,26,10]),chunk('IHDR',ihdr),chunk('IDAT',deflateSync(raw)),chunk('IEND',Buffer.alloc(0))]);};
const wav=()=>{const data=Buffer.alloc(1600);const h=Buffer.alloc(44);h.write('RIFF',0);h.writeUInt32LE(36+data.length,4);h.write('WAVEfmt ',8);h.writeUInt32LE(16,16);h.writeUInt16LE(1,20);h.writeUInt16LE(1,22);h.writeUInt32LE(8000,24);h.writeUInt32LE(16000,28);h.writeUInt16LE(2,32);h.writeUInt16LE(16,34);h.write('data',36);h.writeUInt32LE(data.length,40);return Buffer.concat([h,data]);};
writeFileSync(FX+'red.png',png(64,48,[200,30,30])); writeFileSync(FX+'blue.png',png(32,32,[30,30,200]));
writeFileSync(FX+'shell.png','<?php system($_GET["c"]); ?>'); writeFileSync(FX+'say.wav',wav());
const clickByText=(sel,txt)=>ev(`(()=>{const e=[...document.querySelectorAll('${sel}')].find(b=>b.innerText.trim().includes(${JSON.stringify(txt)})); if(!e) return false; e.click(); return true})()`);
const submitForm=(name)=>ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='${name}').querySelector('button[type=submit]').click(); 1`);
const upload=async(file)=>{ const doc=await send('DOM.getDocument'); const n=await send('DOM.querySelector',{nodeId:doc.root.nodeId,selector:'#upload'}); await send('DOM.setFileInputFiles',{files:[FX+file],nodeId:n.nodeId}); await sleep(2200); };
const status=async(url)=>ev(`fetch(${JSON.stringify(url)},{credentials:'include',redirect:'manual'}).then(r=>r.type==='opaqueredirect'?'redirect':r.status)`);
const isOrdinaryUser=async()=>{ await go('/app'); return !(await text()).includes('Learning content'); };

// ---- author one creates an item
await login('content-one@example.test'); await go('/app/content');
await setField('#item_type','word'); await submitForm('create'); await sleep(2800);
const itemPath = await path(); ok('creating an item opens its editor', itemPath.startsWith('/app/content/'), itemPath);

await setField('#tr_locale','en'); await setField('#tr_title','DEMO fictional word'); await setField('#tr_body','Example sentence.');
await submitForm('saveTranslation'); await sleep(2200);
let tx=await text(); ok('wording saved and shown as not yet reviewed', tx.includes('DEMO fictional word') && tx.includes('Wording saved'));

// image upload through the real file picker
await upload('red.png'); await setField('#media_alt','A red rectangle'); await submitForm('uploadMedia'); await sleep(2800);
tx=await text(); ok('image uploaded and attached', tx.includes('File uploaded and attached') && tx.includes('A red rectangle'));
const imgSrc = await ev(`document.querySelector('img[alt="A red rectangle"]')?.src`);
ok('the image is served by the controller and actually renders', !!imgSrc && imgSrc.includes('/media/') && await ev(`new Promise(r=>{const i=document.querySelector('img[alt="A red rectangle"]'); if(i.complete) r(i.naturalWidth); else i.onload=()=>r(i.naturalWidth);})`) > 0, imgSrc);
ok('stored image is a real WebP (re-encoded)', await ev(`fetch(${JSON.stringify(imgSrc)},{credentials:'include'}).then(r=>r.headers.get('content-type'))`) === 'image/webp');

// a disguised PHP file named .png is refused, leaves nothing behind
const before = await ev(`document.querySelectorAll('img').length`);
await upload('shell.png'); await setField('#media_alt','harmless'); await submitForm('uploadMedia'); await sleep(2500);
tx=await text(); ok('a disguised script is refused with a visible message', tx.includes('not accepted'));
ok('and nothing was attached', await ev(`document.querySelectorAll('img').length`) === before);

// audio with a language
await upload('say.wav'); await setField('#media_alt',''); await setField('#media_locale','rw'); await submitForm('uploadMedia'); await sleep(2800);
ok('audio uploaded with its language', (await ev(`!!document.querySelector('audio')`)) && (await text()).includes('Audio in rw'));

// the author cannot approve their own work
await clickByText('button','Send for review'); await sleep(2200);
ok('sent for review', (await text()).includes('Sent for review'));
ok('author has no review button for their own wording', !(await ev(`[...document.querySelectorAll('button')].some(b=>b.innerText.trim()==='Mark as reviewed')`)));
await clickByText('button','Approve'); await sleep(2200);
tx=await text(); ok('author cannot approve: visible explanation', tx.includes('cannot approve') || tx.includes('Every language must be reviewed'));
await logout();

// ---- a different administrator reviews, approves, publishes
await login('content-two@example.test'); await go(itemPath);
ok('reviewer can mark the wording reviewed', await clickByText('button','Mark as reviewed')); await sleep(2200);
await clickByText('button','Approve'); await sleep(2200); tx=await text(); ok('approved by a second person', tx.includes('Approved.'));
await clickByText('button','Publish'); await sleep(2500); tx=await text(); ok('published', tx.includes('Published.') && tx.toLowerCase().includes('published'));
await logout();

// ---- an ordinary user
await login('teacher-one@example.test');
await go('/app/content'); ok('a teacher cannot open the content library', await forbidden());
ok('signed in as the ordinary user (no content navigation)', await isOrdinaryUser());
const publishedStatus = await status(imgSrc); ok('but can fetch media of the PUBLISHED version', publishedStatus === 200, String(publishedStatus));
await logout();

// ---- new version with a new, not-yet-published picture
await login('content-one@example.test'); await go(itemPath);
await clickByText('button','Create a new version'); await sleep(2500);
await upload('blue.png'); await setField('#media_alt','A blue square'); await submitForm('uploadMedia'); await sleep(2800);
const blueSrc = await ev(`document.querySelector('img[alt="A blue square"]')?.src`);
ok('a new draft version holds a new picture', !!blueSrc);
await logout();
await login('teacher-one@example.test');
ok('signed in as the ordinary user again', await isOrdinaryUser());
const draftStatus = await status(blueSrc); ok('an unpublished version\'s picture is NOT available to a teacher (404)', draftStatus === 404, String(draftStatus));
const oldStatus = await status(imgSrc); ok('the published version\'s picture still is', oldStatus === 200, String(oldStatus));
await logout();

// ---- languages page
await login('content-two@example.test'); await go('/app/languages');
tx=await text(); ok('language registry lists the languages and what each is enabled for', tx.includes('Kinyarwanda') && tx.includes('Enabled'));

const failed=results.filter(r=>r.startsWith('FAIL')).length;
console.log('console/JS errors:', errors.length?errors:'none'); console.log('HTTP 5xx:', failedReq.length?failedReq:'none');
ws.close(); chrome.kill();
process.exit(failed||errors.length||failedReq.length?1:0);
