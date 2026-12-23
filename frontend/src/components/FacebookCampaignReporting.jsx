import React, { useCallback, useEffect, useState } from 'react';
import axios from 'axios';

const endpoint = '/api.php?action=facebook_campaign_reporting';
const day = (offset = 0) => new Date(Date.now() + offset * 86400000).toISOString().slice(0, 10);

export default function FacebookCampaignReporting({ campaigns, from, to }) {
    const [report, setReport] = useState(null);
    const [error, setError] = useState('');
    const [editing, setEditing] = useState(null);
    const [busy, setBusy] = useState(false);
    const refresh = useCallback(async (signal) => {
        try {
            const { data } = await axios.get(endpoint, { signal });
            if (data.status !== 'success') throw new Error('Could not read campaign reporting.');
            setReport(data);
        } catch (err) {
            if (!signal?.aborted) setError(err.response?.data?.message || 'Could not load Facebook reporting.');
        }
    }, []);
    useEffect(() => {
        const controller = new AbortController();
        refresh(controller.signal);
        const interval = setInterval(() => { if (!document.hidden) refresh(controller.signal); }, 30000);
        return () => { clearInterval(interval); controller.abort(); };
    }, [refresh]);
    async function submit(event) {
        event.preventDefault();
        setError('');
        setBusy(true);
        try {
            await axios.post(endpoint, editing);
            setEditing(null);
            await refresh();
        } catch (err) {
            setError(err.response?.data?.message || 'Could not request the import.');
        } finally {
            setBusy(false);
        }
    }
    if (!report?.enabled && !error) return null;
    const local = new Map(campaigns.map(c => [String(c.id), c]));
    const quality = new Map((report?.quality || []).map(q => [String(q.campaign_id), q]));
    return (
        <section className="card p-4 mb-4" aria-label="Facebook campaign reporting">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 className="text-lg font-semibold">Facebook campaign reporting</h2>
                <button className="btn btn-secondary text-xs" onClick={() => { setError(''); refresh(); }}>Refresh reporting</button>
            </div>
            {error && <p role="alert" className="mt-2 text-red-500">{error}</p>}
            {report?.enabled && <>
                <p className="my-2 text-sm">Cloakr visits use the campaign date filter ({from} to {to}). Meta link clicks use the imported period in the ad account’s time zone.</p>
                {!Number(report.state?.has_token) && <p className="text-sm mb-2">Meta access is required. Imports will wait until an administrator connects a read-only Ads Insights credential on the server.</p>}
                <div className="overflow-x-auto"><table className="w-full text-left text-sm">
                    <thead><tr>{['Campaign', 'Cloakr visits', 'Meta link clicks', 'Suspected bot visits', 'Meta history'].map(h => <th key={h} className="p-2">{h}</th>)}</tr></thead>
                    <tbody>{report.rows.map(row => {
                        const q = quality.get(String(row.id));
                        return <tr key={row.id}>
                            <td className="p-2 font-medium">{row.name}</td>
                            <td className="p-2">{local.has(String(row.id)) ? local.get(String(row.id)).clicks ?? '—' : '—'}</td>
                            <td className="p-2">{row.fetched_at
                                ? <>{row.link_clicks ?? 'No data returned'}<small className="block">{row.fetched_from} to {row.fetched_to}</small></>
                                : 'No import yet'}</td>
                            <td className="p-2">{q ? <>{q.suspected} of {q.assessed} assessed<small className="block">{q.day} · {q.source}</small></> : 'Unassessed'}</td>
                            <td className="p-2"><button className="btn btn-secondary text-xs" onClick={() => {
                                setError(''); setEditing({ campaign_id: row.id, meta_id: row.meta_id || '',
                                    date_from: row.date_from || day(-29), date_to: row.date_to || day() });
                            }}>Import history</button>
                                {row.status === 'queued' && <small className="block">{Number(report.state?.has_token) ? 'Queued' : 'Waiting for Meta connection'}</small>}
                                {row.error && <small className="block">{row.error}</small>}</td>
                        </tr>;
                    })}</tbody></table></div>
                <p className="text-xs mt-2">Suspected bot totals come from the latest completed daily traffic-quality report. An unassessed campaign has no verified count.</p>
                {editing && <form className="mt-4 flex flex-wrap items-end gap-3" onSubmit={submit}>
                    <label>Meta campaign ID<input className="input block" inputMode="numeric" required pattern="[1-9][0-9]{4,29}" value={editing.meta_id}
                        onChange={e => setEditing({ ...editing, meta_id: e.target.value })} /></label>
                    <label>From<input className="input block" type="date" required max={editing.date_to} value={editing.date_from}
                        onChange={e => setEditing({ ...editing, date_from: e.target.value })} /></label>
                    <label>Through<input className="input block" type="date" required min={editing.date_from} max={day()} value={editing.date_to}
                        onChange={e => setEditing({ ...editing, date_to: e.target.value })} /></label>
                    <button className="btn btn-primary" disabled={busy}>Request import</button>
                    <button className="btn btn-secondary" type="button" onClick={() => setEditing(null)}>Cancel</button>
                </form>}
            </>}
        </section>
    );
}
