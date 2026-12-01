# OBM V15 — Global Media Directory & Administrator Roles

**Deployment status:** staging candidate, not production-certified.
**Baseline:** supplied `OBM-master (4).zip` (V14, commit `6ca238a9d051cf5d6adc1ef63e838fcaa4b2ef5e`).

## 1. Scope
- Dynamic media groups and homepage tabs; existing public entry URLs are retained.
- Twelve default groups, 311 candidate publisher records, including 96 slugs in the bundled V14 directory sources. The remaining 215 are candidate slugs, not a guaranteed count of additional database records. URLs and publication status have not been individually live-verified.
- Media Manager, multiple group assignments, geography and district association, publication review, safe link checks, CSV import/export, bulk actions and public newspaper suggestions through the existing submission form. The existing contact email and consent requirements remain in force.
- Administrator account creation, role assignment, account disabling, password reset, self-service password change, session-version invalidation and activity history. Roles are fixed presets, not an arbitrary permissions builder.
- Two additive migrations: administrator roles and media groups/submission association. Existing `entries`, categories, SEO overrides, products, menus, credentials and records are not reset. Existing administrators are assigned the super administrator role by migration; review and reduce roles after verifying owner access.
- Existing V14 canonical host, retired Joomla URLs, schema service, existing sitemaps and content/import modules retained. New eligible media pages are included in the existing page sitemap; empty groups remain noindex.
- Homepage CSS adjustment is scoped to the media section; visual and responsive verification is required.

## 2. Before deployment
1. Confirm this source is the latest V14 production code. Compare any newer server-side changes made by Sakib since the supplied ZIP; merge rather than overwrite them. Keep the current production `.env`, APP_KEY, database, uploads, storage, cron, web server and SSL settings. The archive does not contain production `.env`, database or vendor dependencies.
2. Create a complete backup of live source, database, environment configuration and media/uploads. Test restoration. Clone the site/database to isolated staging, disable outgoing live email/imports on staging, and restrict staging access from search engines.
3. Check that the hosting PHP version satisfies composer.json and all Laravel dependencies/extensions are installed. Do not install new dependencies on live unnecessarily. Use the existing composer lock/vendor setup from the server; the supplied baseline has no composer.lock. Do not run composer update on production. If dependencies are unavailable, resolve them on staging and use the resulting tested lock file/deployment procedure.
4. Review two migrations: `2026_11_30_000001_v15_admin_roles.php` and `2026_11_30_000002_v15_media_groups.php`. Migrations must run before new code serves requests. Deploy while the website is in maintenance mode (or atomic release), and prevent cron from executing during the switch.

## 3. Staging deployment commands
Run from the staging Laravel project root, using the correct PHP executable. Install dependencies only if needed, using your tested lock file. Preserve current APP_KEY and environment settings.

```bash
php artisan down
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan migrate:status
php artisan migrate --force
php artisan config:cache
php artisan view:cache
php artisan up
php tests/v15-static.php
php tests/v14-publication-guard.php
php tests/v15-smoke.php
php tests/seo-regression.php
```

The smoke/regression scripts require a migrated database and installed Laravel dependencies. The SEO regression script assumes representative OBM content and the production canonical domain. Inspect failures; do not bypass them. For local staging where the canonical domain differs, adapt the smoke test's expected base to match the staging configuration without changing production settings. Do not run `migrate:fresh`, `db:wipe`, `db:seed` or `key:generate` against the existing production database. Do not reset SEO settings or replace live uploads.

## 4. Administrator account management
Sign in with your existing administrator account. In the sidebar choose **Administrator accounts** (`/admin/users`). Create a new account with name, email, strong password and role. Assign the minimum role required. The existing administrator accounts retain full access (Super administrator) by migration.

| Role | Access |
|---|---|
| Super administrator | Full access; account management |
| Administrator | Full existing operational access except managing accounts |
| Content editor | Content/entries/categories, guides, missions, submissions and media |
| Media editor | Media manager, media groups, media submissions and media tools |
| SEO manager | SEO settings, audit and health |
| Operations | Import sources and history |

All active roles may use the dashboard, own account and sign out. Inactive accounts cannot log in. Role changes, deactivation and password resets invalidate existing sessions on the next admin request. Do not share passwords by public messages. Test your owner account and create a separate restricted test account before enabling new staff. A super administrator cannot demote/disable themselves; another super administrator can do so only if an active super administrator remains. The trusted existing CLI command `php artisan obm:admin owner@example.com` can restore/create a super admin using a prompted password if required. Never use that example email literally; use an authorized owner email. Do not expose CLI access to ordinary admin users.

## 5. Newspaper inventory and publishing
Go to **Media manager** (`/admin/media`). Existing records matching the provided inventory are categorised by the migration. Click **Import candidate inventory** or run `php artisan obm:media-candidates` once. The command is repeatable and does not create duplicate normalized URL entries; existing records and their publication status are preserved. New candidates are saved as pending, never automatically published. Counts depend on the live database. Editorially check URLs and names, language, country, region, summary and publication status. Remove/reject inaccurate, closed, unrelated or suspicious sites. Do not publish a guessed link or the historically suspicious Dinajpur URL. Automated link checks only verify reachability and do not verify editorial authenticity.

For each reviewed candidate, choose category/group(s), district where relevant, featured/order, confirm review and set Published. For bulk publishing, select only verified/reachable items; the server skips items that fail publication safeguards. Use the existing link check scheduler or individual check. A redirect_review result needs manual review: use the final official HTTPS publisher URL, then recheck. For CSV imports download the exact template; use UTF-8 and pipe-separated group slugs. The groups are `bangla`, `english`, `regional`, `west-bengal`, `tripura`, `assam`, `india`, `uk`, `international`, `world-news`, `probashi`, `tv-radio`. District uses the existing district slug (e.g. `meherpur`). The CSV import adds pending listings only; duplicates are skipped. The full CSV export includes extra status columns, so use the template for reimport. Maximum 500 rows per import.

## 6. Public newspaper submission and category management
On the homepage click **Suggest a newspaper**. A visitor completes the existing submission form with request type Newspaper, name, website, location, contact details and consent. Submission is stored and follows existing email notification logic. In **Newspaper submissions** (`/admin/media/submissions`), open the suggestion, verify details and assign appropriate groups, directory category and district. Publish after editorial review or save as pending for later. Reject inappropriate suggestions. If the newspaper already exists, link the submission to the matching existing media record ID instead of creating a duplicate. No visitor can directly publish a listing.

In **Media categories** (`/admin/media/groups`), create or edit group names, order, descriptions, visibility and homepage tabs. Existing slugs are retained; disabling a group removes its page from the public hub/sitemap. One newspaper has one canonical `/entry/{slug}` page and may appear in several groups. For a Bangladesh district select its district from the form; the existing district module finds entries by country and city. Existing directory entries can be assigned by their ID by the administrator/content editor. The main directory category is separate from media groups.

## 7. Mandatory post-deployment acceptance checks
- Existing homepage, login, categories, guides, district/Probashi, embassies, jobs, scholarships, events, advertising, house products and original directory profile URLs still work with existing data. Check both mobile and desktop.
- Verify new public `/media`, `/media/bangla`, `/media/regional`, `/media/west-bengal`, `/media/tripura`, `/media/india`, `/media/uk`, `/media/world-news`; empty groups can remain noindex until populated. Existing `/categories/news-media` remains available. Verify tabs, selected group links, no-JavaScript links, narrow-screen wrapping and excess spacing.
- Create one real staging-only newspaper suggestion, confirm it is queued (not public), approve a new pending listing and assign two groups plus a Bangladesh district. Confirm one canonical profile is visible in the correct groups and district after publishing. Archive/reject and verify it disappears. Check duplicate detection and CSV invalid rows. Remove staging fixtures after tests.
- Sign in as a test user in every role. Verify menu visibility and direct GET/POST access restrictions; media editor must receive 403 on account management, SEO manager must receive 403 on media admin, guests must be redirected or denied. Verify disabling/resetting a logged-in test account invalidates the previous session. Ensure last super admin cannot be removed and old admin can still log in. Test CSRF protection and activity log.
- Check old `/profile-buet.html`, `/bangla-news-paper/prothom-alo.html`, old Joomla profile query (410), unknown URL (404), WWW redirect, canonical domain, sitemap, robots, schema and noindex behavior. Run `php artisan obm:seo-audit` using the same CLI PHP as cron and verify correct canonical base. Preserve existing scheduled imports/SEO checks.
- Verify existing Search Console property and six sitemaps remain valid; do not delete existing submissions. Review new media landing pages from the page sitemap. Only submit a fresh indexing request for important changed pages if necessary. No promise of rankings or indexing.

## 8. Production deployment and rollback
Deploy only after staging acceptance. Back up again, stop cron briefly during the release switch, enter maintenance mode, deploy the verified files, preserve `.env`, run additive migrations, rebuild caches, bring site online and resume cron. Import/review candidate records after confirming production behavior. Review Laravel/server logs. If major issues occur, roll back both code and database to the matched backup using the restoration plan, preserving any post-backup production writes where possible. Do not blindly roll back migrations: removing admin-role columns from a newer database can cause privilege or compatibility problems. Before rollback stop access to V15-created restricted accounts; restoring the matched V14 backup is safest.

## 9. What is and is not verified
- Dependency-free tests: 1,972 checks passed (role permission matrix, URL normalization, candidate data and classifications); 15 existing publication guard tests passed.
- PHP syntax checked on application, routes, migrations, config and tests; JavaScript syntax checked. No dependency/vendor bundle, Composer or required database/PHP runtime extensions available in the development container, so migrations, full Laravel HTTP tests, browser rendering, actual role enforcement and production behavior could not be run here. Run them on staging before production.
- The supplied source archive had 228 files; none removed. Existing modules are preserved in source, but runtime compatibility requires acceptance tests. No production deployment or database changes have been performed.
- Individual publisher links have not been live-verified. Pending review is intentional for safety. The candidate inventory is a starting point, not a claim of 311 live publications.
- The broader roadmap items (general-purpose redirect manager, new 404-monitoring subsystem, full security audit, additional jobs/scholarship/event integrations, new media logo uploads, homepage hreflang expansion, full performance refactor and additional schema enhancements) are not included in this release. Existing V14 capabilities for those areas are retained where present. The release is deliberately limited to the media and administrator-management requirements plus their SEO integration.
