import { readFileSync, existsSync, readdirSync } from 'node:fs';
import { join, resolve, dirname, extname } from 'node:path';
import assert from 'node:assert/strict';
const root=resolve('out');
const routes=['','about','services','careers','contact','privacy-policy','services/skilled-nursing-care','services/home-health-care','services/occupational-therapy','services/adult-foster-care','services/physical-therapy','services/staffing-solution'];
for(const route of routes){const html=readFileSync(join(root,route,'index.html'),'utf8');assert.match(html,/<h1/);for(const match of html.matchAll(/(?:href|src)="(\/[^"#?]*)/g)){
 const path=match[1];assert.ok(!path.startsWith('/CareLogic'),`Obsolete project base path: ${path}`);
 const local=join(root,decodeURIComponent(path.slice(1)));
 assert.ok(existsSync(local)||existsSync(join(local,'index.html')),`Missing local resource: ${path}`);
}}
const careers=readFileSync(join(root,'careers/index.html'),'utf8');assert.ok(careers.includes('Application progress')||careers.includes('application-progress'),'Five-step application must render on Pages');assert.ok(careers.includes('<form'),'Static careers application must render');
assert.match(careers,/<form[^>]*method="post"/,'Application must not fall back to GET queries containing personal data');
assert.ok(!existsSync(join(root,'api')),'No server endpoints in static export');
assert.ok(existsSync(join(root,'.nojekyll')));
assert.equal(readFileSync(join(root,'CNAME'),'utf8').trim(),'carelogichealth.com');
assert.equal(readFileSync(resolve('public/CNAME'),'utf8').trim(),'carelogichealth.com');
const sitemap=readFileSync(join(root,'sitemap.xml'),'utf8');
assert.match(sitemap,/https:\/\/carelogichealth.com\//);
assert.match(readFileSync(join(root,'robots.txt'),'utf8'),/Sitemap: https:\/\/carelogichealth.com\/sitemap.xml/);
let filesChecked=0;
function checkFiles(folder){
 for(const entry of readdirSync(folder,{withFileTypes:true})){
  const file=join(folder,entry.name);
  if(entry.isDirectory()){checkFiles(file);continue;}
  if(!['.html','.js','.css','.xml','.txt'].includes(extname(file)))continue;
  const text=readFileSync(file,'utf8');filesChecked++;
  assert.ok(!text.includes('/CareLogic')&&!text.includes('nate73985.github.io/CareLogic'),`Obsolete deployment URL in ${file}`);
  if(extname(file)==='.css')for(const match of text.matchAll(/url\(\s*["']?([^\s"')]+)["']?\s*\)/g)){
   const asset=match[1];if(/^(?:data:|https?:|\/\/|#)/.test(asset))continue;
   const path=decodeURIComponent(asset.split(/[?#]/)[0]);
   const local=path.startsWith('/')?join(root,path.slice(1)):resolve(dirname(file),path);
   assert.ok(existsSync(local),`Missing CSS asset ${asset} in ${file}`);
  }
 }
}
checkFiles(root);
for(const route of ['about-us','contact-us','our-services','transportation','services/transportation','services/staffing-solutions']){
 const html=readFileSync(join(root,route,'index.html'),'utf8');
 assert.match(html,/<link rel="canonical" href="https:\/\/carelogichealth.com\//);
}
console.log(`PASS: ${routes.length} static pages, ${filesChecked} generated text files, root navigation/assets, CSS fonts/images, CNAME, legacy redirects, careers fallback, sitemap, and API exclusion.`);
