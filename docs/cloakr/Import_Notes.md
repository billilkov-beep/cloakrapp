# CloakrApp import notes

## Provenance

- Upstream: https://github.com/fenjo26/Orbitra.link
- Imported commit: `efdef879df7939876f8213577b63d3f0ce149343`, December 21, 2026
- Application version: `2.5.8`
- Owner repository: https://github.com/billilkov-beep/cloakrapp
- Intended domain: `cloakr.ai`
- Original MIT licence and copyright retained.

This is a source snapshot with owner documentation and deployment-source changes. The original README is preserved as `UPSTREAM_README.md`; the Russian README and other upstream documentation remain present.

## Changes from upstream

1. Root README introduces the owner build and links to deployment, installation and privacy documents.
2. `install.sh` clones the owner repository.
3. `cli/server_setup.sh` and `core/server_setup.php` obtain setup/companion scripts from the owner repository.
4. The `api.php` version-check and `version.json` download URLs use the owner repository. The upstream version is retained consistently. Docker update display text uses the source-build command.
5. Compose builds this checkout as `cloakrapp:local`. Service, network and persistent-storage definitions are preserved.
6. Image/release workflows are manual-only. Originals are under `upstream-workflows/` as `.yml.txt`. Image publishing uses the owner repository name.
7. Existing setup-command test expectations use owner URLs. A separate source-check workflow runs relevant existing checks without publishing images/releases.
8. Installation guides use `cloakr.ai` and the owner repository, preserve attribution and distinguish provisioning from automatic deployment.

No visitor-classification algorithms, routing rules, destination-selection logic, database schemas or frontend runtime code were modified. No customer data or credentials were copied from a server.

## Audit status

The privacy report records an earlier reviewed commit. Its broader restrictions are **not implemented by this import**. Deployment code uses the owner repository at the changed entry points; other external services remain in the upstream application.

## Validation scope

Local checks cover shell syntax, configuration parsing, source completeness, the committed frontend, symbolic-link preservation and unchanged upstream files outside the declared edits. GitHub source checks supply PHP validation because the preparation workspace has no PHP or Docker.

PHP/container execution, server deployment, live migration and advertising-platform behaviour are not established by preparing this import. Review workflow results and actual server status separately.
