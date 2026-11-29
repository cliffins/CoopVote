# CoopVote

PHP/MariaDB voting application with Administrator and Voter interfaces. This release candidate is prepared from the live source snapshot taken on 29 November 2026.

Features include voter and candidate management, officer invitations, election approvals, ballots and receipts, duplicate prevention, vote-integrity verification, controlled result publication, encrypted field storage and backups. Optional ballot printing requires separate configuration and hardware acceptance.

Start with [release deployment notes](DEPLOYMENT_RELEASE.md), then consult the [detailed installation guide](INSTALLATION_DEPLOYMENT.md). The release deployment notes supersede older deployment-specific examples. The [user manual](CoopVote_User_Manual.md) and [test instructions](database/tests/README.md) are included.

This is source code, not a copy of the running database. No production accounts, voter records, signing/encryption keys, SMTP passwords, or default working administrator credentials are supplied. Never use synthetic test accounts as production accounts.

See [release notes](RELEASE_NOTES.md) and [validation](RELEASE_VALIDATION.json) for the exact scope and limitations. A passing isolated suite does not certify every feature or real printer hardware.
