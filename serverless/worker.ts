import { applicationSchema } from '../src/lib/employment-schema';
import { generateApplicationPdf, InputErrorForFont } from './pdf';
import { InputError, validateResume } from './resume';
export type Env={RESEND_API_KEY:string;MAIL_FROM:string;ALLOWED_ORIGINS:string;TURNSTILE_SECRET_KEY:string;RATE_LIMIT_SALT:string;PDF_FONT:{arrayBuffer():Promise<ArrayBuffer>};MAX_EMAIL_BYTES?:string;APPLICATION_LIMITER:{limit(input:{key:string}):Promise<{success:boolean}>};GLOBAL_LIMITER:{limit(input:{key:string}):Promise<{success:boolean}>}};
type Fetcher=typeof fetch;
const MAX_BODY=3*1024*1024;
const OWNER='info@carelogichealth.com';
const sha=async(bytes:Uint8Array|string)=>Array.from(new Uint8Array(await crypto.subtle.digest('SHA-256',typeof bytes==='string'?new TextEncoder().encode(bytes):new Uint8Array(bytes)))).map(b=>b.toString(16).padStart(2,'0')).join('');
function base64(bytes:Uint8Array){let s='';for(let i=0;i<bytes.length;i+=8192)s+=String.fromCharCode(...bytes.subarray(i,i+8192));return btoa(s);}
async function body(request:Request){if(!request.body)throw new InputError('No application received.');const reader=request.body.getReader();let size=0;const chunks:Uint8Array[]=[];while(true){const{done,value}=await reader.read();if(done)break;size+=value.length;if(size>MAX_BODY){await reader.cancel();throw new InputError('Submission exceeds the 3 MB request limit. Resume limit: 2 MB.',413);}chunks.push(value);}const all=new Uint8Array(size);let at=0;for(const c of chunks){all.set(c,at);at+=c.length;}return new Request(request.url,{method:'POST',headers:{'content-type':request.headers.get('content-type')||''},body:all}).formData();}
async function send(fetcher:Fetcher,env:Env,payload:Record<string,unknown>,key:string){
 const encoded=JSON.stringify(payload);
 for(let attempt=0;attempt<2;attempt++){
  const response=await fetcher('https://api.resend.com/emails',{method:'POST',headers:{Authorization:`Bearer ${env.RESEND_API_KEY}`,'Content-Type':'application/json','Idempotency-Key':key},body:encoded,signal:AbortSignal.timeout(15000)});
  if(response.ok){const result=await response.json() as {id?:string};if(result.id)return;throw Error('provider_response');}
  if(attempt===0&&(response.status===429||response.status>=500))continue;
  throw Error('provider_rejected');
 }
}
export async function handleApplication(request:Request,env:Env,fetcher:Fetcher=fetch){
 const origin=request.headers.get('origin')||'';
 const allowed=(env.ALLOWED_ORIGINS||'').split(',').map(v=>v.trim()).filter(Boolean);
 const headers:Record<string,string>={'Cache-Control':'no-store','Content-Type':'application/json','X-Content-Type-Options':'nosniff',Vary:'Origin'};
 if(allowed.includes(origin)){headers['Access-Control-Allow-Origin']=origin;headers['Access-Control-Allow-Methods']='POST, OPTIONS';headers['Access-Control-Allow-Headers']='Content-Type';}
 const reply=(status:number,message:string,extra:Record<string,unknown>={})=>new Response(JSON.stringify({message,...extra}),{status,headers});
 if(new URL(request.url).pathname!=='/apply')return reply(404,'Not found.');
 if(!allowed.includes(origin))return reply(403,'Please submit from the CareLogic website.');
 if(request.method==='OPTIONS')return new Response(null,{status:204,headers});
 if(request.method!=='POST')return reply(405,'Use the employment application form.');
 if(!env.RESEND_API_KEY||!env.MAIL_FROM||!env.TURNSTILE_SECRET_KEY||!env.RATE_LIMIT_SALT||!env.PDF_FONT||!env.APPLICATION_LIMITER||!env.GLOBAL_LIMITER)return reply(503,'Applications are temporarily unavailable. Your information has not been sent. Please contact our team.');
 if(!request.headers.get('content-type')?.startsWith('multipart/form-data'))return reply(415,'Use the application form to upload your resume.');
 if(Number(request.headers.get('content-length')||0)>MAX_BODY)return reply(413,'Submission is too large. Resume limit: 2 MB.');
 let ownerAccepted=false;
 try{
  const ip=request.headers.get('CF-Connecting-IP');if(!ip)return reply(503,'Unable to verify this connection. Please try again later.');
  const [rate,global]=await Promise.all([env.APPLICATION_LIMITER.limit({key:await sha(`${env.RATE_LIMIT_SALT}:${ip}`)}),env.GLOBAL_LIMITER.limit({key:'applications'})]);
  if(!rate.success||!global.success)return reply(429,'Too many attempts. Please wait a minute and try again.');
  const form=await body(request);
  if([...form.keys()].some(k=>!['application','resume','website','turnstileToken'].includes(k))||['application','resume','website','turnstileToken'].some(k=>form.getAll(k).length!==1))throw new InputError('Invalid submission fields.');
  if(form.get('website')!=='')return reply(400,'Unable to accept this submission.');
  const raw=form.get('application');if(typeof raw!=='string'||raw.length>90000)throw new InputError('Application data is too large.');
  let input:unknown;try{input=JSON.parse(raw);}catch{throw new InputError('Unable to read the application.');}
  const parsed=applicationSchema.safeParse(input);
  if(!parsed.success)return reply(400,'Please check the highlighted application fields.',{errors:parsed.error.issues.map(e=>({path:e.path.join('.'),message:e.message}))});
  const application=parsed.data;
  if(application.personal.email.toLowerCase()===OWNER)throw new InputError('Use your own email address.');
  const token=form.get('turnstileToken');if(typeof token!=='string'||!token||token.length>2048)throw new InputError('Complete the security check before submitting.');
  const verification=await fetcher('https://challenges.cloudflare.com/turnstile/v0/siteverify',{method:'POST',body:new URLSearchParams({secret:env.TURNSTILE_SECRET_KEY,response:token,remoteip:ip}),signal:AbortSignal.timeout(10000)});
  if(!verification.ok)throw Error('challenge_unavailable');
  const challenge=await verification.json() as {success?:boolean;hostname?:string;action?:string};
  if(!challenge.success||challenge.action!=='employment'||!allowed.some(value=>new URL(value).hostname===challenge.hostname))return reply(400,'Security check expired or was not verified. Please complete a new check.');
  const emailRate=await env.APPLICATION_LIMITER.limit({key:await sha(`${env.RATE_LIMIT_SALT}:email:${application.personal.email.toLowerCase()}`)});
  if(!emailRate.success)return reply(429,'Too many attempts for this email. Please wait a minute.');
  const file=form.get('resume');if(!(file instanceof File))throw new InputError('Attach your resume.');
  const resume=await validateResume(file);
  const digest=await sha(`${JSON.stringify(application)}:${await sha(resume.bytes)}:${resume.content_type}`);
  const reference=digest.slice(0,16).toUpperCase();
  const pdf=await generateApplicationPdf(application,new Uint8Array(await env.PDF_FONT.arrayBuffer()),reference);
  const attachments=[{filename:'CareLogic-Employment-Application.pdf',content:base64(pdf),content_type:'application/pdf'},{filename:resume.filename,content:base64(resume.bytes),content_type:resume.content_type}];
  const max=Math.min(Number(env.MAX_EMAIL_BYTES||5*1024*1024),8*1024*1024);
  if(!Number.isFinite(max)||max<1024)throw Error('attachment_configuration');
  if(attachments.reduce((sum,a)=>sum+a.content.length,0)+65536>max)throw new InputError('The application PDF and resume exceed our email attachment limit. Please reduce the resume file size and try again.',413);
  await send(fetcher,env,{from:env.MAIL_FROM,to:[OWNER],reply_to:application.personal.email,subject:`Employment application: ${application.personal.fullName} - ${application.personal.position}`,text:`A completed employment application and resume are attached.\n\nApplicant: ${application.personal.fullName}\nPosition: ${application.personal.position}\nApplication reference: ${reference}\n\nConfidential: authorized hiring staff only. Open attachments using a protected document viewer. Do not forward outside the authorized hiring team.`,attachments},`carelogic-application/${digest}`);
  ownerAccepted=true;
  let acknowledged=true;
  try{await send(fetcher,env,{from:env.MAIL_FROM,to:[application.personal.email],reply_to:OWNER,subject:'CareLogic employment application received',text:`Thank you for applying to CareLogic Health Services LLC.\n\nYour application has been accepted by our email provider for delivery to our hiring team. This does not guarantee an interview or employment.\n\nReference: ${reference}\n\nIf you have questions, contact info@carelogichealth.com. Please do not send sensitive screening information by ordinary email.`},`carelogic-acknowledgement/${digest}`);}catch{acknowledged=false;}
  return reply(202,acknowledged?'Thank you. Your application was accepted for delivery to our hiring team, and an acknowledgment email was accepted for delivery to you.':'Thank you. Your application was accepted for delivery to our hiring team. We could not send the acknowledgment email; please do not resubmit just to request one.',{accepted:true,acknowledgmentAccepted:acknowledged,reference});
 }catch(error){
  if(error instanceof InputError)return reply(error.status,error.message);
  if(error instanceof InputErrorForFont)return reply(400,error.message);
  // No exception messages, form values, tokens, resume names or email payloads are logged.
  return reply(502,ownerAccepted?'Your application was accepted for delivery. Please contact our team with any questions.':'We could not confirm delivery. Keep this page open and try again with a new security check. Retrying the unchanged application within 24 hours uses duplicate-delivery protection.');
 }
}
