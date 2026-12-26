import {cpSync,mkdirSync,readFileSync,writeFileSync,readdirSync} from 'node:fs';
import {resolve,join} from 'node:path';
import {spawn,spawnSync} from 'node:child_process';
import {createServer} from 'node:net';
import {createHash} from 'node:crypto';
import assert from 'node:assert/strict';
const php=process.env.PHP_BINARY||resolve('tmp/php-runtime/php.exe');const baseDir=resolve('tmp/connected-preview-test'),privateDir=join(baseDir,'carelogic-private'),pub=join(baseDir,'forms.carelogichealth.com');
mkdirSync(privateDir,{recursive:true});mkdirSync(pub,{recursive:true});
for(const name of ['src','assets','vendor','preview','bin','bootstrap.php','config.example.php'])cpSync(resolve('backend-php',name),join(privateDir,name),{recursive:true});
cpSync('backend-php/public/controlled-preview',join(pub,'controlled-preview'),{recursive:true});
const config=`<?php return ['enabled'=>false,'test_mode'=>true,'test_applicant'=>'alex@example.net','secret'=>'${'d'.repeat(64)}','allowed_origins'=>['https://carelogichealth.com','https://www.carelogichealth.com'],'smtp'=>['host'=>'netsol-smtp-oxcs.hostingplatform.com','port'=>587,'encryption'=>'starttls','username'=>'synthetic@example.net','password'=>'synthetic-only','from'=>'synthetic@example.net','name'=>'Test'],'max_resume_bytes'=>2097152,'max_email_bytes'=>5242880,'acknowledgment'=>true];`;
writeFileSync(join(privateDir,'config.php'),config);assert.equal(spawnSync(php,[join(privateDir,'bin/manage.php'),'init']).status,0);
const setup=spawnSync(php,[join(privateDir,'bin/manage.php'),'preview-init'],{encoding:'utf8'});assert.equal(setup.status,0);const password=setup.stdout.match(/SINGLE_USE_PREVIEW_PASSWORD=(\S+)/)[1];
mkdirSync(join(privateDir,'preview-site/careers'),{recursive:true});writeFileSync(join(privateDir,'preview-site/careers/index.html'),'<h1>PROTECTED_CAREERS_ASSET</h1>');
mkdirSync(join(privateDir,'tests'),{recursive:true});cpSync('tests/preview-upstream.php',join(privateDir,'tests/preview-upstream.php'));
const proxy=join(pub,'controlled-preview/submit.php');writeFileSync(proxy,readFileSync(proxy,'utf8').replace('$preview->relay()','$preview->relay(require dirname(__DIR__,2).\'/carelogic-private/tests/preview-upstream.php\')'));
const socket=createServer();await new Promise(r=>socket.listen(0,'127.0.0.1',r));const port=socket.address().port;await new Promise(r=>socket.close(r));
const router=join(baseDir,'local-router.php');writeFileSync(router,`<?php $_SERVER['HTTPS']='on';$p=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);$name=in_array(basename($p),['session.php','submit.php','logout.php'])?basename($p):'router.php';require __DIR__.'/forms.carelogichealth.com/controlled-preview/'.$name;`);
const server=spawn(php,['-d','log_errors=0','-d','memory_limit=256M','-d',`upload_tmp_dir=${privateDir}/runtime/uploads`,'-S',`127.0.0.1:${port}`,router],{stdio:['ignore','pipe','pipe']});let logs='';server.stderr.on('data',b=>logs+=b);server.stdout.on('data',b=>logs+=b);
const url=`http://127.0.0.1:${port}/controlled-preview/`;let cookie='';const origin='https://forms.carelogichealth.com';
async function request(path='',options={}){const r=await fetch(url+path,{...options,redirect:'manual',headers:{...(cookie?{Cookie:cookie}:{}),...options.headers}});for(const c of r.headers.getSetCookie())if(c.startsWith('__Secure-CareLogicPreview='))cookie=c.split(';')[0];return r;}
try{
 for(let i=0;i<50;i++){try{await fetch(url);break;}catch{await new Promise(r=>setTimeout(r,100));}}
 assert.equal((await request('session.php')).status,401);cookie='';const login=await request();assert.equal(login.status,200);const html=await login.text(),csrf=html.match(/name="csrf" value="([a-f0-9]+)"/)[1];
 const raw=JSON.parse(readFileSync(join(privateDir,'runtime/tester-auth.json'))).key;
 assert.ok(!html.includes(raw)&&!html.includes(password));
 const denied=await request('',{method:'POST',headers:{Origin:origin},body:new URLSearchParams({password,csrf:'wrong'})});assert.equal(denied.status,403);
 const signed=await request('',{method:'POST',headers:{Origin:origin},body:new URLSearchParams({password,csrf})});assert.equal(signed.status,303);assert.ok(signed.headers.get('set-cookie').includes('HttpOnly'));assert.ok(signed.headers.get('set-cookie').includes('Secure'));assert.ok(signed.headers.get('set-cookie').includes('SameSite=Strict'));
 const asset=await request('careers/');assert.match(await asset.text(),/PROTECTED_CAREERS_ASSET/);assert.match(asset.headers.get('cache-control'),/no-store/);
 const session=await request('session.php');const nonce=(await session.json()).csrf;assert.ok(nonce!==raw);
 assert.equal((await request('submit.php?action=challenge')).status,403);
 const challenge=await request('submit.php?action=challenge',{headers:{'X-CareLogic-Preview-CSRF':nonce}});assert.equal(challenge.status,200);const {token}=await challenge.json();await new Promise(r=>setTimeout(r,3300));
 const fixtures=JSON.parse(readFileSync('tmp/php-tests/fixtures.json'));const d=fixtures[0].data;const bytes=readFileSync('backend-php/bin/dummy-resume.pdf');
 function form(data=d){const f=new FormData();f.append('application',JSON.stringify(data));f.append('securityToken',token);f.append('website','');f.append('resume',new File([bytes],'dummy.pdf',{type:'application/pdf'}));return f;}
 assert.equal((await request('submit.php',{method:'POST',headers:{Origin:'https://evil.example','X-CareLogic-Preview-CSRF':nonce},body:form()})).status,403);
 const bad=structuredClone(d);bad.signature='wrong';const validation=await request('submit.php',{method:'POST',headers:{Origin:origin,'X-CareLogic-Preview-CSRF':nonce},body:form(bad)});assert.equal(validation.status,400);
 const sent=await request('submit.php',{method:'POST',headers:{Origin:origin,'X-CareLogic-Preview-CSRF':nonce},body:form()});assert.equal(sent.status,202);const body=await sent.text();assert.ok(JSON.parse(body).accepted);assert.ok(!body.includes(raw)&&!body.includes(password));
 const receipt=JSON.parse(readFileSync(join(privateDir,'runtime/synthetic-receipt.json')));assert.equal(receipt.hash,createHash('sha256').update(bytes).digest('hex'));assert.ok(receipt.pdf);
 assert.equal(readdirSync(join(privateDir,'runtime/uploads')).length,0);assert.equal(readdirSync(join(privateDir,'runtime/tmp')).length,0);
 for(const f of readdirSync(join(privateDir,'runtime/preview-sessions')))assert.ok(!readFileSync(join(privateDir,'runtime/preview-sessions',f),'utf8').includes(d.personal.email));
 const savedCookie=cookie;cookie='';const again=await request();const freshCsrf=(await again.text()).match(/name="csrf" value="([a-f0-9]+)"/)[1];assert.equal((await request('',{method:'POST',headers:{Origin:origin},body:new URLSearchParams({password,csrf:freshCsrf})})).status,401,'password is single-use');cookie=savedCookie;
 assert.equal(spawnSync(php,[join(privateDir,'bin/manage.php'),'preview-revoke']).status,0);assert.equal((await request('session.php')).status,503);
 assert.ok(!logs.includes(raw)&&!logs.includes(password)&&!logs.includes(d.personal.email));
 console.log('PASS: protected preview assets; single-use login; Secure/HttpOnly/SameSite session; CSRF and Origin; private relay auth; schema/PDF/resume flow; response filtering; no-secret logs; cleanup; revocation. Upstream SMTP mocked; HTTPS emulated locally.');
}finally{server.kill();}
