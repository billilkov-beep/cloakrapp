import React, { lazy, Suspense } from 'react';
import { getBrand } from '../config/branding';
const VendorFeedback=lazy(() => import('./VendorFeedbackPage'));
export default function FeedbackPage() {
    const brand=getBrand();
    if(brand.show_vendor_promotions) return <Suspense fallback={<p>Loading support...</p>}><VendorFeedback /></Suspense>;
    return <section className="p-6 rounded-2xl" style={{background:'var(--color-bg-card)',color:'var(--color-text-primary)'}}>
        <h2 className="text-xl font-bold mb-4">{brand.name} support</h2>
        {brand.environment_label && <p className="mb-3">{brand.environment_label}</p>}
        {!brand.support_email && !brand.support_url && <p className="mb-4">Support details have not been configured for this environment.</p>}
        {brand.support_email && <p className="mb-3"><a href={`mailto:${brand.support_email}`}>{brand.support_email}</a></p>}
        {brand.support_url && <p className="mb-3"><a href={brand.support_url} target="_blank" rel="noopener noreferrer">Contact support</a></p>}
        <p><a href="/LICENSE" target="_blank" rel="noopener noreferrer">Third-party license notice</a> · <a href="/frontend/dist/local/notices/index.html">Software notices</a></p>
    </section>;
}
