# SAF Caretakers — Implementation specification

**Status:** Approved functional direction; implementation and deployment pending  
**Target:** Existing production PHP/MySQL website, https://safaustin.org/  
**Public entry point:** https://safaustin.org/caretakers/  
**Event:** Every Third Saturday — Monthly Maintenance Day

## 1. Instructions to Codex

Implement a small, self-contained digital volunteer waiver module in the existing website repository. Do not use Laravel, introduce a framework, or modify the separate Laravel rebuild. Inspect the repository first: identify the actual document root, PHP/MySQL versions, database connection conventions, shared templates, CSS, deployment process, Apache configuration and existing security utilities. Summarize the intended changes and any blockers before implementation. Reuse established conventions where safe; avoid unrelated refactoring. Do not deploy, run production migrations, or change live server configuration without explicit approval. Never commit credentials or real volunteer data. Provide a changed-file summary, migration and rollback instructions, configuration instructions, and test results.

## 2. Scope and workflow

A laminated copy of the complete waiver will be displayed at SAF. A QR code at the bottom directs volunteers to `/caretakers/`. Volunteers read the physical waiver or its identical online version, enter information, acknowledge the agreement, type their legal name as their electronic signature, and submit. No account, drawn signature, or app installation is required. Show a success confirmation only after the database transaction commits. An authorized coordinator can search by name, verify waiver status and immediately call an emergency contact.

No automatic expiration, annual reset, attendance tracking, reminders, membership integration, third-party signing service, or general administration platform. Every intentional new signing creates a new record; never overwrite a previous signed agreement. Repeated accidental submission of the same form must not create duplicate records. This module is temporary pending the Laravel migration, but records must remain portable.

## 3. Public interface

Use existing SAF branding, responsive layout, accessible labels, keyboard navigation, readable contrast and large touch targets. Heading: **SAF Caretakers — Volunteer Registration**. Optional tagline: Taking care of the place that takes care of us.

| Field | Required | Notes |
|---|---|---|
| First name | Yes | 100 characters maximum |
| Last name | Yes | 100 characters maximum |
| Phone number | Yes | Telephone keyboard; accept common formats |
| Email address | No | Validate if supplied |
| Age confirmation | Yes | Unchecked checkbox: I am 18 years of age or older. |
| Emergency contact full name | Yes | 200 characters maximum |
| Emergency contact phone | Yes | Telephone keyboard |
| Emergency contact relationship | No | 100 characters maximum |
| Waiver acknowledgment | Yes | Unchecked checkbox; exact wording below |
| Electronic signature | Yes | Typed full legal name; 200 characters maximum |

Do not collect home address or date of birth. For anyone under 18, direct them to the on-site coordinator for the existing paper guardian process, subject to SAF approval; do not accept a minor's electronic submission. No public lookup or disclosure of whether someone has previously signed.

Display the waiver title, revision date (January 1, 2026), and a prominent link to the complete text before the acknowledgment. Preserve the filled form when viewing the waiver (e.g. new tab with accessible notice). The link must resolve to the exact version being accepted, not merely whatever is current later.

Required acknowledgment wording (separate from the original agreement):

> I acknowledge that I have read and understand the SAF Volunteer Release and Waiver of Liability Agreement, voluntarily agree to its terms, and consent to signing electronically.

Signature helper text: “By typing your name, you intend to electronically sign the agreement.” Button: **Submit volunteer waiver**. Do not silently replace the typed signature with the name fields. Allow legitimate name variations; do not impose ASCII-only name rules.

Provide a short privacy notice explaining collection for waiver documentation and emergency contact purposes, restricted authorized access, and whom to contact at SAF about records. Do not promise an unapproved retention period. Provide an option to print/save the agreement and submission receipt from the immediate confirmation flow without exposing a public record lookup. No email delivery required.

## 4. Routes and files

Suggested structure (adapt to repository conventions while preserving public QR URL):

```text
caretakers/
  index.php
  submit.php
  waiver.php
  confirmation.php
  admin/
    .htaccess
    index.php
    detail.php
    update.php
```

Place shared sensitive configuration, database credentials, migration scripts and internal utilities outside the document root where feasible. All administrative endpoints, including any AJAX endpoints and print views, must be protected. Use POST for submissions and mutations; GET only for reads. No public endpoint may return stored volunteer records by ID.

## 5. Database

Two primary tables plus a small audit table. Use InnoDB, utf8mb4, foreign keys, prepared statements, and the existing database naming conventions. The following is a logical schema; verify compatibility before generating migration SQL. Use UTC for stored timestamps and display in America/Chicago with clear labels. IDs may use the existing project's integer convention; foreign key types must match exactly.

### `waiver_versions`

| Column | Type | Constraints |
|---|---|---|
| id | INT | PK, auto increment |
| version | VARCHAR(20) | NOT NULL, UNIQUE; initial `2026-01-01` |
| title | VARCHAR(255) | NOT NULL |
| content | TEXT | NOT NULL; exact agreement text in Appendix A |
| effective_date | DATE | NOT NULL |
| is_current | BOOLEAN | NOT NULL |
| created_at | DATETIME | NOT NULL |

Seed the original version from Appendix A. Ensure exactly one current version through controlled migration/transaction logic. Published title, version, effective date and content are immutable; no editing UI. A future revision is a new row. Never delete a version referenced by a signature. Preserve capitalization and paragraph breaks. Version-specific public display must not include any personal data.

### `volunteer_waivers`

| Column | Type | Constraints |
|---|---|---|
| id | INT | PK, auto increment |
| first_name | VARCHAR(100) | NOT NULL |
| last_name | VARCHAR(100) | NOT NULL |
| phone | VARCHAR(25) | NOT NULL |
| email | VARCHAR(255) | NULL |
| is_adult | BOOLEAN | NOT NULL |
| emergency_contact_name | VARCHAR(200) | NOT NULL |
| emergency_contact_phone | VARCHAR(25) | NOT NULL |
| emergency_contact_relationship | VARCHAR(100) | NULL |
| waiver_version_id | INT | NOT NULL, FK |
| waiver_accepted | BOOLEAN | NOT NULL |
| acknowledgment_text | TEXT | NOT NULL; exact displayed consent wording |
| signature | VARCHAR(200) | NOT NULL |
| signed_at | DATETIME | NOT NULL; server generated |
| ip_address | VARCHAR(45) | NULL; subject to privacy approval |
| user_agent | TEXT | NULL; subject to privacy approval, bounded input |
| is_expired | BOOLEAN | NOT NULL DEFAULT FALSE |
| expired_at | DATETIME | NULL |
| expired_by | VARCHAR(100) | NULL |
| submission_token | CHAR(64) | NOT NULL, UNIQUE; random idempotency token |

Index last_name/first_name, signed_at, is_expired and waiver_version_id. Do not make names or phone numbers unique. Store optional blank fields as NULL. Use server-side session-bound form token and verify the presented waiver version on submission; if the current version changes during completion, require the volunteer to review and accept the new version rather than silently substituting it. Generate signed_at on the server. Do not trust arbitrary forwarded IP headers; only use trusted proxy configuration if present. Preserve signed data unchanged; only expiration metadata may be modified. No edit/delete interface for signed records.

### `waiver_admin_audit`

Columns: id (PK), waiver_id (FK), action (`expire` or `restore`), admin_username, occurred_at (UTC). Append an entry for each actual state change in the same transaction as the update. Never expose this table publicly. No general audit-log UI required. This supporting table implements the agreed audit logging requirement.

## 6. Administrator interface

Default to all records, newest first, with active/expired indicators. Show record counts (total, active, expired), case-insensitive partial first/last/full-name search, inclusive local-date range filters, active/expired/all filter, and pagination. Show name, signing date and status in the list; make the name clickable. Mobile use is essential. Prioritize quick emergency access over decorative dashboard features.

Detail view: show all submitted personal and emergency information, typed signature, acknowledgment wording, exact associated waiver version and text, signing date/time, status and expiration metadata. Emergency contact phone must be a prominent tap-to-call `tel:` link with safe normalized dial string and readable displayed number. Expired records remain searchable and their emergency contacts accessible. Provide a printer-friendly signed record including the full original agreement and acceptance evidence. Do not claim the record is a certified signature or guarantee enforceability.

Individual expiration checkbox/control and bulk expire/restore actions with row selection, select-all-visible, selected count and confirmation. Make scope explicit (current page/visible results); never silently apply to hidden records. Clear selections on filter changes. All new records active. No automatic expiration of any kind. Expire sets is_expired=true, expired_at=server time, expired_by=authenticated username. Restore sets false and clears current expiration metadata; audit history remains. Operations must be authorized, CSRF-protected POSTs, transactional, and safe to repeat. Validate selected IDs server-side. Never modify signed_at or signed content. Display success/error feedback only after actual outcome.

## 7. Apache authentication and deployment

Use Apache HTTP Basic Authentication for `/caretakers/admin/`, not a custom login or administrator account database. Verify Apache and `AllowOverride AuthConfig` (or equivalent server configuration) on the actual host. Example `.htaccess` (replace placeholder with real absolute private path):

```apache
AuthType Basic
AuthName "SAF Caretakers Administration"
AuthUserFile /absolute/private/path/.htpasswd
Require valid-user
```

Create credentials outside the public document root using `htpasswd -cB /absolute/private/path/.htpasswd coordinator` for the initial file only; use `htpasswd -B /absolute/private/path/.htpasswd username` for additional accounts. Do not use `-c` on an existing file. Use individual administrator usernames, strong passwords and least-privilege file permissions. Never store the password file in Git. Read the authenticated username from `$_SERVER['REMOTE_USER']` (verify on host); fail closed if absent. Do not trust client-supplied identity headers.

Enforce HTTPS before authentication credentials are requested, including alternate hostnames. Confirm every admin route returns 401/403 without credentials and cannot be accessed via alternate paths or rewrites. If hosting cannot support secure directory protection, stop and report the blocker rather than deploying an unprotected module. Basic Auth has no reliable browser logout; advise coordinators to use personal devices, not shared public computers. Configure authentication failure throttling at host level where available.

## 8. Application security and privacy

Use PDO prepared statements (or existing safe equivalent if repository requires it), server-side validation, output escaping, CSRF tokens on all mutations, secure session cookies (Secure, HttpOnly, appropriate SameSite), bounded request sizes and rate limiting/basic spam prevention. Sessions are for CSRF/idempotency/confirmation, not a new administrator login system. Use POST-redirect-GET and session-bound one-time confirmation state. Avoid placing PII in URLs, analytics, logs, browser storage or error messages. Disable caching of sensitive admin/receipt responses with Cache-Control: no-store. No third-party analytics or external form processors on sensitive pages. Use least-privilege database access, protected backups, generic public errors and restricted server logs. Validate phone input without excluding reasonable international formats; sanitize dial links. Preserve data for migration and approved retention; do not implement automated purging or promise indefinite retention. Document backup and restore procedure and a controlled offline emergency fallback. Maintain paper waivers for outages and approved guardian handling.

## 9. Printed waiver and QR code

Create a print-friendly public waiver layout using Appendix A, with title, revision date, all eight sections, and original uppercase emphasis. Remove paper entry/signature blanks from the posted copy only; retain them in the existing paper fallback. At the bottom add separate instructions: “Please read the above waiver carefully. Scan the QR code below to complete your volunteer registration and electronically acknowledge your acceptance of this agreement.” QR target: `https://safaustin.org/caretakers/`. Generate a static QR locally (no tracking or dynamic QR subscription), with adequate quiet zone, high contrast and human-readable URL. Use multiple pages or larger paper if needed rather than shrinking the agreement to unreadable size. Test actual printed QR on iOS and Android before laminating. If waiver language changes, replace posted copy and update online version together; the permanent QR URL stays the same. No actual print artifact is required until the module URL and layout are confirmed.

## 10. Acceptance tests and handoff

- Valid adult submission with optional fields blank creates exactly one active record and shows confirmation; all required fields enforced server-side.
- Invalid email, missing contact, unchecked age/consent, missing signature, oversized input, malformed requests and CSRF failures rejected safely.
- Double-click, refresh, retry and concurrent duplicate POST do not create duplicate records; intentional new signing creates a separate record.
- Version changes during form completion require renewed review; older signed records continue to show their original agreement.
- Anonymous requests cannot access any admin page, mutation, print view or personal data; authorized accounts work over HTTPS; authenticated username recorded correctly.
- Search handles partial names, apostrophes, Unicode, duplicate names, no results, pagination and local-date boundaries; emergency contact is accessible on mobile, including expired records.
- Individual and bulk expiration/restoration affect only confirmed records; audit rows and state changes commit together; no automatic expiration at year boundary or any other date.
- SQL injection, stored/reflected XSS, direct object access, CSRF and tampered IDs tested; no sensitive caching or public error leakage.
- Print record contains exact signed version, signature, acknowledgment and timestamp; printed QR scans correctly; test iOS/Android and desktop layouts.
- Test migration and backup restoration on non-production data. Provide export/migration guidance preserving IDs, version relationships, timestamps, consent, status and audit history for future Laravel import. Rollback must preserve signed data; never drop production records as a routine rollback.

Before live use: SAF must verify transcription against original, approve electronic signing, adult-only online workflow, privacy/retention and manual expiration policy with appropriate legal/insurance review. The existing indemnity and photographic release are intentionally unchanged; their suitability and enforceability have not been evaluated. Confirm actual hosting capabilities and deployment procedure. Report any deviations from this specification for approval.

## Appendix A — Original waiver transcription

Source: two photographs supplied by Tucker, December 11, 2026. Original revision label: January 01, 2026. The agreement below preserves wording and capitalization; repeated page headers, page numbers, paper data-entry blanks and signature lines are excluded from the digital agreement body. Those layout elements are not legal clause revisions. Original paper signature lines include Volunteer Signature / Date and Parent/Guardian Signature (if under 18) / Date. Verify transcription before publishing.

### VOLUNTEER RELEASE AND WAIVER OF LIABILITY AGREEMENT

This is a legally binding Release, Waiver, and Indemnity Agreement governing volunteer service with the Suburban Alcoholic Foundation (SAF). Please read it carefully before signing.

### I. VOLUNTARY SERVICE

I acknowledge that I have voluntarily applied to assist the Suburban Alcoholic Foundation ("SAF"), a Texas non-profit corporation located at 2809 Northland Drive, Austin, Texas 78757. I understand and agree that I am a volunteer, not an employee. I will receive no pay, benefits, or compensation of any kind for my services. I further understand that I am not covered by Workers’ Compensation insurance.

### II. ASSUMPTION OF RISK

I understand that my volunteer activities may involve physical labor, including but not limited to: gardening, using tools, lifting heavy objects, painting, cleaning, minor repairs, and exposure to cleaning chemicals or environmental allergens (e.g., cedar/pollen) common in Central Texas.

I HEREBY EXPRESSLY AND SPECIFICALLY ASSUME THE RISK OF INJURY OR HARM IN THESE ACTIVITIES AND RELEASE SAF FROM ALL LIABILITY FOR INJURY, ILLNESS, DEATH, OR PROPERTY DAMAGE RESULTING FROM THE ACTIVITIES.

### III. RELEASE AND WAIVER (THE "EXPRESS NEGLIGENCE" CLAUSE)

TO THE FULLEST EXTENT PERMITTED BY TEXAS LAW, I HEREBY RELEASE, WAIVE, DISCHARGE, AND COVENANT NOT TO SUE SAF, ITS OFFICERS, DIRECTORS (TRUSTEES), EMPLOYEES, AGENTS, AND SUCCESSORS (COLLECTIVELY, THE “RELEASEES”) FROM ANY AND ALL LIABILITY, CLAIMS, DEMANDS, ACTIONS, AND CAUSES OF ACTION WHATSOEVER ARISING OUT OF OR RELATED TO ANY LOSS, DAMAGE, OR INJURY, INCLUDING DEATH, THAT MAY BE SUSTAINED BY ME, OR TO ANY PROPERTY BELONGING TO ME, WHILE PARTICIPATING IN SUCH ACTIVITY, OR WHILE IN, ON, OR UPON THE PREMISES WHERE THE ACTIVITY IS BEING CONDUCTED, REGARDLESS OF WHETHER SUCH LOSS IS CAUSED BY THE NEGLIGENCE OF THE RELEASEES.

### IV. INDEMNITY

I AGREE TO INDEMNIFY AND HOLD HARMLESS THE RELEASEES FROM ANY LOSS, LIABILITY, DAMAGE, OR COSTS, INCLUDING COURT COSTS AND ATTORNEYS’ FEES, THAT THEY MAY INCUR DUE TO MY PARTICIPATION IN SAID ACTIVITIES, WHETHER CAUSED BY THE NEGLIGENCE OF RELEASEES OR OTHERWISE.

### V. STATUTORY IMMUNITY (Chapter 84, Texas Civil Practice & Remedies Code)

I understand that as a volunteer for a charitable organization, I may be entitled to immunity from civil liability for certain acts or omissions under the Texas Charitable Immunity and Liability Act of 1987 (Tex. Civ. Prac. & Rem. Code Chapter 84), provided I act in good faith and within the scope of my assigned duties. I agree to act solely within the scope of duties assigned to me by the SAF Board of Trustees, Executive Committee, or House Committee.

### VI. MEDICAL TREATMENT

I hereby release and forever discharge Releasees from any claim whatsoever which arises or may hereafter arise on account of any first aid, treatment, or service rendered in connection with my involvement in SAF activities.

### VII. PHOTOGRAPHIC RELEASE

I grant SAF the right to use photographic images and video or audio recordings of me that are made by SAF during my volunteer work for promotional or record-keeping purposes, without compensation.

### VIII. ACKNOWLEDGMENT

I expressly agree that this Release is intended to be as broad and inclusive as permitted by the laws of the State of Texas, and that this Release shall be governed by and interpreted in accordance with the laws of the State of Texas. I agree that in the event that any clause or provision of this Release shall be held to be invalid by any court of competent jurisdiction, the invalidity of such clause or provision shall not otherwise affect the remaining provisions of this Release which shall continue to be enforceable.

I HAVE READ THIS WAIVER OF LIABILITY, ASSUMPTION OF RISK, AND INDEMNITY AGREEMENT, FULLY UNDERSTAND ITS TERMS, UNDERSTAND THAT I HAVE GIVEN UP SUBSTANTIAL RIGHTS BY SIGNING IT, AND SIGN IT FREELY AND VOLUNTARILY WITHOUT ANY INDUCEMENT.
