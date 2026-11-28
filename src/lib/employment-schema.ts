import { z } from 'zod';

export const DAYS = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as const;
export const SHIFTS = ['Morning','Afternoon','Evening','Overnight'] as const;
export const MAX_RESUME_BYTES = 2 * 1024 * 1024;
export const CERTIFICATION = 'I certify that the information in this application is accurate and complete to the best of my knowledge. I understand that submitting an application does not guarantee an interview or employment.';
export const SIGNATURE_AGREEMENT = 'I agree that typing my full name below and selecting this checkbox is my electronic signature on this employment application.';
export const PRIVACY_CONSENT = 'I have read the applicant privacy notice and agree that CareLogic may process this application and contact me about employment opportunities.';
export const NOTICE_VERSION = '2026-11-employment-v1';
const clean = (max = 200) => z.string().trim().max(max).refine(s => !/[\u0000-\u0008\u000b\u000c\u000e-\u001f\u007f]/u.test(s),'Remove unsupported control characters.');
const required = (max = 200) => clean(max).pipe(z.string().min(1,'This field is required.'));
const email = z.email('Enter a valid email address.').max(200).refine(s=>!/[\r\n]/.test(s),'Enter a valid email address.');
const phone = required(40).refine(s=>/^[+()\d\s.\-x]+$/i.test(s) && s.replace(/\D/g,'').length>=7,'Enter a valid phone number.');
const month = z.string().regex(/^\d{4}-(0[1-9]|1[0-2])$/,'Use a valid month and year.');
const date = z.string().regex(/^\d{4}-\d{2}-\d{2}$/,'Choose a date.').refine(s=>!Number.isNaN(Date.parse(s)) && new Date(s).toISOString().slice(0,10)===s && s>='1900-01-01' && s<='2200-12-31','Choose a valid date with a four-digit year.');
const singleLine=(max:number)=>required(max).refine(s=>!/[\r\n]/.test(s),'Use a single line.');
export const personalSchema = z.strictObject({fullName:singleLine(120),email,phone,address:required(500),position:singleLine(120),employmentType:z.enum(['Full-time','Part-time','Temporary']),startDate:date});
export const qualificationsSchema = z.strictObject({education:required(3000),licenses:clean(2000),skills:clean(3000),equipment:clean(2000)});
export const employerSchema = z.strictObject({employer:required(),jobTitle:required(),responsibilities:required(2500),from:month,to:z.union([month,z.literal('')]),current:z.boolean(),supervisor:clean(),supervisorEmail:z.union([email,z.literal('')]),supervisorPhone:z.union([phone,z.literal('')]),reason:clean(1000)}).superRefine((v,ctx)=>{
 if(!v.current&&!v.to)ctx.addIssue({code:'custom',path:['to'],message:'Enter an end date or select current employer.'});
 if(v.to&&v.to<v.from)ctx.addIssue({code:'custom',path:['to'],message:'End date cannot precede the start date.'});
 if(!v.current&&!v.reason)ctx.addIssue({code:'custom',path:['reason'],message:'Enter a reason for leaving.'});
 if(v.from.slice(0,4)<'1900'||v.from>new Date().toISOString().slice(0,7))ctx.addIssue({code:'custom',path:['from'],message:'Check the employment start date.'});
});
export const historySchema = z.strictObject({noPreviousEmployment:z.boolean(),employers:z.array(employerSchema).max(6),contactCurrent:z.enum(['Yes','No','Not applicable'])}).superRefine((v,ctx)=>{
 if(!v.noPreviousEmployment&&!v.employers.length)ctx.addIssue({code:'custom',path:['employers'],message:'Add an employer or select no previous employment.'});
 if(v.noPreviousEmployment&&v.employers.length)ctx.addIssue({code:'custom',path:['employers'],message:'Clear employment entries when selecting no previous employment.'});
 if(v.employers.some(e=>e.current)&&v.contactCurrent==='Not applicable')ctx.addIssue({code:'custom',path:['contactCurrent'],message:'Choose whether we may contact your current employer.'});
});
export const referenceSchema=z.strictObject({name:required(),relationship:required(),company:clean(),email:z.union([email,z.literal('')]),phone:z.union([phone,z.literal('')])}).refine(v=>!!v.email||!!v.phone,{message:'Provide a phone number or email for this reference.',path:['phone']});
export const availabilitySchema=z.strictObject({weeklyHours:z.number().int().min(1).max(80),slots:z.array(z.string().refine(s=>DAYS.some(d=>SHIFTS.some(t=>s===`${d}:${t}`)),'Choose a valid day and shift.')).min(1,'Select at least one available shift.').max(28).refine(s=>new Set(s).size===s.length,'Availability selections must be unique.'),transportation:clean(1000),references:z.array(referenceSchema).min(1).max(3)});
export const applicationSchema=z.strictObject({personal:personalSchema,qualifications:qualificationsSchema,history:historySchema,availability:availabilitySchema,certified:z.literal(true,{error:"Please confirm the applicant certification."}),privacyConsent:z.literal(true,{error:"Please confirm the applicant privacy consent."}),signatureAgreement:z.literal(true,{error:"Please confirm the electronic signature agreement."}),signature:required(120),noticeVersion:z.literal(NOTICE_VERSION),submittedAt:z.iso.datetime()}).refine(v=>v.signature.trim().toLocaleLowerCase()===v.personal.fullName.trim().toLocaleLowerCase(),{path:['signature'],message:'Type your full name exactly as entered in Step 1.'});
export type EmploymentApplication=z.infer<typeof applicationSchema>;
export type Employer=z.infer<typeof employerSchema>;
export type Reference=z.infer<typeof referenceSchema>;
export const emptyEmployer=():Employer=>({employer:'',jobTitle:'',responsibilities:'',from:'',to:'',current:false,supervisor:'',supervisorEmail:'',supervisorPhone:'',reason:''});
export const emptyReference=():Reference=>({name:'',relationship:'',company:'',email:'',phone:''});
export function emptyApplication():EmploymentApplication{return {personal:{fullName:'',email:'',phone:'',address:'',position:'',employmentType:'Full-time',startDate:''},qualifications:{education:'',licenses:'',skills:'',equipment:''},history:{noPreviousEmployment:false,employers:[emptyEmployer()],contactCurrent:'Not applicable'},availability:{weeklyHours:20,slots:[],transportation:'',references:[emptyReference()]},certified:false as true,privacyConsent:false as true,signatureAgreement:false as true,signature:'',noticeVersion:NOTICE_VERSION,submittedAt:new Date().toISOString()};}
