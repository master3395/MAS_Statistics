# Contributing to MAS Statistics

Thank you for contributing to **MAS Statistics** (`MAS_Statistics`), the visitor
analytics module for CMS Made Simple. End-user install steps belong in
[README.md](README.md); this document covers source changes and pull requests.

Please also read:

- [Code of Conduct](CODE_OF_CONDUCT.md)
- [Security Policy](SECURITY.md)
- [README](README.md)
- [License](LICENSE)

Original Statistics author credit remains Morten Poulsen.

## Branch target

- Default branch: **`master`**.
- Open pull requests against `master`.
- Prefer a short-lived topic branch such as `feature/...` or `fix/...`.

## Prerequisites

- PHP 7.4 through 8.6 with `mbstring`.
- CMS Made Simple 2.2.0 or higher for live module checks.
- MySQL 5.7+ or MariaDB 10.2+.
- Git.

## Clone and setup

1. Fork [master3395/MAS_Statistics](https://github.com/master3395/MAS_Statistics) if you do not have write access.
2. Clone your fork or the upstream repository.

```bash
git clone https://github.com/YOUR_USERNAME/MAS_Statistics.git
cd MAS_Statistics
git checkout -b fix/your-change
```

Place the tree at `modules/MAS_Statistics` on a CMS Made Simple test site, or
upload a packaged archive with Module Manager. Do not commit GeoIP database
files. Supported database names are listed in [README.md](README.md).

## Project layout

| Path | Role |
|---|---|
| `MAS_Statistics.module.php` | Module bootstrap and CMSMS entry point |
| `lib/` | Shared classes and traits |
| `modules/` | Analytics, export, tracking, and display modules |
| `templates/` | Admin Smarty templates |
| `lang/` | Language strings |
| `geoip/` | GeoIP reader wrappers (database files stay local) |
| `doc/` | Help text and original GPL notice |
| `bin/` | Package and CLI helpers |

## Local validation

At minimum:

```bash
php -l MAS_Statistics.module.php
php bin/ci_checks.php
php bin/package.php
php bin/verify_package.php
```

GitHub Actions runs the same lint, module checks, and package verification on
pull requests and on pushes to `master`. `Test/` stays a local folder and is
not required for CI.

Then install or upgrade the module on a CMS Made Simple 2.2 test site and check:

- Admin reports load for Hits, Pages, Referrers, and related tabs.
- Permissions `View Statistics` and `Administrate Statistics` still apply.
- Frontend `{MAS_Statistics}` tag and widgets still render.
- Settings, GeoIP status, and export paths still work.
- Installing beside the previous Statistics module still reuses
  `cms_module_stat_*` tables when that coexistence path is in scope.

## Making changes

- Keep pull requests focused and reviewable.
- Keep original author credit for Morten Poulsen and the existing GPL notices
  in module sources and `doc/LICENSE`.
- Update docs when behavior, requirements, or install steps change.
- Do **not** commit secrets, MaxMind account IDs or license keys, GeoIP
  databases, site `config.php`, or other credentials.
- Keep MaxMind credentials in site `config.php` only
  (`MAS_STATISTICS_MAXMIND_ACCOUNT_ID` and `MAS_STATISTICS_MAXMIND_LICENSE_KEY`).

## Pull request process

1. Push the topic branch.
2. Open a pull request targeting `master`.
3. Explain behavior changes and validation performed.
4. Confirm the module still installs and that changed admin or frontend paths
   were checked on CMS Made Simple 2.2.

## Reporting bugs and ideas

- Use GitHub Issues for non-security bugs and feature ideas.
- Include CMS Made Simple version, PHP version, MAS Statistics version, and
  reproduction steps.
- For security-sensitive findings, follow [SECURITY.md](SECURITY.md) instead of
  opening a public issue.

## License

This repository is licensed under [GPL-3.0](LICENSE). Original Statistics
module files remain under the GNU General Public License version 2 or later,
as stated in those sources and in [doc/LICENSE](doc/LICENSE). Contributions
are accepted under the same terms as the files they change.
