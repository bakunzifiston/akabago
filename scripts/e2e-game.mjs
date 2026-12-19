// End-to-end browser check: the demo game on the public home page. Local only; needs the app on port 8001 and Chrome. Requires Node 22+.
import { spawn } from 'node:child_process';
import { rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { execFileSync } from 'node:child_process';
const PROF=join(tmpdir(),'akabago-e2e-game-chrome'); rmSync(PROF,{recursive:true,force:true});
const chrome = spawn(process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ['--headless=new','--disable-gpu','--remote-debugging-port=9342',`--user-data-dir=${PROF}`,'about:blank'],{stdio:'ignore'});
const sleep = ms => new Promise(r=>setTimeout(r,ms));
let t; for (let i=0;i<40;i++){ try{ t=await (await fetch('http://127.0.0.1:9342/json')).json(); if(t.length) break;}catch{} await sleep(250); }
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

// The demo game on the public home page: plays it through (a wrong answer first, then the right one) in English and Kinyarwanda, on a phone and a desktop.
const setVp=(w,h,m)=>send('Emulation.setDeviceMetricsOverride',{width:w,height:h,deviceScaleFactor:1,mobile:m});
for (const [loc,vp] of [['en',[1280,900,false]],['rw',[390,844,true]]]) {
  await setVp(...vp); await go('/'+loc); await sleep(500);
  const label=`${loc} ${vp[0]}px`;
  ok(`${label}: the game is shown (JavaScript on) and the fallback illustration is hidden`, await ev(`(()=>{const g=document.querySelector('[data-demo-game]'); const n=document.querySelector('.game-nojs'); return !g.hidden && getComputedStyle(n).display==='none';})()`));
  ok(`${label}: the game sits inside the banner, beside the headline, and there is no separate "play" button`, await ev(`(()=>{const g=document.querySelector('[data-demo-game]'); const hero=document.querySelector('#hero-heading').closest('section'); return hero.contains(g) && !document.querySelector('a[href="#play"]');})()`));
  ok(`${label}: the first question and options appear`, await ev(`document.querySelector('[data-question]').textContent.length>3 && document.querySelectorAll('[data-options] button').length>=2`));
  const last=()=>ev(`document.querySelector('[data-demo-game]').dataset.lastSound||''`);
  ok(`${label}: the three journey steps and the children stage fit inside the screen`, await ev(`(()=>{const W=document.documentElement.clientWidth; const els=[...document.querySelectorAll('.journey-node, .hero-stage svg')]; return els.length>=6 && els.every(e=>{const r=e.getBoundingClientRect(); return r.left>=-1 && r.right<=W+1;});})()`));
  ok(`${label}: four sound files are offered and the sound button is shown`, await ev(`(()=>{const s=JSON.parse(document.querySelector('[data-demo-game]').dataset.sounds); return ['correct','step','level','retry'].every(k=>s[k]) && !document.querySelector('[data-sound]').hidden;})()`));
  const durations=await ev(`(async()=>{const s=JSON.parse(document.querySelector('[data-demo-game]').dataset.sounds); const out={}; for (const k of Object.keys(s)) { out[k]=await new Promise(r=>{const a=new Audio(s[k]); a.onloadedmetadata=()=>r(a.duration); a.onerror=()=>r(-1);}); } return JSON.stringify(out);})()`);
  const dur=JSON.parse(durations);
  ok(`${label}: the sound files load and have the planned lengths`, dur.step>=1&&dur.step<=1.6&&dur.level>=2.5&&dur.level<=3.5&&dur.retry>0&&dur.retry<1&&dur.correct>0, durations);
  let wrongTried=false; let clapSeen=0;
  for (let r=0;r<5;r++) {
    const info=await ev(`(()=>{const rounds=JSON.parse(document.querySelector('[data-demo-game]').dataset.rounds); return JSON.stringify({q:document.querySelector('[data-question]').textContent, round:rounds[${r}]});})()`);
    const {q,round}=JSON.parse(info);
    ok(`${label}: round ${r+1} shows its own question`, q===round.q, q);
    if (r===0) {
      // click a wrong option first: gentle message, button disabled, no step taken
      const wrongLabel=round.options.find(o=>!o.ok).label;
      await ev(`[...document.querySelectorAll('[data-options] button')].find(b=>b.textContent.includes(${JSON.stringify(wrongLabel)})).click(); 1`); await sleep(250);
      ok(`${label}: a wrong answer plays the soft retry sound`, (await last())==='retry');
      wrongTried=await ev(`document.querySelector('[data-feedback]').textContent.length>0 && document.querySelectorAll('[data-options] button:disabled').length===1 && document.querySelector('[data-walker]').className.includes('walk-0')`);
    }
    const right=round.options.find(o=>o.ok);
    await ev(`(()=>{const bs=[...document.querySelectorAll('[data-options] button')]; const want=${JSON.stringify(right.label)}; (bs.find(b=>b.textContent.trim()===want||b.textContent.includes(want))).click(); return 1})()`);
    if (r===0) ok(`${label}: a right answer plays the short correct ping first`, (await last())==='correct', await last());
    await sleep(600); if (r===0) ok(`${label}: then the step chime, never both at once`, (await last())==='step', await last());
    if (r<4 && await ev(`document.querySelectorAll('.react-clap').length>0`)) clapSeen++;
    await sleep(1250);
  }
  ok(`${label}: finishing plays the level celebration`, (await last())==='level', await last());
  ok(`${label}: each right answer (before the last) makes a clap reaction`, clapSeen===4, String(clapSeen));
  ok(`${label}: finishing makes the big reaction (confetti and big claps)`, await ev(`document.querySelectorAll('.react-confetti').length>20 && document.querySelectorAll('.react-clap-big').length>5`));
  ok(`${label}: the reaction layer is hidden from screen readers`, await ev(`document.querySelector('[data-react]').getAttribute('aria-hidden')==='true'`));
  ok(`${label}: a wrong answer gives a gentle message and takes no step`, wrongTried);
  ok(`${label}: after five right answers the finish screen shows and the path is complete`, await ev(`!document.querySelector('[data-done]').classList.contains('hidden') && [...document.querySelectorAll('[data-dot]')].every(d=>d.classList.contains('is-done'))`));
  ok(`${label}: no sideways scroll`, (await ev('document.documentElement.scrollWidth-document.documentElement.clientWidth'))<=0);
  await ev(`document.querySelector('[data-restart]').click(); 1`); await sleep(400);
  ok(`${label}: "play again" starts over at step 1`, await ev(`document.querySelector('[data-done]').classList.contains('hidden') && document.querySelector('[data-walker]').className.includes('walk-0') && !document.querySelector('[data-dot].is-done')`));
  await ev(`document.querySelector('[data-sound]').click(); 1`);
  const mutedOk=await ev(`document.querySelector('[data-sound]').getAttribute('aria-pressed')==='false'`);
  await ev(`document.querySelector('[data-demo-game]').dataset.lastSound=''; const r=JSON.parse(document.querySelector('[data-demo-game]').dataset.rounds); 1`);
  await ev(`(()=>{const bs=[...document.querySelectorAll('[data-options] button')]; const rounds=JSON.parse(document.querySelector('[data-demo-game]').dataset.rounds); const wrong=rounds[0].options.find(o=>!o.ok).label; bs.find(b=>b.textContent.includes(wrong)).click(); return 1})()`);
  ok(`${label}: when muted, a wrong answer makes no sound; unmuting brings sound back`, mutedOk && (await last())==='' && await ev(`(()=>{const b=document.querySelector('[data-sound]'); b.click(); return b.getAttribute('aria-pressed')==='true';})()`));
  ok(`${label}: nothing was stored (no cookies written by the game, nothing in local storage but the sidebar flag)`, await ev(`Object.keys(localStorage).every(k=>k==='akabago.sidebar') && !document.cookie.includes('game')`));
  const shot=await send('Page.captureScreenshot',{format:'png'}); 
}
ok('no 5xx responses and no JavaScript or CSP errors', failedReq.length===0 && errors.length===0, [...failedReq,...errors].join(' | '));
const bad=results.filter(r=>r.startsWith('FAIL')); console.log(`\n${results.length-bad.length}/${results.length} passed`);
chrome.kill(); ws.close(); process.exit(bad.length?1:0);
