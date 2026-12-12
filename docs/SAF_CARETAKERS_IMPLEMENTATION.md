# SAF Caretakers — implementation review

Implemented December 11, 2026; revised for PHP 7.4 and Hostinger shared hosting, subject to hosting/database verification and SAF approval before live use. No legacy application, routing, actual environment, deployment, or specification file was modified. Only module files, configuration examples and project documentation/tests were adjusted. All application additions are under `/caretakers/`; all project documentation, SQL, configuration examples, and offline tests are under `/docs/`.

## Delivered behavior

- Standalone procedural PHP registration, version-specific complete agreement, strict adult/consent/signature validation, Unicode names, optional NULL fields, prepared MySQLi statements using existing connectivity, transactional acceptance, database-enforced token uniqueness, and renewed acceptance when the current version changes.
- Session-bound, one-time immediate receipt containing the signed record, original agreement, exact acknowledgment and signature, local/UTC timestamps, and print/save controls. No public record-ID lookup or email delivery.
- Apache-protected administrator listing/search/filters/counts/pagination, mobile emergency dial links, signed-record printing, individual/bulk expire/restore with visible-selection scopes, server-rendered confirmation/cancellation, CSRF protection, row locking, and audit inserts in the same transaction. No signed-content edits, deletes, or automatic expiration.
- Private explicit environment configuration selected by a constant in the installation's existing env.php, exact installed-path/layout binding, fixed disjoint dev/prod table maps, nested production URL/document-root rejection, no environment selection from request headers, secure module-specific sessions, local assets without analytics/external scripts, generic public errors, sensitive response no-store/CSP headers, bounded input and private peer-digest submission throttling. No IP/user-agent columns in signed records.
- Separate reviewable development/production schema and seed scripts. Exact waiver/acknowledgment preservation is covered by offline checks. Schema's derived nullable unique `current_slot` supplements the specification by enforcing at most one current version; application checks require exactly one.

## Complete list of new files

```text
caretakers/.htaccess
caretakers/index.php
caretakers/submit.php
caretakers/waiver.php
caretakers/confirmation.php
caretakers/includes/.htaccess
caretakers/includes/bootstrap.php
caretakers/includes/functions.php
caretakers/includes/database.php
caretakers/includes/view.php
caretakers/includes/admin.php
caretakers/assets/caretakers.css
caretakers/assets/caretakers.js
caretakers/admin/.htaccess
caretakers/admin/index.php
caretakers/admin/detail.php
caretakers/admin/update.php
docs/SAF_CARETAKERS_IMPLEMENTATION.md
docs/SAF_CARETAKERS_SETUP.md
docs/SAF_CARETAKERS_TESTING.md
docs/caretakers/.htaccess
docs/caretakers/config.example.php
docs/caretakers/admin-development.htaccess.example
docs/caretakers/admin-production.htaccess.example
docs/caretakers/waiver-2026-01-01.txt
docs/caretakers/migrations/development-schema.sql
docs/caretakers/migrations/development-seed.sql
docs/caretakers/migrations/production-schema.sql
docs/caretakers/migrations/production-seed.sql
docs/caretakers/tests/run.php
docs/caretakers/tests/fail-closed.php
```

`docs/SAF_CARETAKERS_SPEC.md` was supplied by Tucker and was read without modification. It was already untracked at the start. No files have been staged or committed.

## Review and setup materials

- SQL: [development schema](caretakers/migrations/development-schema.sql), [development seed](caretakers/migrations/development-seed.sql), [production schema](caretakers/migrations/production-schema.sql), [production seed](caretakers/migrations/production-seed.sql).
- [Configuration example](caretakers/config.example.php): credential-free template only. Actual environment-specific configs, password files, logs, backups and writable session/rate-limit storage belong outside all public document roots, including production's root that contains z_dev. Existing DB credentials/connection are reused; no extra DB constants file is needed.
- [Setup and operator guide](SAF_CARETAKERS_SETUP.md): hPanel path discovery, env.php constant, private config, shared-credential application isolation, manual migration/seed, Basic Auth/.htpasswd, HTTPS ordering, backup/restore, offline fallback, future Laravel import, rollback and preproduction approvals.
- [Development testing checklist](SAF_CARETAKERS_TESTING.md): all pending functional, concurrency, security, browser/mobile, print, migration and restoration checks.

## PHP 7.4 compatibility review

All application PHP files and PHP configuration/test examples were reviewed for syntax, functions/constants and API compatibility. The explicit minimum gate is now `PHP_VERSION_ID < 70400`. No PHP upgrade or unrelated legacy code change is required.

| Feature used | PHP 7.4 status |
|---|---|
| Null coalescing, Throwable, random_bytes, variadic parameter unpacking, dirname levels | Available before 7.4 |
| Multi-catch exceptions | Available since 7.1 |
| JSON_THROW_ON_ERROR | Available since 7.3 |
| Secure/HttpOnly/SameSite session cookie options array | Available since 7.3 |
| MySQLi prepared bind_param/bind_result, metadata, transactions and explicit strict errors | Available in 7.4; no get_result/mysqlnd dependency |
| proc_open array command in offline tests only | Available since 7.4 |

No PHP 8-only syntax (nullsafe/match/attributes/named arguments/union types/enums/readonly) or newer helper/session/MySQLi APIs are used. Relevant API references: [PHP session cookie options](https://www.php.net/manual/en/function.session-set-cookie-params.php), [PHP proc_open changelog](https://www.php.net/manual/en/function.proc-open.php).

This is **static PHP 7.4 review, not execution on PHP 7.4**. Local runtimes found were PHP 8.2.32, 8.3.32 and 8.5.8 only. Actual Hostinger PHP 7.4 web behavior/extensions and platform compatibility remain to be verified after authorization. Application compatibility does not establish the host's runtime patch/support status.

## Local validation results

- `php docs/caretakers/tests/run.php`: **102 offline checks passed** on PHP 8.3.32. PHP 8.2.32/8.5.8 lack mbstring locally, so the helper suite is skipped on those runtimes (exit 2), not reported as passed.
- `php docs/caretakers/tests/fail-closed.php`: **105 fixture checks passed** on each installed PHP version, across all seven entry points and 15 configuration/host/path/TLS rejection scenarios. Temporary fake env.php files only; no actual environment files, credentials, DB connection or HTTP calls. Database includes and public config execution are guarded by test markers.
- PHP lint: all application/example/test PHP files passed on each installed PHP version.
- `node --check caretakers/assets/caretakers.js`: passed on Node 18.
- Waiver/acknowledgment exact-text checks still pass; SQL scripts are unchanged.

These are offline results only. Actual PHP 7.4 execution, SQL compatibility, MySQL transactions/concurrent POSTs, Hostinger .htaccess authentication/HTTPS ordering, HTTP headers/cookies, browser/mobile/print behavior, backup restoration and QR scans remain untested. No live database connection, SQL execution, live-server testing, commit, push or production deployment was performed.

## Hosting revision: files changed

- `caretakers/.htaccess`: rejects nested URL aliases in addition to existing directory protections.
- `caretakers/includes/bootstrap.php`: PHP 7.4 gate; loads local env.php and its private config constant; validates private configuration, layout and canonical request before DB connection.
- `caretakers/includes/functions.php`: centralized config/public-root/symlink/layout and canonical hostname/document-root/script/request checks, independently testable offline.
- `caretakers/includes/database.php`: reuses already-loaded existing DB constants and unchanged connection include; removes alternate credential file support.
- `docs/caretakers/config.example.php`: constant-based setup, nested development module path and all-public-roots declaration.
- `docs/caretakers/admin-development.htaccess.example` and `admin-production.htaccess.example`: new credential-free, environment-specific shared-hosting authentication examples. Real paths/accounts are installed manually outside repository configuration.
- `docs/caretakers/tests/run.php` and `fail-closed.php`: expanded nested-layout/configuration isolation and entry-point rejection tests.
- This implementation report, setup guide and testing checklist: revised for current hosting decisions and test limitations.

## Outstanding concerns and manual steps

1. Confirm actual absolute paths and canonical development DOCUMENT_ROOT through hPanel/support. Development must be served as dev.safaustin.org's root from production's z_dev directory. Public access through safaustin.org/z_dev/caretakers/ is rejected by both URL checks and expected host/document-root checks, even with a spoofed development Host.
2. In private config, list production public_html plus any other public roots. Application checks automatically account for production's parent of z_dev, rejecting private config/storage accidentally placed outside dev but still publicly beneath production, including symlinks.
3. Manually copy the disabled private config template for each environment and add only SAF_CARETAKERS_CONFIG_FILE to each existing env.php. No process variables, root/virtual-host/PHP-FPM configuration, extra DB user or alternate DB credential file are required.
4. Shared DB credentials are the accepted interim choice. Environment isolation is enforced by allowlisted application identifiers/configuration; it is not independently enforced by MySQL grants. Do not use production data in development. Scripts remain separate and must be reviewed/run manually; production initialization/deployment needs separate authorization.
5. Use hPanel/File Manager to install per-environment Basic Auth/.htpasswd with private password files, HTTPS and host/path restrictions. Confirm actual Hostinger RequireAll/Require expr support, HTTPS-before-challenge behavior and REMOTE_USER propagation; unsupported directives are a blocker until a safe shared-hosting equivalent is available. No live tests were performed.
6. Repository admin .htaccess still ships deny-all. Uploads can restore it and close access; manually restore the reviewed protected server configuration and verify after uploads. No FTP/Git workflow changes are made.
7. Receipt capability remains one-time with ten minutes before first display. Throttling remains private keyed peer digests, no raw IP/user-agent signed metadata. SAF Wi-Fi/NAT shares the attempt limit; evaluate after authorization.
8. SAF transcription, privacy/retention, guardian/electronic-signing, expiration and legal/insurance reviews remain before live use. Backup ownership/restoration and controlled offline fallback need operational confirmation. Poster/QR generation remains deferred pending layout/URL approval.

The next step is Tucker's review of these changes and manual installation instructions in [the setup guide](SAF_CARETAKERS_SETUP.md). Database initialization and live development testing remain paused pending explicit authorization; production deployment remains unauthorized.

## December 12, 2026 — authenticated HTTP development demonstration

Minimum application changes are in `caretakers/includes/bootstrap.php`, `database.php` and `view.php`:

- Permit HTTP only after trusted private config selects development and existing expected host/path/layout checks pass. Require inherited site-wide `REMOTE_USER` on every development route. Production public requests still require HTTPS; production admin still requires authenticated identity. No alternate identity headers or dummy usernames are used.
- Set session cookie Secure according to the actual connection: HTTP development can retain its CSRF/idempotency/receipt session; HTTPS and production retain Secure cookies. HttpOnly and SameSite=Lax remain.
- Log fixed startup rejection reasons through the existing PHP error log. The reported generic unavailable text belongs to configuration/runtime checks; the former HTTPS-only block returned a different message. Without live logs the exact generic failure cannot be identified remotely. No configuration values, credentials or volunteer data are included in the new messages.
- Check MySQLi at the first database call, permitting offline bootstrap/session testing without connecting to a database. Missing MySQLi still returns unavailable before including the connection file.
- Display “Development prototype — fictional volunteer data only”. No private configuration, table sets, SQL, original waiver, deployment workflow, or production admin protection changes. The repository deny-all admin file is unchanged; do not restore it over the current server's removed module-specific file while relying on inherited development site authentication.

Validation: 102 helper checks and 113 fixture checks passed on PHP 8.3.32, including actual bootstrap/session probes for authenticated HTTP development, Secure flag on HTTPS, unauthenticated development rejection, production HTTP rejection even with credentials, anonymous production HTTPS registration, and production admin identity enforcement. PHP 8.2/8.5 ran the original 105 rejection checks; the eight session probes/helper suite require their locally missing mbstring. PHP lint passes; PHP 7.4 execution remains unavailable locally. All fixtures are temporary, contain fictional constants only, and make no database/HTTP calls. No live database, SQL execution, server testing, commits, pushes or production deployment were performed.
