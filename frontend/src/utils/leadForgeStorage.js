/** Erase credentials previously persisted by LeadForge. */
export function removeLegacyLeadForgeCredentials(storage) {
    try {
        storage ??= window.localStorage;
        for (let index = storage.length - 1; index >= 0; index--) {
            const key = storage.key(index);
            if (key?.startsWith('orbitra_lf_key_') || key?.startsWith('orbitra_lf_account_')) {
                storage.removeItem(key);
            }
        }
    } catch {
        // A browser that blocks storage must still be able to open the panel.
    }
}
