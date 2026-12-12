# Eclipse roadmap

This roadmap is the maintained direction for the Eclipse Geeklog theme.

It is repository-level development documentation and is intentionally kept outside the installable `eclipse/` theme tree.

## 1.5.2 — Release preparation

The functional candidate is frozen. Eclipse 1.5.2 packages the accepted 1.5.1 development work under a new version because v1.5.1 was already released on November 30, 2026. Preserve `develop-1.5.1`, the historical tag and its published ZIP. No runtime feature changes are planned for 1.5.2.

### 1.6.0 follow-up

- Remove duplicated Forum CSS registrations without breaking shared blocks, legacy routes or cascade order.
- Use the Eclipse language fallback without requesting a missing translation file.
- Align the HTML `lang` attribute with the actual interface language on RTL pages.

Native resource manager work belongs to [Geeklog 2.2.4 #1344](https://github.com/Geeklog-Core/geeklog/issues/1344), not this Eclipse release.

## 0.7 — consolidation

- Maintain native Eclipse simple and advanced story-editor templates with automated Geeklog-token comparison.
- Centralize Eclipse editor translations and derive the active language from Geeklog's own labels.
- Keep editor enhancements idempotent and scoped to the visible Geeklog form.
- Prevent competing legacy and Eclipse slug handlers.
- Remove contradictory CSS overrides and load editor/Studio styles only in administration.
- Add a repeatable package validator for versions, required assets, CSS, JavaScript and PHP.
- Document the supported progressive-enhancement approach while templates continue to inherit from Denim.

Implementation status: complete in 0.8.8. Production sign-off still requires the staging checks recorded in `QA-CHECKLIST.md`; those checks cannot be inferred from static package validation.

## 0.8 — professional Theme Studio

- Isolated full-page preview with desktop, tablet and mobile viewports. *(Introduced in 0.8.10.)*
- WCAG contrast validation and protected semantic colors. *(Live WCAG reporting introduced in 0.8.0.)*
- Named custom palettes, import/export and per-section reset. *(Completed in 0.8.11.)*
- Draft/apply workflow, unsaved-change warnings and settings history. *(Completed in 0.8.11.)*
- Backup browser and one-click rollback for local theme updates. *(Completed in 0.8.11.)*
- Options organized in keyboard-accessible tabs. *(Introduced in 0.8.10.)*

Implementation status: complete in 0.8.11. Production sign-off requires the Theme Studio staging checks in `QA-CHECKLIST.md`, especially filesystem permissions, history restoration and rollback.

## 0.9 — editorial and administrative workflow

- SEO assistance, URL preview and slug uniqueness feedback. *(Diagnostics and URL preview introduced in 0.9.0; Geeklog verifies uniqueness on save.)*
- Draft autosave, unsaved-change protection and distraction-free writing. *(Completed in 0.9.2 with browser-local drafts.)*
- Configurable administrative tables, saved filters and bulk actions. *(Progressive browser-side controls completed in 0.9.5; existing Geeklog server actions remain authoritative.)*
- Customizable administration dashboard and keyboard command palette. *(Dashboard visibility and ordering completed in 0.9.14; accessible command palette completed in 0.9.15.)*

Implementation status: feature-complete in 0.9.15. Production sign-off requires the editorial and administration checks in `QA-CHECKLIST.md`.

## Menu plugin integration

- Use the Menu plugin `navigation` menu as the authoritative source for Eclipse primary navigation.
- Prefer the structured `MENU_getResolvedTree('navigation')` API when available.
- Preserve Menu-owned hierarchy, ordering, permissions, activation, item types and resolved destinations.
- Keep Eclipse responsible only for navigation HTML, CSS, responsive behaviour, mobile toggles, dropdown presentation and current-item styling.
- Fall back to legacy `MENU_getMenu()` for older Menu versions and for unresolved legacy PHP callback items.
- Do not duplicate Menu permission checks or URL-resolution rules in Eclipse.
- Validate a reference menu containing Home as Geeklog Action type 2, standard links, a static page, external URL and nested submenu.

Implementation status: structured renderer introduced on `main`; staging validation with Menu 1.3.0 remains required before declaring the integration stable.

## 1.0 — stable release

- WCAG AA review, keyboard and 200% zoom validation.
- Visual regression suite across core Geeklog administration and public pages.
- Performance budget and production CSS/JavaScript bundles.
- Supported Geeklog/browser matrix, migration guide and rollback documentation.

Implementation status: release-candidate work started in 1.0.0-rc1. Static accessibility contracts, legacy editor keyboard controls, current-page semantics, reduced motion and forced colors are covered; staging WCAG, zoom, visual regression, performance and compatibility sign-off remain.


## 1.2 — interoperability and release hardening

- Consume provider-declared `dashboard.summary` capabilities generically in the Modern workspace dashboard.
- Prefer structured provider metrics over duplicate legacy plugin statistics while keeping legacy statistics as a compatibility fallback.
- Surface provider alerts and conventional pending/draft work in **Needs attention** without querying plugin-private tables.
- Use Documents 1.2 and Videos 0.20 as reference dashboard providers while keeping Eclipse provider-neutral.
- Support independent Menu plugin slots for primary, secondary, footer and sidebar navigation.
- Keep public secondary navigation out of administration pages while preserving primary navigation for Classic Eclipse.
- Harden Theme Studio update packaging and Geeklog 2.1.x ZIP compatibility.
- Keep release archive construction, manifest synchronization and package validation automated on `develop-1.2.0`.

Implementation status: feature work is integrated on `develop-1.2.0`. Automated branch package builds are passing. Final PR review and manual Geeklog 2.1.1 / 2.2.2 release smoke tests remain before the stable `v1.2.0` tag.

## 1.3 — resource efficiency and CSS consolidation (planned)

Geeklog 2.2.2 is the minimum supported CMS version. Keep PHP 5.6.40 syntax compatibility. First audit native Geeklog 2.2.2 asset handling and CSS/JS registration; prefer native resource bundling/minification over extra Eclipse-specific mechanisms.

- **Public CSS:** currently ~79.4 KB against the 1.3 validation ceiling of 80 KB. Target **under 70 KB** by removing redundant rules and loading page-specific styles only where required.
- **CSS `!important`:** currently **528** occurrences against the 1.3 ceiling of **600**. Target **under 400** through a documented specificity/cascade audit, retaining rules actually required for Geeklog/Denim/plugin interoperability. Never remove them mechanically.
- **Theme package size:** currently ~**923 KB** uncompressed against the 1.3 ceiling of **950 KB**. Target **under 850 KB**, after identifying large assets, duplicate templates and unneeded bundled content; preserve useful features and compatibility.
- Track baseline and progress with repeatable measurements and visual/function regression checks on public, admin, Theme Studio and plugin pages.
- **These are optimization targets, not new release-blocking limits.** Keep the existing 1.3 validator ceilings (80 KB / 600 / 950 KB) until changes are tested and approved; historic 60 KB / 300 / 410 KB limits remain superseded.

Historical status: planned for 1.3; the remaining optimization work is now explicitly included in 1.5.1 (see the current section below).

## 1.4.0 — released and stabilization closed (6 November 2026)

**Status: RELEASED.** PR [#10](https://github.com/hostellerie/eclipse/pull/10) was merged into `main`; the stable [v1.4.0 release](https://github.com/hostellerie/eclipse/releases/tag/v1.4.0) was published on 6 November 2026 with the installable `eclipse-1.4.0.zip` asset (319,139 bytes according to the GitHub release API).

### Release evidence

- [x] Public release `v1.4.0` exists and includes the installable ZIP asset.
- [x] The development branch passed automated QA and package-build checks before merge. The main-branch Actions history inspected on 6 November did not independently show a successful post-merge build; this remains a documented evidence limitation rather than a claim of failure.
- [x] User-reported staging tests passed: initial installation, mobile Escape navigation, settings and history restoration, palette and footer restoration, cache clearing, theme-update rollback, Static Pages, Downloads and Menu.
- [x] User-reported environments: Geeklog 2.2.2 with PHP 8.3.36 and Chrome; PHP 5.6.40 additionally confirmed, but its Geeklog/browser combination was not specified.
- [x] QA reports and draft release notes were recorded in [QA-1.4.0-STAGING.md](QA-1.4.0-STAGING.md) and [RELEASE-NOTES.md](RELEASE-NOTES.md).
- [ ] Release asset checksum and an independent exact source-to-asset comparison; record if needed for a stronger reproducibility audit.
- [ ] Multi-browser, complete accessibility and multi-site integration matrices, plus browser and plugin version evidence, remain outside the completed user-reported acceptance scope.

### 1.4.x maintenance policy

Release 1.4.0 is closed for feature development. Use 1.4.1 only for confirmed regressions, security/compatibility corrections, and documentation or packaging fixes. Open a focused issue with reproducible evidence before undertaking any substantial change. Do not reopen the 1.4.0 release gate or treat untested scenarios as passed.

### Next independent project

[Eclipse Builder M0](https://github.com/hostellerie/eclipsebuilder/blob/main/ROADMAP.md) may now proceed as a **non-invasive architectural feasibility study**. No runtime code migration, Builder plugin implementation or free-theme dependency is authorized by this release decision. The higher-priority LibreOffice P0/P1 work recorded in the [central TODO](https://github.com/hostellerie/todo/blob/main/ROADMAP.md) remains in force.


## 1.5.1 — Favicon compatibility and resource discovery

**Status: implementation integrated; targeted browser/HTTP acceptance pending.** Motivated by real 404 entries for `/favicon.png` and `/static/favicon.ico` on en.telechargerfacile.fr; the current HTML can correctly declare the SVG fallback even when conventional favicon URLs are absent.

- [ ] Preserve the existing site-specific `$_CONF['path_images']/favicon.png` priority and the theme SVG fallback (`images/logo-mark.svg`); never replace an administrator's existing branding.
- [ ] Provide/document optional PNG (48×48 pixels) and multi-size ICO (16×16, 32×32, 48×48) assets derived from the chosen site logo, with transparency and legibility at small sizes. Default theme assets must be visually consistent with the SVG, but site-specific logos take precedence.
- [ ] Evaluate root `/favicon.ico` and `/favicon.png` compatibility: document installation or exact server aliases/redirects to existing equivalent resources; optionally alias `/static/favicon.ico` only when a real ICO exists. Do not rewrite arbitrary missing URLs or generate fake success responses.
- [ ] Keep site-specific assets outside the replaceable theme directory so upgrades/rollback do not overwrite them; respect multisite isolation, configured site URL, subdirectory installs and custom image paths. No automatic writes to the web root or server configuration by the theme.
- [ ] Emit correctly escaped `rel="icon"` links with accurate MIME types and sizes where relevant, without conflicting duplicate tags or unsupported Apple app-association paths. Preserve existing browser-compatible SVG fallback.
- [ ] Validate HTTP 200 and correct content types for actual assets, HTTP 301 only for intentional aliases, no redirect loops and no additional 404s. Test custom favicon, missing custom favicon, fallback, mobile/desktop browsers, multisite/subdirectory and theme update/rollback.
- [ ] Add package/regression checks and administrator documentation; keep RSS/sitemap routing and HTTP handling in Geeklog/server configuration (see [Geeklog #1331](https://github.com/Geeklog-Core/geeklog/issues/1331)), advanced log analytics in Monitor 1.6.0.

### Apple Touch icons — 8 December 2026

A second real-world log sample (libre-office.fr, 6–7 December 2026) contains 19 requests for `/apple-touch-icon.png`, 9 for `/apple-touch-icon-precomposed.png` and one for the historical theme favicon PNG.

- [ ] Add an optional site-specific 180×180 PNG Apple Touch icon, with a valid theme fallback and escaped `rel="apple-touch-icon" sizes="180x180"` declaration; preserve existing SVG/ICO/PNG favicon behavior.
- [ ] Document exact root aliases for both Apple icon paths only when the equivalent PNG exists; resolve assets per host in shared-root installations. Do not impose one site's branding on another.
- [ ] Keep custom assets outside the replaceable theme tree; document administrator setup and safe fallback when no custom icon exists.
- [ ] Audit old `/layout/eclipse/images/favicon.png` references; provide a genuine equivalent asset or correct obsolete references, never return HTML as an image.
- [ ] Test two hosts sharing theme files with distinct icons, missing custom asset, correct MIME/HTTP status, mobile home-screen use, subdirectory installations and upgrade/rollback. No automated server configuration changes.

No production changes or generated favicon files are implied by this roadmap entry.


### Branch and release hygiene (8 December 2026)

- Keep `main` (stable 1.5.0) and `develop-1.5.1` (active development).
- Historical navigation CI correction is preserved; old development branches can be retired once ancestry is checked.
- The existing `v1.5.1` tag currently points at the 1.5.0 source on `main`. Do not move or recreate it during development: stable-tag pushes trigger release publication. Review any associated release and correct the tag only as part of explicitly approved 1.5.1 release preparation.
- Eclipse 1.5.1 measured baseline: 96,220 bytes public CSS, 80,935 bytes theme.js and approximately 1,044,000 bytes theme tree. Version-specific finite CI ceilings: 100,000 / 85,000 / 1,100,000 bytes respectively, plus the existing 600 important-rule ceiling and archive ceiling. The older release budgets remain unchanged for other versions; optimization remains a roadmap target. The 1.5.1 sidebar default is deliberately enabled by commit 85ddb1d (admin recovery/classic navigation), not reverted to satisfy the legacy assertion.

### Editorial draft compatibility — 10 December 2026

- AdvancedEditor adapter preferred for reading/restoring visual drafts; legacy CKEditor and plain textarea fallbacks retained.
- Synchronize paired story content in draft snapshots according to the active mode; check pending changes before submit and unload.
- Dependency-free Node regression added to both validation and archive workflows. Targeted Chromium tests on Geeklog 2.2.2 and 2.2.3 Beta 2 passed for the adapter, including delayed initialization and recovery across the tested modes.
- Do not publish the stable tag during this work.

### New story recovery — 10 December 2026

- Use one browser-local recovery slot for new stories, independent of generated SID; existing story keys remain unchanged. Require explicit restore/discard and refuse writes or deletion when the slot has changed since reading it (best-effort cross-tab protection, not a multi-draft manager).
- Retain drafts on submission because the theme cannot confirm database success; historical orphan keys remain untouched. Native server autosave is a separate Core enhancement (#1336).
- Node regression and targeted Chromium recovery tests passed on all four configurations for source 6e7ea87 / archive 8d656e17. Recovery defect closed; residual recovery offer after successful submission is an accepted limitation.

### Restored SID preservation — 10 December 2026

- Preserve a non-empty recovered SID before dispatching restored title input. Subsequent title edits must not replace it; fresh forms continue automatic slug generation until manual editing. No storage schema or Core change.
- Automated regression and targeted Chromium verification passed on all four configurations (Geeklog 2.2.2 CKEditor/classic; 2.2.3 Beta 2 TinyMCE/classic). Source `f33d5f9`, validated archive `7a923a4`; both workflows successful. Preview, persisted SID and public URL verified. Editorial work closed on 11 December 2026; no additional features planned for this scope. The residual recovery offer after a successful save remains an accepted limitation.

### Unified icon implementation — 11 December 2026

- Packaged SVG-compatible raster defaults (48 PNG, 16/32/48 ICO, 180 Apple PNG); existing SVG remains unchanged. Site PNG keeps priority, site ICO is optional, site Apple PNG/precomposed is preferred; reuse valid site PNG for Apple if no custom Apple icon exists, without falsely declaring 180 pixels. No root or server writes.
- Header uses a small PHP 5.6-compatible site-icon resolver with configured path/site URL and escaped custom URLs; external image mappings retain historical /images behavior. Document exact server aliases and multisite isolation. Historical theme favicon.png now exists.
- PHP resolver and binary format regression checks integrated; both workflows succeeded for source `82859a3`, archive commit `78373a62`. Real HTTP/browser, shared-root multisite and update/rollback acceptance pending. Do not reopen editorial work.


### 1.5.1 — Resource efficiency and CSS consolidation (11 December 2026)

**Scope decision:** include the outstanding resource optimization objectives in 1.5.1, rather than defer them to 1.6.0. Keep the editorial work closed and the icon acceptance distinct. No Core changes, new dependencies, custom bundler or automatic server configuration changes.

1. **Baseline and native resource manager audit.** Measure the current candidate (CSS bytes, `!important` declarations, JS bytes, unpacked theme and ZIP; requests, transferred bytes and rendering on representative pages). Inspect Geeklog 2.2.2 and 2.2.3 native Resource registration, local versus external URLs, concatenation/minification, `r.php`, cache keys and invalidation. Test resource cache enabled/disabled, cold/warm cache, multisite and subdirectory installs. Prefer the native mechanisms; change registrations only where their behavior and cache invalidation are verified. Preserve ordering, dependencies, relative CSS URLs, custom styles, versioning and rollback.
2. **Conditional loading.** Inventory CSS and JS registrations and actual page usage. Keep common navigation/layout/accessibility resources global; load editor, Theme Studio, admin, plugin-specific and other page-only assets only where required, using existing Geeklog request/plugin context. Verify public pages, login, comments, search, administration (classic/modern), story editors, Theme Studio, Menu, Forum, Static Pages and Downloads. Avoid removing shared assets based only on a single page trace.
3. **CSS consolidation.** Inventory `!important` by file and purpose; remove redundant overrides and conflicting selectors in small batches, use correct specificity and cascade order, preserve deliberate compatibility and accessibility overrides. No mechanical removal or blanket specificity escalation.
4. **Acceptance and release.** Compare before/after on the same Core, data and cache settings; record raw and transferred sizes, request counts and rendering metrics without claiming gains from source size alone. Run existing CI and targeted visual/function regression tests on supported versions, mobile/desktop, dark/light and custom palettes. Re-test only editorial paths affected by resource changes, not the completed draft recipe wholesale.

| Metric | Historical baseline (refresh before work) | Optimization target | Existing 1.5.1 CI ceiling |
| --- | ---: | ---: | ---: |
| Public CSS | 96,220 bytes | <70,000 bytes | 100,000 bytes |
| CSS important declarations | 528 (historical 1.3 count) | <400 | 600 |
| Theme JS | 80,935 bytes | reduce or justify changes | 85,000 bytes |
| Unpacked theme | approximately 1,044,000 bytes before icons | <850,000 bytes | 1,100,000 bytes |

Targets are engineering goals, not new hard CI limits. Complete the audit and justified optimizations within 1.5.1; record measured results and any residual gap for explicit release arbitration. Do not weaken existing ceilings or sacrifice compatibility to reach a number. PHP 5.6.40 parsing compatibility remains required. No publication until explicit release approval.

- First conditional-loading change: remove the global configuration.css import from forms.css; retain existing configuration-only registry entry and priority 308, URL versioning unchanged. Automated registry scope regression added to existing admin CSS test; browser visual acceptance pending. No change to Forum imports or native bundling in this batch.

- Second conditional-loading batch: main theme registry owns versioned Forum CSS; shared blocks and legacy quote/code/table styles remain global as a compatibility fallback; five page-only sheets are registered on Forum routes only (including subdirectory and administration). Remove nested imports and duplicate bridge declarations; preserve Forum UIkit hooks and standalone bridge fallback. Forum file mtimes included in theme CSS version. Automated registry tests extended; browser acceptance pending.

- Native Resource diagnostic added under quality/ (Core 2.2.2 and Beta 2 exact revisions, isolated filesystem cache, CSS/JS source edit, native JS minifier output, disabled cache). Keep versioned direct registry until browser and invalidation acceptance; no production switch. See [native resource recipe](quality/NATIVE-RESOURCE-RECIPE.md). Core 2.2.2 uses the same historical cache path for reading/writing; Beta 2 honors configured path_data. CSS cache invalidation and ordering limitations remain distinct Core concerns.


## Eclipse 2.0 — Standalone theme architecture (direction agreed 11 December 2026)

**Strategic objective:** evolve Eclipse from a Denim child theme into a standalone Geeklog theme, with its own complete presentation layer and no runtime requirement to install Denim. Geeklog Core remains responsible for business logic, permissions, security, data, forms and native APIs. Independence from Denim does not imply independence from Geeklog or immediate removal of UIkit or other native libraries.

### Rationale and trade-offs

- Own the CSS cascade and design system; reduce conflicting inherited rules and the need for `!important`.
- Control resource registration, conditional loading, template structure and accessible responsive rendering without duplicating Core behavior.
- Maintain a consistent public, administrative and editorial experience, including Theme Studio.
- Expect additional responsibility for inherited templates, native form contracts, plugin compatibility and synchronization with future Core releases. A standalone package may be larger even if delivered page assets become smaller. Performance and maintenance improvements must be measured, not assumed.
- Preserve GPL-compatible licensing and attribution for any reused Denim code or templates; avoid wholesale copying where a smaller native implementation is sufficient.

### Phased roadmap (provisional sequencing, not committed release dates)

| Version | Objective |
| --- | --- |
| 1.5.1 | Finish current resource efficiency, CSS consolidation and regression acceptance; keep Denim inheritance and existing supported versions. |
| 1.6.0 | Inventory actual Denim dependencies; separate reusable common styles from inherited compatibility overrides; prototype replacements in isolated tests. |
| 1.7.0 | Gradually implement remaining inherited templates and resources, with automated native-contract comparison and plugin compatibility checks. |
| 2.0 Alpha | Standalone installation on a disposable Geeklog site without Denim; complete core presentation and navigation. |
| 2.0 Beta | Validate public/admin/editor workflows, native resource handling, plugin contracts, migration and rollback. |
| 2.0 RC | Full regression, accessibility (WCAG AA objective), performance, packaging and administrator documentation. |
| 2.0 stable | Release only after standalone acceptance and explicit approval. |

Geeklog 2.2.4 is the proposed minimum reference for 2.0, subject to its actual release, compatibility audit and explicit support-policy decision. PHP/browser requirements and any end of historical compatibility must be decided at that stage, not inferred now. Eclipse 1.5.1 retains its current Geeklog 2.2.2+ and PHP parsing compatibility requirements. Intermediate version numbers and timing may be revised after the dependency inventory.

### Preparatory dependency inventory

- Resolve actual Core theme discovery, inheritance/fallback rules and default theme behavior rather than assuming the mechanism from directory names. Identify every inherited/missing template, resource, image, language or helper and the relevant Core versions; distinguish required, optional and obsolete items.
- Map CSS selectors, layout conventions, variables, breakpoints, JS libraries and plugin expectations to their providers. Include UIkit, jQuery and editor contracts only where used.
- Inventory public pages, authentication, user preferences, search, comments/submissions, administration, configuration, editorial workflows, blocks and plugin-provided templates; prioritize critical native contracts over cosmetic changes.
- Create a reproducible template-contract comparison for variables, conditional blocks, form actions/methods, field names, CSRF tokens, escaping, permissions and hooks; record deliberate differences, licenses and upstream changes.
- Establish measurable baseline for template coverage, inherited asset count, CSS bytes, actual `!important` declarations across all stylesheets, JS, HTTP transfers, accessibility and maintenance effort. Estimate migration cost only after inventory.

### Architecture and acceptance

Use a small modular mobile-first CSS design system with shared tokens and explicit compatibility layers, specialized conditional JS modules, native Geeklog resource mechanisms where verified, and Theme Studio as the configuration interface. Avoid a new runtime bundler or duplicate Core services. Retain supported native UI libraries until their dependencies are understood. Preserve plugin-owned workflows and permission-filtered navigation.

Test a clean installation without Denim and an upgrade from Eclipse 1.x with existing settings, palettes, footer links, branding and custom CSS. Confirm no unresolved Denim requests or implicit fallback to another installed theme. Verify update and rollback with protected site settings. Cover supported Core/PHP versions, Menu, Forum, Static Pages, Downloads and other representative plugins, desktop/mobile, light/dark/custom palettes, keyboard and zoom. Compare transferred bytes and rendering under equivalent cache conditions; separate package size from runtime cost. Document compatibility/support policy, migration, recovery and upstream template synchronization. No publication until acceptance.

**Immediate scope boundary:** this roadmap does not authorize a 2.0 branch, template migration or Core change during 1.5.1. Finish current 1.5.1 work first. The next task remains a targeted audit and consolidation of `v3.css`, comparing existing administration/Studio rules and preserving cascade; moving declarations between files is not a genuine reduction in total `!important` usage.

- CSS consolidation batch 1: isolate explicitly administration-scoped central block and action-icon rules from v3.css in css/admin/legacy-compat.css (priority 301, between v3 and admin.css), preserving selectors/declarations. Remove two redundant background-image resets immediately following equivalent important background shorthands. Count moved declarations separately from genuine removals. No editor or native resource changes; targeted visual acceptance still required.

- CSS consolidation batch 2: compare Denim LTR/RTL CSS on Geeklog 2.2.2 and 2.2.3 Beta 2 and Eclipse compatibility layers. Remove importance from 44 sidebar geometry/typography declarations whose bundled competitors do not require it; keep explicit priority for active-link min-height, padding and colors, and leave mobile block heading resets unchanged pending visual tests. Remove one redundant configuration background-image reset. Preserve values, selectors and order. Third-party/custom CSS and native navigation visual regression remain to be tested.

- Recursive CSS measurement: both development workflows report all shipped CSS files (including admin, Forum and jQuery UI), raw bytes and literal case-sensitive `!important` counts; JSON artifact plus move/removal regression test. Historical direct CSS ceiling and public CSS budget remain unchanged. Common/conditional/other categories describe source roles, not actual HTTP transfers; no new release gate.

- CSS consolidation batch 3: extract footer and content-bottom editor rules into dashboard-only footer-studio.css (priority 306, after public footer 305 and before admin 307; existing Studio priority 280 retained). Preserve public footer and responsive rules; classify new sheet as conditional. Remove importance from 13 mobile heading geometry/typography declarations while preserving values and critical display, spacing, color/background/border and pseudo-element resets. Static registry and CSS regressions added. Browser acceptance remains necessary, including Studio narrow containers and native footer.

- CSS consolidation batch 4: remove 25 importance modifiers from configuration menu geometry and typography and 11 from central admin block geometry/typography. Keep declaration values, selectors and order; retain critical visibility, active-state contrast, spacing and action-icon rules. Leave modern admin shell and reduced-motion guards unchanged. Static regression assertions added; visual acceptance on both supported Core versions remains necessary.

- JavaScript consolidation batch 1: extract Theme Studio tabs, palette preview, footer editor, portable state and classic placement unchanged into studio.js, with private translation fallback using the same ECLIPSE_LANG dictionary. Register dashboard-only footer script at priority 105 (common theme 100, admin 110). Keep editorial and public functions in theme.js. Adapt quality contracts, native probe and syntax checks. No new dependency or bundler; retain common JS ceiling and check combined size (86,000 bytes). Browser acceptance required, particularly classic placement, keyboard tabs, import/export and translations.

- Studio route regression: the old basename-based admin-page helper also matched plugin index.php routes. Use a dedicated exact dashboard predicate for both CSS and JS, respecting the configured admin URL, with regression coverage for Static Pages and Forum index routes. Leave the general admin-page helper unchanged.

- JavaScript consolidation batch 2: relocate native admin command icons, saved filters/table tools, dashboard customization and command palette to existing admin.js. Preserve public/editorial functions and storage keys. Initialize admin tools after the existing translation promise via a readiness event and late-registration marker; retain Modern-only gate and decorate native icons before the admin shell. No new runtime script. Maintain common and Studio budgets and add aggregate 113,000-byte guard. Browser acceptance required for native and enhanced administration, keyboard palette and persisted settings.

- Editorial test harness: locate the recovery controller by its own declaration and the next top-level function, rather than by the relocated administration-list function. All existing recovery and SID assertions retained; no runtime JavaScript changed in this test correction.
