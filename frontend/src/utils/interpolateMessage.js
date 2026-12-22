/** Preserve unknown integration macros while resolving the approved product name. */
export function interpolateMessage(message, vars, brandName) {
    const substitutions = vars && typeof vars === 'object' && !Array.isArray(vars) ? vars : {};
    const values = { ...substitutions, brandName: String(brandName || 'Application') };
    return String(message ?? '').replace(/\{\{(\w+)\}\}|\{(\w+)\}/g, (match, double, single) => {
        const key = double || single;
        return Object.prototype.hasOwnProperty.call(values, key) ? String(values[key] ?? '') : match;
    });
}
