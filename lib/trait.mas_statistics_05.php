<?php
/**
 * MAS_Statistics methods, part 5.
 * Kept under 500 lines.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

trait MAS_Statistics_Trait_05
{
  function GetPopularClientDisplayLabel($name, $default = null) {
    if ($default === null) {
      $default = $this->Lang('noneyet');
    }
    $top = $this->GetMaxSeckey($name, $default);
    if ($top !== 'Other') {
      return $top;
    }
    $runner = $this->GetTopSeckeySkipping($name, array('Other'), false);
    if ($runner) {
      return $runner;
    }
    return $top;
  }

  /**
   * @param string $name
   * @return int
   */
  function GetLegacyOtherHitCount($name) {
    return (int) $this->GetValue($name, 'Other', 0);
  }

  /**
   * Split aggregate rows: chart/table use identifiable buckets; legacy Other reported separately.
   *
   * @param array|false $values
   * @return array{values:array|false,chart_values:array|false,legacy_other:int}
   */
  function PrepareClientValuesForDisplay($values) {
    if (!is_array($values)) {
      return array('values' => false, 'chart_values' => false, 'legacy_other' => 0);
    }
    $legacy = 0;
    $display = array();
    foreach ($values as $row) {
      if (!isset($row['label'])) {
        continue;
      }
      if ((string) $row['label'] === 'Other') {
        $legacy += (int) (isset($row['value']) ? $row['value'] : 0);
      }
      $display[] = $row;
    }
    return array(
      'values' => $display,
      'chart_values' => $display,
      'legacy_other' => $legacy,
    );
  }

  function EchoLegacyOtherNotice($legacyHits) {
    if ($legacyHits < 1) {
      return;
    }
    $msg = sprintf($this->Lang('stat_legacy_other_notice'), $this->FormatAdminStatNumber($legacyHits));
    $help = $this->Lang('stat_legacy_other_help');
    echo '<p class="statistics-legacy-other-notice" style="margin:12px 0;padding:10px 14px;background:#fff7ed;border:1px solid #fed7aa;border-radius:6px;color:#9a3412;font-size:13px;line-height:1.45;">'
      . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8')
      . '</p>';
    if ($help !== '' && strpos($help, 'Missing Languagestring') === false) {
      echo '<p class="statistics-legacy-other-help" style="margin:-4px 0 12px 0;padding:0 14px;font-size:12px;color:#64748b;line-height:1.45;">'
        . htmlspecialchars($help, ENT_QUOTES, 'UTF-8')
        . '</p>';
    }
  }



  /**
   * Cached access-log sample to estimate what legacy Other traffic looks like.
   *
   * @param string $mode browser|os
   * @param bool $forceRefresh
   * @return array
   */
  function GetLegacyOtherInvestigationReport($mode = 'browser', $forceRefresh = false) {
    $mode = ($mode === 'os') ? 'os' : 'browser';
    $prefKey = 'legacy_other_report_' . $mode;
    $prefTs = $prefKey . '_ts';
    $ttl = 21600;
    if (!$forceRefresh) {
      $raw = $this->GetPreference($prefKey, '');
      $ts = (int) $this->GetPreference($prefTs, 0);
      if ($raw !== '' && (time() - $ts) < $ttl) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
          return $decoded;
        }
      }
    }
    $lib = MAS_STATISTICS_ROOT . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'class.statistics_legacy_other_report.php';
    if (!is_readable($lib)) {
      return array('ok' => false, 'error' => 'Report library missing');
    }
    require_once $lib;
    $logDir = '/home/newstargeted.com/logs';
    if (is_dir(dirname(MAS_STATISTICS_ROOT, 2) . '/logs')) {
      $alt = dirname(MAS_STATISTICS_ROOT, 2) . '/logs';
      if (is_readable($alt . '/newstargeted.com.access_log') || glob($alt . '/*access_log*')) {
        $logDir = $alt;
      }
    }
    $report = StatisticsLegacyOtherReport::analyze($logDir, StatisticsLegacyOtherReport::DEFAULT_MAX_LINES, $this->GetPreference('extrarobots', ''));
    $this->SetPreference($prefKey, json_encode($report));
    $this->SetPreference($prefTs, (string) time());
    return $report;
  }

  /**
   * @param int $legacyHits
   * @param string $mode browser|os
   */
  function EchoLegacyOtherInvestigation($legacyHits, $mode = 'browser') {
    if ($legacyHits < 1) {
      return;
    }
    $mode = ($mode === 'os') ? 'os' : 'browser';
    $force = !empty($_GET['stat_refresh_other_report']);
    $report = $this->GetLegacyOtherInvestigationReport($mode, $force);
    $title = $this->Lang('stat_legacy_other_investigation_title');
    echo '<div class="statistics-legacy-other-investigation" style="margin:0 0 16px 0;padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;">';
    echo '<p style="margin:0 0 8px 0;font-size:13px;font-weight:600;color:#334155;">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</p>';
    if (empty($report['ok'])) {
      $err = isset($report['error']) ? $report['error'] : $this->Lang('stat_legacy_other_investigation_failed');
      echo '<p style="margin:0;font-size:12px;color:#64748b;">' . htmlspecialchars($err, ENT_QUOTES, 'UTF-8') . '</p></div>';
      return;
    }
    $lines = (int) (isset($report['lines_sampled']) ? $report['lines_sampled'] : 0);
    $intro = sprintf($this->Lang('stat_legacy_other_investigation_intro'), $this->FormatAdminStatNumber($lines));
    echo '<p style="margin:0 0 10px 0;font-size:12px;color:#64748b;line-height:1.45;">' . htmlspecialchars($intro, ENT_QUOTES, 'UTF-8') . '</p>';
    $counts = ($mode === 'os') ? (isset($report['os_top']) ? $report['os_top'] : array()) : (isset($report['browser_top']) ? $report['browser_top'] : array());
    $stillOther = ($mode === 'os') ? (int) (isset($report['still_other_os']) ? $report['still_other_os'] : 0) : (int) (isset($report['still_other_browser']) ? $report['still_other_browser'] : 0);
    if ($stillOther > 0 && $lines > 0) {
      $pct = round(($stillOther / $lines) * 100, 1);
      $stillMsg = sprintf($this->Lang('stat_legacy_other_still_other'), $this->FormatAdminStatNumber($stillOther), $pct);
      echo '<p style="margin:0 0 10px 0;font-size:12px;color:#9a3412;">' . htmlspecialchars($stillMsg, ENT_QUOTES, 'UTF-8') . '</p>';
    }
    if (!empty($counts)) {
      echo '<table style="width:100%;max-width:520px;border-collapse:collapse;font-size:12px;margin:0 0 10px 0;">';
      echo '<tr style="background:#e2e8f0;"><th style="text-align:left;padding:6px 8px;">' . htmlspecialchars($this->Lang($mode === 'os' ? 'OS' : 'Browser'), ENT_QUOTES, 'UTF-8') . '</th>';
      echo '<th style="text-align:right;padding:6px 8px;">' . htmlspecialchars($this->Lang('count'), ENT_QUOTES, 'UTF-8') . '</th></tr>';
      $i = 0;
      foreach ($counts as $label => $cnt) {
        echo '<tr style="background:' . ($i % 2 ? '#fff' : '#f1f5f9') . ';">';
        echo '<td style="padding:6px 8px;">' . htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td style="padding:6px 8px;text-align:right;font-variant-numeric:tabular-nums;">' . htmlspecialchars($this->FormatAdminStatNumber($cnt), ENT_QUOTES, 'UTF-8') . '</td></tr>';
        $i++;
      }
      echo '</table>';
    }
    $samples = isset($report['other_ua_samples']) ? $report['other_ua_samples'] : array();
    if (!empty($samples) && $mode === 'browser') {
      echo '<p style="margin:0 0 4px 0;font-size:12px;font-weight:600;color:#475569;">' . htmlspecialchars($this->Lang('stat_legacy_other_ua_samples'), ENT_QUOTES, 'UTF-8') . '</p>';
      echo '<ul style="margin:0 0 8px 0;padding-left:18px;font-size:11px;color:#64748b;line-height:1.4;">';
      foreach (array_slice($samples, 0, 8) as $ua) {
        $short = strlen($ua) > 160 ? substr($ua, 0, 157) . '...' : $ua;
        echo '<li style="word-break:break-all;">' . htmlspecialchars($short, ENT_QUOTES, 'UTF-8') . '</li>';
      }
      echo '</ul>';
    }
    echo '<p style="margin:0;font-size:11px;color:#94a3b8;">' . htmlspecialchars($this->Lang('stat_legacy_other_investigation_footer'), ENT_QUOTES, 'UTF-8') . '</p>';
    echo '</div>';
  }

  /**
   * Grouped integer for admin summary tables (space thousands, Norwegian style).
   *
   * @param mixed $n
   * @return string|mixed
   */
  function FormatAdminStatNumber($n) {
    if (!is_numeric($n)) {
      return $n;
    }
    $lib = MAS_STATISTICS_ROOT . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'class.statistics_numberformat.php';
    if (is_readable($lib)) {
      require_once $lib;
      if (class_exists('statistics_numberformat')) {
        return statistics_numberformat::formatGroupedNb((int) round((float) $n));
      }
    }
    return number_format((int) round((float) $n), 0, ',', ' ');
  }

  function GetMaxValue($name) {
    $db=cmsms()->GetDb();
    $query="SELECT value FROM ".cms_db_prefix()."module_stat_data WHERE name=? ORDER BY value DESC LIMIT 1";
    $params=array($name);
    $dbresult=$db->Execute($query,$params);
    if ($dbresult && $dbresult->RecordCount()) {
      $row=$dbresult->FetchRow();
      return $row["value"];
    } else {
      return false;
    }
  }

  /**
   * Row count for a statistics counter name.
   *
   * @param string $name
   * @return int
   */
  function GetValuesCount($name) {
    $db = $this->GetDb();
    $row = $db->GetRow(
      'SELECT COUNT(*) AS c FROM ' . cms_db_prefix() . 'module_stat_data WHERE name=?',
      array($name)
    );
    if (!is_array($row) || !isset($row['c'])) {
      return 0;
    }
    return (int) $row['c'];
  }

  function GetValues($name,$orderby="value",$ascdesc="DESC",$limit=-1,$offset=0) {
    $db=$this->GetDb();

    $allowedOrder = array('value' => true, 'seckey' => true);
    if (!isset($allowedOrder[$orderby])) {
      $orderby = 'value';
    }
    $ascdesc = (strtoupper((string)$ascdesc) === 'ASC') ? 'ASC' : 'DESC';
    $lim = (int)$limit;
    if ($limit != -1 && $lim < 0) {
      $lim = 0;
    }
    if ($limit != -1 && $lim > self::GETVALUES_MAX_LIMIT) {
      $lim = self::GETVALUES_MAX_LIMIT;
    }
    $off = max(0, (int) $offset);

    $query="SELECT seckey AS label,value FROM ".cms_db_prefix()."module_stat_data WHERE name=?";
    $params=array($name);

    $query.=" ORDER BY ".$orderby;
    $query .= ($ascdesc === 'ASC') ? " ASC" : " DESC";
    if ($limit!=-1) {
      $query.=" LIMIT ".$off.",".$lim;
    }
    $dbresult=$db->Execute($query,$params);
    //echo $db->ErrorMsg();
    if ($dbresult && $dbresult->RecordCount()) {
      $rows=array();
      while ($row=$dbresult->FetchRow()) {
        $rows[]=$row;
      }
      return $rows;
    } else {
      return false;
    }
  }

  function GetValue($name,$seckey="",$default=0) {
    $db=$this->GetDb();
    $query="SELECT value FROM ".cms_db_prefix()."module_stat_data WHERE name=? AND seckey=?";
    $params=array($name,$seckey);
    $dbresult=$db->Execute($query,$params);
    if ($dbresult && $dbresult->RecordCount()) {
      $row=$dbresult->FetchRow();
      return $row["value"];
    } else {
      return $default;
    }
  }


  function SetValue($name,$seckey,$value) {
    $db=cmsms()->GetDb();

    //Sil: One check too many
    //if ($this->GetValue($name,$seckey,false)===false) {
    $newid=$db->GenID(cms_db_prefix()."module_stat_data_seq");
    $query="INSERT INTO ".cms_db_prefix()."module_stat_data (id,name,seckey,value,updated) VALUES (?,?,?,?,?)";
    $params=array($newid,$name,$seckey,$value,time());
    $dbresult=$db->Execute($query,$params);

    if ($dbresult) return true; else return false;

  }

  function DeleteValue($name,$seckey="") {
    $db=$this->GetDb();
    $query="DELETE FROM ".cms_db_prefix()."module_stat_data WHERE name=? AND seckey=?";
    $params=array($name,$seckey);
    $dbresult=$db->Execute($query,$params);
    return ($dbresult!==false);
  }

  function IncreaseValue($name,$seckey="",$setvalue=1) {
    $db=$this->GetDb();
    $query="UPDATE ".cms_db_prefix()."module_stat_data SET value=value+1, updated=? WHERE name=? AND seckey=?";
    $params=array(time(),$name,$seckey);
    $dbresult=$db->Execute($query,$params);

    if (!$dbresult || $db->Affected_rows()==0) {
      return $this->SetValue($name,$seckey,$setvalue);
    }
    return true;
  }

  function AddToValue($name,$seckey,$valuetoadd) {
    $db=$this->GetDb();
    $query="UPDATE ".cms_db_prefix()."module_stat_data SET value=value+?, updated=? WHERE name=? AND seckey=?";
    $params=array($valuetoadd, time(), $name, $seckey);
    $dbresult=$db->Execute($query,$params);

    if (!$dbresult || $db->Affected_rows()==0) {
      return $this->SetValue($name,$seckey,$valuetoadd);
    }
    return true;
  }

  function CleanReferers() {
    if ((int) $this->expirytime < 1) {
      return true;
    }
    $db=$this->GetDb();
    $limit=time()-$this->expirytime;
    // Batched delete: avoids loading every expired row on each request (MySQL/MariaDB DELETE LIMIT).
    $pre = cms_db_prefix();
    $batch = 500;
    $tbl = $pre."module_stat_data";
    $sql = "DELETE FROM ".$tbl." WHERE name='count_referer' AND updated<? LIMIT ".(int)$batch;
    $dbresult=$db->Execute($sql,array($limit));
    return ($dbresult!=false);
  }

  function CleanVisitors() {
    $db=cmsms()->GetDb();
    $limit=time()-$this->visitorlimit;
    $keep = max(0, (int)$this->gonetokeep);
    $batch = 500;
    $pre = cms_db_prefix();
    $tbl = $pre."module_stat_visitors";
    $trk = $pre."module_stat_visitortrack";
    // Skip the newest $keep expired rows; process at most $batch deletions per call (same semantics as before, bounded I/O).
    $query="SELECT id, lastpage, pagecount, remoteaddr, referer, lastseen FROM ".$tbl." WHERE lastseen<? ORDER BY lastseen DESC, id DESC LIMIT ".(int)$batch." OFFSET ".(int)$keep;
    $dbresult=$db->Execute($query,array($limit));
    if (!$dbresult) {
      return false;
    }
    $lastPageDeltas = array();
    $bounceDelta = 0;
    $pageBounceDeltas = array();
    $sourceBounceDeltas = array();
    $dayBounceDeltas = array();
    while ($row=$dbresult->FetchRow()) {
      if (!isset($row["id"])) {
        continue;
      }
      if ($row["lastpage"]!="") {
        $pageAlias = $this->GetPageAliasFromID($row["lastpage"]);
        $pageKey = $pageAlias ? $pageAlias : $row["lastpage"];
        if (!isset($lastPageDeltas[$pageKey])) {
          $lastPageDeltas[$pageKey] = 0;
        }
        $lastPageDeltas[$pageKey]++;
      }
      if (isset($row["pagecount"]) && (int)$row["pagecount"]==1) {
        $bounceDelta++;
        $bouncePage = '';
        if (!empty($row["lastpage"])) {
          $alias = $this->GetPageAliasFromID($row["lastpage"]);
          $bouncePage = $alias ? (string) $alias : (string) $row["lastpage"];
        }
        if ($bouncePage !== '') {
          if (!isset($pageBounceDeltas[$bouncePage])) {
            $pageBounceDeltas[$bouncePage] = 0;
          }
          $pageBounceDeltas[$bouncePage]++;
        }
        $source = isset($row["referer"]) ? trim((string) $row["referer"]) : '';
        if ($source === '') {
          $source = '(direct)';
        }
        if (!isset($sourceBounceDeltas[$source])) {
          $sourceBounceDeltas[$source] = 0;
        }
        $sourceBounceDeltas[$source]++;
        $dayKey = !empty($row["lastseen"]) ? date('Ymd', (int) $row["lastseen"]) : date('Ymd');
        if (!isset($dayBounceDeltas[$dayKey])) {
          $dayBounceDeltas[$dayKey] = 0;
        }
        $dayBounceDeltas[$dayKey]++;
      }
      $this->Log("Removed gone client ".($row["remoteaddr"] ?? ''));
      $db->Execute("DELETE FROM ".$trk." WHERE visitorid=?", array($row["id"]));
      $db->Execute("DELETE FROM ".$tbl." WHERE id=?", array($row["id"]));
    }
    foreach ($lastPageDeltas as $seckey => $delta) {
      if ($delta > 0) {
        $this->AddToValue("count_last_page", (string)$seckey, (int)$delta);
      }
    }
    if ($bounceDelta > 0) {
      $this->AddToValue("count_bounces", "", (int)$bounceDelta);
    }
    foreach ($pageBounceDeltas as $seckey => $delta) {
      if ($delta > 0) {
        $this->AddToValue("count_page_bounces", (string) $seckey, (int) $delta);
      }
    }
    foreach ($sourceBounceDeltas as $seckey => $delta) {
      if ($delta > 0) {
        $this->AddToValue("count_source_bounces", substr((string) $seckey, 0, 255), (int) $delta);
      }
    }
    foreach ($dayBounceDeltas as $seckey => $delta) {
      if ($delta > 0) {
        $this->AddToValue("count_day_bounces", (string) $seckey, (int) $delta);
      }
    }
    return true;
  }

  function CheckResolution() {
    if (isset($_SESSION["cmsms_module_statistics_screenres"])) return;
    if(!isset($_COOKIE["cmsms_statistics_module_resolution"])) return;
    $_SESSION["cmsms_module_statistics_screenres"]="Already Done";
    $this->IncreaseValue("count_screenresolution",$_COOKIE["cmsms_statistics_module_resolution"]);
    if (isset($_COOKIE["cmsms_statistics_module_colordepth"])) {
      $this->IncreaseValue("count_colordepth",$_COOKIE["cmsms_statistics_module_colordepth"]);
    }
  }

  function CheckJavaScript() {
    if (isset($_SESSION["cmsms_statistics_javascript_checked"])) return;
    if (!isset($_COOKIE["cmsms_statistics_javascript_detected"])) {
      $this->IncreaseValue("count_has_js","no");
    } else {
      $this->IncreaseValue("count_has_js","yes");
    }
  }

  function ExistingVisitor() {
    $db=$this->GetDb();
    $query="SELECT id FROM ".cms_db_prefix()."module_stat_visitors WHERE sessionid=?";
    $params=array(session_id());
    $dbresult=$db->Execute($query,$params);

    if ($dbresult && $dbresult->RecordCount()) {
      $row=$dbresult->FetchRow();
      $this->Log("Found as existing visitor");
      return $row["id"];
    } else {
      return false;
    }
  }

  function IgnoreThisPage($page="") {
    // ip addresses to ignore are separated by semicolons (like 172.10.1.93;172.10.1.94)
    $contentid="";
    $contentalias="";
    if ($page!="") {
      $contentid=$page;
      $contentalias=$page;
    } else {
      $contentid=$this->getcms("content_id");
      $contentalias=$this->getcms("content_alias");
    }
    if ($this->ignorepages!="") {
      $badpages=explode(";",$this->ignorepages);
      foreach($badpages as $badpage) {
        if (trim($badpage)==$contentid) {
          $this->Log("Ignoring visitor because of ignore page-list (page-id:".$contentid.")");
          return true;
        }
        if (trim($badpage)==$contentalias) {
          $this->Log("Ignoring visitor because of ignore page-list (page-alias:".$contentalias.")");
          return true;
        }
      }
    }
    return false;
  }

}
