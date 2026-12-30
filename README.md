# MAS Statistics 3.0.0 for CMS Made Simple

Visitor analytics module for CMS Made Simple 2.2. Fork of the Statistics module. Original author: Morten Poulsen.

## Features

- Hits, pageviews, days, weeks, months, years
- Browsers, operating systems, smartphones, screen resolutions
- Countries, Host TLD, city/region/timezone when a city-capable GeoIP database is loaded
- Pages, first/last pages, dedicated Entry/Exit view
- Referrers, search engines, keywords, keyword-to-page correlation
- Robots, visitors, realtime online dashboard
- Bounce analytics, mobile device split, visitor journey paths
- News analytics, JSON/PDF/CSV export, fancy email reports
- Date-range summary from dated day counters
- Frontend `{MAS_Statistics}` tag and widgets

## Requirements

- CMS Made Simple 2.2.0 or higher
- PHP 7.4 through 8.6 with `mbstring`
- MySQL 5.7+ or MariaDB 10.2+
- Apache, LiteSpeed, or OpenLiteSpeed

## GeoIP

Databases are not included. Supported files in `modules/MAS_Statistics/geoip/`, in this order:

1. `GeoLite2-City.mmdb`
2. `GeoLite2-Country.mmdb`
3. `dbip-city-lite.mmdb`
4. `dbip-country-lite.mmdb`
5. `GeoIP.dat`
6. `GeoLiteCity.dat`

MaxMind GeoLite2 needs a free MaxMind account. Optional automatic download uses `MAS_STATISTICS_MAXMIND_ACCOUNT_ID` and `MAS_STATISTICS_MAXMIND_LICENSE_KEY` in site `config.php` only. DB-IP Lite can be downloaded from Settings without a MaxMind account. Legacy `.dat` files work if you already have them.

This product includes GeoLite2 data created by MaxMind, available from https://www.maxmind.com. When a DB-IP Lite database is used, include DB-IP attribution from https://db-ip.com.

If the active database posted/build date is older than one year, admin pages show a notice. Settings always show the exact database date.

## Install

1. Upload the module with Module Manager, or extract the archive to `modules/MAS_Statistics`.
2. Install the module.
3. Place `{MAS_Statistics}` on frontend templates.
4. Grant `View Statistics` and `Administrate Statistics`.
5. Add a GeoIP database if you want country or city data.

Installing beside the previous Statistics module reuses `cms_module_stat_*` tables and copies `Statistics_*` preferences. Uninstalling MAS Statistics does not drop those tables while Statistics is still installed.

## Permissions

- **View Statistics**: view reports
- **Administrate Statistics**: settings, reset, import/export, GeoIP updates

## Credits

- Original Statistics module by Morten Poulsen
- Later NewsTargeted maintenance and this MAS_Statistics fork
- MaxMind GeoLite2
- DB-IP Lite
- CMS Made Simple

## Community

- [Code of conduct](CODE_OF_CONDUCT.md)
- [Contributing](CONTRIBUTING.md)
- [Security policy](SECURITY.md)
- Support: [https://newstargeted.com](https://newstargeted.com) and `info@newstargeted.com`

## License

This repository is distributed under the GNU General Public License version 3. See [LICENSE](LICENSE).

Original Statistics module files keep their existing GPL notices: GNU General Public License version 2 or later. Original author: Morten Poulsen. See also [doc/LICENSE](doc/LICENSE).
