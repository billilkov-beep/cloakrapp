import React, { useRef, useState } from 'react';
import axios from 'axios';
import { Plus } from 'lucide-react';

export default function CreateRedirectCampaign({ onClose }) {
    const [name, setName] = useState('');
    const [destination, setDestination] = useState('');
    const [requestId] = useState(() => crypto.randomUUID().replaceAll('-', ''));
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const submitting = useRef(false);

    async function submit(event) {
        event.preventDefault();
        if (submitting.current) return;
        submitting.current = true;
        setBusy(true);
        setError('');
        try {
            const { data } = await axios.post('/api.php?action=create_redirect_campaign', {
                name: name.trim(), destination: destination.trim(), request_id: requestId,
            });
            if (data?.status !== 'success') throw new Error(data?.message || 'Campaign could not be created.');
            onClose(true);
        } catch (err) {
            setError(err.response?.data?.message || err.message || 'Campaign could not be created.');
        } finally {
            submitting.current = false;
            setBusy(false);
        }
    }

    return (
        <section className="page-card">
            <h1 className="text-2xl font-bold mb-5">Create campaign</h1>
            <form onSubmit={submit} className="card p-5 max-w-2xl space-y-5">
                <div>
                    <label htmlFor="redirect-campaign-name" className="block mb-2 font-medium">Campaign name</label>
                    <input id="redirect-campaign-name" className="input w-full" required maxLength={160}
                        value={name} onChange={e => setName(e.target.value)} autoFocus />
                </div>
                <div>
                    <label htmlFor="redirect-campaign-url" className="block mb-2 font-medium">Destination URL</label>
                    <input id="redirect-campaign-url" className="input w-full" type="url" required maxLength={2048}
                        placeholder="https://example.com/" value={destination} onChange={e => setDestination(e.target.value)} />
                    <p className="mt-2 text-sm text-[var(--color-text-secondary)]">Cloakr creates a public campaign link that sends visitors to this address.</p>
                </div>
                {error && <p role="alert" className="text-red-500">{error}</p>}
                <div className="flex gap-2">
                    <button type="submit" disabled={busy} className="btn btn-primary flex items-center gap-2">
                        <Plus size={16} />{busy ? 'Creating…' : 'Create campaign'}
                    </button>
                    <button type="button" disabled={busy} onClick={() => onClose(false)} className="btn btn-secondary">Cancel</button>
                </div>
            </form>
        </section>
    );
}
