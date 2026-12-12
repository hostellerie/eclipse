# Eclipse 1.5.2

Eclipse 1.5.2 is a maintenance release for the Eclipse theme. It retains Denim as the parent theme and supports Geeklog 2.2.2 and the tested Geeklog 2.2.3 Beta 2 configuration.

## Changes since the November 30 Eclipse 1.5.1 release

- Refines advanced editor handling, including explicit TinyMCE integration. Restoring a new article draft now preserves its non-empty identifier (SID) after a title change.
- Honors site-specific favicon and Apple touch icon overrides on the home page, with fallbacks when no override is available.
- Limits Theme Studio, administration and Forum resources to the routes that use them, while preserving versioned asset URLs. Forum discussion pages load jQuery before UIkit.
- The stable release workflow publishes the exact ZIP that passed the release checks, with its matching SHA-256 checksum.

JSON import/export, settings history, local ZIP updates and theme backup/restore were already available in 1.5.1. Eclipse still relies on Denim.

## Update

For a new installation, extract the installable ZIP into Geeklog’s layout directory and select Eclipse. Do not use GitHub’s automatically generated source archives. Back up your theme and settings before upgrading. Verify the SHA-256 of `eclipse-1.5.2.zip` against the accompanying checksum, then select the ZIP in Theme Studio → Updates. Check the site after updating and keep the backup until the update is confirmed.

## Known limitations

Browser-local draft recovery may still be offered after a successful save. Forum 2.9.6 has a separate Preview defect observed under both Denim and Eclipse; it is not fixed by this theme release.

Theme Studio restores the backed-up files and settings remain intact, but files added by a newer version can remain after a rollback. For an exact rollback, keep a separate copy of the old Eclipse directory and restore it as a complete directory, rather than copying its files on top of the newer version.
