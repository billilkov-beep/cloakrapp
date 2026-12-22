import React from 'react';
import { getBrand } from '../config/branding';
export default function BrandMark() {
    const brand=getBrand();
    return brand.logo_url ? <img src={brand.logo_url} alt={brand.name} style={{maxWidth:160,maxHeight:32,objectFit:'contain'}} /> : <span>{brand.name}</span>;
}
