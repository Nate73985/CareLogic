// Isolated build only. Never writes out/ or invokes the GitHub deployment workflow.
import {cpSync,existsSync,mkdirSync,readFileSync,rmSync,writeFileSync,readdirSync} from 'node:fs';
import {resolve,join,relative,sep} from 'node:path';
import {spawnSync} from 'node:child_process';
import {zipSync} from 'fflate';
import {createHash} from 'node:crypto';
const root=process.cwd(),stage=resolve('.connected-preview-build');
if(relative(root,stage)!=='.connected-preview-build')throw Error('Unexpected staging directory');
rmSync(stage,{recursive:true,force:true});mkdirSync(stage,{recursive:true});
for(const name of ['src','public','package.json','tsconfig.json','next-env.d.ts','postcss.config.mjs'])if(existsSync(name))cpSync(resolve(name),join(stage,name),{recursive:true,filter:p=>p!==resolve('src/app/api')&&p!==resolve('public/videos')});
writeFileSync(join(stage,'next.config.ts'),`import type { NextConfig } from 'next';const config:NextConfig={output:'export',basePath:'/controlled-preview',trailingSlash:true,images:{unoptimized:true},poweredByHeader:false};export default config;\n`);
const source='src/components/employment-application.tsx';let s=readFileSync(join(stage,source),'utf8');
const substitutions=[
 ["fetch(url,{credentials:'omit',cache:'no-store',signal:controller.signal})","previewFetch(url,{cache:'no-store',signal:controller.signal})"],
 ["fetch(applicationConfig.endpoint,{method:'POST',body:form,credentials:'omit',signal:AbortSignal.timeout(120000)})","previewFetch(applicationConfig.endpoint,{method:'POST',body:form,signal:AbortSignal.timeout(120000)})"],
];
for(const [from,to] of substitutions){if(s.split(from).length!==2)throw Error('Preview transport patch must be reviewed against current form');s=s.replace(from,to);}
const helper=`async function previewFetch(url:URL|string,init:RequestInit={}){
 const target=new URL(url);if(target.origin!==window.location.origin)throw Error('Preview origin mismatch');
 const session=await fetch(new URL('./session.php',target),{credentials:'same-origin',cache:'no-store',signal:init.signal});
 if(!session.ok)throw Error('Preview session unavailable');const {csrf}=await session.json();if(typeof csrf!=='string')throw Error('Preview session unavailable');
 const headers=new Headers(init.headers);headers.set('X-CareLogic-Preview-CSRF',csrf);
 return fetch(target,{...init,headers,credentials:'same-origin',cache:'no-store'});
}\n`;
s=s.replace("const STEPS=",helper+"const STEPS=");writeFileSync(join(stage,source),s);
const result=spawnSync(process.execPath,[resolve('node_modules/next/dist/bin/next'),'build',stage,'--webpack'],{stdio:'inherit',env:{...process.env,NEXT_TELEMETRY_DISABLED:'1',GITHUB_PAGES:'true',NEXT_PUBLIC_BASE_PATH:'/controlled-preview',NEXT_PUBLIC_SITE_URL:'https://forms.carelogichealth.com/controlled-preview',NEXT_PUBLIC_APPLICATION_ENDPOINT:'https://forms.carelogichealth.com/controlled-preview/submit.php',NEXT_PUBLIC_APPLICATION_ENABLED:'true'}});
if(result.status!==0)process.exit(result.status||1);
const files={},sums=[];
function add(file,name){const bytes=readFileSync(file);files[name]=new Uint8Array(bytes);sums.push(createHash('sha256').update(bytes).digest('hex')+'  '+name);}
function tree(dir,prefix){for(const e of readdirSync(dir,{withFileTypes:true})){const p=join(dir,e.name);if(e.isDirectory())tree(p,prefix+'/'+e.name);else add(p,prefix+'/'+e.name);}}
tree(join(stage,'out'),'carelogic-private/preview-site');
for(const name of ['BrowserPreview.php','TestAuth.php'])add(join('backend-php/src',name),'carelogic-private/src/'+name);
add('backend-php/bin/manage.php','carelogic-private/bin/manage.php');tree('backend-php/preview','carelogic-private/preview');tree('backend-php/public/controlled-preview','forms.carelogichealth.com/controlled-preview');
add('CONNECTED_FRONTEND_TEST.md','CONNECTED_FRONTEND_TEST.md');add('backend-php/bin/dummy-resume.pdf','dummy-resume.pdf');
files['SHA256SUMS.txt']=new TextEncoder().encode(sums.join('\n')+'\n');
if(Object.keys(files).some(p=>p.includes('/runtime/')||p.endsWith('/config.php')||p==='forms.carelogichealth.com/.htaccess'||p.endsWith('/.user.ini')))throw Error('Host configuration must never be packaged');
const careers=readFileSync(join(stage,'out/careers/index.html'),'utf8');if(!careers.includes('Application progress')&&!careers.includes('application-progress'))throw Error('Actual Careers interface missing');
for(const [p,b]of Object.entries(files))if(/\.(js|html)$/.test(p)&&new TextDecoder().decode(b).includes('X-CareLogic-Test-Authorization'))throw Error('Backend tester header must not be built into browser assets');
mkdirSync('output/deployment',{recursive:true});const target=resolve('output/deployment/CareLogic-Connected-Preview.zip');writeFileSync(target,zipSync(files,{level:6}));
console.log(`Connected preview package ready: ${target}; ${Object.keys(files).length} files. No public output/workflow, credentials, parent IP rules or host settings changed.`);
