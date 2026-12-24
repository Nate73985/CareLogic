// Public settings only. Activation requires verified real SMTP/inbox delivery.
export const applicationConfig={
 endpoint:process.env.NEXT_PUBLIC_APPLICATION_ENDPOINT||'https://forms.carelogichealth.com/',
 enabled:process.env.NEXT_PUBLIC_APPLICATION_ENABLED==='true',
};
