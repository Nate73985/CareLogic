// Local HTTP emulation only: tests public entry-point boundaries without SMTP.
import {cpSync,mkdirSync,readFileSync,writeFileSync,readdirSync} from 'node:fs';
import {resolve,join} from 'node:path';
import {spawn,spawnSync} from 'node:child_process';
import {createServer} from 'node:net';
import assert from 'node:assert/strict';
const php=process.env.PHP_BINARY||resolve('tmp/php-runtime/php.exe');
const home=resolve('tmp/php-http');const privateDir=join(home,'carelogic-private'),publicDir=join(home,'forms.carelogichealth.com');
mkdirSync(privateDir,{recursive:true});mkdirSync(publicDir,{recursive:true});
for(const name of ['src','vendor','assets','bin','bootstrap.php','config.example.php'])cpSync(resolve('backend-php',name),join(privateDir,name),{recursive:true});
cpSync(resolve('backend-php/public'),publicDir,{recursive:true});
assert.equal(spawnSync(php,[join(privateDir,'bin/manage.php'),'init']).status,0);
function config(testMode){writeFileSync(join(privateDir,'config.php'),`<?php return ['enabled'=>false,'test_mode'=>${testMode?'true':'false'},'test_applicant'=>'synthetic@example.net','secret'=>'${'b'.repeat(64)}','allowed_origins'=>['https://carelogichealth.com','https://www.carelogichealth.com'],'smtp'=>['host'=>'netsol-smtp-oxcs.hostingplatform.com','port'=>587,'encryption'=>'starttls','username'=>'synthetic@example.net','password'=>'synthetic-test-only','from'=>'synthetic@example.net','name'=>'CareLogic Test'],'max_resume_bytes'=>2097152,'max_email_bytes'=>5242880,'acknowledgment'=>true];`);}
config(false);
const listener=createServer();await new Promise(r=>listener.listen(0,'127.0.0.1',r));const port=listener.address().port;await new Promise(r=>listener.close(r));
const router=join(home,'router.php');writeFileSync(router,`<?php $_SERVER['HTTPS']='on'; require __DIR__.'/forms.carelogichealth.com/index.php';`);
const child=spawn(php,['-d','log_errors=0','-d',`upload_tmp_dir=${privateDir}/runtime/uploads`,'-d','upload_max_filesize=2M','-d','post_max_size=3M','-S',`127.0.0.1:${port}`,router],{stdio:['ignore','pipe','pipe']});
let logs='';child.stderr.on('data',v=>logs+=v);child.stdout.on('data',v=>logs+=v);
const base=`http://127.0.0.1:${port}/`;const origin='https://carelogichealth.com';
try{
 for(let i=0;i<60;i++){try{await fetch(base,{headers:{Origin:origin}});break;}catch{if(child.exitCode!==null)throw Error('PHP server exited');await new Promise(r=>setTimeout(r,100));}}
 assert.equal((await fetch(base+'?action=challenge',{headers:{Origin:origin}})).status,503);
 assert.equal((await fetch(base,{headers:{Origin:'https://evil.example'}})).status,403);
 const preflight=await fetch(base,{method:'OPTIONS',headers:{Origin:origin}});assert.equal(preflight.status,204);assert.equal(preflight.headers.get('access-control-allow-origin'),origin);assert.equal(preflight.headers.get('cache-control'),'no-store');
 const www=await fetch(base,{method:'OPTIONS',headers:{Origin:'https://www.carelogichealth.com'}});assert.equal(www.headers.get('access-control-allow-origin'),'https://www.carelogichealth.com');
 config(true);
 assert.equal(spawnSync(php,[join(privateDir,'bin/manage.php'),'tester-init']).status,0);
 const auth=JSON.parse(readFileSync(join(privateDir,'runtime/tester-auth.json')));
 const headers={Origin:origin,'X-CareLogic-Test-Authorization':'Bearer '+auth.key};
 assert.equal((await fetch(base+'?action=challenge',{headers:{Origin:origin}})).status,401,'shared IP plus valid origin is insufficient');
 assert.equal((await fetch(base+'?action=challenge',{headers:{Origin:origin,'X-CareLogic-Test-Authorization':'Bearer incorrect'}})).status,401);
 assert.ok(!preflight.headers.get('access-control-allow-headers').toLowerCase().includes('x-carelogic-test-authorization'));
 const c=await fetch(base+'?action=challenge',{headers});assert.equal(c.status,200);const {token}=await c.json();await new Promise(r=>setTimeout(r,3300));
 const fixtures=JSON.parse(readFileSync('tmp/php-tests/fixtures.json'));const raw=fixtures[0].data;
 async function post({application=raw,website='',name='resume.pdf',type='application/pdf',bytes=readFileSync('tmp/php-tests/resume.pdf'),securityToken=token,testerHeaders=headers}={}){const form=new FormData();form.append('application',JSON.stringify(application));form.append('website',website);form.append('securityToken',securityToken);form.append('resume',new File([bytes],name,{type}));return fetch(base,{method:'POST',headers:testerHeaders,body:form});}
 assert.equal((await post({testerHeaders:{Origin:origin}})).status,401,'multipart test request also needs independent authentication');
 const invalid=structuredClone(raw);invalid.personal.fullName='';const validation=await post({application:invalid});assert.equal(validation.status,400);assert.ok((await validation.json()).errors.some(e=>e.path==='personal.fullName'));
 assert.equal((await post({website:'spam'})).status,400);
 assert.equal((await post({securityToken:'forged'})).status,400);
 assert.equal((await post({name:'resume.exe'})).status,400);
 assert.equal((await post({bytes:new Uint8Array(3*1024*1024+1)})).status,413);
 assert.equal(readdirSync(join(privateDir,'runtime/uploads')).length,0,'uploaded files cleaned on rejected submissions');
 assert.equal(readdirSync(join(privateDir,'runtime/tmp')).length,0);
 assert.ok(!logs.includes(raw.personal.email),'no applicant email in server logs');
 assert.ok(!logs.includes(auth.key),'no tester secret in server logs');
 writeFileSync(join(privateDir,'runtime/tester-auth.json'),JSON.stringify({...auth,expires:Math.floor(Date.now()/1000)-1}));
 assert.equal((await fetch(base+'?action=challenge',{headers})).status,503,'expired tester credential fails closed');
 assert.equal(spawnSync(php,[join(privateDir,'bin/manage.php'),'tester-revoke']).status,0);
 assert.equal((await fetch(base+'?action=challenge',{headers})).status,503,'revoked tester credential fails closed');
 console.log('PASS: disabled gate, independent tester authentication on challenge and multipart POST, wrong/expired/revoked credentials, exact CORS, validation, tokens, upload limits, logs and cleanup. No SMTP invoked; HTTPS emulated locally.');
}finally{child.kill();}
