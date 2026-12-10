# Eclipse 1.5.1

Eclipse is a modern, mobile-first child theme for Geeklog based on Denim. It requires Geeklog 2.2.2 or later while preserving Geeklog's native permissions, URLs, form processing and plugin hooks.

## Installation

Eclipse uses one official archive for both first installation and later updates:

`eclipse-<version>.zip`

The archive keeps the historical `eclipse/...` layout for permanent compatibility with existing Eclipse uploaders. It contains `eclipse/ECLIPSE_THEME_PACKAGE.txt` as the theme-package marker and `eclipse/admin/install.php` as a guard against accidental submission through Geeklog's plugin uploader.

For a first installation:

1. Keep the `denim` theme installed.
2. Extract or copy the `eclipse/` directory from the official ZIP into Geeklog's `layout` directory.
3. Select `eclipse` in Geeklog.
4. Clear Geeklog's template cache once.
5. Test the public home page, a full article, login/password recovery and Command and Control.

For later updates, upload that same ZIP from Eclipse Theme Studio. Current Theme Studio validates the package marker and integrity manifest, while older Eclipse uploaders remain compatible because every ZIP entry is still under `eclipse/`.

If the archive is accidentally submitted to Geeklog's plugin uploader, the sentinel `$pi_name` in `eclipse/admin/install.php` prevents Geeklog from treating the theme's `admin/` directory as the administration directory of a plugin named `eclipse`. The incorrect upload may still leave a stray `plugins/eclipse/` directory because that behavior is controlled by Geeklog Core.

## Requirements

- Geeklog 2.2.2 or later.
- PHP 5.6.0 or later as the parsing compatibility baseline; use a maintained PHP version in production.
- Denim installed as the parent compatibility theme.
- Permission to create the protected sibling storage directory `{path_data}-eclipse/`.
- PHP `ZipArchive` only when using Theme Studio's local ZIP updater.

## Theme Studio

Root administrators can access **Theme Studio** from Geeklog administration. It provides design settings, live preview, palettes, footer controls, import/export, history, update installation and rollback.

Validated settings, footer links, palettes and history are stored as protected JSON documents in the sibling directory `{path_data}-eclipse/`, outside Geeklog's cache-cleaning scope. Legacy Eclipse storage sources are read as non-destructive migration inputs.

Theme updates validate the package, create a safety backup under Geeklog's private `backups/eclipse/` directory and clear only Eclipse-related layout caches after a successful update.

## Administration modes

Under **Appearance > Administration interface**:

- **Modern workspace** progressively enhances Geeklog's permission-filtered administration navigation with a responsive sidebar, top bar and dashboard.
- **Classic Eclipse** retains the traditional site header, navigation and side blocks.

The Modern workspace uses only links and actions already exposed by Geeklog to the current administrator. Eclipse does not replace Geeklog permissions or form processing.

## Editorial workflow

Eclipse 1.4.0 includes responsive story/article editor presentation, SEO diagnostics, slug assistance, local draft recovery, focus mode and unsaved-change protection while retaining Geeklog's native editor contracts on supported core versions.

## Site icons

Eclipse declares the site-managed `favicon.png` first, or `favicon.ico` if the PNG is absent. Place these files in Geeklog's configured public `path_images` directory, outside the theme. A 48×48 PNG and multi-size ICO (16/32/48) are recommended. The packaged Eclipse defaults provide PNG, ICO and the original SVG. For home-screen shortcuts, add `apple-touch-icon.png` (180×180 PNG); an existing `apple-touch-icon-precomposed.png` is accepted. If neither exists, a valid site favicon PNG is reused without claiming a size unless it is actually 180×180; otherwise the bundled Apple icon is used. An ICO-only site should supply its own Apple PNG to avoid default theme branding.

For custom image paths inside `path_html`, links follow the configured site URL and relative image directory. Externally mapped image directories retain the historical public `/images/` mapping; administrators must ensure this URL actually serves those files. Keep separate image directories/mappings per site in shared-root installations.

Browsers and crawlers may request root-level `/favicon.ico`, `/favicon.png`, `/apple-touch-icon.png` or `/apple-touch-icon-precomposed.png` regardless of HTML declarations. The theme does not write these files or change server configuration. Administrators may install real files or configure exact per-host aliases/redirects to existing equivalent files. For example, in an Apache virtual host whose public root is Geeklog and which uses the default Eclipse branding:

```apache
RedirectMatch 301 ^/favicon\.ico$ /layout/eclipse/images/favicon.ico
RedirectMatch 301 ^/favicon\.png$ /layout/eclipse/images/favicon.png
RedirectMatch 301 ^/apple-touch-icon\.png$ /layout/eclipse/images/apple-touch-icon.png
RedirectMatch 301 ^/apple-touch-icon-precomposed\.png$ /layout/eclipse/images/apple-touch-icon.png
```

Use the real site-specific destination instead when customized; adapt prefixes for subdirectory installations. Only add an exact alias for `/static/favicon.ico` if required and a real equivalent ICO exists. Do not redirect unrelated missing resources or mask real 404s. Keep existing root files/aliases and custom branding in preference to these examples; check HTTP status, MIME and redirect loops after changes. The historical theme path `/layout/eclipse/images/favicon.png` now contains a genuine PNG.

## Compatibility and validation

Missing templates are inherited from Denim through Geeklog's child-theme mechanism. Eclipse targets Geeklog 2.2.2 and uses its native child-theme template resolution.

Development documentation and the complete release QA matrix are maintained in the repository and deliberately excluded from the installable archive.

## Version

1.3.0
