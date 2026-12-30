<?php
/**
 * MAS_Statistics analytics views added in 3.0.0.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

trait MAS_Statistics_Trait_10
{
  function ShowGeoIpBanner()
  {
    require_once MAS_STATISTICS_ROOT . '/lib/class.mas_statistics_geoip.php';
    $status = MAS_Statistics_GeoIP::status();
    $settings = '';
    if (!empty($this->adminStatsNavId)) {
      $settings = $this->CreateLink((int) $this->adminStatsNavId, 'defaultadmin', (int) $this->adminStatsNavReturnId, '', array('activetab' => 'settings'), '', true);
    }
    if (empty($status['present'])) {
      echo '<div class="mas-stat-banner mas-stat-banner-warn">' . htmlspecialchars($this->Lang('geoip_missing_banner'), ENT_QUOTES, 'UTF-8');
      if ($settings !== '') {
        echo ' <a href="' . htmlspecialchars($settings, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($this->Lang('settings'), ENT_QUOTES, 'UTF-8') . '</a>';
      }
      echo '</div>';
      return;
    }
    if (!empty($status['stale'])) {
      $msg = sprintf(
        $this->Lang('geoip_stale_banner'),
        $status['name'],
        $status['built_iso'] !== '' ? $status['built_iso'] : $this->Lang('unknown'),
        (int) $status['age_days']
      );
      echo '<div class="mas-stat-banner mas-stat-banner-warn">' . $msg;
      if ($settings !== '') {
        echo ' <a href="' . htmlspecialchars($settings, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($this->Lang('settings'), ENT_QUOTES, 'UTF-8') . '</a>';
      }
      echo '</div>';
    }
  }

  function ShowBounceAnalytics()
  {
    require_once MAS_STATISTICS_ROOT . '/modules/analytics/BounceAnalytics.php';
    $mod = new StatisticsBounceAnalytics($this);
    echo '<h2>' . htmlspecialchars($this->Lang('bounceanalytics'), ENT_QUOTES, 'UTF-8') . '</h2>';
    echo '<p>' . htmlspecialchars($this->Lang('bounceanalytics_help'), ENT_QUOTES, 'UTF-8') . '</p>';
    $rate = $mod->getOverallBounceRate();
    echo '<p><strong>' . htmlspecialchars($this->Lang('bouncerate'), ENT_QUOTES, 'UTF-8') . ':</strong> ' . htmlspecialchars((string) $rate, ENT_QUOTES, 'UTF-8') . '%</p>';
    echo '<h3>' . htmlspecialchars($this->Lang('pages'), ENT_QUOTES, 'UTF-8') . '</h3>';
    $this->renderSimpleTable(
      array($this->Lang('pages'), $this->Lang('Hits'), $this->Lang('bounces'), $this->Lang('bouncerate')),
      $mod->getBounceRateByPage(50),
      array('page', 'visits', 'bounces', 'bounce_rate')
    );
    echo '<h3>' . htmlspecialchars($this->Lang('referers'), ENT_QUOTES, 'UTF-8') . '</h3>';
    $this->renderSimpleTable(
      array($this->Lang('referers'), $this->Lang('Hits'), $this->Lang('bounces'), $this->Lang('bouncerate')),
      $mod->getBounceRateBySource(50),
      array('source', 'visits', 'bounces', 'bounce_rate')
    );
    echo '<h3>' . htmlspecialchars($this->Lang('Days'), ENT_QUOTES, 'UTF-8') . '</h3>';
    $this->renderSimpleTable(
      array($this->Lang('Days'), $this->Lang('Hits'), $this->Lang('bounces'), $this->Lang('bouncerate')),
      $mod->getBounceRateTrends(14),
      array('date', 'visits', 'bounces', 'bounce_rate')
    );
  }

  function ShowMobileAnalytics()
  {
    require_once MAS_STATISTICS_ROOT . '/modules/analytics/MobileAnalytics.php';
    $mod = new StatisticsMobileAnalytics($this);
    echo '<h2>' . htmlspecialchars($this->Lang('mobileanalytics'), ENT_QUOTES, 'UTF-8') . '</h2>';
    echo '<p>' . htmlspecialchars($this->Lang('mobileanalytics_help'), ENT_QUOTES, 'UTF-8') . '</p>';
    $cats = $mod->getDeviceCategories();
    $rows = array(
      array('device' => $this->Lang('desktop'), 'count' => $cats['desktop'], 'pct' => $cats['desktop_pct']),
      array('device' => $this->Lang('smartphone'), 'count' => $cats['smartphone'], 'pct' => $cats['smartphone_pct']),
      array('device' => $this->Lang('tablet'), 'count' => $cats['tablet'], 'pct' => $cats['tablet_pct']),
    );
    $this->renderSimpleTable(
      array($this->Lang('device'), $this->Lang('Count'), '%'),
      $rows,
      array('device', 'count', 'pct')
    );
  }

  function ShowVisitorJourney()
  {
    require_once MAS_STATISTICS_ROOT . '/modules/analytics/VisitorJourney.php';
    $mod = new StatisticsVisitorJourney($this);
    echo '<h2>' . htmlspecialchars($this->Lang('visitorjourney'), ENT_QUOTES, 'UTF-8') . '</h2>';
    echo '<p>' . htmlspecialchars($this->Lang('visitorjourney_help'), ENT_QUOTES, 'UTF-8') . '</p>';
    $flows = $mod->getCommonPageFlows(30);
    $this->renderSimpleTable(
      array($this->Lang('path'), $this->Lang('Count')),
      $flows,
      array('flow', 'count')
    );
  }

  function ShowKeywordPages()
  {
    echo '<h2>' . htmlspecialchars($this->Lang('keywordpages'), ENT_QUOTES, 'UTF-8') . '</h2>';
    echo '<p>' . htmlspecialchars($this->Lang('keywordpages_help'), ENT_QUOTES, 'UTF-8') . '</p>';
    $db = cmsms()->GetDb();
    $sql = 'SELECT keyword, page, COUNT(*) AS hits FROM ' . cms_db_prefix() . 'module_stat_keyword_pages GROUP BY keyword, page ORDER BY hits DESC LIMIT 50';
    $rows = $db->GetArray($sql);
    if (!is_array($rows)) {
      $rows = array();
    }
    $this->renderSimpleTable(
      array($this->Lang('keyword'), $this->Lang('pages'), $this->Lang('Hits')),
      $rows,
      array('keyword', 'page', 'hits')
    );
  }

  function ShowEntryExit()
  {
    echo '<h2>' . htmlspecialchars($this->Lang('entryexit'), ENT_QUOTES, 'UTF-8') . '</h2>';
    echo '<p>' . htmlspecialchars($this->Lang('entryexit_help'), ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<h3>' . htmlspecialchars($this->Lang('entrypages'), ENT_QUOTES, 'UTF-8') . '</h3>';
    $this->ShowTextChart('pagesfirst');
    echo '<h3>' . htmlspecialchars($this->Lang('existpages'), ENT_QUOTES, 'UTF-8') . '</h3>';
    $this->ShowTextChart('pageslast');
  }

  function ShowRealtimeDashboard()
  {
    require_once MAS_STATISTICS_ROOT . '/lib/class.mas_statistics_geoip.php';
    echo '<h2>' . htmlspecialchars($this->Lang('realtime'), ENT_QUOTES, 'UTF-8') . '</h2>';
    echo '<p>' . htmlspecialchars($this->Lang('realtime_help'), ENT_QUOTES, 'UTF-8') . '</p>';
    $online = (int) $this->CountOnline();
    $active = (int) $this->CountActive();
    echo '<p><strong>' . htmlspecialchars($this->Lang('online'), ENT_QUOTES, 'UTF-8') . ':</strong> ' . $online;
    echo ' &nbsp; <strong>' . htmlspecialchars($this->Lang('currentlyactive'), ENT_QUOTES, 'UTF-8') . ':</strong> ' . $active . '</p>';
    $limit = (int) $this->GetPreference('visitorlimit', 1800);
    $since = time() - max(60, $limit);
    $db = cmsms()->GetDb();
    $sql = 'SELECT remoteaddr, country, city, lastpage, lastseen, pagecount FROM ' . cms_db_prefix() . 'module_stat_visitors WHERE lastseen >= ? ORDER BY lastseen DESC LIMIT 50';
    $rows = $db->GetArray($sql, array($since));
    if (!is_array($rows)) {
      $rows = array();
    }
    $out = array();
    foreach ($rows as $row) {
      $alias = '';
      if (!empty($row['lastpage'])) {
        $alias = $this->GetPageAliasFromID($row['lastpage']);
      }
      $place = trim((string) ($row['city'] ?? '') . ' ' . (string) ($row['country'] ?? ''));
      $out[] = array(
        'ip' => $this->iphandling === 'none' ? $this->Lang('ipnotrecorded') : (string) ($row['remoteaddr'] ?? ''),
        'place' => $place !== '' ? $place : $this->Lang('unknown'),
        'page' => $alias !== '' ? $alias : (string) ($row['lastpage'] ?? ''),
        'seen' => !empty($row['lastseen']) ? date($this->dateformat ? $this->dateformat : 'Y-m-d H:i', (int) $row['lastseen']) : '',
      );
    }
    $this->renderSimpleTable(
      array($this->Lang('IP'), $this->Lang('Country'), $this->Lang('pages'), $this->Lang('lastpageaccess')),
      $out,
      array('ip', 'place', 'page', 'seen')
    );
  }

  function ShowDateRangeSummary($params)
  {
    require_once MAS_STATISTICS_ROOT . '/modules/filters/DateRangeFilter.php';
    $filter = new StatisticsDateRangeFilter($this);
    $preset = isset($params['range']) ? (string) $params['range'] : '';
    $start = isset($params['range_start']) ? (string) $params['range_start'] : '';
    $end = isset($params['range_end']) ? (string) $params['range_end'] : '';
    $presets = $filter->getPresetRanges();
    if ($preset !== '' && isset($presets[$preset])) {
      $filter->setDateRange($presets[$preset]['start'], $presets[$preset]['end']);
    } elseif ($start !== '' && $end !== '') {
      $filter->setDateRange($start, $end);
    } else {
      return;
    }
    $days = $filter->getFilteredDayStats();
    echo '<h3>' . htmlspecialchars($this->Lang('daterange'), ENT_QUOTES, 'UTF-8') . '</h3>';
    echo '<p>' . htmlspecialchars($this->Lang('daterange_help'), ENT_QUOTES, 'UTF-8') . '</p>';
    $rows = array();
    $total = 0;
    if (is_array($days)) {
      foreach ($days as $day) {
        $count = isset($day['count']) ? (int) $day['count'] : (isset($day['hits']) ? (int) $day['hits'] : 0);
        $label = isset($day['date']) ? (string) $day['date'] : (isset($day['day']) ? (string) $day['day'] : '');
        $rows[] = array('date' => $label, 'count' => $count);
        $total += $count;
      }
    }
    echo '<p><strong>' . htmlspecialchars($this->Lang('Hits'), ENT_QUOTES, 'UTF-8') . ':</strong> ' . (int) $total . '</p>';
    $this->renderSimpleTable(array($this->Lang('Days'), $this->Lang('Hits')), $rows, array('date', 'count'));
  }

  function renderDateRangeForm($id, $returnid, $params)
  {
    $range = isset($params['range']) ? (string) $params['range'] : '';
    $start = isset($params['range_start']) ? (string) $params['range_start'] : '';
    $end = isset($params['range_end']) ? (string) $params['range_end'] : '';
    echo $this->CreateFormStart($id, 'defaultadmin', $returnid, 'get');
    echo $this->CreateInputHidden($id, 'show', isset($params['show']) ? $params['show'] : 'summary');
    echo '<div class="mas-stat-range">';
    echo '<label>' . htmlspecialchars($this->Lang('daterange'), ENT_QUOTES, 'UTF-8') . ' ';
    echo '<select name="' . $id . 'range">';
    echo '<option value="">' . htmlspecialchars($this->Lang('all'), ENT_QUOTES, 'UTF-8') . '</option>';
    foreach (array('today', 'yesterday', 'last_7_days', 'last_30_days', 'this_month', 'last_month') as $key) {
      $sel = ($range === $key) ? ' selected="selected"' : '';
      echo '<option value="' . htmlspecialchars($key, ENT_QUOTES, 'UTF-8') . '"' . $sel . '>' . htmlspecialchars($this->Lang('range_' . $key), ENT_QUOTES, 'UTF-8') . '</option>';
    }
    echo '</select></label> ';
    echo '<label>' . htmlspecialchars($this->Lang('startdate'), ENT_QUOTES, 'UTF-8') . ' <input type="date" name="' . $id . 'range_start" value="' . htmlspecialchars($start, ENT_QUOTES, 'UTF-8') . '" /></label> ';
    echo '<label>' . htmlspecialchars($this->Lang('enddate'), ENT_QUOTES, 'UTF-8') . ' <input type="date" name="' . $id . 'range_end" value="' . htmlspecialchars($end, ENT_QUOTES, 'UTF-8') . '" /></label> ';
    echo $this->CreateInputSubmit($id, 'applyrange', $this->Lang('apply'));
    echo '</div>';
    echo $this->CreateFormEnd();
  }

  /**
   * @param array<int,string> $headers
   * @param array<int,array<string,mixed>> $rows
   * @param array<int,string> $keys
   */
  function renderSimpleTable(array $headers, $rows, array $keys)
  {
    if (!is_array($rows)) {
      $rows = array();
    }
    $full = array_values($rows);
    $totalRows = count($full);
    $perPage = method_exists($this, 'GetAdminStatPerPage') ? (int) $this->GetAdminStatPerPage() : 10;
    $page = isset($this->adminStatsNavPage) ? (int) $this->adminStatsNavPage : 1;
    if ($page < 1) {
      $page = 1;
    }
    if ($perPage > 0 && $totalRows > $perPage) {
      $pageCount = (int) ceil($totalRows / $perPage);
      if ($page > $pageCount) {
        $page = $pageCount;
      }
      $rows = array_slice($full, ($page - 1) * $perPage, $perPage);
    } else {
      $page = 1;
      $rows = $full;
    }
    echo '<div class="stat-table-scroll"><table class="pagetable stat-data-table"><thead><tr>';
    foreach ($headers as $header) {
      echo '<th>' . htmlspecialchars((string) $header, ENT_QUOTES, 'UTF-8') . '</th>';
    }
    echo '</tr></thead><tbody>';
    if (count($rows) === 0) {
      echo '<tr><td colspan="' . count($headers) . '">' . htmlspecialchars($this->Lang('noneyet'), ENT_QUOTES, 'UTF-8') . '</td></tr>';
    } else {
      $i = 0;
      foreach ($rows as $row) {
        $class = ($i % 2 === 0) ? 'row1' : 'row2';
        echo '<tr class="' . $class . '">';
        foreach ($keys as $key) {
          $val = is_array($row) && isset($row[$key]) ? $row[$key] : '';
          echo '<td>' . htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8') . '</td>';
        }
        echo '</tr>';
        $i++;
      }
    }
    echo '</tbody></table></div>';
    if (method_exists($this, 'AdminStatisticsBuildPaginationBar')) {
      echo $this->AdminStatisticsBuildPaginationBar($totalRows, $perPage, $page);
    }
  }

  function RecordKeywordPage($keyword)
  {
    $keyword = trim((string) $keyword);
    if ($keyword === '') {
      return;
    }
    $page = (string) $this->getcms('content_alias');
    if ($page === '') {
      $page = (string) $this->GetCurrentURL();
    }
    if ($page === '') {
      return;
    }
    $db = cmsms()->GetDb();
    $id = $db->GenID(cms_db_prefix() . 'module_stat_keyword_pages_seq');
    $sql = 'INSERT INTO ' . cms_db_prefix() . 'module_stat_keyword_pages (id, keyword, page, created) VALUES (?,?,?,?)';
    $ok = $db->Execute($sql, array($id, substr($keyword, 0, 255), substr($page, 0, 255), time()));
    if (!$ok) {
      error_log('[MAS_Statistics] keyword page insert failed');
    }
  }

  function RecordDeviceCategory($sniffer)
  {
    if (!is_object($sniffer)) {
      return;
    }
    $label = '';
    if (method_exists($sniffer, 'IsSmartPhone') && $sniffer->IsSmartPhone()) {
      $label = (string) $sniffer->smartphone;
    }
    $tablet = false;
    if ($label !== '' && preg_match('/ipad|tablet|tab|surface|matepad/i', $label . ' ' . (isset($sniffer->useragent) ? $sniffer->useragent : ''))) {
      $tablet = true;
    }
    if ($tablet) {
      $this->IncreaseValue('count_tablet');
      $this->IncreaseValue('count_mobile');
    } elseif ($label !== '') {
      $this->IncreaseValue('count_smartphone_total');
      $this->IncreaseValue('count_mobile');
    } else {
      $this->IncreaseValue('count_desktop');
    }
  }
}
