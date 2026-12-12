# SAF Caretakers — Hostinger shared-hosting setup

Status: implementation available for review. No live database connection, SQL execution, live-server testing, commit, push, or production deployment has been performed. Keep both private configurations disabled until their manual setup and authorized checks are complete.

The current decisions are PHP 7.4 on Hostinger Premium shared hosting, independent existing `env.php` files, shared MySQL credentials, development inside production's `z_dev` directory, and Apache-compatible Basic Authentication configured through hPanel/File Manager. No PHP upgrade, virtual-host access, PHP-FPM configuration, root access, process environment variable, or new database user is required. Existing FTP and Git/webhook workflows remain unchanged.

## Current development prototype — December 12, 2026

Development may run over HTTP at `dev.safaustin.org/caretakers/` using fictional data and the existing Hostinger site-wide Basic Authentication. No new private configuration keys, server infrastructure, or second administrator login are required. Every development PHP route requires a valid server-provided `REMOTE_USER`, including the registration form. Admin actions use that same inherited username. Keep the current development server's removed module-specific admin authentication removed; the development admin example below is for a later separately protected HTTPS setup, not a requirement for this prototype. Do not upload the repository's deny-all `caretakers/admin/.htaccess` over the current working site-wide-auth arrangement. Production still requires HTTPS and protected administrative access.

Session cookies are Secure on HTTPS and non-Secure only for the authenticated HTTP development prototype; HttpOnly and SameSite=Lax remain enabled. Expected host, installed path, canonical URL, private configuration/storage, CSRF, and fixed development table selection remain enforced. Real volunteer records must not be used for this demonstration.

If the page still says **Volunteer registration is not yet available**, inspect the existing private PHP error log for `SAF Caretakers startup:`. It identifies the failed check without logging supplied values, paths, credentials or volunteer data: missing env.php/config constant/file, invalid or disabled configuration/module binding, public-root/storage validation, missing mbstring, or missing mysqli. The original HTTPS rejection had a different message and status (403); it does not explain that generic startup message by itself. MySQLi is checked when the database is first needed; database behavior is otherwise unchanged. No actual host logs were available during this offline change, so the particular live startup failure has not been confirmed.

## 1. Confirm the actual paths without exposing credentials

The repository's legacy `index.php` defines `__ROOT__`, then requires that installation's `env.php` and `includes/dbconn.php`. Caretakers follows the same filesystem loading convention without including the legacy router, analytics wrapper, or debug output. `env.php` is absent from this local checkout, so its contents were not read, printed, or edited. The checked-in connection file uses `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, and `DB_DATABASE`.

Use hPanel File Manager and the subdomain settings to confirm paths. These are examples, not verified server paths:

```text
/home/ACCOUNT/domains/safaustin.org/public_html/                     production document root
/home/ACCOUNT/domains/safaustin.org/public_html/env.php              existing production constants
/home/ACCOUNT/domains/safaustin.org/public_html/caretakers/          production module
/home/ACCOUNT/domains/safaustin.org/public_html/z_dev/               development document root
/home/ACCOUNT/domains/safaustin.org/public_html/z_dev/env.php        existing development constants
/home/ACCOUNT/domains/safaustin.org/public_html/z_dev/caretakers/    development module
/home/ACCOUNT/saf-caretakers-private/                               private files, outside public_html
```

Confirm `dev.safaustin.org` serves `z_dev` as its document root, not as a rewrite beneath the production root. Caretakers requires the canonical PHP `DOCUMENT_ROOT` to equal the installed website root. Incorrect roots, symlink aliases, or mappings fail closed. Use canonical filesystem realpaths without trailing slashes. If hPanel does not reveal an account path/private writable location, ask Hostinger support; do not publish `phpinfo()`, server-variable dumps, or credentials.

Check both hosts' web PHP settings in hPanel without changing the version. PHP 7.4 or newer is supported by the module. Required extensions include MySQLi, mbstring, session, JSON, filter, hash and secure random support. CLI PHP and web PHP may differ. No mysqlnd/get_result dependency exists. Actual PHP 7.4 execution remains pending: local execution was on PHP 8.2/8.3/8.5 only.

## 2. Create private configuration and storage

Create separate private development and production files/storage, for example:

```text
/home/ACCOUNT/saf-caretakers-private/development.php
/home/ACCOUNT/saf-caretakers-private/production.php
/home/ACCOUNT/saf-caretakers-private/development-storage/sessions/
/home/ACCOUNT/saf-caretakers-private/production-storage/sessions/
/home/ACCOUNT/saf-caretakers-private/development.htpasswd
/home/ACCOUNT/saf-caretakers-private/production.htpasswd
```

These must be outside **all** account document roots. A directory outside `z_dev` but inside `public_html` is public and is explicitly rejected. Do not place private files in `/docs/`, `/noncom/`, `/downloads/`, Git, or a public directory protected only by `.htaccess`.

Copy [config.example.php](caretakers/config.example.php) into each private configuration filename using File Manager. Never fill the repository example with real values. Set:

- `enabled`: leave `false` until setup is verified; only boolean `true` enables the module.
- `environment`: exactly `development` or `production`. Development must be in `z_dev`; production must be outside `z_dev`.
- `module_path`: exact installed module realpath. Development ends `/public_html/z_dev/caretakers`; production ends `/public_html/caretakers`.
- `public_roots`: production `public_html` plus any other account public document roots. Production's root is mandatory in development too; its subtree already includes `z_dev`. All listed directories must exist. The application additionally checks its observed document root and site root and resolves symlinks when checking private paths.
- `storage_path`: this environment's private storage directory. Create its `sessions` child too. Allow only necessary PHP owner/group read/write access. Typical directory/file modes are 0700/0600, adjusted for actual hosting users; never make them world writable. Apache must separately be able to read its password file.
- `rate_limit_secret`: a private random value of at least 32 characters, separately generated per environment. If a local or hosting terminal is available, use `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`. Otherwise generate a long random secret with a trusted password manager. Do not use an online secret/hash generator or a public PHP helper.

The application cannot discover unrelated virtual hosts automatically; list their roots. Hostinger `open_basedir`/ownership restrictions must permit reading the private config/password files and writing private storage. If the provider cannot supply an accessible location outside every public root, leave disabled and ask support for a safe shared-hosting arrangement.

## 3. Add one constant manually to each existing env.php

Use hPanel File Manager to add this inside PHP in **development's** existing `z_dev/env.php`:

```php
define('SAF_CARETAKERS_CONFIG_FILE', '/home/ACCOUNT/saf-caretakers-private/development.php');
```

Later, after separate production approval, production's `env.php` points to its own file:

```php
define('SAF_CARETAKERS_CONFIG_FILE', '/home/ACCOUNT/saf-caretakers-private/production.php');
```

Do not redefine existing DB constants or copy one installation's whole environment file over the other. No actual environment file was modified by the agent. Remove old experimental process-variable setup if you previously installed it manually: Caretakers no longer reads it. Missing constant, absent/private-path-invalid config, disabled config, unknown environment, or incorrect module/layout binding returns unavailable before loading `dbconn.php`.

Database access always uses that installation's existing constants and unchanged `includes/dbconn.php`. No alternate Caretakers DB credential file or new MySQL user is used. Both environments share credentials by explicit decision. Isolation is enforced by application configuration and fixed table identifiers, **not independent MySQL permissions**:

| Environment | Signed records | Versions | Audit |
|---|---|---|---|
| development | dev_caretaker_waivers | dev_caretaker_waiver_versions | dev_caretaker_audit_log |
| production | caretaker_waivers | caretaker_waiver_versions | caretaker_audit_log |

Hostnames and request data never select identifiers or environment. Wrong hosts are rejected. Only `dev.safaustin.org` serves development; only `safaustin.org`/`www.safaustin.org` serve production. No forwarded identity/host/HTTPS headers are trusted. Sharing credentials means a future application defect or compromised credential would not have a database-enforced boundary; this is the accepted interim tradeoff.

## 4. Review and execute development SQL manually

SQL is unchanged by the PHP/hosting adjustment. The scripts remain under `docs/caretakers/migrations/`, denied HTTP access by `docs/caretakers/.htaccess`. No web migration runner exists.

| Environment | Run first | Then |
|---|---|---|
| Development | [development-schema.sql](caretakers/migrations/development-schema.sql) | [development-seed.sql](caretakers/migrations/development-seed.sql) |
| Production | [production-schema.sql](caretakers/migrations/production-schema.sql) | [production-seed.sql](caretakers/migrations/production-seed.sql) |

Before executing anything, make a secure backup, confirm the selected shared database, actual MySQL/MariaDB version, InnoDB/utf8mb4 support, and generated-column unique-index support. With your own authorized database access, hPanel/phpMyAdmin can show the server version and table definitions. Do not assume compatibility from offline generation alone. No SQL has been executed by the agent.

Run only the development schema and seed first through your normal authorized database administration tool. The schema creates only three new development tables. DDL commits implicitly; stop on any error and inspect partial results. Do not use continue-on-error or blindly rerun. Scripts intentionally omit `IF NOT EXISTS`; name collisions must be reviewed. Seed is a one-time transactional insert; rollback on error. Do not drop existing or signed records to retry installation.

Verify exactly one current version `2026-01-01`, matching FK types, InnoDB, indexes, and exact agreement title/body against [the review text](caretakers/waiver-2026-01-01.txt), specification and original photographs. No IP/user-agent columns exist. The generated nullable unique `current_slot` permits at most one current version; the application requires exactly one.

Production scripts/initialization/deployment remain pending separate authorization. Never use production records as development fixtures. No changes to existing website tables or database users are required.

## 5. Protect administration through hPanel/.htaccess

The shipped `caretakers/admin/.htaccess` is `Require all denied`, so automatic uploads cannot publish an unprotected administrator interface. Keep it denied until private setup is ready.

Hostinger documents **Websites → Manage site/Dashboard → Password Protect Directories** for selecting a directory and creating credentials. Use the physical development `z_dev/caretakers/admin` directory, not production's `caretakers/admin`. See [Hostinger's directory-protection instructions](https://www.hostinger.com/support/1583470-how-to-password-protect-a-website-in-hostinger/). Confirm the resulting `AuthUserFile` is outside all document roots and that individual usernames are supported. The panel's default output still needs the HTTPS/host/path restrictions below and actual verification.

Use the credential-free [development .htaccess example](caretakers/admin-development.htaccess.example), adjust its absolute private password-file path, and manually install it as development `caretakers/admin/.htaccess` through File Manager. The [production example](caretakers/admin-production.htaccess.example) is reserved for later approval. Replace the deny placeholder and any conflicting panel-generated authorization block; **do not append an independent `Require valid-user` or `Require all granted` outside the `<RequireAll>`**, which could allow OR behavior. No virtual-host/root/PHP-FPM changes are required.

The examples combine Basic Auth with HTTPS, exact environment hostname, and canonical admin URL path conditions. [Apache documents `Require expr` as normally evaluated before authentication](https://httpd.apache.org/docs/current/mod/mod_authz_core.html#reqexpr). These directives must be verified on Hostinger's actual Apache-compatible server; compatibility is not established by this local implementation. Do not wrap security checks in optional `<IfModule>` blocks that silently skip them. If unsupported, leave the deny placeholder and ask Hostinger support for an equivalent **shared-hosting `.htaccess` configuration**, rather than removing protection.

Verify active SSL/Force HTTPS for both the development subdomain and production hosts through hPanel/support. HTTP and wrong-host/path requests must be denied or redirected **without requesting a Basic Auth password**. Do not enter credentials into an HTTP test. Per-directory rewrite redirects alone are not proof that authentication occurs after the redirect. Verify the actual order; if a challenge still occurs over HTTP, keep admin denied until Hostinger resolves it. Production PHP independently requires server-provided `HTTPS=on`/`1`; administrative requests require `REMOTE_USER`. The current authenticated development prototype has the HTTP exception described above. Neither environment trusts forwarded identity/scheme headers or implements an account system.

Create strong individual account passwords with hPanel. Alternatively, if a trusted local/hosting terminal has `htpasswd`, create an initial private file with `htpasswd -cB /absolute/private/path/development.htpasswd coordinator`; add/update accounts with `htpasswd -B /absolute/private/path/development.htpasswd username`. Use `-c` **only** for a new file. Upload a locally generated file only into private storage. Never put passwords into command arguments, online tools, Git, or public paths. Confirm the host supports the chosen hash format.

Verify anonymous/wrong credentials yield 401/403 for every admin endpoint, valid credentials populate the actual `REMOTE_USER`, and spoofed identity headers cannot authorize. Host-level authentication throttling is useful if offered by hPanel/support but not a required new application service. Coordinators should use personal devices; Basic Auth has no reliable browser logout.

### Nested development URL protection

The same physical admin `.htaccess` applies when reached through production's nested path. The example requires a canonical URL and the correct host, preventing `/z_dev/caretakers/admin/` from being an alternate authorized entry. Public module `.htaccess` also forbids URLs outside `/caretakers/`. PHP checks hostname, canonical document root, script name and request path before DB access. Thus `https://safaustin.org/z_dev/caretakers/` is rejected, as are nested aliases even with a spoofed development Host. No redirect exposes a volunteer record or switches environments.

After authorization, verify all of this on the actual host, including encoded/rewritten paths and valid credentials through the wrong URL. Do not weaken document-root/path checks if the current subdomain mapping differs; confirm the actual mapping with support first.

### Upload behavior

Automatic FTP or Git deployment may overwrite the manually installed admin `.htaccess` with the repository deny placeholder. That closes access safely. Restore the reviewed server-specific protected file and reverify after such an upload. This is a documented manual configuration step; the existing workflows are not changed. Do not store a real password-file path or credentials in the committed example to avoid the step.

## 6. Verify privacy/storage, then enable development

Before setting private development `enabled` to true:

1. Confirm `/caretakers/includes/` and `/docs/caretakers/` deny HTTP access, private files are outside all roots, SQL is reviewed/initialized manually, and Basic Auth protection is installed. The module `.htaccess` uses DirectoryIndex, Options, LimitRequestBody and rewrite directives; hPanel/support must confirm these are permitted. Unsupported directives can yield 500: resolve compatibility without deleting protection. The original shared site router is unchanged.
2. Exclude `/caretakers/` from host/CDN caching and analytics injection. Keep display errors off and PHP logs private; disable request-body/PII capture by analytics/APM/security logging. The module sends no-store/CSP/no-referrer headers, uses local assets only, and keeps search names in POST/session state.
3. Confirm private writable sessions and throttle storage. Cookies are Secure on HTTPS (mandatory in production), non-Secure for the authenticated HTTP dev prototype, HttpOnly, SameSite=Lax, host-only and path `/caretakers/`, with distinct development/production names. Session inactivity expires after an hour; receipt capability lasts ten minutes before one-time display. Verify private expired-session cleanup on the host; signed records are never purged automatically.
4. The rate limiter permits 30 submission attempts per direct peer per 15 minutes, using only private keyed digests/counters/time windows pruned on later attempts. No raw IP/user agent is stored in signed rows or application logs. Host access logs can independently retain network addresses under hosting policy. Shared Wi-Fi/NAT shares the throttle allowance; evaluate with synthetic traffic after authorization.
5. Enable only development and follow [the testing checklist](SAF_CARETAKERS_TESTING.md), including PHP 7.4 web execution, transactions/concurrency, CSRF, authentication, alias rejection, print/mobile and backup restoration. Report failures without credentials/PII. Do not interpret offline passing checks as live readiness.

This guide is for manual installation, not authorization for the agent to initialize a database or test a live host. Production remains disabled pending separate authorization and SAF policy/legal/transcription review.

## 7. Backups, revisions, migration and rollback

Back up all three tables together as a consistent InnoDB snapshot; use encrypted/restricted private storage and an assigned owner/approved retention policy. Never put dumps in public directories, Git, or share links. Test restoration using synthetic data in an isolated authorized nonproduction database, not by disrupting the shared live database.

Future Laravel import must preserve original IDs/version relationships, exact Unicode title/content, consent/signature, UTC timestamps, status/expiration metadata, audit history and submission-token uniqueness. `current_slot` is derived metadata, not signed content. Do not import development fixtures into production.

For a future waiver revision, use a separately reviewed manual transaction: lock version rows, mark old current noncurrent, insert a new immutable version as current, verify exactly one current, and commit. Never edit published content or delete referenced versions. Submission's shared version lock serializes acceptance with publication. Replace the posted copy at the same time.

Rollback disables the private config, restores deny-all admin access, and rolls back module code only through the existing authorized process. Preserve tables, signed records and backups. Never routinely DROP/TRUNCATE/DELETE signed data or change legacy connectivity/router to roll back.

During outages use existing paper waivers and SAF-approved guardian handling. A designated coordinator may arrange a minimal encrypted offline emergency contact list through a controlled manual process, with approved access, currency, replacement and disposal rules. No public export endpoint is included. Retention/manual expiration are SAF policy decisions: no automatic reset, expiration, purge or indefinite-retention promise exists.

## 8. Final print and SAF approvals

The full version-specific agreement and signed receipts are print-friendly. Poster/QR creation remains deferred until URL/layout approval. Then generate a static local QR for `https://safaustin.org/caretakers/`, preserve all eight clauses and readable type, add the exact separate instructions from specification section 9, and test actual printed scans on iOS/Android. Keep existing paper guardian/signature blanks in the fallback.

SAF must verify original transcription and approve electronic signing, adult-only online workflow, guardian handling, privacy/retention, manual expiration and legal/insurance suitability before production use. Indemnity/photographic release and all other waiver language are unchanged. The displayed privacy contact is `info@safaustin.org`; no email is sent.
