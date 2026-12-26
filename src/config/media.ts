// All image, logo and video references belong here. Public paths omit /public.
const stock = (id: string) => `https://images.unsplash.com/${id}?auto=format&fit=crop&w=1600&q=85`;
export type MediaImage = { src: string; alt: string; position?: string; stock?: boolean };
const mediaConfig = {
  logo: { src: '/images/carelogic-logo.png', alt: 'CareLogic Health Services, LLC — Compassion in Every Touch.', width: 1999, height: 502 },
  accreditation: {
    whiteLogo: { src: '/images/achc-accredited-white.png', alt: 'ACHC Accredited — Accreditation Commission for Health Care', width: 300, height: 301 },
    goldSeal: { src: '/images/achc-gold-seal.png', alt: 'ACHC Gold Seal of Accreditation', width: 900, height: 900 },
  },
  hero: { src: '/images/carelogic-home-connection.png', alt: 'A caregiver holding an older adult’s hand during a warm conversation at home', position: '60% center', stock: false },
  about: { src: stock('photo-1584515933487-779824d29309'), alt: 'Healthcare professional listening with care', stock: true },
  services: {
    'skilled-nursing-care': { src: '/images/carelogic-skilled-nursing.png', alt: 'A nurse in navy scrubs speaking with an older adult during a home visit', position: '55% center', stock: false },
    'home-health-care': { src: stock('photo-1576765608535-5f04d1e3f289'), alt: 'An older adult receiving attentive personal support', stock: true },
    'occupational-therapy': { src: stock('photo-1576091160550-2173dba999ef'), alt: 'A care professional discussing individual support', stock: true },
    'adult-foster-care': { src: '/images/carelogic-adult-foster-care.png', alt: 'A caregiver in blue scrubs sharing a warm conversation with an older adult at home', position: 'center', stock: false },
    'physical-therapy': { src: stock('photo-1571019613454-1cb2f99b2d8b'), alt: 'Guided movement and physical exercise', stock: true },
    'staffing-solution': { src: stock('photo-1559839734-2b71ea197ec2'), alt: 'A healthcare professional in a clinical setting', stock: true },
  },
  video: { src: '/videos/carelogic-introduction.mp4', poster: { src: '/images/video-poster.jpg', alt: 'Preview frame from the CareLogic organization introduction video', stock: false }, captions: '', captionLanguage: 'en' },
  fallback: { src: '/images/media-fallback.svg', alt: 'CareLogic — compassionate care at home' },
} satisfies { logo: {src: string; alt: string; width: number; height: number}; accreditation: Record<'whiteLogo'|'goldSeal',MediaImage & {width:number; height:number}>; hero: MediaImage; about: MediaImage; services: Record<string, MediaImage>; video: {src: string; poster: MediaImage; captions: string; captionLanguage: string}; fallback: MediaImage };
// Next Link handles basePath automatically; public media paths need this prefix.
function withBasePath<T>(value:T):T {
  if(typeof value==='string') return (value.startsWith('/') ? `${process.env.NEXT_PUBLIC_BASE_PATH || ''}${value}` : value) as T;
  if(value && typeof value==='object') return Object.fromEntries(Object.entries(value).map(([key,entry])=>[key,withBasePath(entry)])) as T;
  return value;
}
export const media = withBasePath(mediaConfig);

