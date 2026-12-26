import {readFileSync,writeFileSync,mkdirSync} from 'node:fs';
import {resolve} from 'node:path';
import {createHash} from 'node:crypto';
import {zipSync} from 'fflate';
const entries={
 'carelogic-private/src/TestAuth.php':'backend-php/src/TestAuth.php',
 'carelogic-private/bootstrap.php':'backend-php/bootstrap.php',
 'carelogic-private/bin/manage.php':'backend-php/bin/manage.php',
 'carelogic-private/bin/test-controls.php':'backend-php/bin/test-controls.php',
 'carelogic-private/bin/synthetic-application.json':'backend-php/bin/synthetic-application.json',
 'carelogic-private/bin/dummy-resume.pdf':'backend-php/bin/dummy-resume.pdf',
 'forms.carelogichealth.com/index.php':'backend-php/public/index.php',
 'AUTHENTICATED_TEST_INSTALLATION.md':'AUTHENTICATED_TEST_INSTALLATION.md',
};
const files={};const sums=[];
for(const [name,source] of Object.entries(entries)){
 const data=readFileSync(source);files[name]=new Uint8Array(data);sums.push(createHash('sha256').update(data).digest('hex')+'  '+name);
}
if(Object.keys(files).some(n=>/config\.php$|\.htaccess$|\.user\.ini$|\/runtime\/|\.env/.test(n)))throw Error('Protected host configuration must not be packaged.');
files['SHA256SUMS.txt']=new TextEncoder().encode(sums.join('\n')+'\n');
mkdirSync('output/deployment',{recursive:true});
const zip=zipSync(files,{level:6});const target=resolve('output/deployment/CareLogic-Authenticated-Test-Update.zip');writeFileSync(target,zip);
writeFileSync(target+'.sha256',createHash('sha256').update(zip).digest('hex')+'  CareLogic-Authenticated-Test-Update.zip\n');
console.log(`Authenticated test update: ${target}; files=${Object.keys(files).length}; bytes=${zip.length}. No host secrets/settings included.`);
