# CoopVote v1.0.0 — draft

Updated source snapshot from the deployed CoopVote application, prepared on 29 November 2026. This supersedes the older repository source, including the former static HTML entry pages.

## Included

- PHP Administrator and Voter pages, account management and normalized officer responsibilities.
- Election setup and approval workflows, postponement and reopening, voting and duplicate prevention, receipts, monitoring and controlled publication.
- Candidate profile photos, email verification and password recovery code.
- Vote integrity verification, encrypted field storage and authenticated backups.
- Optional ballot-printing source, agent and migration. Physical hardware operation is not certified by this release.
- Empty database schema, migration references, synthetic test scripts, bundled dependencies and deployment examples.

## Deployment changes

Private database/mail/signing/encryption configuration must be provisioned separately. SMTP passwords and keys are not included. Set `COOPVOTE_PUBLIC_URL` explicitly; invitation links no longer default to another deployment. Release mail configuration uses the sibling private directory and defaults to disabled if no private mail file exists.

The runtime code is copied from the live snapshot except for documented portability changes in configuration, the integrity-key loader and invitation URL fallback. Developer-resource HTTP rules and distribution documentation were updated for this package. The deployed application was not modified.

## Verification and known limitations

199 PHP files passed syntax checks; backup cryptography passed 18 checks; receipt rendering passed 9 checks; ballot UI, page navigation and test configuration isolation passed. Relational migration checks passed 19 assertions.

**Full regression is incomplete.** The suite stopped at an outdated administrator permission fixture: it has no normalized responsibility assignments, so the backup endpoint correctly denies access before the test's expected missing-key response. Another fixture still references the removed permission column. These tests must be reconciled with the current schema before claiming complete regression.

This release remains a draft pending regression completion and review. Historical passes are not represented as tests of this exact package. See `RELEASE_VALIDATION.json` and `DEPLOYMENT_RELEASE.md`.

No live database records, credentials, encryption/signing keys, runtime logs, academic evidence bundles, Codex chats or installation-specific downloadable packages are included.
