// End-to-end browser check of the guardian's data download: the child page offers it, the password is asked first,
// and the file then downloads. Needs a guardian with a child: E2E_GUARDIAN = guardian email.
//
// Browser check of the local DEMO environment: every demo role signs in with its own credentials, lands on the right home page, can open every link in its menu, and cannot reach the other school. Needs `php artisan db:seed --class=DemoSeeder` first.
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
const PROF=join(tmpdir(),'akabago-e2e-demo-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9361',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9361/json')).json(); if(t.length) break;}catch{} await sleep(250); }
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




import { execSync } from 'node:child_process';
const run=(cmd)=>execSync(cmd,{encoding:'utf8',cwd:process.cwd()}).trim();
const accounts=JSON.parse(run(`php -r 'require "vendor/autoload.php"; use Database\\Seeders\\Demo\\DemoDirectory as D; $o=[]; foreach(D::accounts() as $k=>$a){$o[]=["key"=>$k,"email"=>D::email($k),"password"=>D::password($k),"role"=>$a["role"]];} echo json_encode($o);'`));
const ids=JSON.parse(run(`php artisan tinker --execute='echo json_encode(["classes"=>DB::table("school_classes")->where("name","like","%(demo)")->pluck("public_id","name"),"children"=>DB::table("learners")->whereIn("display_name",["Keza","Gaju","Ineza","Teta","Tito"])->pluck("public_id","display_name")]);' | tail -1`));
const expect={ super:['Active schools'], platform:['Active schools'], author:['Waiting for review'], reviewer:['Waiting for review'],
  'a.admin':['Your school'], 'b.admin':['Your school'], 'a.teacher1':['Your classes','Sunflowers'], 'a.teacher2':['Your classes','Hummingbirds'], 'b.teacher1':['Your classes','Lakeside'], 'b.teacher2':['Your classes','Hilltop'],
  'a.guardian1':['Your children','Keza'], 'b.guardian2':['Your children'], 'a.caregiver1':['Your children','Keza'], 'a.caregiver.paused':['paused'], multi:['Your classes','Your children','Dusabe'] };
const lc=(t)=>t.toLowerCase();
const signOut=async()=>{ await ev(`document.querySelector('form[action$="/logout"] button')?.click();1`); await sleep(1200); };
for (const a of accounts) {
  await go('/login'); await setField('#email',a.email); await setField('#password',a.password);
  await click('form[action$="/login"] button[type=submit]'); await sleep(2200);
  if (a.key==='a.guardian.suspended') { ok(`${a.key}: the suspended account is refused`, (await path())==='/login'); continue; }
  ok(`${a.key}: signs in with its own password`, (await path())==='/app', await path());
  const body=lc(await text());
  const wanted=expect[a.key]??[]; const missing=wanted.filter(w=>!body.includes(lc(w)) && !(['a.guardian2','b.guardian1','b.caregiver1'].includes(a.key)));
  ok(`${a.key}: home page shows its own panels`, missing.length===0, missing.join(', '));
  const links=await ev(`[...new Set([...document.querySelectorAll('#app-sidebar nav a')].map(x=>x.href).filter(h=>new URL(h).pathname.startsWith('/app')))]`);
  const bad=[]; for (const l of links){ const st=await ev(`fetch(${JSON.stringify(l)},{credentials:'include'}).then(r=>r.status)`); if(st!==200) bad.push(new URL(l).pathname+' '+st); }
  ok(`${a.key}: every menu link opens (${links.length})`, bad.length===0, bad.join(', '));
  if (a.key==='b.admin') { const st=await ev(`fetch('/app/school/classes/${ids.classes['Sunflowers (demo)']}',{credentials:'include'}).then(r=>r.status)`); ok('b.admin cannot open a School A class', st===404, String(st)); }
  if (a.key==='a.guardian1') { const st=await ev(`fetch('/app/children/${ids.children['Teta']}',{credentials:'include'}).then(r=>r.status)`); const st2=await ev(`fetch('/app/children/${ids.children['Ineza']}',{credentials:'include'}).then(r=>r.status)`); ok('a.guardian1 cannot open another family\'s child (other school, same school)', st===404 && st2===404, `${st}/${st2}`); }
  if (a.key==='a.teacher1') { const st=await ev(`fetch('/app/school/classes/${ids.classes['Hummingbirds (demo)']}',{credentials:'include'}).then(r=>r.status)`); ok('a.teacher1 cannot open a colleague\'s class', st===403||st===404, String(st)); }
  if (['a.guardian1','a.teacher1','a.caregiver1'].includes(a.key)) { const st=await ev(`fetch('/app/users',{credentials:'include'}).then(r=>r.status)`); const st2=await ev(`fetch('/app/reports',{credentials:'include'}).then(r=>r.status)`); ok(`${a.key}: platform pages and reports are refused`, st===403 && st2===403, `${st}/${st2}`); }
  await signOut();
}
ok('no 5xx responses and no JavaScript errors', failedReq.length===0 && errors.length===0, [...failedReq,...errors].join(' | '));
const bad=results.filter(r=>r.startsWith('FAIL')); console.log(`\n${results.length-bad.length}/${results.length} passed`);
chrome.kill(); ws.close(); process.exit(bad.length?1:0);
