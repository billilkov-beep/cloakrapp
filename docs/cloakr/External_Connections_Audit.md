# cloakr.ai — external connections audit

Prepared for Bill Ilkov / Geeks of Cybernet on December 21, 2026.

## Finding

**The current installation does not meet a strict requirement that application communication remain entirely on your own servers.** The public login page at https://cloakr.ai/admin.php contains external Google Fonts and JSZip CDN references. Source review also identifies automatic or conditional backend requests, optional integrations that send business data, and external navigation links.

This is an audit and a developer change specification. Isolation changes have not been applied to the production server.

### Evidence and scope

- **Observed live:** the public administrator login page displayed version **2.5.7**. Its document referenced Google Fonts, the cdnjs JSZip script, and the local application bundle `index-Dt4FKh7E.js`.
- **Source reviewed:** public repository `fenjo26/Orbitra.link`, pinned at commit `be370b241cb323f39053be396151e58317311df0`. The review covered frontend application files and templates, the committed frontend entry/build, backend networking and integration components, and installation/maintenance jobs.
- **Not available:** the installed backend commit, local source modifications, integration settings, uploaded landing-page files, current cron/systemd configuration, network policies and outbound connection logs. The frontend version number does not prove all installed backend files match upstream.
- **Method:** public-page document inspection and static source review. This was not a complete browser HAR capture, packet capture, dependency audit or a certification of the deployed environment.

The accompanying CSV lists the identified connection categories and their triggers. It is not an exhaustive list of future destinations: imported content, webhooks, offers, proxies, push subscriptions and custom API URLs can add destinations dynamically.

## 1. What was confirmed on the live login page

| Destination | Observed use | Execution location |
|---|---|---|
| fonts.googleapis.com | Font stylesheet and preconnection | Administrator's browser |
| fonts.gstatic.com | Font preconnection; font files are referenced through the returned Google stylesheet | Administrator's browser |
| cdnjs.cloudflare.com | JSZip 3.10.1 JavaScript resource | Administrator's browser |
| cloakr.ai | Main application JavaScript/CSS, favicon, manifest and app icon | Administrator's browser |

These external tags appear in both the source HTML and the committed distribution HTML. The PHP administrator entry reads that distribution. A durable correction must update the source/build process as well as the deployed files. [HTML font references](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/frontend/dist/index.html#L19-L23), [JSZip reference](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/frontend/dist/index.html#L230-L239), [administrator entry](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/admin.php#L88-L105).

Asset requests expose the requesting browser's network address and normal request metadata; referrer details depend on browser and response policy. Those resource tags do not, by themselves, establish that customer records are being uploaded.

**Required change:** serve the required font files, font CSS and JSZip locally under an owned origin, or use system fonts. Remove external preconnections and ensure the rebuilt application keeps those resources local.

## 2. Backend connections present in the reviewed source

The table describes source behavior. Except for the live browser references above, it does not assert that each connection has already occurred on cloakr.ai.

| Feature | Destination | Trigger | Information involved |
|---|---|---|---|
| Version checks | raw.githubusercontent.com | Automatic update checks when notifications are enabled; also opening the Update page | Server IP, current application version in User-Agent; a version-file GET |
| Software update | GitHub and dependency sources | Explicit application or system maintenance | Code/package downloads and ordinary request metadata |
| Basic geolocation data | sypexgeo.net | Initial installation and installed monthly update job | Static database download, rather than individual visitor-IP submissions |
| IP data feeds | raw.githubusercontent.com, www.gstatic.com, developers.google.com, www.bing.com | Installed daily job and stale/missing-data fallback | Public list downloads |
| Exchange rates | open.er-api.com | Rate table needed with absent/stale cache, normally 12-hour freshness | Fixed USD rate-table GET; the amount being converted is not submitted |
| Public server-IP discovery | checkip.amazonaws.com, api.ipify.org | Installation or runtime fallback when local/manual discovery is unavailable | Server's public IP and ordinary GET metadata |
| Public DNS fallback | cloudflare-dns.com, dns.google | Local DNS check returns a pending or wrong answer | Domain name being checked |
| Public certificate issuance/renewal | Configured Certbot/ACME certificate service | A certificate needs issuance or renewal | Domain names and certificate-protocol data |

Sources: [update check](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/api.php#L20491-L20579), [maintenance schedules](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/install.sh#L907-L952), [IP feed URLs and fallback](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/IpRanges.php#L25-L155), [exchange-rate implementation](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/CurrencyRates.php#L109-L177), [server-IP discovery](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/server_ip.php#L29-L143), [DNS fallback](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/DomainDnsResolver.php#L35-L179), [certificate helper](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/cli/server_setup.sh#L172-L202).

### Why a few settings changes are insufficient

1. **Update notifications:** turning them off suppresses the automatic dashboard check, but the Update page still invokes the backend check. The update endpoint also remains callable. [Dashboard trigger](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/frontend/src/App.jsx#L805-L824), [Update page trigger](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/frontend/src/components/UpdatePage.jsx#L56-L78).
2. **IP feeds:** removing their cron entry leaves a lazy refresh path that may download when files are stale or missing. Both paths require control. [Fallback](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/IpRanges.php#L115-L155).
3. **Manual currency rates:** the code fetches a missing/stale rate table before merging the manual rates. A genuine local-only branch must run before that request. [Execution order](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/CurrencyRates.php#L107-L148).
4. **Server IP:** a valid manual server-IP setting avoids that HTTP discovery fallback, but does not disable DNS fallback, version checks or the other downloads. [IP setting and fallback](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/server_ip.php#L49-L112).

## 3. Links and downloads involving the original operator

The Support/Feedback page contains partner/affiliate links, a Telegram contact and an `info@orbitra.link` email link. The reviewed partner logos are local files. These links provide outbound navigation when clicked; their presence does not establish an automatic upload of campaign data. [Support/partner component](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/frontend/src/components/FeedbackPage.jsx).

The geo-database interface also provides administrator-triggered download hints pointing to `orbitra.link/geo/`. The source explicitly separates these button choices from silent scheduled defaults. [Download hints](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/geo_databases.php#L43-L58).

**Required change:** replace outward support/partner navigation with your own helpdesk/contact destinations, and replace or remove operator-hosted download choices.

## 4. CRM and LeadForge: distinguish local storage from external delivery

The checked **CRM sync** option in the screenshot does not demonstrate a connection to an Orbitra-hosted customer database. In the reviewed implementation, the CRM vault writes to the installation's database. A local generated landing records the lead in process; a separately hosted landing can submit to the configured tracker base plus `/crm-ingest`. The normal builder sets that base to the installation's current origin. [CRM recording](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/LeadForge.php#L1754-L1799), [builder base URL](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/api.php#L9625-L9635).

**Real lead delivery is separate.** A landing configured for Dr.Cash sends the form to `order.drcash.sh`. Its payload can include name, phone, IP, attribution and optional email/address fields. Other selected providers or custom webhooks introduce their own destinations. The screenshot's selection and empty bundle list do not prove a real lead has been sent. [Provider payload](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/LeadForge.php#L1423-L1459).

Auto QA simulates the partner response in its test branch; it should not be described as automatically sending a real partner lead. Local test/CRM traffic can still occur. [QA branch](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/LeadForge.php#L1423-L1432).

**Required change:** keep the local CRM if wanted, but restrict form delivery to owned handlers. Audit previously generated and uploaded landing files as well as the settings used for future builds.

## 5. Optional integrations that can send information elsewhere

| Integration | External activity | Requirement for strict isolation |
|---|---|---|
| Meta and TikTok browser pixels | Load platform scripts and send configured events | Centrally disable external pixel injection, including parameters supplied in links |
| Meta/TikTok/Google server conversion APIs | Submit conversion and attribution information; matching fields can include visitor identifiers or contact-derived values | Disable these remote deliveries, or explicitly document them as exceptions to the isolation requirement |
| Cloud AI | Sends prompts, conversation history and tool results to the configured model provider | Leave cloud providers unconfigured or use an owned inference service |
| Telegram | Sends/receives bot messages through api.telegram.org | Disable external notification/polling features |
| Web Push | Uses subscription-specific browser push-service endpoints | Disable external push delivery |
| reCAPTCHA / Turnstile | Browser scripts and backend verification contact the provider | Use an owned alternative or disable that external integration |
| Registrar / DNS account integration | Calls Cloudflare, Namecheap or Dynadot APIs | Perform changes outside the isolated app or replace with owned services |
| Link checks / reputation services | Fetch configured destinations; optional VirusTotal calls disclose the checked domain | Disable or restrict to approved owned targets |
| Custom offers, pages, webhooks and imported media | Use stored or embedded destination URLs | Inventory and restrict each destination, including redirects and dynamic requests |

Sources: [browser pixels](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/BrowserPixels.php#L34-L211), [Meta server events](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/FacebookConversions.php#L135-L246), [TikTok server events](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/TikTokConversions.php#L94-L170), [AI provider gate](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/AiClient.php#L29-L100), [AI context](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/AiAgent.php#L280-L333), [Telegram gate](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/telegram_poll_cron.php#L52-L75), [push transport](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/PushSender.php#L489-L510), [challenge integrations](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/index.php#L2843-L2978), [link checks](https://github.com/fenjo26/Orbitra.link/blob/be370b241cb323f39053be396151e58317311df0/core/LinkChecks.php#L31-L69).

Two details affect the implementation:

- Browser pixels can be selected through incoming link parameters as well as saved profiles. Disabling only saved profiles does not establish a global restriction.
- The default cloud-AI key is empty and therefore unconfigured; a cloud-provider preset alone does not prove that data has been sent. An owned Ollama endpoint is supported by the reviewed client.

Literal zero external traffic and working external conversion/advertising APIs are different configurations. Any retained remote integration must be listed as an exception rather than described as fully isolated.

## 6. Developer implementation requirements

### A. Define and record the boundary

List your owned hostnames, server addresses, internal DNS, storage, mail, inference and support endpoints. Owning a domain is insufficient if its scripts, fonts or APIs are hosted elsewhere. Record whether infrastructure maintenance is inside or outside the application-isolation boundary.

### B. Maintain a controlled application build

Use an owner-controlled fork or release process. Keep local asset changes and outbound-policy changes in source control. Rebuild and verify the committed frontend distribution. Ordinary upstream updates must not silently overwrite the restriction.

### C. Remove automatic external application requests

Replace fonts/CDN dependencies with local assets. Disable or replace version checks, scheduled and lazy data refreshes, currency fetches, public-IP discovery and public DNS fallback. Keep required datasets locally and import reviewed updates through an owned maintenance process.

Do not remove every background job indiscriminately: local database maintenance and statistics processing can remain useful. Identify the external paths within jobs and any retries, fallback requests or self-healing downloads.

### D. Restrict configurable destinations

Disable unused external integrations and centrally validate destinations for permitted features. Cover HTTP clients, redirects, webhook queues, pixels, imported HTML/JavaScript/CSS, forms, frames and remote assets. Apply the restriction to existing generated pages and queued work as well as new configuration.

### E. Enforce both browser and server boundaries

For browsers, deploy a tested Content Security Policy and local resource configuration that allow only owned origins for relevant resource and connection types. Build it to suit the application's inline scripts/styles rather than copying an untested header. Keep policy reports on owned infrastructure. External navigation links require separate removal/replacement.

For the backend, enforce outbound restrictions for application processes, workers and relevant containers, covering IPv4, IPv6, DNS and configured proxy routes. Preserve normal replies to inbound users and required owned internal services. Scope the policy carefully so maintenance and administrative access remain defined.

**A server firewall cannot stop an administrator's browser from loading Google Fonts or cdnjs directly. A browser policy cannot stop PHP or cron from making outbound requests. Both boundaries need enforcement.**

### F. Handle certificates and maintenance explicitly

Public certificate issuance/renewal, operating-system updates and dependency downloads normally involve external infrastructure. If the application server must have no internet egress, supply certificates and reviewed update artifacts through a separate controlled process. Do not silently allow those connections while describing the server as having no external traffic.

## 7. Acceptance checks before declaring the installation isolated

1. Record the installed commit and local modifications. A teammate can obtain the commit with `sudo -u www-data git -C /var/www/orbitra rev-parse HEAD`.
2. Inventory actual integration settings, queued deliveries, custom URLs and uploaded/generated site files. Keep secrets out of the audit output.
3. Load the login page and relevant dashboard pages in a clean browser session with network logging. Use a fresh cache/service-worker state so cached assets do not hide external dependencies.
4. Exercise owned local page/form/report workflows with synthetic test data. Check scripts, fonts, images, frames, Fetch/XHR, beacon, WebSocket, worker and navigation destinations.
5. Observe backend network and DNS traffic while running relevant jobs in a controlled test environment. Include cache-miss and stale-data cases; a brief idle check misses daily/monthly activity.
6. Verify that unapproved requests are denied and logged at the boundary. Use controlled tests with owned endpoints or a test harness, rather than sending customer data to third parties.
7. Confirm local workflows still work: authentication, page delivery, local CRM, statistics, exports and any approved internal integrations.
8. Rebuild/redeploy the restricted version and rerun the checks. Retain browser/network evidence and the exact release identifier.

**Pass condition:** all observed and permitted application destinations belong to the documented owned-server boundary, with no unapproved external resource loads, navigations or backend connections. Any exception must be named and accepted as an exception.

## 8. What this audit does and does not establish

It establishes external dependencies in the live public frontend and identifies multiple outbound paths in the pinned upstream source. It does not establish that all optional integrations are enabled on cloakr.ai or that customer data has been secretly sent to the Orbitra operator.

No mandatory Orbitra-operated customer-storage service or universal frontend telemetry collector was identified in the reviewed paths. That is a scoped finding, not proof about every dependency, installed modification or future configuration.

**Current status:** external browser references confirmed; backend isolation unverified; remediation and production verification pending.
