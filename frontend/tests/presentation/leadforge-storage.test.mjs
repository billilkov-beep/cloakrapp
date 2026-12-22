import test from 'node:test';
import assert from 'node:assert/strict';
import { removeLegacyLeadForgeCredentials } from '../../src/utils/leadForgeStorage.js';

function fixture(entries) {
    const values = new Map(Object.entries(entries));
    return {
        get length() { return values.size; },
        key(index) { return [...values.keys()][index] ?? null; },
        removeItem(key) { values.delete(key); },
        remaining() { return Object.fromEntries(values); },
    };
}

test('cleans credentials from several previously selected networks', () => {
    const storage = fixture({
        orbitra_lf_key_custom: 'fixture-a',
        orbitra_lf_account_m1: 'fixture-b',
        orbitra_lf_key_drcash: 'fixture-c',
    });
    removeLegacyLeadForgeCredentials(storage);
    assert.deepEqual(storage.remaining(), {});
});

test('keeps non-secret preferences and other applications’ entries', () => {
    const preferences = { orbitra_lf_network: 'custom', orbitra_lf_mode: 'raw', theme: 'dark', other_orbitra_lf_key_custom: 'other' };
    const storage = fixture({ ...preferences, orbitra_lf_key_custom: 'fixture' });
    removeLegacyLeadForgeCredentials(storage);
    assert.deepEqual(storage.remaining(), preferences);
});

test('cleanup is safe to repeat across panel starts', () => {
    const storage = fixture({ orbitra_lf_account_custom: 'fixture', orbitra_lf_mode: 'auto' });
    for (let start = 0; start < 2; start++) removeLegacyLeadForgeCredentials(storage);
    assert.deepEqual(storage.remaining(), { orbitra_lf_mode: 'auto' });
});

test('blocked browser storage does not crash startup', () => {
    const blocked = { get length() { throw new Error('Storage blocked'); } };
    assert.doesNotThrow(() => removeLegacyLeadForgeCredentials(blocked));
});
