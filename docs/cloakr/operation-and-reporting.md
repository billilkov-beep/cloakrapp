# Geeks of Cybernet operator runbook

Use the same approved product, material claims, price, and order terms on every public destination. Verify those facts before assigning tracking IDs or sending traffic.

## Prepare a campaign draft

| Field | Record in the brief |
| --- | --- |
| Ownership | Operator, backup operator, approval reference |
| Channel | Ad account reference and channel name |
| Offer | Product, audience, exact approved landing URL and final hostname |
| Reporting | Account timezone, reporting currency, budget reference |
| IDs | Campaign ID, ad set ID and creative ID |
| Data | Required data fields, approved recipients, tracking preferences |
| Health | Expected page text, alert owner, freshness threshold and escalation contact |

Start with a draft or duplicate a known draft. Update the fields above and record each preflight result. Verify HTTPS and the final domain from a normal browser, check the visible price and disclosures against the brief, confirm an ordinary request can open the form, and reconcile a synthetic conversion on isolated staging. If a destination fails, make the offer unavailable until its approved destination is restored. Record the failed check and its owner before resuming traffic.

## Report definitions

The formulas follow the shared report implementation. Use campaign, source and creative IDs as reconciliation keys. Display names can change during the reporting period. [Report metrics source](../../core/ReportMetrics.php)

| Metric | Definition |
| --- | --- |
| Clicks | Hits counted by the selected report. Landing views and transitions to an offer are separate counters. |
| Unique clicks | Clicks counted under the report's selected uniqueness mode, such as global or stream. Calculate the total over the full report scope when groups overlap. |
| Conversions | Counted conversion events. A click can have more than one event or event type. |
| Approval rate | Sales divided by sales, holds, rejected and trash combined. The excluding-trash metric omits trash from its denominator. |
| Cost | Attributed spend for the same report scope. Reconcile unassigned provider spend before comparing it with the provider total. |
| Revenue | Payout from the selected event scope. Use confirmed revenue when comparing approved outcomes and track pending adjustments separately. |
| Profit | Revenue minus attributed cost. Use the same revenue scope when quoting confirmed profit. Track taxes and other business expenses separately. |
| ROI | Profit divided by cost, expressed as a percentage. With zero cost the underlying ratio is unavailable. |
| CR | Conversion events divided by clicks, expressed as a percentage. Sales CR uses sales as the numerator. |
| CPC, CPA, EPC | Cost divided by clicks, cost divided by conversions, and revenue divided by clicks, respectively. Include the denominator counts alongside the ratios. |

Use the same date boundaries, timezone, filters, currency and revenue scope in the panel and export. Mark the period as provisional until delayed events and cost updates have arrived. Export after the underlying report refreshes. Record the provider's last successful import and the newest event included in the report. If a denominator is zero, state that the underlying sample is empty even where the panel displays a zero placeholder.

## Diagnose delayed delivery

1. In worker health, compare the queue's UTC start and completion times. Check whether there are due items or only retries scheduled for later.
2. In the queue, use the event or conversion reference and sanitized response classification. Compare the last attempt and next retry with the incident time. Leave scheduled backoff intact while the receiver is recovering.
3. Confirm recovery using one synthetic event in isolated staging. Verify the receiver stores one event when a retry arrives. Review terminal failures before manual requeue.
4. Reconcile the resulting conversion in the matching report period. Record the symptom, first observed time, last healthy time, assigned operator, and confirmation of recovery. Use internal references for incidents.

## Daily digest

Confirm the panel owner's timezone and the approved Telegram chat before enabling the daily summary in that chat. The digest includes the day's reporting window, attributed spend, conversion activity and profit. It shows the latest successful cost sync and flags stale imports or overdue postbacks. A single claim permits one send attempt per reporting day. Use the report and queue to verify delivery after an interruption. Run the mock outbox suite before enabling a new schedule. [Digest tests](../../tests/telegram_bot_test.php)

## Landing uploads

The same checks run before unpacking a direct upload or a LeadForge archive. The limits are 6,000 entries, 256 MiB per expanded file and 768 MiB for all expanded files. Names must be portable across supported hosts. An archive rejected during these checks leaves the installed landing intact. Exercise a static fixture first and record who operates any application that handles form data.

For a static-only deployment, pass ORBITRA_STATIC_LANDINGS_ONLY=1 to the actual PHP web process. The panel reports the effective disabled setting and cannot override it. Verify static content still loads and that PHP-dependent pages receive an unavailable response through the serving web server. Keep directly served upload folders out of PHP execution as part of web-server configuration. Generated order handlers that require code execution need a separate service and a reviewed form contract before use.

## Receive remote CRM leads

Set the CRM ingest secret through administrator settings and supply it to the sender through its server-side secret store. A sender signs the exact JSON request body using the existing HMAC-SHA256 contract and supplies the hexadecimal signature in X-Orbitra-Signature. Keep the same signed body on retry. An optional event_id should identify one logical event across retries and be unique across senders sharing the receiver. A retry receives the first lead ID. Conflicting content with the same event ID receives HTTP 409. A signed sender without an event ID gets protection for exact-body retries.

The intake response includes X-Request-Id for troubleshooting. The receiver keeps the network lead reference and HTTP status where available and discards raw provider exchange dumps and arbitrary sub_data on this endpoint. Existing records and in-process lead creators retain their earlier behavior. The receipt is removed with the corresponding lead, so a sender's replay window must fit within the lead retention window.

## Recover and hand over

Record a recovery owner for the database, content assets, application version, and host configuration. Keep an encrypted backup outside the web root and a verified off-host copy. Before a release, restore a fresh copy to an isolated location, check SQLite integrity, compare row counts and required asset checksums, and verify that the panel loads. Use the deployment handoff for persistent paths and the installed release process. [Deployment handoff](Deployment_Handoff.md)

Rehearse a code rollback with a current database copy. If schema rollback is necessary, stop writes and account for events that arrived after the backup before replacing the database. Have a second operator use the runbook to reproduce the staging diagnosis and verify the corrected report. Record the outcome alongside the release revision and failure thresholds.

A pilot record needs the owner-approved budget, volume, channel, operator, alert destination, reporting timezone, and the predeclared minimum sample. Record daily destination health, event counts, spend freshness, and incidents. Compare preparation and detection times with the baseline before deciding whether to expand.
