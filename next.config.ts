import type { NextConfig } from 'next';
const pages = process.env.GITHUB_PAGES === 'true';
const applicationOrigin=process.env.NEXT_PUBLIC_APPLICATION_ENDPOINT?new URL(process.env.NEXT_PUBLIC_APPLICATION_ENDPOINT).origin:'';
// Next development refresh uses eval; production keeps this source disallowed.
const developmentScript=process.env.NODE_ENV==='development'?"'unsafe-eval'":'';
const config: NextConfig = {
  ...(pages ? { output: 'export' as const, basePath: '/CareLogic', trailingSlash: true, images: { unoptimized: true } } : {}),
  poweredByHeader: false,
  async redirects() { if(pages) return []; return [
    { source:'/transportation', destination:'/services', statusCode:301 },
    { source:'/services/transportation', destination:'/services', statusCode:301 },
    { source:'/about-us', destination:'/about', statusCode:301 },
    { source:'/contact-us', destination:'/contact', statusCode:301 },
    { source:'/our-services', destination:'/services', statusCode:301 },
    { source:'/services/staffing-solutions', destination:'/services/staffing-solution', statusCode:301 },
  ]; },
  async headers() { if(pages) return []; return [{source:'/(.*)',headers:[
    {key:'X-Content-Type-Options',value:'nosniff'},
    {key:'X-Frame-Options',value:'DENY'},
    {key:'Referrer-Policy',value:'strict-origin-when-cross-origin'},
    {key:'Permissions-Policy',value:'camera=(), microphone=(), geolocation=()'},
    {key:'Content-Security-Policy',value:`default-src 'self'; img-src 'self' https://images.unsplash.com data:; script-src 'self' 'unsafe-inline' ${developmentScript} https://challenges.cloudflare.com; style-src 'self' 'unsafe-inline'; font-src 'self'; media-src 'self'; connect-src 'self' https://challenges.cloudflare.com ${applicationOrigin}; frame-src https://maps.google.com https://www.google.com https://challenges.cloudflare.com; frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'`},
  ]}]; },
};
if(pages){delete config.redirects;delete config.headers;}
export default config;
