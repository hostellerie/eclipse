# Native Resource diagnostic and acceptance (Eclipse 1.5.1)

The current versioned direct registrations remain the default until native
delivery is verified. This diagnostic runs the unmodified Core Resource and
filesystem cache classes with their shipped dependencies, using a new private
scratch directory; it does not bootstrap a site, alter Core or touch a real cache.

Reference revisions:
- Geeklog 2.2.2: `ef48c658c253a8d0ed28209ba8d5471489dcb472`.
- Geeklog 2.2.3 Beta 2 integration: `81f7032e98083fe5dd4ea6a95911f3112e1499f9`.

Run from the Eclipse checkout, once for each exact Core checkout:

```sh
php quality/native-resource-probe.php /path/to/core /tmp/eclipse-resource-probe-222
node --check /tmp/eclipse-resource-probe-222/theme.js
node --check /tmp/eclipse-resource-probe-222/admin.js
node --check /tmp/eclipse-resource-probe-222/staticpages-editor.js
```

Repeat with a new output directory for Beta 2. Record report.json, PHP and
Node versions, exact Core SHA and actual output. A nonempty syntactically
valid minified file is not proof of browser equivalence. The probe measures
cache behavior, not performance. It invokes the Core's private bundling
method by reflection only in the diagnostic, not production code.

## Browser acceptance before any native registration change

On isolated copies, compare versioned direct registration with an experimental
local-path registry (no query strings, no permanent source change). Use the
same site data, cache settings and browser for both modes:

- Confirm all CSS and JS requests return expected bytes and MIME, including
  relative image URLs and subdirectory deployments.
- Verify cache enabled/disabled, cold/warm, source edit, theme upgrade and
  rollback; examine the same r.php URL, ETag and browser expiry. Do not
  clear unrelated site caches from the theme.
- Verify order of external and local assets, JS defer/DOM readiness and
  plugins, Denim, configuration, Forum, Theme Studio and story editing.
- Compare actual transferred bytes and request counts; inspect errors,
  visual differences and missing scripts. Native JSMin can silently omit
  a file on exception; validate all output, not merely HTTP 200.
- Test two sites with isolated cache directories and distinct styles.
  Geeklog 2.2.2 reads and writes the historical path/data/cache directory;
  the Beta 2 integration uses the configured path_data/cache in both places.
- CSS cache keys use paths and cached entries are reused without source mtime
  validation; JS checks mtimes but retains the same URL. A safe upgrade and
  browser freshness policy is required before enabling native CSS delivery.

Core improvements to consider separately: content-aware/version-aware resource
keys or reliable targeted invalidation, preservation of ordering and media
attributes, explicit minifier fallback/errors. Do not modify Core in Eclipse.

No automatic switch, new settings or runtime bundler is introduced by this
diagnostic. Continue CSS consolidation and conditional loading independently.
