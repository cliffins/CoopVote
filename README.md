# CoopVote

PHP/MariaDB cooperative voting application with Administrator and Voter interfaces. **v1.1.0-rc.1** packages the deployed source snapshot reviewed on 10 December 2026. It is a pre-release because comprehensive regression of the combined version is not complete.

Current features include account and candidate management, officer responsibilities and approvals, election scheduling, optional precinct-assigned voting browsers, ballots and receipts, duplicate prevention, vote-integrity checks, controlled results, encrypted application fields and backups, and voter-owned browser printing of recorded ballots.

Start with [release deployment notes](DEPLOYMENT_RELEASE.md) and [release notes](RELEASE_NOTES.md). [Validation](RELEASE_VALIDATION.json) separates checks executed against this package from earlier focused evidence. The [installation guide](INSTALLATION_DEPLOYMENT.md), [historical user manual](CoopVote_User_Manual.md) and [test instructions](database/tests/README.md) contain older examples; the release notes supersede descriptions of profile editing, CSV import, scheduling, precincts and retired Administrator printing.

This is source code with an empty schema, not a copy of the live database. Production accounts, voter records, private configuration, passwords and signing/encryption keys are excluded. Provision deployment secrets privately and never use synthetic test accounts in production.
