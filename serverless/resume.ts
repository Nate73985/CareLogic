import { PDFDocument } from 'pdf-lib';
import { unzipSync } from 'fflate';
import { MAX_RESUME_BYTES } from '../src/lib/employment-schema';
export class InputError extends Error { status:number; constructor(message:string,status=400){super(message);this.status=status;} }
export async function validateResume(file:File){
 if(!file.size||file.size>MAX_RESUME_BYTES)throw new InputError('Upload a resume no larger than 2 MB.',413);
 const extension=file.name.split('.').pop()?.toLowerCase();
 const types:Record<string,string>={pdf:'application/pdf',doc:'application/msword',docx:'application/vnd.openxmlformats-officedocument.wordprocessingml.document'};
 if(!extension||!types[extension]||file.type!==types[extension])throw new InputError('Resume filename and file type must match PDF, DOC, or DOCX.');
 const bytes=new Uint8Array(await file.arrayBuffer());
 if(extension==='pdf'){
  if(new TextDecoder().decode(bytes.slice(0,5))!=='%PDF-')throw new InputError('The resume is not a valid PDF.');
  const raw=new TextDecoder('latin1').decode(bytes);
  if(/\/(JavaScript|JS|Launch|EmbeddedFile|OpenAction)\b/.test(raw))throw new InputError('Please upload a PDF without scripts, automatic actions, or embedded files.');
  try{const doc=await PDFDocument.load(bytes,{updateMetadata:false});if(!doc.getPageCount()||doc.getPageCount()>100)throw Error();}catch{throw new InputError('Please use a valid, unencrypted PDF resume of at most 100 pages.');}
 }else if(extension==='doc'){
  const signature=[208,207,17,224,161,177,26,225];
  const text=new TextDecoder('utf-16le').decode(bytes);
  if(bytes.length<512||!signature.every((b,i)=>bytes[i]===b)||![9,12].includes(bytes[30])||!text.includes('WordDocument'))throw new InputError('The resume is not a valid Word DOC file.');
  if(/VBA|_VBA_PROJECT|Macros/i.test(text))throw new InputError('Upload a resume without macros.');
 }else{
  // Inspect central-directory sizes BEFORE decompressing to bound ZIP-bomb memory.
  const view=new DataView(bytes.buffer,bytes.byteOffset,bytes.byteLength);let end=-1;
  for(let i=bytes.length-22;i>=Math.max(0,bytes.length-65557);i--)if(view.getUint32(i,true)===0x06054b50){end=i;break;}
  if(end<0)throw new InputError('The resume is not a valid DOCX file.');
  const entries=view.getUint16(end+10,true);let offset=view.getUint32(end+16,true),total=0;
  if(entries>1500||!entries)throw new InputError('DOCX archive is too complex. Please upload a simpler resume.');
  for(let i=0;i<entries;i++){
   if(offset+46>bytes.length||view.getUint32(offset,true)!==0x02014b50)throw new InputError('Invalid DOCX archive.');
   const flags=view.getUint16(offset+8,true),size=view.getUint32(offset+24,true),nameLength=view.getUint16(offset+28,true);
   if(offset+46+nameLength>bytes.length)throw new InputError('Invalid DOCX archive.');
   const name=new TextDecoder().decode(bytes.slice(offset+46,offset+46+nameLength));total+=size;
   if(flags&1||size>4*1024*1024||total>8*1024*1024||name.includes('..')||name.startsWith('/')||/vbaProject|word\/embeddings/i.test(name))throw new InputError('Use an unencrypted DOCX resume without macros or embedded files (maximum expanded size 8 MB).');
   offset+=46+nameLength+view.getUint16(offset+30,true)+view.getUint16(offset+32,true);
  }
  try{const zip=unzipSync(bytes,{filter:e=>['[Content_Types].xml','word/document.xml'].includes(e.name)});
   const content=new TextDecoder().decode(zip['[Content_Types].xml']);
   if(!zip['word/document.xml']||!content.includes('application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml')||content.includes('macroEnabled'))throw Error();
  }catch{throw new InputError('The resume is not a valid, macro-free DOCX document.');}
 }
 return {bytes,filename:`resume.${extension}`,content_type:types[extension]};
}
