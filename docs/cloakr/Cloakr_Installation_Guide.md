# Orbitra installation on cloakr.ai

## A step-by-step guide for the person installing and maintaining the server

Prepared for Bill Ilkov / Geeks of Cybernet; December 20, 2026

**Target administrator address:** https://cloakr.ai/admin.php

**Software:** [billilkov-beep/cloakrapp on GitHub](https://github.com/billilkov-beep/cloakrapp) (owner build; upstream: [fenjo26/Orbitra.link](https://github.com/fenjo26/Orbitra.link)).

**Repository handoff update — December 21, 2026**

**Owner repository:** [https://github.com/billilkov-beep/cloakrapp](https://github.com/billilkov-beep/cloakrapp)

These instructions install the owner repository’s imported Orbitra build. The fresh-server installer flow below is separate from automatic deployment from that repository. Importing the application and documentation does not implement the external-connection changes described in the privacy audit.

This guide takes a new Ubuntu server through the GitHub download, installation, first administrator account, DNS, HTTPS, branding, backups and updates. It assumes you control the DNS for cloakr.ai and have permission to provision the server.

The instructions were checked against the public installer, application source and documentation on December 20, 2026. They have not been run on your server. The current installer obtains the application from GitHub’s main branch, so record the actual installed commit rather than assuming a particular release is installed.

### How to use this guide

Work through Sections 1–12 in order. Sections 13–17 cover verification, maintenance and troubleshooting. Commands labelled **Your computer** run in Windows PowerShell, macOS Terminal or a Linux terminal. Commands labelled **Server** run inside your SSH connection to the VPS.

Replace `YOUR_SERVER_IP` with the VPS’s public IPv4 address. Replace `YOUR_SSH_USER` with the login supplied by the hosting company, commonly `root` or `ubuntu`. Do not type those placeholder words literally. Use `cloakr.ai` exactly as shown for this installation.

### Installation map

| Stage | What you complete | Check before continuing |
|---|---|---|
| Server | New Ubuntu VPS and initial firewall | SSH works; public web ports remain closed |
| Download | Owner-repository installer and application | Installation finishes without a fatal error |
| Account | First administrator through an SSH tunnel | Your new account can sign in |
| Domain | DNS plus the Orbitra domain record | cloakr.ai resolves to your VPS |
| HTTPS | Let’s Encrypt certificate | Browser accepts the certificate |
| Handoff | Branding, backup and installation record | Final checks pass and recovery point exists |

## 1. Gather the required access and information

Have the following available before starting:

- Access to the DNS management account for `cloakr.ai`.
- A fresh VPS with a public IPv4 address and a provider firewall or security group.
- The VPS SSH username and either its SSH key or initial password.
- Access to the provider’s browser console in case SSH needs recovery.
- Your current public IP address, for the initial SSH firewall rule.
- A password manager for the new administrator credentials.
- A chosen reporting/account time zone and a logo, if you want custom branding.

For this guide, use **Ubuntu 24.04 LTS, x86_64**. My suggested starting allocation is **2 virtual CPUs, 4 GB RAM and 40 GB SSD**. This is an initial sizing recommendation, not a measured traffic capacity. Adjust it when you have real CPU, memory, disk and traffic measurements.

Use a dedicated VPS. The installer manages the web server, PHP and background jobs. An existing WordPress, cPanel, Plesk or other application server would need a separate deployment design.

**Checkpoint:** You have the server’s public IPv4 address and can manage both its firewall and cloakr.ai’s DNS.

## 2. Create the VPS and set its initial firewall

In your hosting provider’s control panel:

1. Create a new VPS using the operating system above.
2. Attach an SSH key if you already use one; otherwise use the provider’s initial SSH login process.
3. Attach a provider firewall/security group to the VPS.
4. Allow inbound TCP **22** from **your public IP address only**. If your provider uses a different SSH port, use that port consistently in the firewall and SSH commands.
5. Leave inbound TCP **80 and 443 closed** for now. Check IPv6 rules as well if the server has IPv6 enabled.
6. Leave the normal outbound connectivity available so the server can reach Ubuntu package repositories, GitHub and certificate services.
7. Confirm the provider’s browser console works before proceeding.

The reason for keeping the web ports closed initially is practical: the fresh application presents a first-administrator setup page. You will complete that page privately through SSH before opening the website.

Use the **provider firewall** for this stage. The current Orbitra installer opens ports 80 and 443 in Ubuntu’s UFW firewall if UFW is already active; it cannot change the provider firewall. [Source: installer](https://github.com/billilkov-beep/cloakrapp/blob/main/install.sh).

**Checkpoint:** SSH is reachable from your computer. Public access to ports 80 and 443 is still blocked by the provider firewall.

## 3. Point cloakr.ai at the VPS

Open the DNS provider that actually hosts the domain’s DNS zone. This may be your registrar or a separate provider such as Cloudflare.

Create or edit this record:

| DNS field | Value |
|---|---|
| Type | A |
| Name / Host | @, or the provider’s value for the root domain |
| Address / Value | YOUR_SERVER_IP |
| TTL | Auto, or 300 seconds if available |
| Cloudflare proxy, if applicable | DNS only / grey cloud |

Remove or replace conflicting web records for the same root hostname. If `cloakr.ai` has an AAAA record, retain it only when that IPv6 address reaches this VPS and its web service. An old AAAA record can send some visitors and certificate checks to the wrong server. Keep existing email-related MX and TXT records.

You can leave nameservers where they are and edit the existing DNS zone. You do not need to connect a registrar API to Orbitra for this manual setup. If using Cloudflare, follow its [DNS record instructions](https://developers.cloudflare.com/dns/manage-dns-records/how-to/create-dns-records/).

**Your computer — check DNS:**

```text
nslookup cloakr.ai
```

The result should include the VPS IPv4 address. If it still shows an old address, allow for the existing record’s cache/TTL and check again. A correct DNS result does not yet mean the website should open: the initial firewall is still deliberately closed.

**Checkpoint:** The root A record points to the VPS. Any IPv6 record also points to the intended server, or is absent.

## 4. Connect to the server and prepare Ubuntu

**Your computer — open PowerShell or Terminal:**

```bash
ssh YOUR_SSH_USER@YOUR_SERVER_IP
```

On the first connection, verify the SSH host fingerprint using your provider’s console or server details before accepting it. If you use an SSH key in a non-default location, add the appropriate `-i` key-file option.

**Server — become root:**

```bash
sudo -i
```

If you are already logged in as root, you can omit that command. The remaining server commands in the installation sections assume this root shell unless they explicitly use `sudo -u www-data`.

**Server — update the fresh machine and install preparation tools:**

```bash
apt-get update
apt-get upgrade -y
apt-get install -y ca-certificates curl git dnsutils tmux sqlite3
```

If a command reports an error, resolve that error before moving on. Reboot the fresh server after the initial operating-system update:

```bash
reboot
```

The SSH connection will close. Wait for the provider to show the VPS as running, reconnect with the same SSH command, and use `sudo -i` again if necessary.

Start a persistent terminal session so a brief network interruption does not end the installation:

```bash
tmux new -s orbitra-install
```

If you disconnect later, reconnect, become root and resume it with:

```bash
tmux attach -t orbitra-install
```

**Checkpoint:** You are in a root shell on the new VPS, inside the `orbitra-install` tmux session.

## 5. Download the owner-repository GitHub installer

The [owner-repository installer](https://github.com/billilkov-beep/cloakrapp/blob/main/install.sh) downloads the application repository itself. You do not need to download a ZIP onto your computer and upload it to the VPS.

**Server — download the installer into the root account’s directory:**

```bash
curl -fL \
  https://raw.githubusercontent.com/billilkov-beep/cloakrapp/main/install.sh \
  -o /root/orbitra-install.sh
```

Confirm the file exists and check its shell syntax:

```bash
ls -lh /root/orbitra-install.sh
bash -n /root/orbitra-install.sh
```

No output from `bash -n` normally means the syntax check passed. This checks syntax only; it does not run or audit the installer. You can read the downloaded file with:

```bash
less /root/orbitra-install.sh
```

Press `q` to leave the viewer.

The current installer clones **main**. Even fetching the installer from a release-tag URL would not, by itself, pin the installed application to that release. Use the commit-recording command in Section 7 to identify your installation precisely.

**Checkpoint:** The installer downloaded successfully and `bash -n` reports no syntax error.

## 6. Run the installer once

**Server:**

```bash
bash /root/orbitra-install.sh
```

Keep the terminal open while it runs. The installer prepares the web stack and the application. The application directory is `/var/www/orbitra`; its web process runs as `www-data`. The current source uses the committed frontend build, so this procedure does not require a separate Node.js or npm build.

The current installer does **not** ask you to enter the domain, email address or administrator password. Domain and account setup happen afterward in the application. The completion output should include an administrator address ending in `/admin.php`.

If it stops with a fatal error, retain the final error text and investigate that error. Do not repeatedly rerun the installer against an installation containing data. Routine updates use the application’s update function, covered later.

**Checkpoint:** The installer finishes successfully. Keep the provider firewall’s public web ports closed until Section 9.

## 7. Check the installed services and record the version

**Server:**

```bash
nginx -t
systemctl status nginx cron --no-pager
php -v
curl -I http://127.0.0.1/admin.php
```

You want a successful Nginx configuration test, running Nginx and cron services, a PHP version, and an HTTP response from the local administrator route. A 200 response or an expected redirect is normal; a 500/502 response needs investigation.

Check the PHP-FPM service that matches the installed PHP CLI branch:

```bash
orbitra_php_branch="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
systemctl status "php${orbitra_php_branch}-fpm" --no-pager
```

Check that application background jobs exist:

```bash
crontab -u www-data -l
```

Look for the SSL worker and other Orbitra jobs. The current installer sets up background jobs, including cleanup. Inspect existing entries before adding anything; do not add duplicate jobs because an older documentation page says a job must be added manually.

Record the installed commit:

```bash
sudo -u www-data git -C /var/www/orbitra rev-parse HEAD
```

Copy the returned commit into the installation record in Section 17. Running Git as the application owner avoids a repository-ownership warning.

**Checkpoint:** The local administrator route responds, core services run and you have recorded the commit.

## 8. Create the first administrator through SSH

Leave the server connection open. Open a **second** PowerShell/Terminal window on your computer.

**Your computer — start a local tunnel:**

```bash
ssh -N -L 127.0.0.1:8080:127.0.0.1:80 YOUR_SSH_USER@YOUR_SERVER_IP
```

Authenticate as usual. This command normally stays open without showing a prompt. Keep that window open while you use the tunnel. If SSH uses a non-standard port, add `-p PORT_NUMBER` to the command.

**Your computer — open this address in your browser:**

```text
http://127.0.0.1:8080/admin.php
```

The browser connects to your computer’s loopback address; SSH carries the connection to the server. Public HTTP access remains closed. This path is supported by the application’s [administrator access handling](https://github.com/fenjo26/Orbitra.link/blob/main/core/admin_access.php).

Complete the current [setup wizard](https://github.com/fenjo26/Orbitra.link/blob/main/frontend/src/components/SetupWizard.jsx):

1. On **Create Administrator**, enter **Username**, **Password** and **Confirm Password**. Use a unique password of at least 16 characters. Save it in your password manager.
2. Click **Continue**.
3. On **Settings**, select **Timezone** and **Interface Language**. Choose the time zone you want to use for the account and reporting; do not simply accept a default that belongs to another region.
4. Click **Finish**.
5. When the success screen appears, click **Log in**.
6. Sign in with the account you just created.

There is no shared default administrator password. The initial wizard has no email field; you can add account details later in Profile.

**Checkpoint:** You have signed into the dashboard with your own administrator account. Complete this before opening the public web ports.

## 9. Open the website ports and add cloakr.ai

Return to the hosting provider’s firewall/security group. Add inbound TCP **80** and **443** from the internet. Keep the SSH rule restricted to your administrator IP. If serving IPv6, make the equivalent web-port rules for that address family.

On the server, if UFW is installed, inspect its status:

```bash
ufw status
```

If it reports **active**, confirm 80/tcp and 443/tcp are allowed. Add missing rules if necessary:

```bash
ufw allow 80/tcp
ufw allow 443/tcp
```

If UFW is inactive, the provider firewall still applies; this procedure does not require enabling a second firewall. If the command is absent, continue using the provider firewall. [Ubuntu firewall reference](https://ubuntu.com/server/docs/how-to/security/firewalls/).

In Orbitra, still using the SSH tunnel:

1. Open **Domains**.
2. Click **Add domain**.
3. Enter the settings below in the domain form.

| Field | Value for this installation |
|---|---|
| Domain name | cloakr.ai |
| Admin dashboard | Allow access |
| HTTPS-only | Off, temporarily |
| Cloudflare Proxy | Off |
| SSL Mode | Let’s Encrypt |
| Status | Leave the default OK; do not choose Disabled |

Enter the bare hostname, without `https://` or `/admin.php`. The current form defaults to **Deny access** for the administrator and **On** for HTTPS-only, so make those two changes explicitly. The same controls are available when adding and editing a domain. [Source: current domain form](https://github.com/fenjo26/Orbitra.link/blob/main/frontend/src/components/Domains.jsx).

Click **Add**. Leave the domain’s public root-page/content settings at their defaults for this installation. An administrator login does not require a homepage campaign or a public site at `/`.

If the server IP shown by Orbitra is wrong, open **Settings → General**, enter the actual VPS public IP in the server-IP setting and save it. Orbitra uses that value in its DNS checks. [Domain documentation](https://github.com/fenjo26/Orbitra.link/blob/main/docs/domains.md).

**Checkpoint:** cloakr.ai appears in Domains with administrator access allowed, and its DNS resolves to this VPS.

## 10. Issue and verify the HTTPS certificate

On the Domains page:

1. Check the SSL status for `cloakr.ai`.
2. Use **Issue SSL** to request issuance now, or allow the scheduled worker to run. The documented interval is five minutes.
3. Read any status explanation if issuance is pending or fails. Resolve the DNS, connectivity or helper error it identifies before retrying.

The application uses a Let’s Encrypt HTTP-01 webroot challenge. TCP port **80** must be reachable for this method, including later renewals. Keep port 80 open after HTTPS works. [Let’s Encrypt challenge documentation](https://letsencrypt.org/docs/challenge-types/).

Open a new browser tab at:

```text
https://cloakr.ai/admin.php
```

Confirm that the browser accepts the certificate for `cloakr.ai` without a certificate warning, then sign in. The browser may require a fresh login because this is a different hostname from the tunnel address.

Once HTTPS works:

1. Edit `cloakr.ai` in **Domains**.
2. Change **HTTPS-only** to **On**.
3. Click **Save**.
4. Visit `http://cloakr.ai/` and confirm the root address redirects to `https://cloakr.ai/`.

Always use and bookmark the full **https://cloakr.ai/admin.php** administrator address. In the current source, the HTTPS-only setting redirects the public route handled by `index.php`; it does not establish a blanket Nginx redirect for direct PHP routes such as `/admin.php`. [Source: domain redirect handling](https://github.com/fenjo26/Orbitra.link/blob/main/index.php#L3010-L3070).

Optional command-line checks from the server:

```bash
curl -I https://cloakr.ai/admin.php
curl -I http://cloakr.ai/
```

Do not add `-k` to the HTTPS test; that would skip the certificate check. Continue using the tunnel for troubleshooting if the certificate is not yet valid.

Orbitra generates its Nginx configuration from its domain settings. Use those controls rather than adding a separate, competing cloakr.ai Nginx virtual host. [Source: domain and SSL implementation notes](https://github.com/fenjo26/Orbitra.link/blob/main/docs/domains.md).

**Checkpoint:** The HTTPS administrator address opens successfully and the HTTP root redirects to HTTPS. You can close the tunnel with Ctrl+C after the domain login is confirmed.

## 11. Add www.cloakr.ai only if you want to use it

The primary address in this guide is `cloakr.ai`. If you also want the application reachable through `www.cloakr.ai`:

1. Add an A record with host `www` pointing to the same VPS IPv4 address. Keep it DNS-only for this setup.
2. Add `www.cloakr.ai` as a separate domain in Orbitra.
3. Use the same administrator-access and SSL settings as above.
4. Issue and verify that hostname’s certificate.
5. Turn on HTTPS-only for that domain after verification.

This makes the second hostname available. It does not automatically configure a canonical redirect from www to the root domain. You can simply omit www if you do not need it.

**Checkpoint:** Every hostname you actually use has both a correct DNS record and a matching working certificate.

## 12. Set the displayed name, account preferences and users

At `https://cloakr.ai/admin.php`, open the gear menu in the upper-right area.

### Name and logo

Open **Personalization**, set the displayed application name to **Cloakr.ai**, upload your logo if desired and choose the theme. These are application settings; the server folder can remain `/var/www/orbitra` and the GitHub repository name can remain unchanged.

### Account preferences

Open **Users → Profile** and verify the account language, email and time zone. Enable two-factor authentication with an authenticator app and confirm a fresh login works before ending your existing session.

In **Settings → General**, select the default reporting currency you intend to use. Keep a record of the choice so people interpreting reports know which currency is displayed.

### Additional users

Open **Users** and create individual accounts for teammates who need access. Orbitra distinguishes administrator and user roles and supports resource-level permissions. Give each person the access needed for their work and verify it by signing in as that user. Do not assume a standard user automatically sees only a particular customer’s records.

Keep the default `/admin.php` administrator path while completing this guide so all instructions and handoff links match. [Administration and personalization reference](https://github.com/fenjo26/Orbitra.link/blob/main/docs/administration.md).

**Checkpoint:** The dashboard shows Cloakr.ai, account preferences are correct and the administrator can sign in with two-factor authentication.

## 13. Complete the installation acceptance checks

Use this checklist before handing the server over:

- [ ] cloakr.ai’s A record matches the VPS IPv4 address.
- [ ] No stale AAAA record sends visitors to another server.
- [ ] Nginx, PHP-FPM and cron are running.
- [ ] The first administrator account has been created and its credentials are stored.
- [ ] `https://cloakr.ai/admin.php` opens with a valid certificate.
- [ ] The HTTP root address redirects to HTTPS after HTTPS-only is enabled.
- [ ] The administrator bookmark explicitly uses https://cloakr.ai/admin.php.
- [ ] Signing out and signing in again succeeds.
- [ ] Two-factor authentication has been tested.
- [ ] The application name, logo, currency and time zone are correct.
- [ ] A teammate account, if created, has been checked for the intended permissions.
- [ ] A full recovery point has been created and its identifier recorded.
- [ ] The installed Git commit and maintenance contact are recorded.

Opening `https://cloakr.ai/` is a separate check from opening `/admin.php`. The root address has no public homepage assigned by this procedure, so it may not show the administrator screen. Use the explicit administrator URL when testing this installation.

## 14. Create backups and a recoverable starting point

### Full server recovery point

For the initial installation, the simplest complete recovery point is a provider snapshot that includes the server’s system disk and every volume containing application data.

1. Schedule a short maintenance window. The website will be unavailable while the VPS is stopped.
2. In the provider console, request a graceful shutdown and confirm the machine is stopped.
3. Create a snapshot/backup of the stopped VPS and all required volumes.
4. Name it clearly, for example `cloakr-ai-initial-install-2026-12-20`.
5. Wait for the provider to confirm the backup completed.
6. Start the VPS and verify HTTPS login and the services again.
7. Record the snapshot identifier, date and provider restore procedure.

A full recovery point should preserve the matching application code, SQLite database, uploaded assets, web-server settings, PHP configuration, certificates and background-job configuration. Confirm the scope of the provider’s backup product rather than assuming attached volumes are included.

Set a backup schedule based on how much data you can afford to lose. Keep an additional protected copy outside the live server, using the provider’s export/backup facility or a separately configured backup service. A backup stored only on the VPS can be lost with that VPS.

### Optional: a consistent database-only copy

The database is `/var/www/orbitra/orbitra_db.sqlite`. For a live database, use SQLite’s backup facility instead of copying only the `.sqlite` file while writes may be in progress. [SQLite backup reference](https://www.sqlite.org/backup.html).

**Server — root shell:**

```bash
umask 077
orbitra_backup_dir="/root/orbitra-backups/$(date -u +%Y%m%dT%H%M%SZ)"
install -d -m 700 "$orbitra_backup_dir"
sqlite3 -readonly /var/www/orbitra/orbitra_db.sqlite \
  ".timeout 10000" \
  ".backup '$orbitra_backup_dir/orbitra_db.sqlite'"
sqlite3 -readonly "$orbitra_backup_dir/orbitra_db.sqlite" \
  'PRAGMA quick_check;'
```

The last command should return `ok`. If the backup command fails or the check reports another result, do not count that copy as a valid backup. This creates a database copy only; it does not include uploaded assets, application code or server configuration.

### Recovery

Test restoration to a separate VPS before relying on the backup for an emergency. For a production recovery, restore the complete matching snapshot and validate the site. If the restored machine has a new IP address, update DNS and the application’s server-IP setting. Avoid combining old application code with a newer migrated database.

## 15. Apply application updates

The panel updater follows the installation’s Git origin. For updates to retain this owner build, origin must point to https://github.com/billilkov-beep/cloakrapp.git.

Use this sequence for routine updates:

1. Review the owner repository’s [recent commits](https://github.com/billilkov-beep/cloakrapp/commits/main) and any release notes, and check for server prerequisites.
2. Record the currently installed commit and create a fresh full recovery point.
3. Sign into Orbitra and open **gear menu → Update**.
4. Check for an update and use the update control once. Allow the operation to finish before refreshing or retrying it.
5. Follow any additional server-maintenance notice that is specific to that release.
6. Recheck HTTPS login, core services, background jobs and saved settings.
7. Record the new commit and the date.

The documented panel update uses Git as the web user. For the installation in this guide, the updater advances the current **main** branch; it does not install a release tag you select from the Releases page. Record the resulting commit after every update. [Source: update implementation](https://github.com/billilkov-beep/cloakrapp/blob/main/api.php).

The version check can be cached for about an hour. A panel update can also need a separate privileged server step for helper or sudo-rule changes. Follow the current [deployment instructions](https://github.com/billilkov-beep/cloakrapp/blob/main/docs/deployment.md) for that specific release, obtaining the trusted helper outside the web directory before running it as root.

Do not use the fresh-install script as a routine updater, and do not run arbitrary downloaded or web-writable application scripts as root. A successful application update is not a substitute for the full backup you made beforehand.

If an update fails, preserve the error and restore the matching recovery point when necessary. Do not use an improvised Git reset as a database rollback.

## 16. Troubleshooting

| Symptom | First checks and action |
|---|---|
| SSH cannot connect | Check the public IP, SSH username/key, SSH port and provider firewall source IP. Use the provider console if needed. |
| Tunnel command says the local port is in use | Change the local 8080 to 8081 in the SSH command and browser address. Leave the server destination at 127.0.0.1:80. |
| A parking page or old site appears | Check the domain’s A and AAAA records and cached DNS. Verify you edited the authoritative DNS provider. |
| Browser connection times out | After first-admin setup, confirm provider ports 80/443, any active UFW rules and Nginx. Before that stage, use the SSH tunnel. |
| cloakr.ai/admin.php gives 404 | Confirm the domain is enabled and Admin dashboard is set to Allow access. Check that the admin path was not changed. |
| The root URL is empty or different | Use /admin.php. A public root page is not configured by this installation guide. |
| Certificate issuance stays pending | Check the A record, any AAAA record, DNS-only mode and inbound port 80. Read Orbitra’s SSL-status explanation before retrying. |
| Browser reports a certificate mismatch | Confirm the exact hostname and its SSL status. Resolve the certificate issue, then retry without bypassing validation. |
| Nginx reports 502 Bad Gateway | Check PHP-FPM status and the Nginx error log; verify the installed PHP branch and configured FPM service. |
| Changes or background jobs do not run | Check cron status and the www-data crontab. Avoid creating duplicate entries. |
| Installer stops during download | Check outbound connectivity, DNS, available disk space and the actual download error. Retain the error text. |

Useful **server** diagnostics:

```bash
nginx -t
systemctl status nginx cron --no-pager
journalctl -u nginx -n 50 --no-pager
tail -n 50 /var/log/nginx/error.log
df -h
free -h
dig +short A cloakr.ai
dig +short AAAA cloakr.ai
```

Share only the relevant diagnostic excerpt with your technician, removing passwords, tokens or customer data if any appear. For PHP-FPM, use the version-aware service command from Section 7.

## 17. Installation and handoff record

Fill in these fields once installation is complete. Keep passwords and recovery secrets in the password manager rather than in this document.

| Item | Record |
|---|---|
| Primary hostname | cloakr.ai |
| Administrator URL | https://cloakr.ai/admin.php |
| Hosting company and VPS identifier | ______________________________ |
| Public IPv4 / IPv6, if used | ______________________________ |
| DNS provider | ______________________________ |
| SSH username / port | ______________________________ |
| SSH key location or password-manager entry | ______________________________ |
| Operating system | Ubuntu 24.04 LTS |
| Installed application version and Git commit | ______________________________ |
| PHP branch | ______________________________ |
| Administrator username | ______________________________ |
| Password-manager entry for administrator / 2FA recovery | ______________________________ |
| Account time zone and default currency | ______________________________ |
| Backup location / schedule / recovery point ID | ______________________________ |
| Date of last successful restore test | ______________________________ |
| Maintainer and contact details | ______________________________ |
| Installation date | ______________________________ |

## Source register

Original source review: December 20, 2026. Upstream source references are retained below for attribution and background; the installer link points to the owner build for this handoff. Menu labels may change in later releases.

- [Upstream GitHub repository](https://github.com/fenjo26/Orbitra.link) — source project and project links.
- [Owner-build installer](https://github.com/billilkov-beep/cloakrapp/blob/main/install.sh) — installation behavior, Git download, services, filesystem paths and UFW changes.
- [Deployment documentation](https://github.com/fenjo26/Orbitra.link/blob/main/docs/deployment.md) — server requirements and maintenance instructions.
- [Domain documentation](https://github.com/fenjo26/Orbitra.link/blob/main/docs/domains.md) — domains, DNS checks, SSL worker and administrator access.
- [Current domain form](https://github.com/fenjo26/Orbitra.link/blob/main/frontend/src/components/Domains.jsx) — current controls and default values.
- [Setup wizard](https://github.com/fenjo26/Orbitra.link/blob/main/frontend/src/components/SetupWizard.jsx) — first-account steps and settings.
- [Administrator access handling](https://github.com/fenjo26/Orbitra.link/blob/main/core/admin_access.php) — handling of localhost/IP access during setup.
- [Domain HTTPS redirect handling](https://github.com/fenjo26/Orbitra.link/blob/main/index.php#L3010-L3070) — public root-route redirect behavior.
- [Administration documentation](https://github.com/fenjo26/Orbitra.link/blob/main/docs/administration.md) — users, profile, personalization and updates.
- [Update implementation](https://github.com/fenjo26/Orbitra.link/blob/main/api.php) — branch-based update behavior.
- [Release history](https://github.com/fenjo26/Orbitra.link/releases) — release-specific changes.
- [Ubuntu firewall documentation](https://ubuntu.com/server/docs/how-to/security/firewalls/) — UFW behavior and rules.
- [Cloudflare DNS instructions](https://developers.cloudflare.com/dns/manage-dns-records/how-to/create-dns-records/) — DNS record management.
- [Let’s Encrypt challenge documentation](https://letsencrypt.org/docs/challenge-types/) — HTTP-01 validation requirements.
- [SQLite backup documentation](https://www.sqlite.org/backup.html) — consistent live database backups.

**Completion target:** the installed Orbitra dashboard is accessible at **https://cloakr.ai/admin.php**, the first administrator and HTTPS are working, and the server has a documented recovery point.
