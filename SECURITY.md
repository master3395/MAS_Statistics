# Security Policy

Coordinated vulnerability disclosure for **MAS Statistics** (`MAS_Statistics`),
the visitor analytics module for CMS Made Simple.

## Contact

Report security-sensitive findings privately. Do **not** open a public GitHub
issue or public pull request for those findings.

| Channel | Use |
|---------|-----|
| **Email** | `info@newstargeted.com` |
| **Website** | [https://newstargeted.com](https://newstargeted.com) |
| **GitHub Private Vulnerability Reporting** | Repository **Security -> Advisories -> Report a vulnerability**, when that option is enabled |
| **Maintainer escalation** | [@master3395](https://github.com/master3395) |

Please include:

- Affected MAS Statistics version or commit.
- CMS Made Simple version and PHP version.
- Steps to reproduce, without a public exploit dump.
- Impact and required attacker access (frontend visitor, CMS admin, or server
  account).
- Whether you believe the issue is actively exploited.

## Supported versions

| Version set | Security support |
|-------------|------------------|
| Current `master` / latest `3.0.0` line | Yes, when a fix can ship without undue delay |
| Older Statistics 1.x / 2.0.x trees | Outside this repository's support |

Keep CMS Made Simple core and PHP on a supported patch level as well.

## What to protect

MAS Statistics runs inside the CMS Made Simple admin and may read visitor
records from `cms_module_stat_*` tables. Treat these as sensitive:

- Site `config.php` values, including optional MaxMind account ID and license
  key (`MAS_STATISTICS_MAXMIND_ACCOUNT_ID`, `MAS_STATISTICS_MAXMIND_LICENSE_KEY`).
- GeoIP database files, which must not be published in git.
- Admin export files (JSON, PDF, CSV) and email reports.
- CMS admin session cookies and `View Statistics` / `Administrate Statistics`
  permissions.

## In scope

- Authentication or permission bypass that exposes statistics or admin actions.
- Stored or reflected XSS in admin reports, settings, or the `{MAS_Statistics}`
  frontend output.
- SQL injection or unsafe query building against module tables.
- Path traversal, unsafe file download, or GeoIP update handling that writes
  outside the intended module paths.
- Leakage of MaxMind credentials, visitor data, or other secrets in HTML, logs,
  exports, or GitHub.

## Out of scope (typical)

- Attacks that already require CMS Made Simple super-admin or server root.
- Issues entirely inside unmodified CMS Made Simple core or PHP.
- Publishing GeoIP databases that a site operator downloaded under a third-party
  license.

## Operator guidance

- Install from this repository or a package built from it.
- Keep GeoIP databases in `modules/MAS_Statistics/geoip/` and out of git.
- Store MaxMind credentials in site `config.php` only, never in the module tree
  that is committed to GitHub.
- Grant `Administrate Statistics` only to trusted CMS administrators.
- Back up the site before upgrades.

## Incident response

1. Confirm the report privately and identify affected versions.
2. Prepare the smallest safe patch on a topic branch.
3. Release a fixed module version after review.
4. Disclose publicly only after site operators have a reasonable upgrade path.

No inventing of CVE or GHSA entries. Publish only after a fix ships.
