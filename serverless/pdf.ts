import { PDFDocument, rgb } from 'pdf-lib';
import fontkit from '@pdf-lib/fontkit';
import { CERTIFICATION, PRIVACY_CONSENT, SIGNATURE_AGREEMENT, DAYS, SHIFTS, type EmploymentApplication } from '../src/lib/employment-schema';

export async function generateApplicationPdf(data:EmploymentApplication,fontBytes:Uint8Array,reference:string){
 const doc=await PDFDocument.create();doc.registerFontkit(fontkit);
 const submitted=new Date(data.submittedAt);doc.setCreationDate(submitted);doc.setModificationDate(submitted);doc.setTitle('CareLogic Employment Application');doc.setAuthor('CareLogic Health Services LLC');doc.setProducer('CareLogic Employment Application');
 const font=await doc.embedFont(fontBytes,{subset:true,customName:'CareLogicApplication'});
 const supported=new Set(font.getCharacterSet());
 // Never silently replace applicant characters with missing-glyph boxes.
 const safe=(s:string)=>{const normalized=s.replace(/\r\n?/g,'\n').replace(/\t/g,'    ');for(const ch of normalized)if(ch!=='\n'&&!supported.has(ch.codePointAt(0)!))throw new InputErrorForFont();return normalized;};
 const navy=rgb(.027,.114,.286),teal=rgb(.027,.545,.604),muted=rgb(.31,.37,.43);
 let page=doc.addPage([612,792]),y=700;
 const newPage=()=>{page=doc.addPage([612,792]);y=700;header();};
 const header=()=>{page.drawRectangle({x:0,y:748,width:612,height:44,color:navy});page.drawText('CareLogic Health Services LLC',{x:48,y:765,size:16,font,color:rgb(1,1,1)});page.drawText('EMPLOYMENT APPLICATION  |  COMPASSION IN EVERY TOUCH',{x:48,y:725,size:9,font,color:teal});};
 header();
 const lines=(text:string,size=10)=>{const result:string[]=[];for(const paragraph of safe(text).replace(/\r\n?/g,'\n').split('\n')){let line='';for(const word of paragraph.split(/\s+/)){const candidate=line?`${line} ${word}`:word;if(font.widthOfTextAtSize(candidate,size)<=516){line=candidate;continue;}if(line){result.push(line);line='';}for(const ch of word){if(font.widthOfTextAtSize(line+ch,size)>516){result.push(line);line='';}line+=ch;}}result.push(line);}return result;};
 const text=(value:string,size=10,color=muted)=>{for(const line of lines(value,size)){if(y<65)newPage();page.drawText(line,{x:48,y,size,font,color});y-=15;}};
 const section=(title:string)=>{if(y<120)newPage();y-=15;page.drawText(title,{x:48,y,size:14,font,color:teal});y-=26;};
 const field=(label:string,value:string)=>{if(y<100)newPage();text(label.toUpperCase(),8,navy);text(value||'Not provided');y-=8;};
 text(`Application reference: ${reference}`,9);text(`Applicant-signed date: ${submitted.toISOString()} (UTC)`,9);
 section('1. Personal Information');
 for(const [label,value] of Object.entries(data.personal))field(({fullName:'Full name',employmentType:'Employment type',startDate:'Available start date'} as Record<string,string>)[label]||label,value);
 section('2. Education and Qualifications');
 for(const [label,value] of Object.entries(data.qualifications))field(label,value);
 section('3. Employment History');
 field('Permission to contact current employer',data.history.contactCurrent);
 if(data.history.noPreviousEmployment)field('Previous employment','Applicant reports no previous employment.');
 data.history.employers.forEach((employer,i)=>{field(`Employer ${i+1}`,employer.employer);field('Job title',employer.jobTitle);field('Responsibilities',employer.responsibilities);field('Dates',`${employer.from} to ${employer.current?'Present':employer.to}`);field('Supervisor',employer.supervisor);field('Supervisor email',employer.supervisorEmail);field('Supervisor phone',employer.supervisorPhone);field('Reason for leaving',employer.reason||(employer.current?'Currently employed':'Not provided'));});
 section('4. Availability and References');field('Preferred weekly hours',String(data.availability.weeklyHours));
 DAYS.forEach(day=>field(day,SHIFTS.filter(shift=>data.availability.slots.includes(`${day}:${shift}`)).join(', ')||'Not available'));
 field('Transportation arrangements, where relevant',data.availability.transportation);
 data.availability.references.forEach((ref,i)=>{field(`Professional reference ${i+1}`,ref.name);field('Relationship',ref.relationship);field('Company',ref.company);field('Email',ref.email);field('Phone',ref.phone);});
 if(y<340)newPage();
 section('5. Applicant Certification and Electronic Signature');
 text(CERTIFICATION);y-=10;text(PRIVACY_CONSENT);y-=10;text(SIGNATURE_AGREEMENT);y-=15;
 field('Certification / privacy consent / signature agreement','All three agreement checkboxes selected by applicant.');field('Typed electronic signature',data.signature);field('Notice version',data.noticeVersion);
 text('This application does not authorize background checks, medical screening, or release of sensitive screening information.',9);
 const pages=doc.getPages();pages.forEach((p,i)=>{p.drawLine({start:{x:48,y:46},end:{x:564,y:46},color:rgb(.82,.88,.88),thickness:1});p.drawText(`CONFIDENTIAL - Authorized hiring staff only  |  Page ${i+1} of ${pages.length}`,{x:48,y:31,size:8,font,color:muted});});
 return doc.save({useObjectStreams:false});
}
export class InputErrorForFont extends Error{constructor(){super('A character in this application is not supported by the configured PDF font. Please contact our team for an accessible application method.');}}
