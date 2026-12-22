import React, { useState } from 'react';
import { getBrand } from '../config/branding';

export default function BrandMark() {
    const brand = getBrand();
    const [lightFailed, setLightFailed] = useState(false);
    const [darkFailed, setDarkFailed] = useState(false);
    const logo = lightFailed ? '' : brand.logo_url;
    const darkLogo = darkFailed ? '' : brand.logo_dark_url;
    if (!logo) return <span>{brand.name}</span>;

    return (
        <span className={darkLogo ? 'brand-mark brand-mark--adaptive' : 'brand-mark'}>
            <img className="brand-mark__light" src={logo} alt={brand.name} onError={() => setLightFailed(true)} />
            {darkLogo && (
                <img className="brand-mark__dark" src={darkLogo} alt={brand.name} onError={() => setDarkFailed(true)} />
            )}
        </span>
    );
}
