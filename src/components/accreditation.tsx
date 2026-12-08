import Image from 'next/image';
import { media } from '@/config/media';

// These are organization accreditation marks, not Certified Consultant marks.
export const ACHC_URL='https://achc.org/home-care/';
export function AccreditationMark({variant='whiteLogo',compact=false}:{variant?:'whiteLogo'|'goldSeal';compact?:boolean}){
 const asset=media.accreditation[variant];
 return <a className={`achc-mark ${variant==='goldSeal'?'achc-seal':'achc-white'} ${compact?'achc-compact':''}`} href={ACHC_URL} target="_blank" rel="noopener noreferrer" aria-label={`${asset.alt} — learn about ACHC home care accreditation (opens in a new tab)`}><Image src={asset.src} alt={asset.alt} width={asset.width} height={asset.height} sizes={compact?'80px':variant==='goldSeal'?'180px':'120px'}/></a>;
}
export function AccreditationFeature(){return <section id="accreditation" className="section accreditation-feature" aria-labelledby="accreditation-heading"><div className="accreditation-copy"><p className="eyebrow">Our commitment to quality</p><h2 id="accreditation-heading">ACHC-accredited<br/>home care.</h2><p>CareLogic Health Services, LLC is a home care agency accredited by the Accreditation Commission for Health Care (ACHC).</p><p>Compassion, dignity, and professional excellence guide the care we provide to individuals and their families.</p><a className="text-link" href={ACHC_URL} target="_blank" rel="noopener noreferrer">Learn about ACHC accreditation <span aria-hidden="true">↗</span></a></div><div className="accreditation-art" aria-label="CareLogic home care accreditation marks"><AccreditationMark variant="goldSeal"/><AccreditationMark/></div></section>}
