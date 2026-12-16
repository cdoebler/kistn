# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

The current version is `'version'` in `config/app.php`. Releases are tagged
`v<version>`.

## [Unreleased]

## [0.2.3] - 2026-12-16

### Changed

- Kistn clients updated: php-client 0.2.0, laravel-client 0.1.1.

### Fixed

- File uploads and WP preflight calls are logged in `api_interactions`, like hash
  and inventory calls.

### Security

- Dependencies updated with security fixes: Laravel 13.47, Octane 2.28,
  Symfony 8.2.2.

## [0.2.2] - 2026-12-13

### Added

- Advisory titles and CVE IDs are stored and shown for findings.
- Shared findings show which of your projects reported them first ("via …").
- About dialog in the user menu showing version, author, license and runtime.

### Changed

- Audit discrepancy notifications compare the client's and the server's audit
  reports instead of stored finding sources, which removes false alarms.

### Fixed

- German pagination summary, date format, vulnerability badge and "via" wording.

Changes before 0.2.2 are only recorded in the git history.
