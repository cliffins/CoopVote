# Release deployment notes

Use the repository as the `public_html` directory; keep `private` as its sibling. Never point a web server at the parent directory. This package changes only deployment configuration paths and source packaging; the live site was not modified.

1. Use PHP 8.3 with the extensions documented in INSTALLATION_DEPLOYMENT.md and MariaDB 11.4. Bundled vendor dependencies are retained with their licenses.
2. Place a private copy of deployment-examples/coopvote-db.example.php at ../private/coopvote-db.php and supply your database credentials. Never commit that private file.
3. Adapt config/security-local.example.php to config/security-local.php. The sample uses a local Unix socket and application field encryption; it does not claim native MariaDB encryption. For TCP/TLS and provider-managed table encryption, follow the detailed installation guide.
4. Generate fresh keys for a new installation using the documented key tools. For an existing installation, preserve its original signing and encryption keys and configure paths to those keys. Do not regenerate keys over encrypted records. The release integrity-key.php loader expects ../private/integrity-key.php unless COOPVOTE_INTEGRITY_KEY is supplied. Copy/adapt the field and backup key paths and create a private sessions directory.
5. Set COOPVOTE_PUBLIC_URL explicitly to the deployment HTTPS origin through the PHP worker environment. The release does not default invitation links to the original server.
6. Mail is disabled when private mail configuration is absent. Adapt deployment-examples/coopvote-mail.example.php into ../private/coopvote-mail.php, configure your SMTP account privately, and enable only after a controlled delivery check. COOPVOTE_MAIL=0 disables sending in tests.
7. Import database/schema_only.sql into a NEW empty database only. Follow the documented first-admin initialization. Upgrade an existing database only after a verified backup and review of the ordered migrations; the optional printing migration is not an instruction to enable hardware printing automatically.
8. Preserve hidden .htaccess files and configure equivalent denials when a reverse proxy serves static files. Deny HTTP access to config, database, tools, printing scripts, logs, developer documentation and deployment examples. Verify through the public hostname.
9. Test a separate staging instance with synthetic records before switching production. Never run fixture seed scripts against production. Real printer drivers and physical print confirmation require hardware acceptance.

Excluded from distribution: live database dumps, private configuration and keys, runtime logs, academic evidence archives, personalized document downloads, Codex chat history, and deployment-specific download endpoints. Their omission does not remove voting runtime modules.

The historical installation guide has older SMTP instructions; the private mail loader described above is authoritative for this release.
