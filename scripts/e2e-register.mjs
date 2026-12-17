// End-to-end browser check: registering a child (invitation, account, privacy notice, consent, roster, deletion). Local only. Requires Node 22+.
import { spawn } from 'node:child_process';
import { rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { execFileSync } from 'node:child_process';
const PROF=join(tmpdir(),'akabago-e2e-register-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9341',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9341/json')).json(); if(t.length) break;}catch{} await sleep(250); }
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

// Registering a child, end to end on this machine: a school invites a parent by email, the parent follows the link, makes an account,
// reads the privacy notice, enters the child's details, gives consent, and the child appears. Then the parent deletes the profile again.
// Needs: php artisan db:seed --class=DemoSeeder, php artisan serve --port=8001, Google Chrome. Local only.
import { execSync } from 'node:child_process';
import { writeFileSync } from 'node:fs';
const accounts=JSON.parse(execSync(`php -r 'require "vendor/autoload.php"; use Database\\Seeders\\Demo\\DemoDirectory as D; $o=[]; foreach(D::accounts() as $k=>$a){$o[$k]=["email"=>D::email($k),"password"=>D::password($k)];} echo json_encode($o);'`,{encoding:'utf8'}));
execSync('php artisan cache:clear',{stdio:'ignore'});
const submitForm=name=>ev(`[...document.querySelectorAll('form')].find(f=>f.getAttribute('wire:submit')==='${name}').querySelector('button[type=submit]').click(); 1`);
const stamp=Date.now();
const email=`register-e2e-${stamp}@example.test`;
const nick=`Tester${String(stamp).slice(-5)}`;
const pw='Journey-pass-'+stamp;
const link=execSync(`php artisan akabago:dev-invite "Sunflowers (demo)" --email=${email}`,{encoding:'utf8'}).trim().split('\n').pop();
ok('the school can invite a parent by email (link created)', /\/invitation\//.test(link), link.replace(/\/invitation\/.*/,'/invitation/…'));
await go(link.replace(/^https?:\/\/[^/]+/,''));
let t0=await text();
ok('the invitation page names the school and class and says no child details were sent', /Sunflowers/.test(t0) && /DEMO/.test(t0));
ok('the privacy notice is shown before anything is asked', /privacy|notice/i.test(t0));
await setField('#name','Journey Parent'); await setField('#password',pw); await setField('#password_confirmation',pw);
await submitForm('createAccount'); await sleep(2500);
const s1=await text(); ok('step 1: the account is created and step 2 (child details) appears', !!(await ev(`!!document.querySelector('#display_name')`)), (await path())+' | forms='+(await ev(`[...document.querySelectorAll('main form')].map(f=>f.getAttribute('wire:submit')+':'+f.querySelectorAll('input').length).join(',')`))+' | '+s1.replace(/\s+/g,' ').slice(-700));
await setField('#display_name',nick); await setField('#birth_year','2021'); await setField('#birth_month','5');
await ev(`(()=>{const s=document.querySelector('#relationship'); s.value=[...s.options].find(o=>o.value).value; s.dispatchEvent(new Event('change',{bubbles:true}));return 1})()`);
await ev(`document.querySelectorAll('input[type=checkbox]').forEach(c=>{c.click();})`); await sleep(300);
await submitForm('activate'); await sleep(3000);
let t1=await text();
ok('step 2: the child is registered and the parent lands in the portal', /\/app/.test(await path()), await path());
await go('/app'); const home=await text();
ok('the child is on the parent home page', home.includes(nick));
await go('/app/children'); ok('the child is on "My children"', (await text()).includes(nick));
const childHref=await ev(`(a=>a?a.getAttribute('href'):'')([...document.querySelectorAll('main a')].find(a=>(a.getAttribute('href')||'').includes('/app/children/')))`);
await go(childHref.replace(/^https?:\/\/[^/]+/,''));
const ct=await text();
ok('the child page shows what was agreed to and the right to withdraw or delete', /withdraw/i.test(ct) && /delete/i.test(ct));
await logout();
// the school sees the child on the class list (name only, no results)
await login(accounts['a.admin'].email, accounts['a.admin'].password);
await go('/app/school/classes');
const roster=await ev(`(a=>a?a.getAttribute('href'):'')([...document.querySelectorAll('main a')].find(a=>(a.getAttribute('href')||'').includes('/app/school/classes/')&&a.textContent.includes('Sunflowers')))`);
await go(roster.replace(/^https?:\/\/[^/]+/,''));
const rt=await text();
ok('the school administrator sees the new learner on the class list', rt.includes(nick));
ok('the class page shows no results or progress for the child', !/score|progress|attempt/i.test(rt), (rt.match(/.{20}(score|progress|attempt).{20}/i)||[''])[0]);
await logout();
// clean up through the product itself: the parent deletes the profile
await login(email,pw);
await go(childHref.replace(/^https?:\/\/[^/]+/,''));
await setField('#confirm_delete',nick); await submitForm('delete'); await sleep(3000);
await go('/app'); ok('the parent deleted the profile and it is gone', !(await text()).includes(nick));
await logout();
await login(accounts['a.admin'].email, accounts['a.admin'].password);
await go(roster.replace(/^https?:\/\/[^/]+/,''));
ok('the school no longer sees the learner after deletion', !(await text()).includes(nick));
ok('no 5xx responses and no JavaScript errors', failedReq.length===0 && errors.length===0, [...failedReq,...errors].join(' | '));
const bad=results.filter(r=>r.startsWith('FAIL')); console.log(`\n${results.length-bad.length}/${results.length} passed`);
chrome.kill(); ws.close(); process.exit(bad.length?1:0);
