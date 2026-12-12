# SAF Caretakers — validation and development checklist

Do not run live-host checks or initialize a database without Tucker's explicit authorization. Development and production share a database; all development activity must use only `dev_caretaker_*` tables and synthetic people. No production connection/test is authorized by this checklist.

## Current development prototype checks

Development is intentionally HTTP with existing Hostinger site-wide Basic Authentication, using fictional volunteer data only. No extra Caretakers admin auth file is required there. Production HTTPS/admin protections remain mandatory. Existing private configuration values need no new keys.

- [ ] On the authenticated dev host, registration, version-specific waiver, submit/receipt and coordinator pages work over HTTP, preserve their session, and use only development tables.
- [ ] Missing/invalid server REMOTE_USER rejects all dev PHP routes, including the public form; client identity headers cannot substitute. The inherited username is used for audit actions.
- [ ] Dev HTTP cookies omit Secure but retain HttpOnly/SameSite=Lax; HTTPS cookies retain Secure. Production HTTP fails even with credentials.
- [ ] Keep nested production-domain z_dev aliases rejected. Do not restore the repository deny-all admin .htaccess over the current development server's inherited-auth arrangement.
- [ ] If generic unavailable persists, read the existing private PHP log for the fixed `SAF Caretakers startup:` reason. Confirm enabled/config/module/public-root/storage/extension settings against that reason; do not loosen private-path or environment checks. No new logging service/configuration is required.

The later HTTPS/per-directory authentication checklist applies to production and a future separately protected HTTPS development setup, not the current HTTP prototype. Live checks remain manual; no agent live testing was performed.

## Offline checks performed

Run these offline checks with a local CLI. Execution results are separate from the PHP 7.4 static review:

```sh
php docs/caretakers/tests/run.php
php docs/caretakers/tests/fail-closed.php
find caretakers docs/caretakers -type f -name '*.php' -exec php -l {} \;
node --check caretakers/assets/caretakers.js
```

- `run.php`: 102 checks cover Unicode/apostrophe names, legitimate signature variation, optional NULLs, required fields, invalid email/phones/arrays/control characters/UTF-8/oversized input, safe dial strings, escaping, fixed disjoint table mappings, invalid environments/IDs, DST-inclusive date ranges, prepared search patterns, bounded selection scopes, exact Appendix A/acknowledgment text, both environment schemas/seeds, network-metadata omission, and static security guards. Additional checks exercise real temporary nested `public_html/z_dev` directories, required production public-root coverage, environment/path mismatches, symlinks to public storage, canonical hosts/document roots/scripts/URLs, and rejection of nested/encoded aliases.
- `fail-closed.php`: 113 checks on PHP 8.3: 105 checks across seven entry points and 15 failure scenarios plus eight bootstrap transport/authentication/session-cookie probes in isolated temporary filesystem fixtures. Fixtures use fake `env.php` files and a database-include marker, never actual environment files/credentials. Checks cover missing constant/config, ignored process variables, disabled/unknown/misbound configuration, production config bound to development, public config/storage, wrong host, nested production aliases (including spoofed Host), wrong canonical path, and HTTP. All failure scenarios reject before the database include; the eight bootstrap-only policy probes also never call the database; public config is rejected before execution. No HTTP requests are sent.
- PHP lint and JavaScript syntax checks validate parsing only.

These checks do **not** establish MySQL compatibility, transaction behavior, HTTP header correctness, Apache security, browser accessibility, or visual/mobile layout. PHP 8.2.32, 8.3.32 and 8.5.8 are installed locally; no PHP 7.4 runtime was found. The 102 helper checks passed on PHP 8.3.32; that suite is skipped (exit 2) on local PHP 8.2/8.5 because mbstring is missing. The 105 base rejection checks and PHP lint passed on all three installed versions. Eight additional bootstrap/session probes passed on PHP 8.3 (113 total fixture checks); those probes are skipped without mbstring on PHP 8.2/8.5. JavaScript syntax passed on Node 18. PHP 7.4 compatibility was reviewed statically across all application/example/test PHP files, including syntax, functions/constants and MySQLi/session APIs. This is not actual PHP 7.4 execution. No local MySQL server/client or CLI MySQLi driver was used. No live connection, migration, server test, backup restoration, QR scan, or physical printing was performed. The following checks remain pending authorized setup.

## Hosting and isolation

- [ ] In hPanel/support confirm the production root and its nested `z_dev` subdomain root, PHP 7.4 web handler/extensions (without changing the version), Apache-compatible directives, MySQL version, private path/open_basedir access, TLS behavior, and generated column/index/collation support. Confirm `DOCUMENT_ROOT` equals `z_dev` for the dev subdomain.
- [ ] Back up safely; manually review/run only the approved development schema and seed. Confirm three dev tables, InnoDB, keys, exact title/body, and exactly one current version.
- [ ] Manually add the correct `SAF_CARETAKERS_CONFIG_FILE` constant independently to each existing env.php. Verify the module loads the matching file, reuses existing DB constants/connection, and ignores process/header environment hints. Missing/disabled/wrong-path/unknown-environment configuration returns 503 without a DB connection. No alternate database credential file is used.
- [ ] Confirm development uses only the fixed `dev_caretaker_*` identifiers and production uses only the fixed `caretaker_*` identifiers. Shared database credentials intentionally have no independent permissions boundary. Inspect source and use synthetic fixtures to verify isolation in application code. Wrong Host is rejected; forwarded headers cannot select environments. A production configuration cannot bind a `z_dev` module, even if its module_path is edited to match.
- [ ] Configure private session/rate-limit storage and config/password files outside production public_html and ALL other public roots. List all roots; test a path outside z_dev but inside production is rejected, including symlinks. Verify distinct environment cookies and private logs. No credentials/PII/dumps/password files are committed/public.
- [ ] `/caretakers/includes/` and `/docs/caretakers/` deny HTTP access; existing website routing still works. Check unknown module paths do not reveal internals through root rewrites.
- [ ] Verify no third-party analytics/assets/form processors are requested and no PII/search strings are placed in URLs, analytics, request-body logs, browser storage, or errors. Sensitive responses contain `Cache-Control: no-store`, secure cookie flags, no-referrer, and CSP headers. Verify the host/CDN respects exclusions.

## Public registration and receipts

- [ ] Valid adult with optional fields blank creates one active **development** record with optional NULLs, server UTC signed_at, exact signature/consent, correct version relationship, and no network metadata. Confirmation occurs only after commit.
- [ ] Unicode/apostrophe/hyphenated names and a legitimate legal signature different from name fields are preserved. Required inputs are enforced server-side with JavaScript disabled.
- [ ] Missing required fields, unchecked age/consent, invalid email/phones, oversized fields/body, arrays/nested arrays, invalid UTF-8, malformed version/IDs, wrong content type, GET submissions, expired session, missing/tampered CSRF and idempotency tokens fail safely. Under-18 instruction directs to the coordinator.
- [ ] Validation redirects preserve bounded entered fields. The exact version-specific agreement opens in a new tab without losing entries. Age/consent default unchecked on a fresh form.
- [ ] Double-click, POST refresh, retry after lost response, and genuinely concurrent requests with one token result in exactly one row. Repeat with separate sessions/devices using the same stolen token: it must be rejected. Intentional fresh forms create separate rows even with matching names/phone.
- [ ] In an approved dev-only version-publication transaction, change current version while an older form is open. Submission must preserve contact input but require new acknowledgment/signature and review of the new version. Do not publish placeholder legal text in production. An older signed record and its public version-specific agreement still show the original exact text.
- [ ] Simulate database/commit failure safely with an isolated authorized fixture or restricted test configuration. No success/receipt is shown for an unconfirmed commit. Retrying an already committed token does not create a duplicate. Never disrupt the shared live database to simulate an outage.
- [ ] First confirmation view permits immediate print/save of the full record and agreement. Refresh returns expired/unavailable. A second browser, changed URL parameters, or arbitrary public record ID cannot retrieve the receipt. Check print preview and physical output preserve full text, signature, acknowledgment, and local/UTC timestamps.
- [ ] Confirm peer-based throttling across fresh sessions; retries of committed tokens remain idempotent. Review behavior on SAF's shared Wi-Fi and ensure the limit does not impede expected usage.

## Authentication and coordinator access

- [ ] Use hPanel Password Protect Directories and the reviewed environment-specific .htaccess example, with private .htpasswd. Confirm RequireAll/Require expr support; do not append OR authorization rules or remove security directives to resolve 500 errors. HTTP and alternate hostnames/paths redirect or deny **before** any Basic Auth challenge. Never enter credentials over HTTP. No virtual-host/root/PHP-FPM changes are required.
- [ ] No credentials/wrong credentials yield 401/403 for admin index, detail, update, and printable views. Test trailing-slash, direct filename, rewritten and encoded-path alternatives. Spoofed identity headers do not authorize anything.
- [ ] Valid individual accounts work over HTTPS. Missing REMOTE_USER fails closed; identity headers cannot replace it. Recorded usernames match Apache authentication. Recheck hPanel protection after an FTP/Git upload restores the default deny file. Configure host failure throttling if offered.
- [ ] `https://safaustin.org/z_dev/caretakers/` and its admin/detail/update/receipt paths disclose no data, with no credentials AND valid dev credentials. Repeat with www, spoofed development Host, encoded paths, PATH_INFO, rewritten aliases and duplicate slashes. Wrong document roots or nested request/script paths must reject before database access; never fall back to production tables. Confirm canonical dev.safaustin.org/caretakers/ still works.
- [ ] All records default newest first, with total/active/expired counts, including duplicate names and expired records. Verify empty lists, pagination beyond last page, 25-row pages, and no PII in pagination URLs.
- [ ] Search partial first/last/full names, mixed case, apostrophes, Unicode, literal `%`, `_`, `!`, duplicate names and no results. Search is POST/session-based. Inclusive America/Chicago dates include the entire end day, including spring/fall DST and year boundaries. Invalid/reversed dates fail safely.
- [ ] Detail includes all submitted fields, exact associated version/title/body/consent/signature, local/UTC timestamps, status and expiration metadata. Emergency number is readable, prominent and safely dialable on iOS/Android, including expired records.

## Individual and bulk actions

- [ ] Select one or several records; visible-page select-all and selected count agree. Filters, pagination and browser back/forward clear visible selections. Confirmation names exactly the selected records; no hidden rows are affected.
- [ ] Tampered IDs, IDs not in the server-side visible scope, more than 25 IDs, nested arrays, invalid actions, forged scope/confirmation/CSRF tokens, GET mutations, stale confirmations and changed administrator identity are rejected. Cancel invalidates the pending action without changes.
- [ ] Expire sets flag/time/authenticated username and adds one audit row per actual change, in the same transaction. Restore clears current metadata and adds a restore audit row. Signed data and signed_at never change.
- [ ] Repeated operations and competing coordinators do not create spurious audit entries. Test a controlled failure in an isolated fixture to verify audit and state roll back together. Preserve the shared database's availability.
- [ ] No automatic year-end/date-based expiration occurs. Expired records and emergency contacts remain searchable. No edit/delete interface exists.

## Injection, accessibility and handoff

- [ ] SQL-injection strings in names/search/IDs cannot change SQL behavior; stored/reflected HTML and script payloads render as text in lists, detail, confirmations and printed records. Do not test harmful payloads against unrelated website endpoints.
- [ ] Test keyboard-only use, focus visibility/error-summary focus, label association, contrast, large touch targets, screen-reader announcements, narrow mobile widths, tablet, desktop, and JavaScript-disabled operation. Bulk selection must remain usable without JavaScript through individual checkboxes and server confirmation.
- [ ] Check no sensitive details appear in public failures or restricted error logs. Apache access logs can still contain direct peer IPs under host policy; application signed rows contain neither IP nor user agent. Restrict logs and disable body capture.
- [ ] Test consistent backup restoration and portable export of all three table relationships using synthetic data in an isolated nonproduction database. Never drop live signed records during rollback.
- [ ] SAF verifies original transcription and policy/legal approvals. Confirm posted layout/URL, then create a local static QR with quiet zone and readable URL; test actual printed copy on iOS/Android before laminating. Printed poster/QR creation remains deferred.

Record each result with date, environment, tester and synthetic fixture identifiers. Report failures and deviations before enabling production. Avoid including personal data, credentials, session tokens or password-file paths in public tickets.
