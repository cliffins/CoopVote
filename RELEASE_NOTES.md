# CoopVote v1.1.0-rc.1

Current deployed-source snapshot prepared on **10 December 2026**, building on the November 29 `v1.0.0` draft. Published as a **pre-release**, not a claim that the entire system has passed final regression.

## Changes since the previous draft

- Optional precinct management: election precincts, eligible-voter assignments, registered voting browsers, readiness checks and enforcement during voting. Browser registration is a credential check, not proof of physical location.
- Voter-owned ballot printing from My Vote Receipts, with encrypted saved selections and owner checks. The former Administrator printing queue/agent is retired; repeat printing does not record a second vote.
- Read-only Voter personal profiles and profile pictures, while retaining password change. Administrators maintain member details and shared candidate pictures.
- Structured voter addresses across account creation/editing, import and export. The new ten-column CSV and Excel templates use province, city, barangay and street; legacy addresses can be preserved during unrelated edits.
- Themed election calendar with Philippine-time constraints, future-start and following-day end validation, explicit AM/PM selection, and responsive layouts. Next/Save remain clickable to show validation; invalid schedules are blocked and repeated submissions are disabled while a request is saving.
- Updated ballot layout, officer responsibility presentation, password visibility, navigation, and browser theme/text-size controls.
- Updated empty schema and additive migrations for encrypted ballot copies and optional precinct enforcement.

## Validation

Checks executed on the isolated release snapshot are recorded in `RELEASE_VALIDATION.json`, with detailed sanitized execution records under `release-evidence/`. They cover syntax, backup cryptography, page navigation, receipt rendering, ballot selection UI, device appearance, the latest scheduling browser suite, and targeted precinct/voting/receipt integration.

Historical focused checks from December 8 and December 10 informed the change review; they are explicitly distinguished from the package checks. Earlier schedule tests that expected Next/Save to be disabled do not supersede the latest approved clickable-validation behavior.

**Comprehensive regression remains pending.** The older full-suite permission fixtures still require reconciliation with normalized officer responsibilities; this release does not weaken authorization to make those fixtures pass. No full 41-requirement PASS, Edge compatibility rerun, performance timing rerun, progressive-lockout timing rerun, production data migration, real email delivery or hardware printer acceptance is claimed for this package. Formal UAT and cooperative pilot testing are separate activities.

## Distribution and deployment

Runtime files are copied from the current live source except for the documented portable configuration/key loaders retained from the previous sanitized package. No live system files or database records were changed to create this release. The main GitHub branch is preserved; this source is on `release/v1.1.0-rc.1`.

Provision private database, SMTP, signing and encryption configuration separately. Preserve existing keys when upgrading and review migrations before applying them. See `DEPLOYMENT_RELEASE.md`.

The source ZIP excludes credentials, private keys, voter records, database dumps, academic manuscripts and deployment-specific downloads. `SHA256SUMS.txt` verifies the downloadable source archive. The legacy user manual and installation guide have older examples; these release notes and the deployment notes take precedence for changed workflows.
