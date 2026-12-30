# Comparison: Forge Statistics 1.2.1.2 vs live 2.0.x

Date: 2026-12-30
Backup used as source of truth: `/home/backup/mas-statistics-20261230-2019`

## Sources

- Forge: https://dev.cmsmadesimple.org/projects/statistics , latest **1.2.1.2** (2016-06-19), marked stale
- Original package: `/home/newstargeted.com/public_html/modules/Statistics-1.2.1.2.tar.gz`
- Live tree snapshot: `/home/backup/mas-statistics-20261230-2019/module`
- Live CMS: 2.2.24, PHP 8.5.14

## Version mismatch

| Source | Version |
|---|---|
| `moduleinfo.ini` | 2.0.16 |
| `changelog.inc` / `templates/changelog.tpl` | 2.0.16 (03/06/2026) |
| `GetVersion()` fallback | 2.0.4 if ini missing |
| `cms_modules.version` | **2.0.17** |
| String `2.0.17` in module tree | **not present** |

Decision for MAS_Statistics 3.0.0:

- Treat live source as 2.0.16. There is no matching 2.0.17 changelog or code.
- The Module Manager database row is ahead of the files. That is a database-only bump.
- MAS_Statistics install/upgrade writes **3.0.0** to files and to `cms_modules`.
- Do not invent 2.0.17 release notes.

## File counts

- Original 1.2.1.2: 481 files
- Live 2.0.x tree: 655 files including `GeoLite2-City.mmdb` and `backups/`
- Import into this repo excluded `.mmdb`, `.dat`, and `backups/` (646 files)

## GeoIP

- Original: bundled `geoip/GeoIP.dat` + `geoip.inc` (legacy `.dat` API)
- Live: MaxMind GeoLite2-City `.mmdb` + `geoip2/geoip2 ~2.0` vendor tree. Lookup is hard-wired to that one file. Settings still mention the old MaxMind `.dat` URL in `$geoipurl`.
- Live `.mmdb` mtime 2026-01-20, about 63 MB. Infoskjerm also reads this file.
- `.mmdb` / `.dat` must stay out of git and release archives.

## Unchanged from original

- jqPlot chart bundle (52 files)
- country flags (244 files)
- `function.donations.php`, `function.filters.php`, `function.tracking.php`
- `searchkeywords.php`, `searchsniffer.php`, `jqplot.css`
- `lib/class.statistics_utils.php`, `numbers/digidisplayer/digidisplayer.php`

## Changed core

- `Statistics.module.php`: 2281 lines original, 3755 lines live
- Browser/OS sniffer: 111 to about 500 lines
- English lang: 644 to 941 lines
- Norwegian `nb_NO`: 596 to 661 lines
- Other lang files differ only by about 1 line (likely trailing newline)
- Original `todo.php` removed

## Original features still present

hits, days/weeks/months/years, browsers, OS, smartphones, countries, pages, referers, search, robots, visitors, resolutions, filters, limits, email reports, jqPlot/text charts, visitor tracking

## Added in 2.0.x and actually wired

- City analytics tab, GeoLite2 city/region/timezone/lat/long
- Host TLD tab (reuses referers icon)
- News analytics tab
- Export/import JSON and PDF
- CSV exporter class and `action.csvexport.php` exist, but Export/Import UI has no CSV button
- Admin pagination, mobile admin CSS
- Frontend `how="widget"`
- Keyword/referer/robot replay and rebucket tools
- IPv6 `remoteaddr` varchar(45)
- Fancy email template
- Performance indexes and throttled cleanup

## README 2.0.0 claims still missing or incomplete

- Bounce analytics tab: class exists, SQL is invalid (`value as count as visits`), live DB has only `count_bounces`
- Mobile analytics deep dive: class expects `count_mobile` / `count_desktop` / `count_tablet`; live module only records `count_smartphone`
- Visitor journey tab: class exists; `count_page_flow` is not collected; visitor track table can feed journeys
- Search keyword enhancement: keyword list exists; `cms_module_stat_keyword_pages` has 0 rows and is never written
- Custom date range filters: class exists, not wired
- Real-time dashboard: `modules/realtime/` is empty; Visitors already lists online users
- Entry/exit: Pages already shows first/last page charts; README still wants a dedicated view
- CSV export: README claims it; live UI only exports JSON and PDF
- `modules/core/ModuleLoader.php` is unused
- README still describes traits, version 2.0.0, and those missing tabs

## Live data at backup time

Counts move on a live site. Snapshot dump is the restore source.

- `cms_module_stat_data`: about 116985 rows
- visitors: about 912 rows
- visitor track: about 305584 rows
- `cms_module_stat_keyword_pages`: 0 rows
- extra counters include `count_city`, `count_region`, `count_timezone`, `count_visitor_host_tld`, `count_news_*`

## Changelog gaps

- Duplicate 2.0.8
- Missing 2.0.9 through 2.0.14
- Missing Forge 1.2.1 / 1.2.1.1 / 1.2.1.2 in live `changelog.inc`
- Original 1.2.1.2 package changelog also stops at 1.2.0, so 1.2.1.x notes were not shipped in that tarball
- README and GetVersion fallback (`2.0.4`) are stale

## Other cleanup items

- `utf8_encode()` still used for search keywords
- install/upgrade hardcode `chown newst3922`
- Pages icon `title="c"`
- Host TLD has no dedicated icon
- Mobile admin CSS exists, but NewsTargeted admin theme `table.pagetable td { max-width: 30px }` crushes titles on phone width

## Templates containing `{Statistics}`

Filesystem:

- `admin/audit-statistics-coverage.php`
- `assets/module_custom/MarqueePageMaster-from-db.tpl`
- `assets/module_custom/MarqueePageMaster.tpl`
- `assets/templates/MarqueePageMaster.102.tpl`
- `assets/templates/MarqueePageMaster.102.db.bak-20261118-sidebar.tpl`

Database `cms_layout_templates`:

- 102 MarqueePageMaster
- 79 NewsTargeted_master
- 81 NewsTargeted_home
- 134 marquee_block
- 145 NewsTargeted Modern
- 150 default

## Recommended next steps (implemented in MAS_Statistics 3.0.0)

1. Fork as MAS_Statistics, keep credits and changelog history
2. Free GeoIP stack: GeoLite2 MMDB, DB-IP Lite MMDB, legacy `.dat`
3. Stale GeoIP banner after 1 year from build/posted date
4. Finish README analytics tabs and CSV export
5. Responsive admin for all screens
6. Forge-style xml / zip / tar.gz
7. NewsTargeted cutover that keeps `cms_module_stat_*` data and retags `{Statistics}` to `{MAS_Statistics}`

## Credits

Original author: Morten Poulsen. Later NewsTargeted / master3395 work. GPL notices stay.
