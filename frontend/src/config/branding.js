const NEUTRAL = Object.freeze({name:'Application',tagline:'',logo_url:'',logo_dark_url:'',favicon_url:'/frontend/dist/favicon.svg',support_email:'',support_url:'',show_vendor_promotions:false,environment_label:''});
const text = (value,max) => typeof value==='string' && value.trim().length<=max && !/[\x00-\x1f\x7f<>]/u.test(value) ? value.trim() : '';
const image = value => typeof value==='string' && /^\/(?!\/)(?:[A-Za-z0-9_-]+\/)*[A-Za-z0-9_.-]+\.(?:svg|png|webp|ico)$/u.test(value) ? value : '';
export function normalisePublicBrand(value) {
    if (!value || typeof value!=='object' || Array.isArray(value)) return NEUTRAL;
    const supportEmail=text(value.support_email,254);
    let supportUrl='';
    try {
        const u=new URL(value.support_url);
        if(u.protocol==='https:' && !u.username && !u.password && !/[\x00-\x20\x7f]/u.test(value.support_url)) supportUrl=u.href;
    } catch { /* An unconfigured support destination is valid. */ }
    return Object.freeze({name:text(value.name,64)||NEUTRAL.name,tagline:text(value.tagline,160),logo_url:image(value.logo_url),logo_dark_url:image(value.logo_dark_url),favicon_url:image(value.favicon_url)||NEUTRAL.favicon_url,support_email:/^[^\s@]+@[^\s@]+\.[^\s@]+$/u.test(supportEmail)?supportEmail:'',support_url:supportUrl,show_vendor_promotions:value.show_vendor_promotions===true,environment_label:text(value.environment_label,80)});
}
let active=NEUTRAL;
try {
    if(typeof document!=='undefined') active=normalisePublicBrand(JSON.parse(document.getElementById('public-branding')?.textContent||'null'));
} catch { /* Neutral presentation on malformed public metadata. */ }
export const getBrand = () => active;
export function applyBrandToDocument() {
    if(typeof document==='undefined') return;
    document.title=active.name;
    const icon=document.querySelector('link[rel~="icon"]');
    if(icon) icon.setAttribute('href',active.favicon_url);
}
