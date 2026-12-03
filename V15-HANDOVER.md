# OBM V15 — Directory expansion and media grouping

## Deployment decision
Baseline: `Online-Bangla-Media-V14-Laravel.zip`, the latest complete package available in this session. The mobile screenshot shows a newer 13-tab media interface not present in that archive (which has six tabs). The live site could not be retrieved for comparison. **Do not replace the current deployed project with the full V15 package.** Use the additive directory-only patch first. Compare the optional UI patch against the actual deployed code; merge only missing changes. No changes to the approved design, header, hero, footer, advertising, SEO settings, import APIs or database schema are required by the directory-only patch.

## Contents and limitations
- 333 candidate directory links: 169 media, 97 universities (33 public, 64 private), 7 education authority links, 15 healthcare, 21 finance/business, 24 government.
- 127 overlap with the two older bundled directory datasets by normalized URL or case-insensitive name; 206 possible additions compared with those datasets, not a live database count.
- Links are candidates, not individually live-verified, not guaranteed current or accredited. Research references are discovery/context only, not proof of individual URLs. Verify every destination and current university recognition/approved courses via UGC before publication. Do not infer banking authorisation or healthcare quality from listing.
- Importer skips matches on normalized host/path/query, title, slug and fingerprint; existing records and categories are not changed. New categories are enabled, not featured; existing disabled categories remain disabled. New entries are pending and do not appear publicly until reviewed and published. No new migrations. Existing V14 review fields and PublicationGuard must be present; if newer deployment differs, compare before running.
- Optional UI patch expands old six-tab V14 to 13 tabs including All Media, adds full media directory with pagination, updates selected-group link on smooth tab switch, adds a university-type filter and dynamic submission category suggestions. These changes may duplicate features already deployed. Full media directory is noindex,follow to avoid overlapping indexed category pages. Existing category SEO and sitemap remain unchanged. No role changes, new live feeds, or additional unrelated features in this release.

## 1 — Back up and stage
Back up database, current source, environment, app key, uploaded logos/images and storage. Deploy on staging first. Never run migrate:fresh, seed the whole database, regenerate the app key or overwrite current .env. Use the directory-only patch (four code/data/test files plus this guide). Verify existing V14 migration and Laravel dependencies are installed. Review category aliases in `app/Services/DirectoryV15.php` against real admin category slugs, especially Tripura, Assam, West Bengal and UK. Adjust aliases before import if needed. Existing categories and publication decisions must remain intact.

## 2 — Preview and import
Run from Laravel root:
```sh
php artisan migrate:status
php tests/v15-catalog.php
php scripts/import-directory-v15.php
```
The final command is a dry run and prints catalog/new/existing/invalid counts; it does not write. Compare count against expected live records. When satisfied:
```sh
php scripts/import-directory-v15.php --apply
php scripts/import-directory-v15.php
```
The second dry run should show no new rows; if not, investigate before proceeding. The transaction rolls back on exceptions. Do not rerun with separate processes concurrently.

## 3 — Make links publicly visible
Go to `/admin/content/directory`, filter pending and category. New entry slugs begin `v15-`. Use `/admin/content-health` and manual Check source. The existing scheduled checker can process batches:
```sh
php artisan obm:check-links --limit=20
```
The existing checker treats redirects, 403 responses and connection failures separately. For redirects or blocked automated checks, manually open the original URL in browser, confirm final owner, current publication activity and update URL if needed. Verify university recognition, official domain, campus and programmes through UGC. Do not mark unreachable/uncertain sites verified. Record editorial review with existing Verify action; publish individual entries or use V14 bulk publish for reviewed and reachable entries. Pending items do not show publicly; user expectation is fulfilled after this review step. Reject unsuitable links; do not delete existing records or revive rejected records on import. If a matching existing entry is in the wrong category, review and change category manually after confirmation. Existing link checker may not reach every site.

## 4 — Optional frontend merge (only if missing from live source)
The complete source includes these optional frontend changes; the separate UI patch has seven application files. Do NOT blindly overwrite overlapping live controller/routes/Blade/JS. In particular, retain newer tabs and other deployed features. Compare and selectively merge using version control. Match the media group aliases and query parameter names to the live implementation. Ensure the full media directory includes the correct published category rows and the selected-group link follows the active tab. The existing home layout/CSS are not redesigned. The public education page supports `?institution=public` and `?institution=private` after merging the relevant controller/view code. Admin still uses existing category and subcategory controls for new entries; no new role system.

## 5 — Acceptance tests
- Run `php artisan optimize:clear`, `php artisan route:list`, `php artisan view:cache` and `php scripts/verify-release.php` on staging after merge. Test compiled Blade and runtime, not just PHP syntax.
- Check each media tab after publishing genuine records: Bangla, English, Regional Bangladesh, West Bengal, Tripura, Assam, India National, United Kingdom, International Bangla, World News, Probashi, TV & Radio, All Media. Verify no full homepage refresh, active indicator, full-group link and mobile layout. Check category visibility and pagination; do not publish bogus entries just to fill tabs.
- Search universities in English/Bangla, filter public/private, visit original websites, check district associations where known, and verify user newspaper suggestions can be assigned to the right admin category and approved or rejected.
- Check pre-existing SEO, sitemap, adverts, settings, emergency, jobs, scholarships, events, embassy, Probashi and all other modules unchanged. Confirm pending/rejected records are not public. Re-run the dry-run import to confirm no duplicate rows.
- Test with Laravel runtime, actual DB and browser. The delivered isolated tests passed, but no installed vendor/DB in this development environment; full integration and live link tests remain outstanding. Obtain latest deployed ZIP after approval, excluding secrets and generated cache.

## Research starting points
UGC https://ugc.gov.bd/ and https://ugc.gov.bd/service-details/permanent-campus-information ; BAETE https://www.baetebangladesh.org/public-universities.html and https://www.baetebangladesh.org/private-universities.html ; DGHS https://hris.mohfw.gov.bd/public/facility-registry ; Bangladesh Bank https://www.bb.org.bd/ ; Tripura/Assam publication discovery https://cbcindia.gov.in/partners_types/tripura/ and https://cbcindia.gov.in/partners_types/assam/ ; regional discovery https://www.mediabangladesh.net/regional-daily-newspaper-bangladesh/ . Check publisher websites individually. Directory links only, no redistribution of news articles or live RSS activation in V15.
