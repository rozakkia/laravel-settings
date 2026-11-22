# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/). While on 0.x, a minor release may be
breaking and a patch release never is.

## [0.1.0] - 2026-11-21

### Added

- `settings` table and `Settings` facade: store overrides for defined config keys and write the
  effective values into `config()` before any provider boots.
- All stored values cached in one entry, dropped on every write.
- Fails open: a missing table or an unreachable database leaves config defaults in place.
- Re-applies on `JobProcessing` and Octane's `RequestReceived`.
- `image` settings: uploads are stored on a disk and exposed in `config()` as URLs.
