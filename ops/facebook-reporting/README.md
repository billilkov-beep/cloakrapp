# Facebook campaign reporting

Open **Campaigns → Facebook campaign reporting → Import history**. Choose the dates and enter the numeric campaign ID from Ads Manager. Each Meta campaign maps to one Cloakr campaign. The importer uses Meta’s campaign-level `inline_link_clicks` result in the ad account’s time zone. A repeated import replaces the snapshot for that campaign. The worker preserves the last successful snapshot if a later request fails.

The live installation runs `report.py` once per minute on the host. To configure its read-only Meta credential, run `sudo cloakr-connect-meta` in an SSH terminal. Enter an access token with `ads_read` and access to the intended campaign at the hidden prompt. The credential stays on the server. To inspect worker health, run `systemctl status cloakr-facebook-report.timer` and `systemctl show cloakr-facebook-report.service -p Result`.

For another installation, run `python3 report.py DATABASE --install` with the application database owner's permissions. Schedule the same command periodically with `CLOAKR_META_ADS_TOKEN` supplied through a protected service environment.

**Cloakr visits** come from the existing Campaigns date filter and include all sources using the link. The counts cover a different measurement from clicks reported by Meta.

**Suspected bot visits** display the most recent completed day's independent traffic-quality assessment, including its source and assessed visit count. Import an aggregate CSV with `python3 import_quality.py DATABASE FILE.csv` and the columns `campaign_id,day,source,assessed,suspected`. Reimporting the same campaign and date replaces its assessment. An unassessed campaign has no recorded quality count. Reporting runs independently of the public redirect.
