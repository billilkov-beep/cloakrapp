# Private acceptance evidence

## Rollback rehearsal

The files-only rehearsal upgraded c2e3c72 to a6f19c3 in a disposable application directory with an independent SQLite database. Four independent checks passed.

| Check | Observed result |
| --- | --- |
| Baseline | The original admin HTML, matching entry bundle and app manifest returned HTTP 200. |
| Upgrade | The Geeks of Cybernet admin HTML, new entry bundle and app icon returned HTTP 200. |
| Rollback | The previous shell and app icon returned HTTP 200. A database write made after the upgrade, the fixture account, and an uploaded file remained intact. |
| Reapply | The new shell and assets returned. SQLite integrity and the runtime data sentinels passed again. |

The rehearsal retained additive assets so open clients could still retrieve older builds. It exercised a source-only update with compatible schema. Host-specific recovery timing, worker delivery during an outage, and deployment from a fresh production snapshot still need their own evidence.

## Browser and reports

The isolated browser checks covered keyboard login and password visibility, the Administration disclosure, reports and CSV, campaign draft editing, navigation at three viewport sizes, dark logo loading, support notices and logout. At the phone width the menu returned focus to its trigger when closed with Escape. The campaign editor's name, alias and group controls originally had unassociated labels. The correction was verified on the rebuilt entry, assets/index-CD-VTKiS.js.

| Fixture totals | Database fixture | Browser report | Native CSV export |
| --- | ---: | ---: | ---: |
| Conversions | 1 | 1 | 1 |
| Cost, USD | 2.50 | 2.50 | 2.50 |
| Revenue, USD | 10.00 | 10.00 | 10.00 |
| Profit, USD | 7.50 | 7.50 | 7.50 |

The test used one paused synthetic campaign and a manually seeded sale. It covered an actual Chromium browser and viewport sizes of 375, 768, 1280 and 1440 pixels. A viewport override does not substitute for a WebKit or Firefox run.

## Landing runtime

The host-level static policy prevents the tracker from executing local PHP even if the database setting is enabled. Four policy cases cover host enforcement, existing configuration compatibility, panel disablement, and unavailable settings. A separate HTTP suite exercises an ordinary static page, an unavailable PHP-dependent page, effective settings and rejection of an override.

This policy keeps uploaded PHP out of the tracker on static-only deployments. It does not create an isolated dynamic renderer. Existing generated order handlers rely on tracker internals, so they require a reviewed service boundary and a real integration fixture before they can be migrated.

## Live checks

The daily digest checks use a simulated Telegram outbox. A real alert needs an approved recipient and a real acknowledgment. A live pilot needs an approved account, budget, and offer shown consistently to reviewers and customers. No live sending or spend took place during these checks.
