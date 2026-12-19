// End-to-end browser check of the guardian's data download: the child page offers it, the password is asked first,
// and the file then downloads. Needs a guardian with a child: E2E_GUARDIAN = guardian email.
//
// Browser check: a guardian invites another adult, who creates an account, accepts, sees LIMITED access and leaves (headless Chrome, real Livewire).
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
const PROF=join(tmpdir(),'akabago-e2e-caregiver-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9360',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9360/json')).json(); if(t.length) break;}catch{} await sleep(250); }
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




import { execSync } from 'node:child_process';
const G=process.env.E2E_GUARDIAN; if(!G){console.error('Set E2E_GUARDIAN (the demo guardian)');process.exit(2);}
const AUNT=`e2e-aunt-${Date.now()}@example.test`;
const php=(code)=>execSync(`php artisan tinker --execute='${code}'`,{encoding:'utf8'}).trim().split('\n').pop();
const click1=(attr,val)=>ev(`[...document.querySelectorAll('button')].find(b=>(b.getAttribute('${attr}')||'').startsWith('${val}'))?.click(); 1`);

await login(G); await go('/app/children');
const child=await ev(`(a=>a&&new URL(a.href).pathname)(document.querySelector('a[href*="/app/children/"]'))`); await go(child);
ok('the guardian sees the Other adults panel with an invite form', (await text()).includes('Other adults') && await ev(`!!document.querySelector('#cg-email')`));
await setField('#cg-email','not-an-email'); await ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='invite').querySelector('button[type=submit]').click();1`); await sleep(1500);
ok('an invalid address is refused', !(await text()).includes('Invitation sent.'));
await setField('#cg-email',AUNT); await ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='invite').querySelector('button[type=submit]').click();1`); await sleep(2000);
ok('a valid invitation shows as waiting with a MASKED address', (await text()).includes('Invitation sent.') && (await text()).includes('e***@example.test') && !(await text()).includes(AUNT));
await click1('wire:click','cancelInvitation'); await sleep(1800);
ok('the invitation can be cancelled', (await text()).includes('Invitation cancelled.'));
await logout();

// A token for the second half: created the same way the action does (we cannot read the queued email).
const token=php(`$c=App\\Modules\\People\\Models\\Learner::where("display_name","Little E2E")->first(); $u=App\\Modules\\Identity\\Models\\User::whereIn("id",App\\Modules\\People\\Models\\Guardianship::where("learner_id",$c->id)->where("is_primary",true)->select("user_id"))->first(); $t=Illuminate\\Support\\Str::random(64); App\\Modules\\People\\Models\\CaregiverInvitation::create(["learner_id"=>$c->id,"invited_by_user_id"=>$u->id,"email"=>"${AUNT}","email_hash"=>App\\Modules\\People\\Models\\CaregiverInvitation::hashEmail("${AUNT}"),"token_hash"=>App\\Modules\\People\\Models\\CaregiverInvitation::hashToken($t),"relationship"=>"other","status"=>"invited","expires_at"=>now()->addDay()]); echo $t;`);
ok('test invitation prepared', token.length===64);

await go(`/caregiver-invitation/${token}`);
const t1=await text();
ok('the link shows who invited, what access is given and what is not', t1.includes('help look after') && t1.includes('You will be able to') && t1.includes('will not be able to'));
ok('the child\'s name is NOT shown before accepting', !t1.includes('Little E2E'));
await setField('#name','E2E Aunt'); await setField('#password','a-strong-password-123'); await setField('#password_confirmation','a-strong-password-123');
await ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='createAccount').querySelector('button[type=submit]').click();1`); await sleep(2500);
ok('the privacy notice with the caregiver section is shown on the page', (await text()).includes('Other adults you authorise'));
await click1('wire:click','accept'); await sleep(1800);
ok('accepting without ticking the acknowledgement is refused', /read the privacy notice/i.test(await text()) && !/\/app\/children\//.test(await path()));
await ev(`(c=>{c.checked=true;c.dispatchEvent(new Event('change',{bubbles:true}));return 1})(document.querySelector('input[type=checkbox]'))`); await sleep(500);
await click1('wire:click','accept'); await sleep(3000);
ok('after accepting the aunt lands on the child page and now sees the name', /\/app\/children\//.test(await path()) && (await text()).includes('Little E2E'), await path());
const t2=await text();
ok('she cannot see consents, export, delete, withdraw or correct', !t2.includes('What you agreed to') && !t2.includes('Download everything') && !t2.includes('Delete this profile') && !t2.includes('Withdraw my agreement') && !t2.includes('Correct these details'));
ok('she is offered "Stop helping with this child" and no invite form', t2.includes('Stop helping with this child') && !(await ev(`!!document.querySelector('#cg-email')`)));
await click1('wire:click','leave'); await sleep(2500);
ok('she can stop helping and then no longer sees the child', (await path())==='/app/children' && !(await text()).includes('Little E2E'), await path());
await logout();
await login(G); await go(child);
ok('the aunt no longer appears in the guardian\'s list of adults', !(await text()).includes('E2E Aunt'));
await go('/app/notifications');
ok('the guardian was told she accepted (no child name in it)', (await text()).includes('E2E Aunt accepted your invitation') && !(await text()).includes('Little E2E'));
php(`$u=App\\Modules\\Identity\\Models\\User::where("email","${AUNT}")->first(); if($u){ DB::table("caregiver_invitations")->where("accepted_by_user_id",$u->id)->update(["accepted_by_user_id"=>null]); DB::table("notifications")->where("data","like","%E2E Aunt%")->delete(); DB::table("notice_acknowledgements")->where("user_id",$u->id)->delete(); DB::table("guardianships")->where("user_id",$u->id)->delete(); DB::table("users")->where("id",$u->id)->delete(); } DB::table("caregiver_invitations")->whereNotNull("closed_at")->delete(); echo "cleaned";`);
ok('no 5xx responses and no JavaScript errors', failedReq.length===0 && errors.length===0, [...failedReq,...errors].join(' | '));
const bad=results.filter(r=>r.startsWith('FAIL')); console.log(`\n${results.length-bad.length}/${results.length} passed`);
chrome.kill(); ws.close(); process.exit(bad.length?1:0);
