# Geeks of Cybernet presentation changes

This change adds the completed branding, login presentation and keyboard navigation work to the current 2.5.8 application. It includes a matching compiled frontend. It does not represent completion of the wider implementation plan or a production deployment.

## Included work

- Central public presentation configuration with the product name **Geeks of Cybernet**. The light wordmark, reversed wordmark, mark, and Apple touch icon come from the official site. App icons at 192 and 512 pixels use the official mark. The app serves local copies. [Company site](https://geeksofcybernet.com/)
- Configured names on login, navigation, loading screens, browser title and PWA metadata. Missing or malformed branding falls back to neutral presentation.
- Generic operator support with required software notices. No support email or destination is invented. The current upstream support component remains available through the explicit promotion setting, which is disabled by default.
- Exactly 413 name substitutions across nine language dictionaries. Newer 2.5.8 translations, integration identifiers and existing interpolation tokens are preserved.
- Associated login labels, password visibility controls, announced errors and keyboard submission, preserving the existing authentication request handler.
- Native navigation buttons, named mobile controls and Escape handling, including Escape immediately after opening the mobile menu from its trigger.
- Local font and JSZip resources with their required license notices and an accessible HTML notices page.
- Portable PHP and Node regression contracts, compiled asset checks and source-check CI integration.

## Validation

The local Node checks cover public value validation, localization, source parsing, unchanged login behavior, compiled import closure, local dependency bytes and icon dimensions. The source-check workflow also runs PHP syntax checks and eight PHP public-brand contract cases, then rebuilds and runs the Node checks on Linux.

The original source-check, release and image-publishing trigger policy is retained: source pushes run checks; release and image publishing remain manual. Existing README files, license, application data, credentials, API endpoints and visitor-routing implementation are outside this change.

## Remaining work

Production rollout, full end-to-end browser acceptance of this merged revision, operator MFA/recovery ownership, recurring backup ownership and the broader implementation plan remain separate tasks. The unfinished deployment-specific asset readiness guard is not included.
