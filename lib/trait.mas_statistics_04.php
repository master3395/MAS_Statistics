<?php
/**
 * MAS_Statistics methods, part 4.
 * Kept under 500 lines.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

trait MAS_Statistics_Trait_04
{
  function ShowChart($type, $forcetext=false) {
    if ($forcetext) {
      $this->ShowTextChart($type);
      return;
    }
    switch ($this->charttype) {

      case "graphics" :
      case "text" : {
          $this->ShowTextChart($type);
          break;
        }
      case "jqplot" : {
          $this->ShowJQPlot($type);
          break;
        }
      case "highcharts" : {
          $this->ShowHCPlot($type);
          break;
        }
    }
  }

  function ShowCityAnalytics() {
    // Check if GeoIP is enabled
    if ($this->countrydetection != "geoip") {
      echo "<div class='pageoverflow'><p><em>City-level analytics requires GeoIP country detection. Please enable it in Settings.</em></p></div>";
      return;
    }

    // Check if GeoIP database exists
    if (!MAS_Statistics_GeoIP::hasCity()) {
      echo "<div class='pageoverflow'><p><em>" . htmlspecialchars($this->Lang('geoip_city_missing'), ENT_QUOTES, 'UTF-8') . "</em></p></div>";
      return;
    }

    // Load city analytics module
    $cityAnalyticsFile = MAS_STATISTICS_ROOT . '/modules/analytics/CityAnalytics.php';
    if (!file_exists($cityAnalyticsFile)) {
      return;
    }

    require_once $cityAnalyticsFile;
    $cityAnalytics = new StatisticsCityAnalytics($this);

    // Display header and tip at the top
    echo "<h2>City-Level Geographic Analytics</h2>\n";
    echo "<div class='pageoverflow' style='margin-bottom: 20px;'>\n";
    echo "<p><strong>💡 Tip:</strong> City-level data is collected from the GeoLite2-City database. ";
    echo "Make sure \"Country detection method\" is set to \"GeoIP\" in Settings to collect this data.</p>\n";
    echo "</div>\n";

    // Get data
    $topCities = $cityAnalytics->getTopCities(20);
    $topRegions = $cityAnalytics->getTopRegions(20);
    $timezones = $cityAnalytics->getTimezoneDistribution();

    // Convert city data to format expected by ShowSomeChart
    $cityValues = array();
    $maxCityCount = 0;
    $totalCityCount = 0;
    foreach ($topCities as $city) {
        $cityValues[] = array(
            'label' => $city['city'],
            'value' => $city['count']
        );
        if ($city['count'] > $maxCityCount) {
            $maxCityCount = $city['count'];
        }
        $totalCityCount += $city['count'];
    }
    
    // Use ShowSomeChart for cities (same as Pages)
    if (!empty($cityValues)) {
        $this->ShowSomeChart($this->lang("city"), "city.png", $cityValues, $this->Lang("city"), $totalCityCount, $maxCityCount, $this->Lang("cityaccess"));
    }
    
    // Convert region data to format expected by ShowSomeChart
    $regionValues = array();
    $maxRegionCount = 0;
    $totalRegionCount = 0;
    foreach ($topRegions as $region) {
        $regionValues[] = array(
            'label' => $region['region'],
            'value' => $region['count']
        );
        if ($region['count'] > $maxRegionCount) {
            $maxRegionCount = $region['count'];
        }
        $totalRegionCount += $region['count'];
    }
    
    // Use ShowSomeChart for regions
    if (!empty($regionValues)) {
        $this->ShowSomeChart($this->lang("regions"), "", $regionValues, $this->Lang("region"), $totalRegionCount, $maxRegionCount, $this->Lang("regionaccess"));
    }
    
    // Convert timezone data to format expected by ShowSomeChart
    $timezoneValues = array();
    $maxTimezoneCount = 0;
    $totalTimezoneCount = 0;
    foreach ($timezones as $tz) {
        $timezoneValues[] = array(
            'label' => $tz['timezone'],
            'value' => $tz['count']
        );
        if ($tz['count'] > $maxTimezoneCount) {
            $maxTimezoneCount = $tz['count'];
        }
        $totalTimezoneCount += $tz['count'];
    }
    
    // Use ShowSomeChart for timezones
    if (!empty($timezoneValues)) {
        $this->ShowSomeChart($this->lang("visitortimezone"), "", $timezoneValues, $this->Lang("visitortimezone"), $totalTimezoneCount, $maxTimezoneCount, $this->Lang("timezoneaccess"));
    }
    
    // Assign empty arrays to template since we use ShowSomeChart above
    $smarty = cmsms()->GetSmarty();
    $smarty->assign('top_cities', array());
    $smarty->assign('top_regions', array());
    $smarty->assign('timezones', array());
    $smarty->assign('module', $this);
    $smarty->assign('icon', 'city.png');
    $smarty->assign('iconset', $this->iconset);

    echo $this->ProcessTemplate('cityanalytics.tpl');
  }

  function GetVisitorInfo($visitorid) {
    $db=cmsms()->GetDb();
    $query="SELECT * FROM ".cms_db_prefix()."module_stat_visitors WHERE id=?";
    $params=array($visitorid);
    $dbresult=$db->Execute($query,$params);
    if ($dbresult && $dbresult->RecordCount()) {
      $visitor=$dbresult->FetchRow();
      return $visitor;
    }
    return false;
  }

  /**
   * @param bool $previous
   * @param int $id
   * @param int $listPage 1-based page (Visitors tab passes same page for online + previous lists).
   */
  function ShowOnline($previous=false,$id=0,$listPage=1) {
    $db=cmsms()->GetDb();
    $smarty = cmsms()->GetSmarty();
    $adminCleanGap = 120;
    $lastAdminClean = (int) $this->GetPreference('admin_cleanup_last', 0);
    if (time() - $lastAdminClean >= $adminCleanGap) {
      $this->CleanVisitors();
    }
    $limit=time()-$this->visitorlimit;
    $listCap = (int) $this->visitorlistlimit;
    if ($listCap < 1) {
      $listCap = 500;
    }
    if ($listCap > 10000) {
      $listCap = 10000;
    }
    $columns = "id, remoteaddr, remotehost, lastpage, lastseen, pagecount, timezone";
    if ($previous) {
      $query="SELECT ".$columns." FROM ".cms_db_prefix()."module_stat_visitors WHERE lastseen<? ORDER BY lastseen DESC, id DESC LIMIT ".(int)$listCap;
    } else {
      $query="SELECT ".$columns." FROM ".cms_db_prefix()."module_stat_visitors WHERE lastseen>? ORDER BY lastseen DESC, id DESC LIMIT ".(int)$listCap;
    }
    $params=array($limit);
    $dbresult=$db->Execute($query,$params);
    $fetched = array();
    if ($dbresult) {
      while ($v = $dbresult->FetchRow()) {
        $fetched[] = $v;
      }
    }

    $totalRows = count($fetched);
    $perPage = $this->GetAdminStatPerPage();
    $page = (int) $listPage;
    if ($page < 1) {
      $page = 1;
    }
    $offset = 0;
    if ($perPage > 0 && $totalRows > $perPage) {
      $pageCount = (int) ceil($totalRows / $perPage);
      if ($page > $pageCount) {
        $page = $pageCount;
      }
      if ($page < 1) {
        $page = 1;
      }
      $offset = ($page - 1) * $perPage;
      $slice = array_slice($fetched, $offset, $perPage);
    } else {
      $page = 1;
      $offset = 0;
      $slice = $fetched;
    }
    $pagination = $this->AdminStatisticsBuildPaginationBar($totalRows, $perPage, $page);

    if (!empty($slice)) {
      if ($previous) {
        $smarty->assign("title",$this->Lang("previousvisitors"));
      } else {
        $smarty->assign("title",$this->Lang("onlinevisitors"));
      }


      $smarty->assign("icon","visitors.png");
      $headers=array();
      if (!$previous) {
        $headers=array($this->lang("IP"),$this->lang("Host"),$this->lang("lastpageaccess"),$this->lang("currentpage"),$this->lang("pagecount"),$this->Lang("Status"));
        // Add timezone column if GeoIP is enabled
        if ($this->countrydetection=="geoip" && MAS_Statistics_GeoIP::hasCity()) {
          array_splice($headers, 4, 0, $this->Lang("visitortimezone"));
        }
      } else {
        $headers=array($this->lang("IP"),$this->lang("Host"),$this->lang("lastpageaccess"),$this->lang("currentpage"),$this->lang("pagecount"));
        // Add timezone column for previous visitors too if GeoIP is enabled
        if ($this->countrydetection=="geoip" && MAS_Statistics_GeoIP::hasCity()) {
          array_splice($headers, 4, 0, $this->Lang("visitortimezone"));
        }
      }
      $smarty->assign("headers",$headers);

      $rows=array();
      foreach ($slice as $visitor) {
        $remoteaddr=$visitor["remoteaddr"];
        $host=$visitor["remotehost"];//$this->GetHostFromIP($visitor["remoteaddr"]);
        if ($this->visitortracking=="1") {
          $remoteaddr=$this->CreateLink($id,"defaultadmin",0,$remoteaddr,array("trackid"=>$visitor["id"],"activetab"=>"tracking","show"=>"visitors"));
          $host=$this->CreateLink($id,"defaultadmin",0,$host,array("trackid"=>$visitor["id"],"activetab"=>"tracking","show"=>"visitors"));
        }
        $row=array($remoteaddr,$host);
        $timeago=time()-$visitor["lastseen"];
        if ($timeago < 60) {
          $timeago=$timeago."&nbsp;".$this->lang("Seconds")."&nbsp;".$this->lang("ago");
        } elseif ($timeago < 3600) {
          $minutesago=floor($timeago/60);
          $secondsago=$timeago-($minutesago*60);
          if ($minutesago == 1) {
            $timeago=$minutesago."&nbsp;".$this->lang("Minute")."&nbsp;".$secondsago."&nbsp;".$this->lang("Seconds")."&nbsp;".$this->lang("ago");
          } else {
            $timeago=$minutesago."&nbsp;".$this->lang("Minutes")."&nbsp;".$secondsago."&nbsp;".$this->lang("Seconds")."&nbsp;".$this->lang("ago");
          }
        } else {

          $hoursago=floor($timeago/3600);
          $minutesago=floor(($timeago-($hoursago*3600))/60);
          $secondsago=$timeago-(($hoursago*3600)+($minutesago*60));
          if ($hoursago == 1) {
            if ($minutesago == 1) {
              $timeago=$hoursago."&nbsp;".$this->lang("Hour")."&nbsp;".$minutesago."&nbsp;".$this->lang("Minute")."&nbsp;".$secondsago."&nbsp;".$this->lang("Seconds")."&nbsp;".$this->lang("ago");
            } else {
              $timeago=$hoursago."&nbsp;".$this->lang("Hour")."&nbsp;".$minutesago."&nbsp;".$this->lang("Minutes")."&nbsp;".$secondsago."&nbsp;".$this->lang("Seconds")."&nbsp;".$this->lang("ago");
            }
          } else {
            if ($minutesago == 1) {
              $timeago=$hoursago."&nbsp;".$this->lang("Hours")."&nbsp;".$minutesago."&nbsp;".$this->lang("Minute")."&nbsp;".$secondsago."&nbsp;".$this->lang("Seconds")."&nbsp;".$this->lang("ago");
            } else {
              $timeago=$hoursago."&nbsp;".$this->lang("Hours")."&nbsp;".$minutesago."&nbsp;".$this->lang("Minutes")."&nbsp;".$secondsago."&nbsp;".$this->lang("Seconds")."&nbsp;".$this->lang("ago");
            }
          }
        }

        $row[]=$timeago;
        $row[]=$this->GetShortPageTitle($visitor["lastpage"]);
        
        // Add timezone column if GeoIP is enabled (before pagecount)
        if ($this->countrydetection=="geoip" && MAS_Statistics_GeoIP::hasCity()) {
          $timezone_display = "-";
          if (!empty($visitor["timezone"])) {
            $timezone_display = $visitor["timezone"];
          }
          $row[]=$timezone_display;
        }
        
        $row[]=$this->FormatAdminStatNumber($visitor["pagecount"]);

        if (!$previous) {
          $status=$this->Lang("Active");
          $timeago=time()-$visitor["lastseen"];
          if ($timeago>$this->activelimit) $status=$this->Lang("Inactive");

          $row[]=$status;
        }
        $rows[]=$row;
      }
      $smarty->assign("rows",$rows);

      if ($pagination !== '') {
        echo $pagination;
      }
      echo $this->ProcessTemplate("stattable.tpl");
      if ($pagination !== '') {
        echo $pagination;
      }

    } else {
      if ($previous) {
        $this->ShowNoStats($this->Lang("previousvisitors"));
      } else {
        $this->ShowNoStats($this->Lang("onlinevisitors"));
      }
    }

  }


  function ShowVisitors($id=0) {
    $page = (int) $this->adminStatsNavPage;
    if ($page < 1) {
      $page = 1;
    }
    $this->ShowOnline(false, $id, $page);
    $this->ShowOnline(true, $id, $page);
  }


  function ShowOtherStats() {
  }

  function GetPageAliasFromID($content_id) {
    $db=cmsms()->GetDb();
    $query="SELECT content_alias FROM ".cms_db_prefix()."content WHERE content_id=?";
    $dbresult=$db->Execute($query,array($content_id));
    if (!$dbresult || $dbresult->RecordCount()==0) return $content_id;
    $row=$dbresult->FetchRow();
    return $row["content_alias"];
  }

  function InternalGetPageTitle($content_alias, $forcemenutext=false) {
    $db=cmsms()->GetDb();
    $query="SELECT content_name,menu_text FROM ".cms_db_prefix()."content WHERE content_alias=? OR content_id=?";
    $dbresult=$db->Execute($query,array($content_alias,$content_alias));
    if (!$dbresult || $dbresult->RecordCount()==0) return $content_alias;
    $row=$dbresult->FetchRow();
    $name=trim($row["content_name"]);
    if ($name=="") $name=trim($row["menu_text"]);
    if (trim($row["menu_text"])!="" && $forcemenutext) $name=trim($row["menu_text"]);

    if ($name=="") $name=$this->Lang("notitle");

    return $name;
  }

  function GetPageTitle($content_alias) {
    $result = $this->InternalGetPageTitle($content_alias);
    return str_replace(" ","&nbsp;",$result." (".$content_alias.")");
  }

  function GetShortPageTitle($content_alias, $maxlen = 30) {
    $result = $this->InternalGetPageTitle($content_alias);
    if (strlen($result) > $maxlen) {
      $result = substr($result, 0, $maxlen-3)."...";
    }
    $result=str_replace(" ","&nbsp;",$result);
    return $result;
  }

  function GetMaxSeckey($name,$default=false) {
    $db=cmsms()->GetDb();
    $query="SELECT seckey FROM ".cms_db_prefix()."module_stat_data WHERE name=? ORDER BY value DESC LIMIT 1";
    $params=array($name);
    $dbresult=$db->Execute($query,$params);
    if ($dbresult && $dbresult->RecordCount()) {
      $row=$dbresult->FetchRow();
      return $row["seckey"];
    } else {
      return $default;
    }
  }


  /**
   * Highest seckey for a counter, skipping labels (e.g. legacy "Other" bucket).
   *
   * @param string $name
   * @param array $skipKeys
   * @param mixed $default
   * @return mixed
   */
  function GetTopSeckeySkipping($name, $skipKeys = array('Other'), $default = false) {
    $rows = $this->GetValues($name, 'value', 'DESC', 10);
    if (!is_array($rows)) {
      return $default;
    }
    $skip = array_flip(array_map('strval', $skipKeys));
    foreach ($rows as $row) {
      if (!isset($row['label'])) {
        continue;
      }
      $label = (string) $row['label'];
      if ($label === '' || isset($skip[$label])) {
        continue;
      }
      return $label;
    }
    return $default;
  }

  function GetStatsEmailTopBrowserVars() {
    $top = $this->GetPopularClientDisplayLabel('count_browser');
    $note = '';
    $legacyOther = $this->GetLegacyOtherHitCount('count_browser');
    if ($legacyOther > 0) {
      $note = sprintf($this->Lang('stat_email_legacy_other_note'), $this->FormatAdminStatNumber($legacyOther));
    }
    return array('topbrowser' => $top, 'topbrowser_note' => $note);
  }

  function GetStatsEmailTopOsVars() {
    $top = $this->GetPopularClientDisplayLabel('count_os');
    $note = '';
    $legacyOtherOs = $this->GetLegacyOtherHitCount('count_os');
    if ($legacyOtherOs > 0) {
      $note = sprintf($this->Lang('stat_email_legacy_other_note'), $this->FormatAdminStatNumber($legacyOtherOs));
    }
    return array('topos' => $top, 'topos_note' => $note);
  }

  function assignStatsEmailTopClientVars() {
    $vars = array_merge($this->GetStatsEmailTopBrowserVars(), $this->GetStatsEmailTopOsVars());
    $this->SmartyAssign($vars);
    $rootSmarty = $this->getStatsEmailSmarty();
    if (is_object($rootSmarty)) {
      foreach ($vars as $key => $val) {
        $rootSmarty->assign($key, $val);
      }
    }
  }


  /**
   * Label for "most popular" client stats: skip legacy Other when a known runner-up exists.
   *
   * @param string $name count_browser|count_os
   * @param mixed $default
   * @return string
   */
}
