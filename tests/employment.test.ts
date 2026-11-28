import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync, mkdirSync, writeFileSync } from 'node:fs';
import { PDFDocument } from 'pdf-lib';
import { zipSync, strToU8 } from 'fflate';
import { applicationSchema, emptyApplication, type EmploymentApplication } from '../src/lib/employment-schema';
import { generateApplicationPdf } from '../serverless/pdf';
import { validateResume } from '../serverless/resume';
import { handleApplication, type Env } from '../serverless/worker';
const font=readFileSync('serverless/assets/NotoSans-Regular.ttf');
const ORIGIN='https://nate73985.github.io';
export function fixture():EmploymentApplication{
 const d=emptyApplication();d.personal={fullName:'Alex Example',email:'alex@example.net',phone:'617-555-0101',address:'100 Example Street, Braintree, MA 02184',position:'Home Health Aide',employmentType:'Part-time',startDate:'2027-01-02'};
 d.qualifications={education:'Example College - Certificate in Health Support, 2025',licenses:'CPR certification - Example training center',skills:'Care coordination and communication',equipment:'Mobility support equipment'};
 d.history={noPreviousEmployment:false,employers:[{employer:'Example Community Care',jobTitle:'Care assistant',responsibilities:'Supported daily routines and coordinated appointments.',from:'2024-05',to:'2026-01',current:false,supervisor:'Morgan Example',supervisorEmail:'morgan@example.net',supervisorPhone:'617-555-0102',reason:'Seeking a new care environment.'}],contactCurrent:'Not applicable'};
 d.availability={weeklyHours:24,slots:['Monday:Morning','Wednesday:Afternoon','Saturday:Overnight'],transportation:'Public transit and arranged rides where appropriate.',references:[{name:'Taylor Example',relationship:'Former colleague',company:'Example Community Care',email:'taylor@example.net',phone:'617-555-0103'}]};
 d.certified=true;d.privacyConsent=true;d.signatureAgreement=true;d.signature=d.personal.fullName;d.submittedAt='2026-11-27T12:00:00.000Z';return applicationSchema.parse(d);
}
async function resume(){const pdf=await PDFDocument.create();pdf.addPage().drawText('Synthetic resume for testing only');return new File([new Uint8Array(await pdf.save())],'example-resume.pdf',{type:'application/pdf'});}
function env():Env{return {RESEND_API_KEY:'test-only',MAIL_FROM:'CareLogic <test@example.org>',TURNSTILE_SECRET_KEY:'test-only',RATE_LIMIT_SALT:'test-only-salt',ALLOWED_ORIGINS:ORIGIN,PDF_FONT:{arrayBuffer:async()=>font.buffer.slice(font.byteOffset,font.byteOffset+font.byteLength) as ArrayBuffer},APPLICATION_LIMITER:{limit:async()=>({success:true})},GLOBAL_LIMITER:{limit:async()=>({success:true})}};}
async function request(data:unknown=fixture(),file?:File,origin=ORIGIN,extra?:[string,string]){const form=new FormData();form.append('application',JSON.stringify(data));form.append('resume',file||await resume());form.append('website','');form.append('turnstileToken','synthetic-token');if(extra)form.append(...extra);return new Request('https://applications.example.org/apply',{method:'POST',headers:{origin,'CF-Connecting-IP':'192.0.2.1'},body:form});}
type Mail={to:string[];subject:string;reply_to:string;attachments?:{filename:string;content:string;content_type:string}[];text:string};
function provider(mode:'ok'|'owner-fail'|'ack-fail'|'challenge-fail'|'challenge-network'|'owner-network'='ok'){
 const mails:{body:Mail;key:string}[]=[];let challenges=0;
 const fetcher:typeof fetch=async(input,init)=>{
  const url=String(input);
  if(url.includes('siteverify')){challenges++;if(mode==='challenge-network')throw Error('synthetic network failure');return Response.json({success:mode!=='challenge-fail',hostname:'nate73985.github.io',action:'employment'});}
  assert.equal(url,'https://api.resend.com/emails');const payload=JSON.parse(String(init?.body));mails.push({body:payload,key:new Headers(init?.headers).get('Idempotency-Key')||''});
  if(mode==='owner-network')throw Error('synthetic network failure');
  if(mode==='owner-fail'||mode==='ack-fail'&&payload.to[0]!=='info@carelogichealth.com')return Response.json({error:'synthetic refusal'},{status:400});
  return Response.json({id:`test-email-${mails.length}`});
 };
 return {mails,fetcher,challenges:()=>challenges};
}
test('required fields, signature, availability and forbidden screening fields are validated',()=>{
 assert.ok(applicationSchema.safeParse(fixture()).success);
 for(const change of [(d:ReturnType<typeof fixture>)=>{d.personal.email='bad\r\nemail'},(d:ReturnType<typeof fixture>)=>{d.signature='Other name'},(d:ReturnType<typeof fixture>)=>{d.availability.slots=[]},(d:ReturnType<typeof fixture>)=>{(d as unknown as Record<string,unknown>).ssn='not-allowed'}]){const d=fixture();change(d);assert.equal(applicationSchema.safeParse(d).success,false);}
});
test('employment date ordering and current-employer permission enforced',()=>{const d=fixture();d.history.employers[0].to='2023-01';assert.equal(applicationSchema.safeParse(d).success,false);d.history.employers[0].current=true;d.history.employers[0].to='';assert.equal(applicationSchema.safeParse(d).success,false);});
test('novice applicants and multiple employers supported without automatic eligibility decisions',()=>{const d=fixture();d.history={noPreviousEmployment:true,employers:[],contactCurrent:'Not applicable'};assert.ok(applicationSchema.safeParse(d).success);d.history.noPreviousEmployment=false;d.history.employers=[fixture().history.employers[0],fixture().history.employers[0]];assert.ok(applicationSchema.safeParse(d).success);});
test('PDF is readable, multi-page, branded, and deterministic for duplicate-delivery protection',async()=>{
 const d=fixture();d.personal.fullName='Zoë García';d.signature=d.personal.fullName;d.qualifications.skills+='\r\n\t'+('Long responsibility with accented text résumé. '.repeat(120));
 const a=await generateApplicationPdf(d,font,'SYNTHETIC-EXAMPLE'),b=await generateApplicationPdf(d,font,'SYNTHETIC-EXAMPLE');assert.deepEqual(a,b);
 const doc=await PDFDocument.load(a);assert.ok(doc.getPageCount()>=3);assert.equal(doc.getTitle(),'CareLogic Employment Application');
 mkdirSync('tmp/pdfs',{recursive:true});writeFileSync('tmp/pdfs/application-synthetic.pdf',a);
 mkdirSync('output/pdf',{recursive:true});writeFileSync('output/pdf/carelogic-application-sample.pdf',await generateApplicationPdf(fixture(),font,'SYNTHETIC-REVIEW-ONLY'));
});
test('valid PDF, DOCX and DOC accepted; invalid MIME, extension, content and oversize rejected',async()=>{
 assert.equal((await validateResume(await resume())).content_type,'application/pdf');
 const zip=zipSync({'[Content_Types].xml':strToU8('<Types><Override ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>'),'word/document.xml':strToU8('<w:document/>')});
 assert.equal((await validateResume(new File([zip],'resume.docx',{type:'application/vnd.openxmlformats-officedocument.wordprocessingml.document'}))).filename,'resume.docx');
 const doc=new Uint8Array(1024);doc.set([208,207,17,224,161,177,26,225]);doc[30]=9;[...'WordDocument'].forEach((ch,i)=>{doc[512+i*2]=ch.charCodeAt(0)});assert.equal((await validateResume(new File([doc],'resume.doc',{type:'application/msword'}))).filename,'resume.doc');
 for(const bad of [new File(['bad'],'resume.exe',{type:'application/pdf'}),new File(['bad'],'resume.pdf',{type:'text/plain'}),new File(['%PDF-fake'],'resume.pdf',{type:'application/pdf'}),new File([new Uint8Array(2*1024*1024+1)],'resume.pdf',{type:'application/pdf'}),new File([zip],'resume.docx',{type:'application/zip'})])await assert.rejects(validateResume(bad));
 const macro=zipSync({'word/vbaProject.bin':new Uint8Array(5)});await assert.rejects(validateResume(new File([macro],'resume.docx',{type:'application/vnd.openxmlformats-officedocument.wordprocessingml.document'})));
});
test('owner email has PDF + resume, validated reply-to and applicant/position subject; acknowledgement follows',async()=>{
 const p=provider();const result=await handleApplication(await request(),env(),p.fetcher);assert.equal(result.status,202);const data=await result.json();assert.equal(data.accepted,true);assert.equal(p.mails.length,2);
 const own=p.mails[0];assert.deepEqual(own.body.to,['info@carelogichealth.com']);assert.match(own.body.subject,/Alex Example.*Home Health Aide/);assert.equal(own.body.reply_to,'alex@example.net');assert.equal(own.body.attachments?.length,2);assert.match(Buffer.from(own.body.attachments![0].content,'base64').toString('ascii'),/^%PDF-/);assert.equal(p.mails[1].body.to[0],'alex@example.net');assert.ok(!p.mails[1].body.attachments);assert.ok(own.key.startsWith('carelogic-application/'));
});
test('unchanged retry uses identical provider idempotency keys and email bodies',async()=>{const p=provider(),data=fixture(),file=await resume();await handleApplication(await request(data,file),env(),p.fetcher);await handleApplication(await request(data,file),env(),p.fetcher);assert.equal(p.mails[0].key,p.mails[2].key);assert.deepEqual(p.mails[0].body,p.mails[2].body);});
test('owner refusal or network error never triggers acknowledgment or false success',async()=>{for(const mode of ['owner-fail','owner-network'] as const){const p=provider(mode);const r=await handleApplication(await request(),env(),p.fetcher);assert.equal(r.status,502);assert.equal(p.mails.length,1);assert.equal(p.mails[0].body.to[0],'info@carelogichealth.com');}});
test('acknowledgment failure reports accepted owner delivery truthfully',async()=>{const p=provider('ack-fail'),r=await handleApplication(await request(),env(),p.fetcher);assert.equal(r.status,202);const body=await r.json();assert.equal(body.accepted,true);assert.equal(body.acknowledgmentAccepted,false);});
test('origins, CORS, methods, unavailable credentials and invalid fields fail closed',async()=>{
 const p=provider();assert.equal((await handleApplication(await request(fixture(),undefined,'https://other.example'),env(),p.fetcher)).status,403);
 const options=await handleApplication(new Request('https://applications.example.org/apply',{method:'OPTIONS',headers:{origin:ORIGIN}}),env(),p.fetcher);assert.equal(options.status,204);assert.equal(options.headers.get('Access-Control-Allow-Origin'),ORIGIN);assert.equal(options.headers.get('Cache-Control'),'no-store');
 const disabled=env();disabled.RESEND_API_KEY='';assert.equal((await handleApplication(await request(),disabled,p.fetcher)).status,503);
 const d=fixture();d.personal.fullName='';assert.equal((await handleApplication(await request(d),env(),p.fetcher)).status,400);assert.equal((await handleApplication(await request(fixture(),undefined,ORIGIN,['ssn','forbidden']),env(),p.fetcher)).status,400);assert.equal(p.mails.length,0);
});
test('honeypot, rate limiting, failed challenges and provider timeout send no mail',async()=>{
 for(const mode of ['challenge-fail','challenge-network'] as const){const p=provider(mode);assert.ok((await handleApplication(await request(),env(),p.fetcher)).status>=400);assert.equal(p.mails.length,0);}
 const p=provider(),e=env();e.APPLICATION_LIMITER.limit=async()=>({success:false});assert.equal((await handleApplication(await request(),e,p.fetcher)).status,429);assert.equal(p.challenges(),0);
 const r=await request();const form=await r.formData();form.set('website','spam');const honey=new Request(r.url,{method:'POST',headers:{origin:ORIGIN,'CF-Connecting-IP':'192.0.2.1'},body:form});assert.equal((await handleApplication(honey,env(),p.fetcher)).status,400);assert.equal(p.mails.length,0);
});
test('oversize request and combined attachment budgets reject without delivery',async()=>{const p=provider();const req=await request();req.headers.set('content-length',String(4*1024*1024));assert.equal((await handleApplication(req,env(),p.fetcher)).status,413);const e=env();e.MAX_EMAIL_BYTES='1024';assert.equal((await handleApplication(await request(),e,p.fetcher)).status,413);assert.equal(p.mails.length,0);});
test('body limit also applies without Content-Length; missing trusted client IP fails closed',async()=>{const p=provider();const req=new Request('https://applications.example.org/apply',{method:'POST',headers:{origin:ORIGIN,'CF-Connecting-IP':'192.0.2.1','content-type':'multipart/form-data; boundary=test'},body:new Uint8Array(3*1024*1024+1)});assert.equal((await handleApplication(req,env(),p.fetcher)).status,413);const noIp=await request();noIp.headers.delete('CF-Connecting-IP');assert.equal((await handleApplication(noIp,env(),p.fetcher)).status,503);assert.equal(p.mails.length,0);});
