# CloakrApp deployment handoff

Repository: https://github.com/billilkov-beep/cloakrapp  
Application domain: `cloakr.ai`  
Imported application: Orbitra 2.5.8, upstream `efdef879df7939876f8213577b63d3f0ce149343`  
Prepared: December 21, 2026

## What the repository provides

The root contains the complete upstream application and committed frontend assets, owner documentation and the deployment-source changes in `Import_Notes.md`. It is not only a documentation ZIP.

The user has an existing process that deploys repository changes to a test server. That process is external to this import. Its server address, branch selection, credentials, synchronization rules and restart behaviour were not available for inspection. No guessed server-deployment workflow or SSH credentials have been added.

## Existing bare-server deployment

Keep the established deployment method. Verify its persistent-data handling before its first synchronization from this repository. Source updates must not overwrite or delete the live database, uploaded content or certificates.

Relevant runtime paths include:

- `orbitra_db.sqlite` and its WAL/SHM companions.
- `var/`, including caches, logs and installed geo data.
- `geo/`, `landings/`, `offers/`, `uploads/` and `popup-images/`.
- `data/leadforge_staging/`, `data/leadforge_downloads/` and `data/leadforge_tmp/`.
- Host certificate material, including `/etc/letsencrypt` and `/etc/orbitra/ssl` where used.
- Host configuration and credentials outside the source tree.

Preserve these through deployment exclusions or persistent storage. Do not use a destructive directory mirror or `git clean` against live state without a verified preservation mechanism.

Retain current PHP/Nginx configuration, required PHP extensions, background jobs and permissions. A new checkout needs PHP dependencies from `composer.lock`. Deploy the committed `frontend/dist` with its matching source. Preserve `_internal_assets` as the shipped symbolic link to `.`.

A first database connection may perform schema migrations. Use the established backup/rollback process before changing a live database version. Do not replace an active SQLite database underneath running PHP workers.

The intended Git origin is:

```text
https://github.com/billilkov-beep/cloakrapp.git
```

The panel updater follows origin/current supported branch. Confirm the server checkout's origin; uploading source to GitHub does not itself change an existing server remote.

## Existing Docker deployment

Compose now builds the local Dockerfile instead of pulling `ghcr.io/fenjo26/orbitra:latest`:

```bash
docker compose up -d --build
```

Use this in the intended Docker environment. It rebuilds from the checked-out repository. The image contains Nginx, PHP-FPM, cron and Certbot; `/data` holds persistent state.

Keep the **existing Compose project identity and data volume**. Changing the checkout directory/project name can select a different named volume and present a fresh application. An empty volume does not contain current accounts, pages or certificates. This import does not migrate an existing bare-server installation into Docker.

The supplied configuration retains Linux host networking and the existing service/volume names. Account for port 80/443 listeners before changing hosting arrangements.

## Fresh server installation

The Word and Markdown guides describe provisioning a dedicated new server. Their commands obtain the installer from the owner repository, whose installer clones that same repository.

**`install.sh` is not an every-push hook.** It installs packages, changes server configuration and replaces its application directory after its own backup steps. Existing automation should synchronize/rebuild through its established process rather than repeatedly provision the server.

Copying `.env.example` to `.env` does not configure PHP. Variables need to be present in the PHP process/PHP-FPM environment, as the example explains.

## Privacy and routing status

The external-connections report and CSV are reference documents. Their reviewed commit is `be370b241cb323f39053be396151e58317311df0`, earlier than this import. They do not certify the newer source or the running server.

Repository-portability edits do not implement those proposed restrictions. External assets, downloads and optional integrations remain unless separately changed and tested. Existing visitor-classification and route-selection logic is preserved; no classification or routing rules were developed or adjusted during the import.

## Verification after deployment

1. Confirm the deployed commit matches the intended `main` commit.
2. Confirm existing accounts, database, uploaded pages and certificates remain present.
3. Check `/admin.php`, login, required local assets and normal page delivery.
4. Confirm dependencies and required background processes operate without errors.
5. Check deployment/migration logs and the rollback process.
6. Separately perform the privacy review's network and functional checks when its changes are implemented.

A GitHub push confirms source delivery to GitHub. It does not by itself establish that the external server deployment succeeded.
