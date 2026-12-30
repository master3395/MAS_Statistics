<style>
  .changelog-content p { font-weight: normal !important; }
  .changelog-content p strong { font-weight: bold !important; }
</style>
<ul class="changelog-content">
<li style="margin-bottom: 20px;">
  <p><strong>Version: 3.0.0</strong> <span style="font-weight: normal;">(30.12.2026)</span></p>
  <p><strong>MAS_Statistics fork</strong></p>
  <ul>
    <li>Forked from live Statistics 2.0.x as <code>MAS_Statistics</code>. Frontend tag is <code>{MAS_Statistics}</code>. Original author credit remains Morten Poulsen.</li>
    <li>Reuses <code>cms_module_stat_*</code> tables and copies <code>Statistics_*</code> preferences on install so history is kept. Uninstall does not drop those tables while the legacy Statistics module is still installed.</li>
    <li>Free GeoIP stack: MaxMind GeoLite2 City/Country MMDB, optional DB-IP Lite MMDB, and legacy GeoIP.dat. Stale-database banner when the posted/build date is older than one year. Databases are never packaged.</li>
    <li>Shipped Bounce, Mobile, Journey, Keyword pages, Entry/Exit, Realtime, date-range summary, and CSV export.</li>
    <li>Admin CSS overrides theme <code>max-width</code> so titles and tables stay readable on phone, tablet, desktop, and a narrow admin column.</li>
    <li>Admin icon grid wraps inside the content column so Bounce, Mobile, Journey, Keyword pages, Entry/Exit, Realtime, and Resolutions stay reachable.</li>
    <li>Visitor Journey samples recent multi-page visits instead of the oldest one-page track rows.</li>
    <li>Search keywords use <code>mb_convert_encoding</code> instead of deprecated <code>utf8_encode()</code>.</li>
    <li>Install/upgrade no longer hardcode a host Unix user for <code>chown</code>.</li>
    <li>Module Manager Help and About use the same tabbed layout as other MAS modules (General, Configuration, GeoIP, Analytics, Troubleshooting; Module, Compatibility, Summary, Change log).</li>
    <li>Coverage audit finds the CMSMS bootstrap from the module admin folder and still reads CMSMS 2.2 layout templates.</li>
  </ul>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 2.0.17</strong> <span style="font-weight: normal;">(30.12.2026)</span></p>
  <p><strong>Database version stamp</strong></p>
  <ul>
    <li>Live <code>cms_modules.version</code> was 2.0.17 while module files and changelog remained 2.0.16. MAS_Statistics 3.0.0 continues from that state.</li>
  </ul>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 2.0.16</strong> <span style="font-weight: normal;">(03/06/2026)</span></p>
  <p><strong>Module Manager and visitor IP fixes</strong></p>
  <ul>
    <li>Changelog for Module Manager scans reads <code>changelog.inc</code> without heavy Smarty (faster installed-modules list).</li>
    <li>Visitor <code>remoteaddr</code> column widened to 45 chars (IPv6); half-IP mode no longer calls <code>exit</code> on IPv6.</li>
  </ul>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 2.0.15</strong> <span style="font-weight: normal;">(03/06/2026)</span></p>
  <p><strong>Host TLD tab, dual country tracking, referer retention</strong></p>
  <ul>
    <li>Fixed <em>Host TLD</em> admin icon opening Summary instead of the Host TLD chart (router + jqplot chart type).</li>
    <li>New visits with GeoIP enabled now record GeoIP in <em>Countries</em> and reverse-DNS host TLD in <em>Host TLD</em> (<code>count_visitor_host_tld</code>).</li>
    <li>Referer expiry <em>Never</em> no longer deletes referers on cleanup; Limits adds two- and three-year options.</li>
  </ul>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 2.0.9-2.0.14</strong> <span style="font-weight: normal;">(unreleased)</span></p>
  <p><strong>No published notes</strong></p>
  <ul>
    <li>No changelog entries or file stamps were found for 2.0.9 through 2.0.14.</li>
  </ul>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 2.0.8</strong> <span style="font-weight: normal;">(20.05.2026)</span></p>
  <p><strong>News tab pagination</strong></p>
  <ul>
    <li>Admin <em>News</em> tab: paginated top articles list using the shared <em>Results per page</em> control (same as Days, Browsers, etc.).</li>
    <li>SQL <code>LIMIT</code> offset for article rows; batched News title lookups per page for faster loads.</li>
  </ul>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 2.0.7</strong> <span style="font-weight: normal;">(20.05.2026)</span></p>
  <p><strong>Admin layout fix</strong></p>
  <ul>
    <li>Fixed smushed stat tables: desktop keeps normal 3-column layout with a 600px data table; stacked layout only below 900px.</li>
  </ul>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 2.0.6</strong> <span style="font-weight: normal;">(20.05.2026)</span></p>
  <p><strong>Mobile-friendly admin</strong></p>
  <ul>
    <li>Responsive CSS for module tabs, icon grid, data tables, charts, and settings forms (<code>assets/css/statistics-admin-mobile.css</code>).</li>
    <li>Horizontal scroll on wide tables; stacked layout on narrow screens.</li>
  </ul>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 2.0.5</strong> <span style="font-weight: normal;">(20.05.2026)</span></p>
  <p><strong>News analytics tab and URL tracking</strong></p>
  <ul>
    <li>Admin <em>News</em> tab: top articles, news URLs, tag filters, index views (counters <code>count_news_article</code>, <code>count_news_article_path</code>, <code>count_news_index</code>, <code>count_news_tag</code>).</li>
    <li><code>GetCurrentURL()</code> uses <code>REQUEST_URI</code> path so pretty URLs (e.g. <code>/news/3750/212/slug</code>) are counted correctly when <em>Count URL access</em> is enabled.</li>
    <li>Frontend hits recorded from <code>InsertVisitor</code>, <code>UpdateVisitor</code>, and <code>DoComplete</code> (once per request).</li>
    <li>Audit script: <code>admin/audit-statistics-coverage.php</code> lists active pages whose layout chain lacks <code>{Statistics}</code>.</li>
  </ul>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 2.0.4</strong> <span style="font-weight: normal;">(08.04.2026)</span></p>
  <p><strong>Security and admin hardening</strong></p>
  <ul>
    <li>Debug log is safe-by-default for public traffic: optional separate preference to include frontend requests; admin debug tab remains gated.</li>
    <li>Failed debug-log DB writes are no longer echoed; errors go to the server log and the Admin audit log once per request where applicable.</li>
    <li><code>GetValues()</code>: allowed sort columns and capped limit to reduce misuse.</li>
    <li>Import: maximum upload size guard, row shape validation with skips/warnings, import failures recorded in the Admin audit log.</li>
    <li>CSV export now requires <em>Administrate Statistics</em> (users with view-only access no longer get raw CSV export).</li>
    <li>Statistics actions include a CMS bootstrap guard; deprecated <code>strftime</code> usage removed from relevant code paths.</li>
  </ul>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 2.0.3</strong> <span style="font-weight: normal;">(07.04.2026)</span></p>
  <p><strong>Admin pagination, dual email reports, About/widgets</strong></p>
  <p><strong>Admin statistics pagination</strong></p>
  <ul>
    <li>Shared <em>Results per page</em> control (All, 5, 10, 15, 30, 50, 100; default 10) on the Statistics tab; one choice applies to all sub-views (Days, Browsers, Visitors, etc.).</li>
    <li>Tables built with <code>ShowSomeChart</code> paginate row markup; visitor lists paginate within the existing Limits cap.</li>
    <li>New action <code>savestatpagination</code>; preference <code>admin_stat_per_page</code>.</li>
  </ul>
  <p><strong>Dual email report designs</strong></p>
  <ul>
    <li>Settings: <em>Email report design</em> - choose <strong>Classic</strong> (original table email) or <strong>Fancy</strong> (styled HTML).</li>
    <li>Templates tab: separate editable <em>Fancy email template</em> with save/reset; classic <em>Email template</em> unchanged.</li>
    <li>Shipped default: <code>modules/MAS_Statistics/templates/defaultemail_fancy.tpl</code>; preference <code>emailtemplate_fancy</code> seeded on install/upgrade when empty.</li>
    <li>Scheduled/test emails use the selected design; Smarty variables are the same as the classic template.</li>
  </ul>
  <p><strong>About page, donut widget, reliable widget compile</strong></p>
  <ul>
    <li>Module Manager About (local): shows declared PHP support (7.4-8.6) and this server&apos;s <code>PHP_VERSION</code>.</li>
    <li><code>style="donut"</code>: ring drawn with CSS <code>conic-gradient</code> (no SVG), so filters that strip <code>&lt;svg&gt;</code> no longer reduce output to plain text.</li>
    <li>Widget fragments compiled with <code>ProcessTemplateFromData</code> from <code>modules/MAS_Statistics/templates/*.tpl</code>; <code>stmod_*</code> Smarty assigns cleared after each widget.</li>
    <li>MAMS Protected Content: frontend view allowed for CMS users with <em>Manage All Content</em> (preview).</li>
  </ul>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 2.0.2</strong> <span style="font-weight: normal;">(06.04.2026)</span></p>
  <p><strong>Visitors tab, frontend widgets, chart styles, template paths</strong></p>
  <ul>
    <li>Admin <em>Visitors</em>: configurable row cap (Limits), narrow <code>SELECT</code> columns, <code>LIMIT</code> + stable order, no <code>RecordCount()</code> before fetch; skip redundant <code>CleanVisitors()</code> when admin cleanup ran within the last 120 seconds.</li>
    <li>Frontend: throttle <code>CleanVisitors</code>/<code>CleanReferers</code> on new sessions (preference in Limits, minimum 30s).</li>
    <li><code>CleanVisitors</code>: batched <code>AddToValue</code> for last-page and bounce counters after removed rows.</li>
    <li><code>GetVersion()</code> reads <code>moduleinfo.ini</code> (cached); single source of truth for Module Manager.</li>
    <li>Frontend tag: <code>how="widget"</code> with styles badge, pill, card, statrow, progress, donut, hbar, plain, toplist; scoped CSS + optional count-up under <code>assets/</code>. Widget <code>*.tpl</code> live under <code>modules/MAS_Statistics/templates/</code> (no <code>/</code> in Smarty <code>module_file_tpl</code> names).</li>
    <li><code>AddToValue()</code>: corrected SQL parameter order for increments.</li>
    <li><code>Execute()</code>: fixed one-shot-per-request logic (broken static assignment).</li>
    <li>Help (EN/NO) updated for widget parameters and chart styles.</li>
  </ul>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 2.0.1</strong> <span style="font-weight: normal;">(18.12.2025)</span></p>
  <p><strong>Performance, database, and Module Manager compatibility</strong></p>
  <ul>
    <li>Admin Statistics screen: throttled visitor/referrer cleanup (reduces repeated heavy work on every tab load).</li>
    <li>Visitor cleanup processes expired rows in bounded batches per request instead of scanning unbounded result sets.</li>
    <li>Referrer expiry uses batched deletes instead of per-row deletes.</li>
    <li>Summary &ldquo;currently active&rdquo; and related counts use <code>COUNT(*)</code> instead of loading all matching rows for <code>RecordCount()</code>.</li>
    <li>New database indexes (on upgrade/install): <code>idx_stat_visitors_lastseen</code> on visitor last-seen timestamps, <code>idx_stat_data_name_value</code> on counter name/value for faster top-value lookups.</li>
    <li><code>GetVersion()</code> aligned with <code>moduleinfo.ini</code> so CMSMS Module Manager correctly offers upgrades when the module PHP file is newer than the INI.</li>
    <li>Changelog and module Help updated (English and Norwegian quick-reference strings) for the <code>how</code> parameter and visible vs invisible tags.</li>
  </ul>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 2.0.0</strong> <span style="font-weight: normal;">(15.03.2025)</span></p>
  <p><strong>Major Update - Enhanced Geolocation & Advanced Analytics</strong></p>
  <p style="font-weight: normal;">Upgraded to MaxMind GeoLite2-City database with GeoIP2 PHP library for accurate city-level geolocation</p>
  <p>Added comprehensive city, region, and timezone tracking with latitude/longitude coordinates</p>
  <p>Implemented advanced analytics features including:</p>
  <ul>
    <li>City-Level Geographic Analytics with interactive mapping data and graphic charts (matching Pages format)</li>
    <li>Mobile Analytics Deep Dive (device type, tablet detection)</li>
    <li>Visitor Journey Visualization with page flow tracking</li>
    <li>Search Keywords Enhancement with page-level tracking</li>
    <li>Custom Date Range Filters for flexible reporting</li>
  </ul>
  <p><strong>New Features & Enhancements:</strong></p>
  <ul>
    <li>Enhanced browser and OS detection - Added support for Android 15/16, iOS 18/26.0.1/26.1, and expanded smartphone device detection</li>
    <li>Comprehensive search engine detection - Added 13+ modern search engines including Bing, DuckDuckGo, Baidu, Yandex, Ask, Ecosia, Startpage, Qwant, Swisscows, AOL, Naver, Seznam, and MetaGer</li>
    <li>City Analytics as dedicated tab - Added new "City" tab with distinct icon, displaying Top Cities, Top Regions/States, and Visitor Time Zones with graphic charts</li>
    <li>Visitor Time Zones column - Added timezone display in "Currently online visitors" table</li>
    <li>Statistics Export/Import - Complete data export/import functionality for server migration and backups (JSON format with intelligent merging)</li>
    <li>PDF Report Generation - Professional PDF reports with comprehensive statistics including summary cards, top countries/pages/browsers/OS, time period overview, and calculated metrics (bounce rate, average pages per visit). Reports open in new window optimized for printing or saving as PDF</li>
    <li>Pie chart visualization option - Added toggle in Visuals settings to display categorical data as pie charts or bar charts</li>
    <li>Improved referrer filtering - Enhanced validation to filter invalid referrers (protocol-only URLs) and added optional setting to filter internal referrers</li>
    <li>CodeMirror integration - Added syntax-highlighted code editor for template customization</li>
  </ul>
    <p><strong>Interface Improvements:</strong></p>
  <ul>
    <li>Reorganized icon navigation - "Time of day" icon moved to appear after "Years"</li>
    <li>Chart display improvements - Point labels on Years chart only, improved spacing and readability for Days chart</li>
    <li>Added 100+ missing country/network language strings for proper display (data centers, TLDs, network identifiers)</li>
  </ul>
  <p>Modularized codebase with PHP traits for better maintainability (9 trait files, all under 500 lines)</p>
  <p>Added direct download link to MaxMind GeoLite2 database in settings</p>
  <p>Preserved statistics when changing country detection method (no more data loss)</p>
  <p>Improved database schema with automatic column creation on install/upgrade</p>
  <p>Enhanced security with modern PHP 7.4-8.6 compatibility</p>
  <p>All modules are fully compatible with Apache, OpenLiteSpeed, and LiteSpeed Enterprise</p>
  <p>Updated module help documentation with mobile-friendly design and improved formatting</p>
  <p>Comprehensive documentation added for all new features</p>
  <p style="font-weight: normal;"><em>This update was developed with contributions and testing from <a href="https://dev.cmsmadesimple.org/users/master3395" target="_blank">NewsTargeted.com</a></em></p>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 1.2.1.2</strong> <span style="font-weight: normal;">(19.06.2016)</span> <span style="font-weight: normal; font-size: 0.92em;">(Forge)</span></p>
  <p>Minor typo fix. Stability release.</p>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 1.2.1.1</strong> <span style="font-weight: normal;">(18.06.2016)</span> <span style="font-weight: normal; font-size: 0.92em;">(Forge)</span></p>
  <p>Minor fixes to email notifications. Stability release.</p>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 1.2.1</strong> <span style="font-weight: normal;">(17.06.2016)</span> <span style="font-weight: normal; font-size: 0.92em;">(Forge)</span></p>
  <p>Minor fixes; fixed email functionality in CMSMS 2.x context. Bug fix release.</p>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 1.2.0</strong> <span style="font-weight: normal;">(14.06.2016)</span> <span style="font-weight: normal; font-size: 0.92em;">(Forge: Statistics 1.2)</span></p>
  <p>Prepared for cmsms 1.11-series</p>
  <p>Fixed some stupid logic resulting in no emails sent under some circumstances</p>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 1.1.3</strong> <span style="font-weight: normal;">(21.02.2011)</span> <span style="font-weight: normal; font-size: 0.92em;">(Forge)</span></p>
  <p>Fixed a wrong SQL statement bug #6120</p>
  <p>Made the choice of submenu a setting</p>
</li>
<li style="margin-bottom: 20px;">
  <p><strong>Version: 1.1.2</strong> <span style="font-weight: normal;">(16.02.2011)</span> <span style="font-weight: normal; font-size: 0.92em;">(Forge)</span></p>
  <p>Fixed a space outside php in en_US.php causing header problems</p>
  <p>Fixed a root_path which should be root_url #6109</p>
</li>
  <li style="margin-bottom: 20px;">
    <p><strong>Version: 1.1.1</strong> <span style="font-weight: normal;">(12.02.2011)</span> <span style="font-weight: normal; font-size: 0.92em;">(Forge)</span></p>
    <p>Added SymbianOS to smartphone detection</p>
    <p>Added referrer saving on single visitors</p>
    <p>Now supports sending regular email to multiple adresses</p>
    <p>Moved statistics to Site Admin-menu... makes more sense...</p>
    <p>Fixed a path-issue bug #6105, thanks to springercreative</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p><strong>Version: 1.1.0</strong> <span style="font-weight: normal;">(15.11.2010)</span> <span style="font-weight: normal; font-size: 0.92em;">(Forge)</span></p>
    <p>Rewrote to use preg_match instead of depreciated eregi</p>
    <p>Added Smartphone-detection</p>
    <p>Added Bounce-detection</p>
    <p>Added multiple icon themes</p>
  </li>
<li style="margin-bottom: 20px;">
    <p>Version: 1.0.2 (25.04.2010) <span style="font-size: 0.92em;">(between Forge 1.0.1 and 1.1.0)</span></p>
    <p>Removed some potential warnings when starting to use stats for the first time</p>
    <p>Fixed some potention eregi-errors on visitor/referer-filtering</p>
</li>
<li style="margin-bottom: 20px;">
    <p>Version: 1.0.1 (14.04.2010) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Fixed broken statistics when user did not have permission to adminsitrate settings</p>
    <p>Fixed a strange occurence of double dots in TLD's</p>
</li>
<li style="margin-bottom: 20px;">
    <p>Version: 1.0 (08.04.2010) <span style="font-size: 0.92em;">(Forge: 1.0.0)</span></p>
    <p>Lots of cleaning up after pChart-crap</p>
    <p>Tweeks to the jqPlot-stuff</p>    
</li>
<li style="margin-bottom: 20px;">
    <p>Version: 1.0rc2 (28.03.2010) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Lots of cleaning up after pChart-crap</p>
    <p>Implemented jqPlot-charts (yes, I know rc's are not the place for new features, but...</p>
    <p>Implemented graphical numbers output. Very simple for now.</p>
    <p>total hits are now default when output is selected</p>
    <p>Fixed donations tab</p>
</li>
<li style="margin-bottom: 20px;">
    <p>Version: 1.0rc1 (07.03.2010) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Added options not to record and store IP-addresses</p>
    <p>Disabledd pChart's, not working properly</p>
    <p>Cleaned up stuff</p>
</li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.9.9 (15.01.2010) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>this is 1.0-pre</p>
    <p>switched order in browser-sniffing so that chrome, doubling id's as safari, is recognized as chrome first</p>
    <p>fixed IE8 identifyeing as IE6</p>
    <p>Added donationstab</p>
</li>
<li style="margin-bottom: 20px;">
    <p>Version: 0.9.3 (11.06.2009) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Added showing which visitor is being tracked in tracking-details</p>
    <p>Finally implemented sending emails with stats</p>
    <p>Cosmetic changes in admin</p>
    <p>Changed delimiter in keywords from ; to | to allow &-style entities</p>
    <p>Added a limit to searchwords</p>

  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.9.2 (19.04.2009) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Fixed a lot of pChart bugs</p>
    <p>Fixed referer filtering bugs</p>
    <p>Added an option whether to gather complete url-statistics</p>
    <p>Added an option whether to register single keywords or combination of the</p>
    <p>Added an option to do string replacements within keywords</p>
    <p>Added levelling of log event (probably also used in a place or 2)</p>
    <p>Reorganized settings into settings and visuals and templates</p>
    <p>Probably other stuff I forgot and which hopefully didn't break anything...</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.9.1 (10.01.2009) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Did new what-parameter, thispageviews showing the viewings of the current page</p>
    <p>Fixed giant geoip-errormessage bug</p>
    <p>Implemented an option to automagically detect admins IP's and ignore them</p>
    <p>Implemented gathering stats about robots, and made the list of robots configurable</p>
    <p>Implemented actual visitor tracking through pages</p>
    <p>Now supports the nice pChart-system for relevant charts. Work-in-progress!</p>
    <p>Now stays on the selected stat-type when saving settings etc.</p>
    <p>Many, many smaller fixes and cosmetic changes</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.9.0 (20.12.2008) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Fixed host-filter so it's now actually doing substring-matching, not wildcardmatching, as the doc says</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.9.0b2 (06.10.2008) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Added showing the current visitor IP when called</p>
    <p>Prevented multiple calls to the module from generation multiple view counts</p>
    <p>Implemented country detection by geoIP-data</p>
    <p>Reorganized admin section into multiple tabs</p>
    <p>Removed the how-parameter</p>
    <p>Added translatable countrynames and flags</p>
    <p>Added small iconversions, and different icons for dates</p>
  </li>

  <li style="margin-bottom: 20px;">
    <p>Version: 0.9.0b1 (27.09.2008) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Sanitation of a lot of queries</p>
    <p>Completely revamping visual layout, with graphical bars, icons</p>
    <p>Seperated pages to avoid major overhead when loaden fronpage</p>
    <p>Improved compatibility with PostGreSQL</p>
    <p>Rewrote browser and OS-detection schemes</p>
    <p>Now allows a list of referers to ignore</p>
    <p>Numerous fixes and optimizations</p>
  </li>

  <li style="margin-bottom: 20px;">
    <p>Version: 0.8.0 (12.09.2008) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>0.8.0-final as no bugs have been reported for some time</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.8.0b9 (14.03.2008) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Revised toppages-template to using cms_selflink</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.8.0b8 (12.03.2008) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Fixed saving ignorepages, really goodbye google-bot</p>
    <p>Implemented a customizable template for topX-list</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.8.0b8 (12.03.2008) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Fixed saving ignorepages, really goodbye google-bot</p>
    <p>Implemented a customizable template for topX-list</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.8.0b7 (27.02.2008) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Implemented ignoring visitors based on hostname, goodbye google-bot</p>
    <p>Made ignore-ips wildcard-aware</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.8.0b6 (12.02.2008) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Rewrote lastreset to use strftime syntax as date cannot be localized</p>
    <p>Fixed a php5 warning</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.8.0b5 (08.02.2008) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Added code to show last reset of stat data</p>
    <p>Implemented ip/host-lookup caching as multiple gethostbyaddr-calls can get slow.</p>
    <p>Prevented js-inserts for visitors who were ignored</p>
    <p>Fixed disabling JS-detections, thanks Chris</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.8.0b4 (01.02.2008) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Removed some debugging code</p>
    <p>Implemented ip/host-lookup caching as multiple gethostbyaddr-calls can get slow.</p>
    <p>Prevented js-inserts for visitors who were ignored</p>
  </li>

  <li style="margin-bottom: 20px;">
    <p>Version: 0.8.0b3 <span style="font-size: 0.92em;">(release date not listed on <a href="https://dev.cmsmadesimple.org/project/files/58" target="_blank" rel="noopener noreferrer">Forge</a>)</span></p>
    <p>Several bugfixes</p>
    <p>Implemented online, active and toppages as what-to-show's</p>
    <p>Added parameter-filtering and registered as plugin</p>
  </li>

  <li style="margin-bottom: 20px;">
    <p>Version: 0.8.0b2 (12.12.2007) <span style="font-size: 0.92em;">(Forge)</span></p>
    <p>Fixed the bug causing content page list to break. Thanks a million Chris!</p>
    <p>Added detection and presentation of clients screen-resolution (optional as it inserts javascript-code)</p>
    <p>Optimized a couple of sql-statements away</p>
    <p>Added expirytime for things like referrers</p>
    <p>Tried to sanitize referrer statistics</p>
    <p>Bugfixes</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.8.0b1 <span style="font-size: 0.92em;">(release date not listed on <a href="https://dev.cmsmadesimple.org/project/files/58" target="_blank" rel="noopener noreferrer">Forge</a>)</span></p>
    <p>Wow, the changelist is almost too long to mention. Almost every part touched for more modern module-building. Apart from actually working, which it did not earlier, logging has been fixed, code optimized and simplified.</p>
    <p>Did I mention numerous bugfixes and cosmetic fixes</p>
    <p>Text and Gfx charts works now</p>
    <p>Flash charts added, but not displaying actual data, that's for 0.8.1</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.7.0 <span style="font-size: 0.92em;">(not listed on <a href="https://dev.cmsmadesimple.org/project/files/58" target="_blank" rel="noopener noreferrer">Forge</a> file list)</span></p>
    <p>Optimized memory usage by getting a db-reference</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.6.2 <span style="font-size: 0.92em;">(not listed on Forge)</span></p>
    <p><b>Jan's improvements:</b></p>
    <p>Added stats for referrer urls</p>
    <p>Added stats for search engines and keywords (for a few search engines)</p>
    <p>Added IP addresses to ignore (your own IP address is added by default at installation)</p>
    <p>Corrected default values for activelimit and visitorlimit at installation</p>
    <p><b>My fixes:</b></p>
    <p>Fixed showing pages with no titles</p>
    <p>Fixed a stupid bug with a &lt; sign which should be a &gt;</p>
    <p>Fixed showing online visitors (active limit is saved in seconds, not minutes)</p>
    <p>No longer counts "" as a country</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.6.1 <span style="font-size: 0.92em;">(not listed on Forge)</span></p>
    <p>Fixed some AdoDBlite stuff, seems RowCount is not equal to RecordCount in AdoDBlite...</p>
    <p>Added statistics gathering and presentation of CMSMS-pages. Makes you see which parts of your site is most popular, and what subpage other pages links to etc.</p>
    <p>Cleaned up translations and some other stuff</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.6.0 (or 0.5.2 in Frank's version) <span style="font-size: 0.92em;">(not listed on Forge)</span></p>
    <p>Franks contributions</p>
    <p>Fixed bug that makes website not working properly</p>
    <p>Moved some more phrases in the language file</p>
    <p>Completed showing hits per year, browsers, countries, settings for all show functions</p>
    <p>Changed date format in db to sort data easier for output</p>
    <p>Changed show functions to work with settings</p>
    <br/>
    <p>todo: session_id doesn't work all the time, problem with cmsms?</p>
    <p>      add average hour page and average weekday page</p>
    <br/>
    <p>Mortens contributions</p>
    <p>Mostly integrating Frank's changes with the small changes I had already done</p>
    <p></p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.5.1 <span style="font-size: 0.92em;">(not listed on Forge)</span></p>
    <p>Fixed numerous braindead bugs</p>
    <p>Added reset of statistics to settings</p>
    <p>Made settings actually configurable</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.5.0 <span style="font-size: 0.92em;">(not listed on Forge)</span></p>
    <p>Fixed a really serious bug in statistics gathering... Please uninstall and reinstall for a cleaner DB! sorry...</p>
    <p>Added administration of stat-options. Some at least, more are coming</p>
    <p>Fixed some other bugs concerning missing cms_db_prefix\'es</p>
    <p>Dramatically reduced number of queries needed to gather statistics data.</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.4.0 <span style="font-size: 0.92em;">(not listed on Forge)</span></p>
    <p>Fixed showing of the counter. More 0.9.0-api-stuff.</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.3.2 <span style="font-size: 0.92em;">(not listed on Forge)</span></p>
    <p>Worked a bit on the tabbed showing of the stats</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.3.1 <span style="font-size: 0.92em;">(not listed on Forge)</span></p>
    <p>Ported to module-API 0.9.0</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.2 <span style="font-size: 0.92em;">(not listed on Forge)</span></p>
    <p>Now presenting statistics for days, weeks and online visitors. And gathering data about which countries a visitor comes from.</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.1a <span style="font-size: 0.92em;">(not listed on Forge)</span></p>
    <p>Just fixed some ugly notices</p>
  </li>
  <li style="margin-bottom: 20px;">
    <p>Version: 0.1 <span style="font-size: 0.92em;">(not listed on Forge)</span></p>
    <p>Initial release - data is collected, but only summary is presented by now. The others will follow...</p>
  </li>
</ul>

