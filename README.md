# CloakrApp

Complete Orbitra application source maintained in [billilkov-beep/cloakrapp](https://github.com/billilkov-beep/cloakrapp) for `cloakr.ai`.

This import uses **Orbitra 2.5.8**, upstream commit [`efdef879df7939876f8213577b63d3f0ce149343`](https://github.com/fenjo26/Orbitra.link/commit/efdef879df7939876f8213577b63d3f0ce149343). It includes application code, the committed frontend build, assets, migrations, existing tests, installer, container configuration and upstream documentation. The original MIT licence and copyright notice are retained.

## Start here

- [Deployment handoff for the existing server automation](docs/cloakr/Deployment_Handoff.md)
- [Step-by-step installation guide](docs/cloakr/Cloakr_Installation_Guide.md)
- [Installation guide in Word](docs/cloakr/Cloakr_Installation_Guide.docx)
- [External-connections review in Word](docs/cloakr/External_Connections_Review.docx)
- [External-connections audit](docs/cloakr/External_Connections_Audit.md) and [connection inventory](docs/cloakr/External_Connections_Inventory.csv)
- [Import changes and validation](docs/cloakr/Import_Notes.md)
- [Original upstream README](UPSTREAM_README.md)

Intended administrator address: **https://cloakr.ai/admin.php**. DNS, certificates, database settings, credentials and the existing automatic deployment connection remain server configuration.

## Repository-specific changes

The fresh-server installer, maintenance-helper downloads and version metadata use this repository. The panel's Git updater follows the installed checkout's `origin`, which must point to `https://github.com/billilkov-beep/cloakrapp.git`.

Docker Compose builds this checked-out source as `cloakrapp:local` instead of pulling the original developer's image. On a suitable existing Docker installation:

```bash
docker compose up -d --build
```

Read the deployment handoff before changing an existing installation. Preserve its current data volume/project identity. The container retains host networking and ports 80/443; deployment must account for existing listeners.

The original release/image workflows are retained but **manual-only** for this test import. Their unmodified originals are retained as documentation. Separate source checks run without publishing a release or image.

## Current privacy status

**The external-connections review is a specification, not an implemented isolation feature.** This import changes where deployment code is obtained; it does not implement the full restrictions in that report. The report reviewed an earlier upstream commit, recorded within it. The application still contains external resources, downloads and optional integrations.

Existing routing and visitor-classification logic have not been changed by this import. Runtime behaviour, server deployment and isolation require verification on the installed environment.

## Dependencies and persistent data

The compiled frontend is included. `vendor/` and `node_modules/` are intentionally untracked; the installer/container build or existing deployment process supplies dependencies from lock files. Runtime databases, downloaded geo data, uploads, credentials and certificates are not source files.

**Do not use `install.sh` as an every-push deployment hook.** It is a privileged server-provisioning installer. Use the established deployment mechanism and preserve runtime data as explained in the handoff.

## Attribution

Upstream: [fenjo26/Orbitra.link](https://github.com/fenjo26/Orbitra.link). Copyright (c) 2026 Ruslan (fenjo26). See [LICENSE](LICENSE).
