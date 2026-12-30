<?php
/**
 * MAS_Statistics methods, part 1.
 * Kept under 500 lines.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

trait MAS_Statistics_Trait_01
{
  function GetVersion() {
    static $cachedVersion = null;
    if ($cachedVersion !== null) {
      return $cachedVersion;
    }
    $ini = MAS_STATISTICS_ROOT . DIRECTORY_SEPARATOR . 'moduleinfo.ini';
    if (is_readable($ini)) {
      $data = @parse_ini_file($ini, true, INI_SCANNER_RAW);
      if (is_array($data) && isset($data['module']['version'])) {
        $v = trim((string) $data['module']['version'], " \t\n\r\0\x0B\"'");
        if ($v !== '') {
          $cachedVersion = $v;
          return $cachedVersion;
        }
      }
    }
    $cachedVersion = '3.0.0';
    return $cachedVersion;
  }

  function GetName() {
    return 'MAS_Statistics';
  }

  function GetFriendlyName() {
    return $this->Lang('friendlyname');
  }

  function IsPluginModule() {
    return true;
  }

  function HasAdmin() {
    return true;
  }

  function GetAdminSection() {
    // Use preference with default 'extensions'
    $default = 'extensions';
    $config = cms_utils::get_config();
    if (isset($config['statistics_default_admin_section'])) {
      $default = $config['statistics_default_admin_section'];
    }
    return $this->GetPreference(self::PREF_ADMIN_SECTION, $default);
  }

  function GetAdminDescription() {
    return $this->Lang('moddescription');
  }

  function UninstallPostMessage() {
    return $this->lang('postuninstallmessage');
  }

  function GetHelp($lang='en_US') {
    require_once MAS_STATISTICS_ROOT . '/lib/class.mas_statistics_docs.php';
    return MAS_Statistics_Docs::fetchHelp($this);
  }

  function GetMinimumPHPVersion() {
    return '7.4.0';
  }

  function VisibleToAdminUser() {
    return ($this->CheckPermission('View Statistics') || $this->CheckPermission('Administrate Statistics'));
  }

  function GetAuthor() {
    return 'Morten Poulsen';
  }

  function GetAuthorEmail() {
    return 'morten@poulsen.org';
  }

  function GetChangeLog() {
    static $cachedChangelog = null;
    if ($cachedChangelog !== null) {
      return $cachedChangelog;
    }
    $inc = MAS_STATISTICS_ROOT . '/changelog.inc';
    if (is_readable($inc)) {
      $cachedChangelog = (string) file_get_contents($inc);
      return $cachedChangelog;
    }
    $tplPath = MAS_STATISTICS_ROOT . '/templates/changelog.tpl';
    if (is_readable($tplPath)) {
      $cachedChangelog = (string) file_get_contents($tplPath);
      return $cachedChangelog;
    }
    $cachedChangelog = $this->ProcessTemplate("changelog.tpl");
    return $cachedChangelog;
  }

  /**
   * Module Manager About: tabbed like other MAS modules, with CMSMS core fallback.
   */
  function GetAbout() {
    require_once MAS_STATISTICS_ROOT . '/lib/class.mas_statistics_docs.php';
    return MAS_Statistics_Docs::fetchAbout($this);
  }

  function InstallPostMessage() {
    return $this->lang('postinstallmessage');
  }

  function MinimumCMSVersion() {
    return "2.2.0";
  }

  # deprecated in CMSMS API needs to be moved (JM)
  function SetParameters() {
    $this->RestrictUnknownParams();
    $this->RegisterModulePlugin();

    $this->CreateParameter('what', "", $this->Lang('help_what'));
    $this->SetParameterType('what',CLEAN_STRING);

    $this->CreateParameter('how', "dont", $this->Lang('help_how'));
    $this->SetParameterType('how',CLEAN_STRING);

    $this->CreateParameter('howmany', "5", $this->Lang('help_howmany'));
    $this->SetParameterType('howmany',CLEAN_INT);

    $this->CreateParameter('style', '', $this->Lang('help_widget_style'));
    $this->SetParameterType('style', CLEAN_STRING);
    $this->CreateParameter('template', '', $this->Lang('help_widget_template'));
    $this->SetParameterType('template', CLEAN_STRING);
    $this->CreateParameter('label', '', $this->Lang('help_widget_label'));
    $this->SetParameterType('label', CLEAN_STRING);
    $this->CreateParameter('theme', 'light', $this->Lang('help_widget_theme'));
    $this->SetParameterType('theme', CLEAN_STRING);
    $this->CreateParameter('animate', '0', $this->Lang('help_widget_animate'));
    $this->SetParameterType('animate', CLEAN_INT);
    $this->CreateParameter('max', '0', $this->Lang('help_widget_max'));
    $this->SetParameterType('max', CLEAN_INT);

    $this->SetParameterType('show',CLEAN_STRING);
  }

  function GetHeaderHTML() {
    $root = rtrim(cmsms()->config['root_url'], '/');
    $css = '<link rel="stylesheet" type="text/css" href="' . $root . '/modules/MAS_Statistics/jqplot.css" />';
    $mobile = MAS_STATISTICS_ROOT . '/assets/css/statistics-admin-mobile.css';
    if (is_file($mobile)) {
      $css .= '<link rel="stylesheet" type="text/css" href="' . $root . '/modules/MAS_Statistics/assets/css/statistics-admin-mobile.css?v=' . (int) filemtime($mobile) . '" />';
    }
    return $css;
  }

  function GetSummaryOutput() {
    
    $smarty = cmsms()->GetSmarty();
    $headers=array($this->lang("statitem"),$this->Lang("Count"));
    $smarty->assign('headers',$headers);
    $smarty->assign('icon',"summary.png");
    $smarty->assign('title',$this->Lang("summary"));
    $rows=array();

    $rows[]=array($this->lang("totalhits"),$this->FormatAdminStatNumber($this->GetValue("count_total","",0)));
    $rows[]=array($this->lang("totalpageviews"),$this->FormatAdminStatNumber($this->GetValue("count_total_pageviews","",0)));
    $rows[]=array($this->lang("hitstoday"),$this->FormatAdminStatNumber($this->GetValue("count_day",date("Ymd",time()),0)));
    if ((date("W",time())>5) AND (date("j",time())==1)) {
      $rows[]=array($this->lang("hitsthisweek"),$this->FormatAdminStatNumber($this->GetValue("count_week",(date("Y",time())-1).date("W",time()),0)));
    } else {
      $rows[]=array($this->lang("hitsthisweek"),$this->FormatAdminStatNumber($this->GetValue("count_week",date("YW",time()),0)));
    }

    $rows[]=array($this->lang("hitsthismonth"),$this->FormatAdminStatNumber($this->GetValue("count_month",date("Ym",time()),0)));
    $rows[]=array($this->lang("hitsthisyear"),$this->FormatAdminStatNumber($this->GetValue("count_year",date("Y",time()),0)));
    $rows[]=array($this->lang("mostpopularbrowser"),$this->GetPopularClientDisplayLabel("count_browser"));
    $rows[]=array($this->lang("mostpopularOS"),$this->GetPopularClientDisplayLabel("count_os"));
    $legacyBrowser = $this->GetLegacyOtherHitCount("count_browser");
    if ($legacyBrowser > 0) {
      $rows[]=array($this->Lang("stat_legacy_other_row_browser"), $this->FormatAdminStatNumber($legacyBrowser));
    }
    $legacyOs = $this->GetLegacyOtherHitCount("count_os");
    if ($legacyOs > 0) {
      $rows[]=array($this->Lang("stat_legacy_other_row_os"), $this->FormatAdminStatNumber($legacyOs));
    }
    $rows[]=array($this->lang("bounces"),$this->FormatAdminStatNumber($this->GetValue("count_bounces")));
    $maxcountry=$this->GetMaxSeckey("count_country");
    
    //if (strlen($maxcountry)==2) */
    //echo $maxcountry;
    if (!$maxcountry) {
      $maxcountry=$this->Lang("noneyet");
    } else {
      $maxcountry=$this->GetCountryName($maxcountry);
    }
    //echo $maxcountry;
    $rows[]=array($this->lang("mostpopularcountry"),$maxcountry);
    $db=cmsms()->GetDb();
    $limit=time()-$this->activelimit;
    $sqlCount = "SELECT COUNT(*) FROM ".cms_db_prefix()."module_stat_visitors WHERE lastseen>?";
    $currentlyactive = (int) $db->GetOne($sqlCount, array($limit));
    if ($currentlyactive==0) {
      $currentlyactiveDisplay = $this->Lang("none");
    } else {
      $currentlyactiveDisplay = $this->FormatAdminStatNumber($currentlyactive);
    }
    $rows[]=array($this->lang("currentlyactive"),$currentlyactiveDisplay);
    $smarty->assign('rows',$rows);
    $smarty->assign('rowcount',count($rows));

    return $this->ProcessTemplate("stattable.tpl");

  }

  function GetDashboardOutput() {
    if (!$this->VisibleToAdminUser()) return "";
    return $this->GetSummaryOutput();
  }

  function ShowSummary() {
    echo $this->GetSummaryOutput();
  }

  function ShowIcons($id,$returnid) {
    $config = cmsms()->GetConfig();
    $smarty = cmsms()->GetSmarty();
    $smarty->assign('rooturl', $config["root_url"]);
    
    $smarty->assign('summaryurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"summary"),"",true));
    $smarty->assign('summarytitle', $this->Lang("summary"));

    $smarty->assign('daysurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"days"),"",true));
    $smarty->assign('daystitle', $this->Lang("Days"));

    $smarty->assign('weekdaysurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"weekdays"),"",true));
    $smarty->assign('weekdaystitle', $this->Lang("weekdays"));

    $smarty->assign('timesurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"timeofday"),"",true));
    $smarty->assign('timestitle', $this->Lang("timeofday"));

    $smarty->assign('weeksurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"weeks"),"",true));
    $smarty->assign('weekstitle', $this->Lang("Weeks"));

    $smarty->assign('monthsurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"months"),"",true));
    $smarty->assign('monthstitle', $this->Lang("Months"));

    $smarty->assign('yearsurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"years"),"",true));
    $smarty->assign('yearstitle', $this->Lang("Years"));

    $smarty->assign('browsersurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"browsers"),"",true));
    $smarty->assign('browserstitle', $this->Lang("Browsers"));

    $smarty->assign('smartphonesurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"smartphones"),"",true));
    $smarty->assign('smartphonestitle', $this->Lang("smartphones"));

    $smarty->assign('osesurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"oses"),"",true));
    $smarty->assign('osestitle', $this->Lang("OSes"));

    if ($this->countrydetection!="disabled") {
      $smarty->assign('countriesurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"countries"),"",true));
      $smarty->assign('countriestitle', $this->Lang("Countries"));
      $smarty->assign('hosttldurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"hosttld"),"",true));
      $smarty->assign('hosttldtitle', $this->Lang("stat_host_tld_tab"));
      
      // Add City icon if a city-capable GeoIP database is loaded
      if ($this->countrydetection=="geoip" && MAS_Statistics_GeoIP::hasCity()) {
        $smarty->assign('cityanalyticsurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"cityanalytics"),"",true));
        $smarty->assign('cityanalyticstitle', $this->lang("city"));
      }
    }

    $smarty->assign('bounceurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"bounceanalytics"),"",true));
    $smarty->assign('bouncetitle', $this->Lang("bounceanalytics"));
    $smarty->assign('mobileurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"mobileanalytics"),"",true));
    $smarty->assign('mobiletitle', $this->Lang("mobileanalytics"));
    $smarty->assign('journeyurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"visitorjourney"),"",true));
    $smarty->assign('journeytitle', $this->Lang("visitorjourney"));
    $smarty->assign('keywordpagesurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"keywordpages"),"",true));
    $smarty->assign('keywordpagestitle', $this->Lang("keywordpages"));
    $smarty->assign('entryexiturl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"entryexit"),"",true));
    $smarty->assign('entryexittitle', $this->Lang("entryexit"));
    $smarty->assign('realtimeurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"realtime"),"",true));
    $smarty->assign('realtimetitle', $this->Lang("realtime"));

    $smarty->assign('pagesurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"pages"),"",true));
    $smarty->assign('pagestitle', $this->Lang("pages"));

    $smarty->assign('referersurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"referers"),"",true));
    $smarty->assign('refererstitle', $this->Lang("referers"));

    $smarty->assign('searchenginesurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"searchengines"),"",true));
    $smarty->assign('searchenginestitle', $this->Lang("searchengines"));

    $smarty->assign('robotsurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"robots"),"",true));
    $smarty->assign('robotstitle', $this->Lang("robots"));

    $smarty->assign('visitorsurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"visitors"),"",true));
    $smarty->assign('visitorstitle', $this->Lang("visitors"));

    if ($this->jsdetects=="1") {
      $smarty->assign('resolutionsurl',$this->CreateLink($id,"defaultadmin",$returnid,"",array("show"=>"resolutions"),"",true));
      $smarty->assign('resolutionstitle', $this->Lang("screenresolutions"));
    }
    $smarty->assign('iconset',$this->iconset);
    echo $this->ProcessTemplate("iconlist.tpl");
  }

  function GetHostFromIP($ip,$alwaysreturnbool=false) {
    $host=@gethostbyaddr($ip);
    if ($host==$ip) {
      if ($alwaysreturnbool) {
        return false;
      } else {
        return $ip;
      }
    }
    return $host;
  }

  function GetSuperDomain() {
    $host=$this->GetHostFromIP($_SERVER['REMOTE_ADDR']);
    if ($host==$_SERVER['REMOTE_ADDR']) return "";
    $pos=strrpos($host,".");
    $superdomain=substr($host,$pos+1);
    $superdomain=str_replace("..",".",$superdomain);
    return trim($superdomain);
  }

  function DoComplete() {
    $db=cmsms()->GetDb();
    $this->InsertVisitor();
    $this->IncreaseValue("count_total");
    $this->IncreaseValue("count_day",date("Ymd",time()));
    if ((date("W",time())>5) AND (date("j",time())==1)) {
      $this->IncreaseValue("count_week",(date("Y",time())-1).date("W",time()));
    } else {
      $this->IncreaseValue("count_week",date("YW",time()));
    }
    $this->IncreaseValue("count_month",date("Ym",time()));
    $this->IncreaseValue("count_year",date("Y",time()));

    $this->IncreaseValue("count_weekday",date("w",time()));
    $this->IncreaseValue("count_time",date("H",time()));
    
    $config = cmsms()->GetConfig();
    include_once(MAS_STATISTICS_ROOT."/browsersniffer.php");

    $sniffer=new BrowserSniffer();

    $this->IncreaseValue("count_browser",$sniffer->GetBrowser($this->extrarobots));
    $this->IncreaseValue("count_os",$sniffer->GetOS());
    if ($sniffer->IsSmartPhone()) {
      $this->IncreaseValue("count_smartphone",$sniffer->smartphone);
    }
    $this->RecordDeviceCategory($sniffer);
    $this->CountCountry();
    StatisticsHostTld::recordFromVisit($this);
    $this->recordNewsStatisticsHit();

    // Track city and region data if GeoIP is enabled
    if ($this->countrydetection == "geoip") {
      try {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
        $record = MAS_Statistics_GeoIP::lookup($ip);
        if ($record) {
          if (!empty($record->city)) {
            $this->IncreaseValue("count_city", $record->city);
          }
          if (!empty($record->region)) {
            $this->IncreaseValue("count_region", $record->region);
          }
          if (!empty($record->time_zone)) {
            $this->IncreaseValue("count_timezone", $record->time_zone);
          }
        }
      } catch (Exception $e) {
        error_log('[MAS_Statistics] GeoIP city lookup failed');
      }
    }

    $this->SaveRefererData();
  }

  function detectGeoIpCountryCode() {
    static $detectedas = false;
    static $resolved = false;
    if ($resolved) {
      return $detectedas;
    }
    $resolved = true;
    $detectedas = false;
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $countrycode = MAS_Statistics_GeoIP::countryCode($ip);
    if ($countrycode) {
      $detectedas = $countrycode;
    }
    return $detectedas;
  }

  function DetectCountry() {
    $mode = $this->GetPreference("countrydetection", "superdomain");
    if ($mode === "geoip") {
      return $this->detectGeoIpCountryCode();
    }
    if ($mode === "superdomain") {
      $country = $this->GetSuperDomain();
      return ($country !== "") ? $country : false;
    }
    return false;
  }

  function CountCountry() {
    $mode = $this->GetPreference("countrydetection", "superdomain");
    if ($mode === "disabled") {
      return;
    }
    $country = false;
    if ($mode === "geoip") {
      $country = $this->detectGeoIpCountryCode();
    } elseif ($mode === "superdomain") {
      $country = $this->GetSuperDomain();
      if ($country === "") {
        $country = false;
      }
    }
    if ($country) {
      $this->IncreaseValue("count_country", $country);
    }
  }

  /*function DoUpdate() {
    $this->UpdateVisitor();
  }*/

}
