<?php
/**
 * MAS_Statistics methods, part 6.
 * Kept under 500 lines.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

trait MAS_Statistics_Trait_06
{
  function IgnoreThisIP() {
    if ($this->ignoreips!="") {
      $ip = $_SERVER["REMOTE_ADDR"];
      if (isset($ip)) {
        $badips=explode(";",$this->ignoreips);
        foreach($badips as $badip) {
          if (fnmatch(trim($badip),$ip)) {
            $this->Log("Ignoring visitor because of ignore IP-list (".$ip.")");
            return true;
          }
        }
      }
    }
    return false;
  }


  function IgnoreThisAdmin() {
    if ($this->ignoreadmins!="1") return false;
    $ignoreips=$this->GetPreference("adminips");
    if ($ignoreips!="") {
      $ip = $_SERVER["REMOTE_ADDR"];
      if (isset($ip)) {
        $badips=explode(";",$ignoreips);
        foreach($badips as $badip) {
          if (fnmatch(trim($badip),$ip)) {
            $this->Log("Ignoring visitor because of ignore Admin-IP-list (".$ip.")");
            return true;
          }
        }
      }
    }
    return false;
  }

  function IgnoreThisVisitor() {
    if ($this->ignorevisitors!="") {
      $ip = $_SERVER["REMOTE_ADDR"];
      $host=$this->GetHostFromIP($ip);
      if (isset($ip) && $host!=$ip) {
        $badvisitors=explode(";",$this->ignorevisitors);
        foreach($badvisitors as $badvisitor) {
          if (trim($badvisitor)!="") {
            $badvisitor="/".trim($badvisitor)."/i";
            if (preg_match($badvisitor,$host)) {
              //if (fnmatch(trim(strtolower($badvisitor)),strtolower($host))) {
              $this->Log("Ignoring visitor because of ignore visitor-list (".$host.")");
              return true;
            }
          }
        }
      }
    }
    return false;
  }

  function IgnoreReferer($referer) {
    // Legacy function - kept for backward compatibility
    // This function still filters out internal referrers for other uses
    // But ShouldIgnoreReferer() is used for saving referrers (allows internal)
    if ($this->ignorereferers!="") {
      $badreferers=explode(";",$this->ignorereferers);
      foreach($badreferers as $badreferer) {
        if (trim($badreferer)!="") {
          $badreferer="/".trim($badreferer)."/i";
          if (preg_match($badreferer,$referer)) {
            $this->Log("Ignoring visitor because of ignore referer-list (".$referer.")");
            return true;
          }
        }
      }
    }
    
    $config = cmsms()->GetConfig();
    
    // Check against root URL from config
    $rooturl=str_replace('/','\/',$config["root_url"]);
    $rooturl="/".$rooturl."/i";
    if (preg_match($rooturl,$referer)) {
      $this->Log("Ignoring visitor because of self-referer (".$referer.")");
      return true;
    }
    
    // Also check for common internal referer patterns
    // Match any variation of the site's domain (with or without protocol, www, port, etc.)
    $hostname = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
    if (!empty($hostname)) {
      // Extract domain without port
      $domain = preg_replace('/:.*$/', '', $hostname);
      // Remove www. prefix for matching
      $domain_clean = preg_replace('/^www\./', '', $domain);
      
      // Check if referer contains the site's domain (case-insensitive)
      if (preg_match("/".preg_quote($domain_clean, '/')."/i", $referer)) {
        $this->Log("Ignoring visitor because of self-referer domain match (".$referer.")");
        return true;
      }
      
      // Also check with www prefix
      if (preg_match("/www\." . preg_quote($domain_clean, '/')."/i", $referer)) {
        $this->Log("Ignoring visitor because of self-referer domain match (".$referer.")");
        return true;
      }
    }
    
    return false;
  }

  function ShouldIgnoreReferer($referer) {
    // Check manual ignore list
    if ($this->ignorereferers!="") {
      $badreferers=explode(";",$this->ignorereferers);
      foreach($badreferers as $badreferer) {
        if (trim($badreferer)!="") {
          $badreferer="/".trim($badreferer)."/i";
          if (preg_match($badreferer,$referer)) {
            $this->Log("Ignoring referer because of ignore referer-list (".$referer.")");
            return true;
          }
        }
      }
    }
    
    // Check if internal referrer filtering is enabled
    if ($this->filterinternalreferers == "1") {
      $config = cmsms()->GetConfig();
      
      // Check against root URL from config
      $rooturl=str_replace('/','\/',$config["root_url"]);
      $rooturl="/".$rooturl."/i";
      if (preg_match($rooturl,$referer)) {
        $this->Log("Ignoring internal referer (filtering enabled) (".$referer.")");
        return true;
      }
      
      // Also check for common internal referer patterns
      $hostname = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
      if (!empty($hostname)) {
        // Extract domain without port
        $domain = preg_replace('/:.*$/', '', $hostname);
        // Remove www. prefix for matching
        $domain_clean = preg_replace('/^www\./', '', $domain);
        
        // Check if referer contains the site's domain (case-insensitive)
        if (preg_match("/".preg_quote($domain_clean, '/')."/i", $referer)) {
          $this->Log("Ignoring internal referer (filtering enabled) (".$referer.")");
          return true;
        }
        
        // Also check with www prefix
        if (preg_match("/www\." . preg_quote($domain_clean, '/')."/i", $referer)) {
          $this->Log("Ignoring internal referer (filtering enabled) (".$referer.")");
          return true;
        }
      }
    }
    
    return false;
  }

  function IgnoreRobot() {
    include_once(MAS_STATISTICS_ROOT."/browsersniffer.php");
    $sniffer=new BrowserSniffer();
    if ($sniffer->IsRobot($this->extrarobots)) {
      $this->IncreaseValue("count_robot",$sniffer->robot);
      if ($this->ignorerobots=="1") {
        $this->Log("Ignoring visitor because it was recognized as a robot (".$sniffer->robot.")");
        return true;
      }
    }
    return false;
  }

  function IgnoreVisitor() {
    static $alreadybeenhere=false;
    if ($alreadybeenhere) {
      $this->Log("Ignoring visitor because of already seen this session");
      return true;
    } else {
      $alreadybeenhere=true;
    }
    if ($this->IgnoreThisVisitor()) return true;
    if ($this->IgnoreThisIP()) return true;
    if ($this->IgnoreThisPage()) return true;
    if ($this->IgnoreRobot()) return true;
    if ($this->IgnoreThisAdmin()) return true;
    return false;
  }

  function VisitorActive() {
    $db=$this->GetDb();
    $limit=time()-$this->activelimit;
    $query="SELECT id FROM ".cms_db_prefix()."module_stat_visitors WHERE lastseen<? AND sessionid=?";
    $params=array($limit,session_id());
    $dbresult=$db->Execute($query,$params);

    if ($dbresult && $dbresult->RecordCount()) return true; else return false;
  }

  function UpdateVisitor($id) {
    $this->IncreaseValue("count_access_page",$this->getcms("content_alias"));
    if ($this->counturlaccess=="1") {
      $this->IncreaseValue("count_access_url",$this->GetCurrentURL());
    }
    $db=$this->GetDb();
    $query="UPDATE ".cms_db_prefix()."module_stat_visitors SET lastseen=?,lastpage=?,pagecount=pagecount+1 WHERE sessionid=?";
    $params=array(time(),$this->getcms("content_id"),session_id());
    $dbresult=$db->Execute($query,$params);

    if ($this->visitortracking=="1") {
      //$id=$this->ExistingVisitor();

      $query="INSERT INTO ".cms_db_prefix()."module_stat_visitortrack (visitorid,accesstime,pageid) VALUES (?,?,?)";
      $params=array($id,time(),$this->getcms("content_id"));
      $dbresult=$db->Execute($query,$params);
    }
    $this->recordNewsStatisticsHit();
    if ($dbresult && $db->Affected_Rows()) {
      return true;
    }
    return false;
  }

  function InsertVisitor() {
    $this->IncreaseValue("count_first_page",$this->getcms("content_alias"));
    $this->IncreaseValue("count_access_page",$this->getcms("content_alias"));
    if ($this->counturlaccess=="1") {
      $this->IncreaseValue("count_access_url",$this->GetCurrentURL());
    }
    
    $remoteaddr = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    if ($this->iphandling == "half") {
      $remoteaddr = StatisticsVisitor::anonymizeHalf($remoteaddr);
    } elseif ($this->iphandling == "none") {
      $remoteaddr = $this->Lang("ipnotrecorded");
    } else {
      $remoteaddr = StatisticsVisitor::fitRemoteAddrForDb($remoteaddr);
    }
    $db=cmsms()->GetDb();
    $newid=$db->GenID(cms_db_prefix()."module_stat_visitors_seq");
    

    $referer="";
    if (isset($_SERVER['HTTP_REFERER'])) $referer=$_SERVER['HTTP_REFERER'];
    
    // Get geographic data from GeoIP2
    $country = null;
    $city = null;
    $region = null;
    $timezone = null;
    $latitude = null;
    $longitude = null;
    
    if ($this->countrydetection == "geoip") {
      try {
        $lookupIp = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
        $record = MAS_Statistics_GeoIP::lookup($lookupIp);
        if ($record) {
          $country = $record->country_code;
          $city = $record->city;
          $region = $record->region;
          $timezone = !empty($record->time_zone) ? $record->time_zone : null;
          $latitude = $record->latitude;
          $longitude = $record->longitude;
        }
      } catch (Exception $e) {
        error_log('[MAS_Statistics] GeoIP visitor lookup failed');
      }
    }
    
    $query="INSERT INTO ".cms_db_prefix()."module_stat_visitors (id,sessionid,remoteaddr,remotehost,country,city,region,timezone,latitude,longitude,lastseen,lastpage,pagecount,referer) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
    $params=array($newid,session_id(),$remoteaddr,$this->GetHostFromIP($remoteaddr),$country,$city,$region,$timezone,$latitude,$longitude,time(),$this->getcms("content_id"),1,$referer);
    $dbresult=$db->Execute($query,$params);
    //if (!$dbresult) echo "errror";

    if ($this->visitortracking=="1") {
      $query="INSERT INTO ".cms_db_prefix()."module_stat_visitortrack (visitorid,accesstime,pageid) VALUES (?,?,?)";
      $params=array($newid,time(),$this->getcms("content_id"));
      $dbresult=$db->Execute($query,$params);
    }

    $this->Log("Inserting new visitor");
    $this->recordNewsStatisticsHit();
    if ($dbresult && $dbresult->RecordCount()) {
      return true;
    }
    return false;
  }

  function GetTrackingData($visitorid) {
    $db=cmsms()->GetDb();
    $query="SELECT * FROM ".cms_db_prefix()."module_stat_visitortrack WHERE visitorid=? ORDER BY accesstime";
    $params=array($visitorid);
    $dbresult=$db->Execute($query,$params);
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


  function ReadSettings() {
    $this->activelimit=$this->GetPreference("activelimit",300);
    $this->visitorlimit=$this->GetPreference("visitorlimit",1800);
    $this->gonetokeep=$this->GetPreference("gonetokeep",20);
    $this->visitorlimit=$this->GetPreference("visitorlimit",1800);
    $this->showdaylimit=$this->GetPreference("showdaylimit",31);
    $this->showweeklimit=$this->GetPreference("showweeklimit",52);
    $this->showmonthlimit=$this->GetPreference("showmonthlimit",12);
    $this->showyearlimit=$this->GetPreference("showyearlimit",10);
    $this->showbrowserlimit=$this->GetPreference("showbrowserlimit",-1);
    $this->showoslimit=$this->GetPreference("showoslimit",-1);
    $this->showcountrylimit=$this->GetPreference("showcountrylimit",-1);
    $this->showpageslimit=$this->GetPreference("showpageslimit",30);
    $this->showrefererlimit=$this->GetPreference("showrefererlimit",30);
    $this->keywordlimit=$this->GetPreference("keywordlimit",25);
    $this->expirytime=$this->GetPreference("expirytime",(3600*24*31));
    $this->ignoreips=$this->GetPreference("ignoreips","");
    $this->ignorepages=$this->GetPreference("ignorepages","error404");
    $this->ignorevisitors=$this->GetPreference("ignorevisitors","");
    $this->ignorereferers=$this->GetPreference("ignorereferers","");
    $this->ignoreadmins=$this->GetPreference("ignoreadmins","");
    $this->dateformat=$this->GetPreference("dateformat","r");
    $this->debuglog=$this->GetPreference("debuglog",0);
    $this->debugloglevel=$this->GetPreference("debugloglevel",0);
    $this->debuglog_frontend=$this->GetPreference(self::PREF_DEBUGLOG_FRONTEND,'0');
    if ($this->debuglog_frontend !== '1') {
      $this->debuglog_frontend = '0';
    }
    $this->jsdetects=$this->GetPreference("jsdetects","1");
    $this->jsdetects=$this->GetPreference("jsdetects","1");
    $this->visitortracking=$this->GetPreference("visitortracking","0");
    $this->charttype=$this->GetPreference("charttype","text");
    $this->usepiecharts=$this->GetPreference("usepiecharts","1");
    $this->iconset=$this->GetPreference("iconset","crystalclear");
    $this->topxtemplate=$this->GetTopXTemplate();
    $this->iphandling=$this->GetPreference("iphandling","whole");
    $this->emailtemplate=$this->GetEmailTemplate();
    $this->emailtemplate_fancy=$this->GetFancyEmailTemplate();
    $this->statemail=$this->GetPreference("statemail","");
    $this->emailsubject=$this->GetPreference("emailsubject",self::DEFAULT_EMAIL_SUBJECT);
    if (trim((string)$this->emailsubject)==="") {
      $this->emailsubject=self::DEFAULT_EMAIL_SUBJECT;
    }
    $this->emailinterval=$this->GetPreference("emailinterval",-1);
    $this->lastemailtime=$this->GetPreference("lastemailtime",-1);
    $this->ignorerobots=$this->GetPreference("ignorerobots","0");
    $this->extrarobots=$this->GetPreference("extrarobots","");
    $this->countrydetection=$this->GetPreference("countrydetection","superdomain");
    $this->jqplotx=$this->GetPreference("jqplotx","700");
    $this->jqploty=$this->GetPreference("jqploty","500");
    $this->counturlaccess=$this->GetPreference("counturlaccess","1");
    $this->filterinternalreferers=$this->GetPreference("filterinternalreferers","0");
    $this->keywordreplacements=$this->GetPreference("keywordreplacements","");
    $this->singlekeywords=$this->GetPreference("singlekeywords","0");
    $this->gfxnumbers=$this->GetPreference("gfxnumbers","digidisplyer");
    $this->adminsection=$this->GetPreference(self::PREF_ADMIN_SECTION,"extensions");
    $this->visitorlistlimit=(int)$this->GetPreference("visitor_list_limit",500);
  }

  function GetDayValues() {
    $oneday=86400;
    $count=0;
    $val=$this->GetValues("count_day","seckey","DESC",$this->showdaylimit);
    if (!$val) return false;

    for($i=0; $i<count($val);$i++) {
      $val[$i]["label"]=substr($val[$i]["label"],6,2)."/".substr($val[$i]["label"],4,2);
    }
    return $val;
  }

  function GetWeekDayValues() {
    $found=false;
    $statrows=$this->GetValues("count_weekday","seckey");
    $values=array();
    if ($statrows) {
      foreach($statrows as $row) {
        $found=true;
        $values[]=array("label"=>$this->DayName($row["label"]),"value"=>$row["value"]);
      }
    }
    if (!$found) return false; else return $values;
  }

  function GetTimeOfDayValues() {
    $found=false;
    $statrows=$this->GetValues("count_time","seckey","ASC");
    $values=array();
    if ($statrows) {
      foreach($statrows as $row) {
        $found=true;
        $label="";
        if ($row["label"][0]=="0") {
          $label=$row["label"]."-0".($row["label"]+1);
        } else {
          $label=$row["label"]."-".($row["label"]+1);
        }
        $label=str_replace("010","10",$label);

        $values[]=array("label"=>$label,"value"=>$row["value"]);
      }
    }

    if (!$found) return false; else return $values;
  }

  function GetWeekValues() {
    $val=$this->GetValues("count_week","seckey","DESC",$this->showweeklimit);
    if (!$val) return false;
    for($i=0; $i<count($val);$i++) {
      $val[$i]["label"]=substr($val[$i]["label"],4,2)." ".substr($val[$i]["label"],0,4);
    }
    return $val;
  }

  function GetMonthValues() {
    $val=$this->GetValues("count_month","seckey","ASC");
    if (!$val) return false;
    for($i=0; $i<count($val);$i++) {
      $val[$i]["label"]=$this->MonthName(substr($val[$i]["label"],4,2))." ".substr($val[$i]["label"],0,4);
    }
    return $val;
  }

  function GetYearValues() {
    $val=$this->GetValues("count_year","seckey","DESC",$this->showyearlimit);
    return $val;
  }

}
