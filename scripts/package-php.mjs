import { cpSync, existsSync, mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { resolve, join } from 'node:path';
import { zipSync } from 'fflate';
const source=resolve('backend-php');
if(!existsSync(join(source,'vendor/autoload.php')))throw Error('Install locked Composer dependencies before packaging.');
const files={};
function add(directory,prefix){for(const item of readdirSync(directory,{withFileTypes:true})){
 if(['config.php','runtime','tests'].includes(item.name))continue;
 const local=join(directory,item.name),name=prefix+'/'+item.name;
 if(item.isDirectory())add(local,name);else files[name]=new Uint8Array(readFileSync(local));
}}
for(const name of ['src','assets','bin','vendor'])add(join(source,name),'carelogic-private/'+name);
for(const name of ['bootstrap.php','config.example.php','composer.json','composer.lock'])files['carelogic-private/'+name]=new Uint8Array(readFileSync(join(source,name)));
add(join(source,'public'),'forms.carelogichealth.com');
for(const name of ['NAMECHEAP_INSTALLATION.md','PHP_MIGRATION_CHECKLIST.md'])files[name]=new Uint8Array(readFileSync(resolve(name)));
if(Object.keys(files).some(p=>p.endsWith('/config.php')||p.includes('/runtime/')))throw Error('Private runtime material cannot be packaged.');
mkdirSync('output/deployment',{recursive:true});
const target=resolve('output/deployment/CareLogic-PHP-Backend.zip');writeFileSync(target,zipSync(files,{level:6}));
console.log(`Packaged ${Object.keys(files).length} files including locked dependencies; credentials and runtime excluded: ${target}`);
