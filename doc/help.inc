<h3>MAS Statistics</h3>
<p>This module records visits, referrers, and optional GeoIP-enriched location and device data for your CMS Made Simple site. It is a fork of the Statistics module. Original author: Morten Poulsen. Frontend tag: <code>{MAS_Statistics}</code>.</p>
<p>Open Help in the Module Manager for tabbed documentation: General, Configuration, GeoIP, Analytics, and Troubleshooting.</p>
<h3>Administrator</h3>
<p>Use <strong>MAS Statistics</strong> in the admin to view reports, configure tracking limits, filters, email reports, and templates. Administrative tasks require the <em>Administrate Statistics</em> permission; viewing requires <em>View Statistics</em>.</p>
<h3>Frontend</h3>
<p>Place <code>{MAS_Statistics}</code> in your template to record page views. Default <code>how="dont"</code> tracks without printing. Visible output uses <code>how="text"</code>, <code>how="gfx"</code>, or <code>how="widget"</code> with <code>what</code>, <code>style</code>, <code>label</code>, <code>theme</code>, <code>animate</code>, and <code>max</code>.</p>
<h3>GeoIP</h3>
<p>Country and city lookups can use MaxMind GeoLite2 City or Country MMDB, DB-IP City Lite or Country Lite MMDB, or a legacy <code>GeoIP.dat</code> / <code>GeoLiteCity.dat</code> file already on disk. Place the file under <code>geoip/</code>. Do not redistribute MaxMind or DB-IP databases.</p>
<p>This product includes GeoLite2 data created by MaxMind, available from <a href="https://www.maxmind.com">https://www.maxmind.com</a>. When a DB-IP Lite database is used, include attribution from <a href="https://db-ip.com">https://db-ip.com</a>.</p>
<p>Optional MaxMind downloads read <code>MAS_STATISTICS_MAXMIND_ACCOUNT_ID</code> and <code>MAS_STATISTICS_MAXMIND_LICENSE_KEY</code> from site <code>config.php</code> only. If the active database posted/build date is older than one year, admin pages show a stale-database notice.</p>
<h3>Analytics tabs</h3>
<p>Besides the classic hit, browser, OS, country, page, referrer, search, robot, and visitor views, this module ships Bounce, Mobile, Journey, Keyword pages, Entry/Exit, Realtime, News, City (when a city database is loaded), a date-range summary from dated day counters, and CSV export.</p>
