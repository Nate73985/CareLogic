// Public configuration only. Neither value is an API credential.
export const applicationConfig={
 endpoint:process.env.NEXT_PUBLIC_APPLICATION_ENDPOINT||'',
 turnstileSiteKey:process.env.NEXT_PUBLIC_TURNSTILE_SITE_KEY||'',
};
