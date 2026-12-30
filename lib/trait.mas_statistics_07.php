<?php
/**
 * MAS_Statistics methods, part 7.
 * Kept under 500 lines.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

trait MAS_Statistics_Trait_07
{
  function GetBrowserValues() {
    $val=$this->GetValues("count_browser","value","DESC",$this->showbrowserlimit);
    return $val;
  }

  function GetOsValues() {
    $val=$this->GetValues("count_os","value","DESC",$this->showoslimit);
    return $val;
  }

  function GetSmartphoneValues() {
    $val=$this->GetValues("count_smartphone","value","DESC",10);
    return $val;
  }

  function GetCountryName($country_id,$showflag=true) {
    $name=$this->Lang("country_".strtoupper($country_id));
    if (stripos($name,"--Add me")!==false) {
      $name=$this->Lang("country_unknown")." (.".$country_id.")";
    }
    //echo $name;
    $name=htmlentities($name);
    $config = cmsms()->GetConfig();
    if ($showflag) {
      $flag=$config['root_url']."/modules/MAS_Statistics/img/flags/".strtolower($country_id).".gif";
      //$flag="../modules/MAS_Statistics/img/flags/".strtolower($country_id).".gif";
      if (file_exists($flag)) {
        $flag="<img src='".$flag."' width='20' title='".$name."' alt='".$name."' />";
        $name=$flag."&nbsp;".$name;
      }
    }
    return $name;
  }

  function EchoCountryLegacyTldNotice() {
    if ($this->GetPreference('countrydetection', 'superdomain') === 'superdomain') {
      echo '<p class="pageinput" style="max-width:900px;"><strong>'
        . htmlspecialchars($this->Lang('stat_countries_superdomain_notice'), ENT_QUOTES, 'UTF-8')
        . '</strong></p>';
      return;
    }
    $sample = $this->GetValues('count_country', 'value', 'DESC', 30);
    if (!is_array($sample)) {
      return;
    }
    foreach ($sample as $row) {
      if (StatisticsCountryDisplay::isLegacyNetworkTld($row['label'])) {
        echo '<p class="pageinput" style="max-width:900px;">'
          . htmlspecialchars($this->Lang('stat_countries_mixed_tld_notice'), ENT_QUOTES, 'UTF-8')
          . '</p>';
        return;
      }
    }
  }


  function GetHostTldValues($showflag = true) {
    $values = $this->GetValues(StatisticsHostTld::COUNTER_NAME, 'value', 'DESC', $this->showcountrylimit);
    if (!$values) {
      return false;
    }
    for ($i = 0; $i < count($values); $i++) {
      $code = strtoupper($values[$i]['label']);
      $name = $this->GetCountryName($values[$i]['label'], $showflag);
      $values[$i]['label'] = $name . ' — ' . $this->Lang('stat_host_tld_row_note');
    }
    return $values;
  }

  function GetCountryValues($showflag=true) {
    $values = $this->GetValues('count_country', 'value', 'DESC', $this->showcountrylimit);
    if (!$values) {
      return false;
    }
    $parts = StatisticsCountryDisplay::partitionCountryRows($values);
    $out = array();
    $n = 0;
    foreach ($parts['countries'] as $row) {
      $n++;
      $row['label'] = $this->GetCountryName($row['label'], $showflag);
      $out[] = $row;
    }
    if ($parts['has_tld']) {
      $tldNote = $this->Lang('stat_not_a_country_tld');
      foreach ($parts['network_tlds'] as $row) {
        $n++;
        $name = $this->GetCountryName($row['label'], $showflag);
        $row['label'] = $name . ' — ' . $tldNote;
        $out[] = $row;
      }
    }
    return count($out) > 0 ? $out : false;
  }


  function EchoRobotLegacyVagueNotice() {
    $crawl = (int) $this->GetValue('count_robot', 'crawl', 0);
    $search = (int) $this->GetValue('count_robot', 'search', 0);
    if ($crawl < 1 && $search < 1) {
      return;
    }
    echo '<p class="pageinput" style="max-width:900px;">'
      . htmlspecialchars($this->Lang('stat_robot_vague_notice'), ENT_QUOTES, 'UTF-8')
      . '</p>';
  }

  function GetRobotValues() {
    $values=$this->GetValues("count_robot","value","DESC");
    if (!$values) {
      return false;
    }
    for ($i = 0; $i < count($values); $i++) {
      $values[$i]['label'] = StatisticsRobotDisplay::formatLabel($values[$i]['label']);
    }
    return $values;
  }

  function GetURLValues() {
    $values=$this->GetValues("count_access_url","value","DESC");
    return $values;
  }

  function GetPageValues() {
    $values=$this->GetValues("count_access_page","value","DESC",$this->showpageslimit);
    if (!$values) return false;
    for ($i=0; $i<count($values); $i++) {
      //echo $values[$i]["label"];
      $values[$i]["label"]=$this->GetShortPageTitle($values[$i]["label"]);
    }
    return $values;
  }

  function GetFirstPageValues() {
    $values=$this->GetValues("count_first_page","value","DESC",$this->showpageslimit);
    if (!$values) return false;
    for ($i=0; $i<count($values); $i++) {
      $values[$i]["label"]=$this->GetShortPageTitle($values[$i]["label"]);
    }
    return $values;
  }

  function GetLastPageValues() {
    $values=$this->GetValues("count_last_page","value","DESC",$this->showpageslimit);
    if (!$values) return false;
    for ($i=0; $i<count($values); $i++) {
      $values[$i]["label"]=$this->GetShortPageTitle($values[$i]["label"]);
    }
    return $values;
  }

  function GetRefererValues() {
    $val=$this->GetValues("count_referer","value","DESC",$this->showrefererlimit);
    if (!$val) return false;
    for($i=0; $i<count($val);$i++) {
      $val[$i]["label"]=substr($val[$i]['label'],0,100);
    }
    return $val;
  }

  function GetSearchKeywordValues() {
    $val = $this->GetValues("count_search_keywords", "value", "DESC", $this->keywordlimit + 5);
    if (!$val) {
      return false;
    }
    $filtered = array();
    foreach ($val as $row) {
      $label = trim((string) $row['label']);
      if ($label === '' || $label === StatisticsKeywordMerge::CANONICAL_NO_KEYWORD_SECKEY) {
        continue;
      }
      $filtered[] = $row;
      if (count($filtered) >= (int) $this->keywordlimit) {
        break;
      }
    }
    return count($filtered) > 0 ? $filtered : false;
  }

  function GetSearchEngineValues() {
    // Get engines data
    $val=$this->GetValues("count_search_engine","value","DESC");
    return $val;
  }

  function GetScreenResolutionValues() {
    $val=$this->GetValues("count_screenresolution","value","DESC");
    return $val;
  }

  function GetColordepthValues() {
    $val=$this->GetValues("count_colordepth","value","DESC");
    return $val;
  }

  function ShowNoStats($title="") {
    static $alreadyshown=false;
    if ($alreadyshown) return false;
    $smarty = cmsms()->GetSmarty();
    $smarty->assign("sorrytext",$this->Lang("sorry"));
    $smarty->assign("nostatstext",$this->Lang("nodata"));
    $smarty->assign("title",$title);
    $smarty->assign("iconst",$this->iconset);
    echo $this->ProcessTemplate("nostats.tpl");
    $alreadyshown=true;
    return false;
  }

  function CountOnline() {
    $db=cmsms()->GetDb();
    $this->CleanVisitors();
    $limit=time()-$this->visitorlimit;
    $sql="SELECT COUNT(*) FROM ".cms_db_prefix()."module_stat_visitors WHERE lastseen>?";
    $n = $db->GetOne($sql, array($limit));
    return $n !== false ? (int)$n : 0;
  }

  function CountActive() {
    $db=cmsms()->GetDb();
    $this->CleanVisitors();
    $limit=time()-$this->activelimit;
    $sql="SELECT COUNT(*) FROM ".cms_db_prefix()."module_stat_visitors WHERE lastseen>?";
    $n = $db->GetOne($sql, array($limit));
    return $n !== false ? (int)$n : 0;
  }

  function GetTopXTemplate($forcedefault=false) {
    $gCms = cmsms();
    $config = $gCms->GetConfig();
    $defaulttemplate=file_get_contents($config['root_path'] . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . $this->GetName() . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'defaulttopx.tpl');
    if (!$forcedefault) {
      $template=$this->GetPreference("topxtemplate",$defaulttemplate);
      if (trim($template)=="") $template=$defaulttemplate;
    } else {
      $template=$defaulttemplate;
    }
    return $template;
  }

  function GetEmailTemplate($forcedefault=false) {
    $gCms = cmsms();
    $config = $gCms->GetConfig();
    $defaulttemplate=file_get_contents($config['root_path'] . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . $this->GetName() . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'defaultemail.tpl');
    if (!$forcedefault) {
      $template=$this->GetPreference("emailtemplate",$defaulttemplate);
      if (trim($template)=="") $template=$defaulttemplate;
    } else {
      $template=$defaulttemplate;
    }
    return $template;
  }

  /**
   * Default or saved "fancy" email report template (file defaultemail_fancy.tpl).
   *
   * @param bool $forcedefault When true, load shipped file only (for reset / seed).
   * @return string
   */
  /**
   * Detect pre-2.0.9 fancy email templates (raw {$total} only, no grouped/human vars).
   *
   * @param string $src
   * @return bool
   */
  function isLegacyFancyEmailTemplate($src) {
    $src = (string) $src;
    if (trim($src) === '') {
      return true;
    }
    return (strpos($src, 'total_grouped') === false);
  }

    function GetFancyEmailTemplate($forcedefault=false) {
    $gCms = cmsms();
    $config = $gCms->GetConfig();
    $path = $config['root_path'] . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . $this->GetName() . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'defaultemail_fancy.tpl';
    $defaulttemplate = '';
    if (is_file($path)) {
      $defaulttemplate = (string) ((is_readable($path)) ? file_get_contents($path) : false);
    }
    if (trim($defaulttemplate) === '') {
      $defaulttemplate = $this->GetEmailTemplate(true);
    }
    if (!$forcedefault) {
      $template = $this->GetPreference(self::PREF_EMAIL_TEMPLATE_FANCY, $defaulttemplate);
      if (trim($template) === '') {
        $template = $defaulttemplate;
      }
    } else {
      $template = $defaulttemplate;
    }
    return $template;
  }

  /**
   * Raw Smarty template source used for the next stats email (classic or fancy).
   *
   * @return string
   */
  function GetActiveStatsEmailTemplateSource() {
    $design = $this->GetPreference(self::PREF_EMAIL_DESIGN, 'current');
    if ($design === 'fancy') {
      $src = $this->GetPreference(self::PREF_EMAIL_TEMPLATE_FANCY, '');
      if (trim($src) === '' || $this->isLegacyFancyEmailTemplate($src)) {
        $src = $this->GetFancyEmailTemplate(true);
      }
      return $src;
    }
    $src = $this->GetPreference('emailtemplate', '');
    if (trim($src) === '') {
      $src = $this->GetEmailTemplate(true);
    }
    return $src;
  }

  function GetTopX($number) {
    $result="";
    $values=$this->GetValues("count_access_page","value","DESC",$number);
    $gCms = cmsms();
    $smarty = cmsms()->GetSmarty();
    $config = $gCms->GetConfig();
    $entries=array();
    for ($i=0; $i<count($values); $i++) {
      $entry = new stdClass();
      $entry->index=($i+1);

      $entry->fulllink="<a href='index.php?".$config["query_var"]."=".$values[$i]["label"]."'>";
      $entry->fulllink.=$this->GetShortPageTitle($values[$i]["label"]);
      $entry->fulllink.="</a>";

      $entry->title=$this->InternalGetPageTitle($values[$i]["label"]);
      $entry->alias=$values[$i]["label"];
      $entry->menutitle=$this->InternalGetPageTitle($values[$i]["label"],true);

      $entry->href="index.php?".$config["query_var"]."=".$values[$i]["label"];

      array_push($entries, $entry);

    }

    $smarty->assign('entries', $entries);
    return $this->ProcessTemplateFromData( $this->GetTopXTemplate() );
  }

  function GetCurrentURL() {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $scheme = 'http';
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
      $scheme = 'https';
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
      $scheme = 'https';
    }
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    if (!is_string($uri)) {
      $uri = '/';
    }
    $path = parse_url($uri, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
      $path = '/';
    }
    $path = '/' . trim($path, '/');
    if (strlen($path) > 1) {
      $path = rtrim($path, '/');
    }
    if (strlen($path) > 240) {
      $path = substr($path, 0, 240);
    }
    return strtolower($scheme . '://' . $host . $path);
  }

  /**
   * News article/index counters (StatisticsNewsAnalytics).
   */
  function recordNewsStatisticsHit() {
    $file = MAS_STATISTICS_ROOT . '/modules/analytics/NewsAnalytics.php';
    if (!is_file($file)) {
      return;
    }
    require_once $file;
    StatisticsNewsAnalytics::recordHit($this);
  }

  function MonthName($no) {
    switch ($no) {
      case 1: return $this->lang('jan');
      case 2: return $this->lang('feb');
      case 3: return $this->lang('mar');
      case 4: return $this->lang('apr');
      case 5: return $this->lang('may');
      case 6: return $this->lang('jun');
      case 7: return $this->lang('jul');
      case 8: return $this->lang('aug');
      case 9: return $this->lang('sep');
      case 10: return $this->lang('oct');
      case 11: return $this->lang('nov');
      case 12: return $this->lang('dec');
    }
  }

  function DayName($no) {
    switch ($no) {
      case 0: return $this->Lang("sunday");
      case 1: return $this->Lang("monday");
      case 2: return $this->Lang("tuesday");
      case 3: return $this->Lang("wednesday");
      case 4: return $this->Lang("thursday");
      case 5: return $this->Lang("friday");
      case 6: return $this->Lang("saturday");
    }
  }

  /**
   * True when this request is CMSMS admin UI.
   */
  protected function statisticsIsAdminRequest() {
    global $CMS_ADMIN_PAGE;
    return isset($CMS_ADMIN_PAGE) && $CMS_ADMIN_PAGE;
  }

  /**
   * Whether debug lines may be written for this request.
   */
}
