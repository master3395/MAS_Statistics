<?php
/**
 * MAS_Statistics methods, part 2.
 * Kept under 500 lines.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

trait MAS_Statistics_Trait_02
{
  function ReplaceKeywords($keywords) {
    if ($this->GetPreference("keywordreplacements")=="") return $keywords;
    $replacements=explode('|',$this->GetPreference("keywordreplacements"));
    if (count($replacements)==0) return $keywords;
    $result="";
    $thesekeywords=explode(' ',$keywords);
    foreach ($thesekeywords as $keyword) {
      $found=false;
      foreach ($replacements as $replacement) {
        $parts=explode('=',$replacement);
        if (count($parts)!=2) continue;
        $pattern=trim($parts[0]);
        $replacement=trim($parts[1]);
        if (fnmatch($pattern,$keyword)) {
          $result.=($replacement." ");
          $this->Log("Replacing [".$keyword."] with [".$replacement."] because of [".$pattern."]",3);
          $found=true;
          break;
        }
      }
      if (!$found) $result.=($keyword." ");
    }

    if ($result=="") $result=$keyword;
    return $result;
  }

  function SaveRefererData() {
    // thanx to ilovejackdaniels.com
    if ((isset($_SERVER['HTTP_REFERER'])) and ($_SERVER['HTTP_REFERER'] != '')) {
      $refererParse = StatisticsSearchReferrer::parse($_SERVER['HTTP_REFERER']);
      if ($refererParse['mode'] === 'skip') {
        return;
      }

      if ($refererParse['mode'] === 'search') {
        $this->IncreaseValue("count_search_engine", $refererParse['engine']);
        $keywordPhrase = trim((string) $refererParse['keyword_phrase']);
        if ($keywordPhrase !== '') {
          $keywordPhrase = preg_replace('/["\']/', '', $keywordPhrase);
          $keyword_array = preg_split("/[\s,\+\.]+/", $keywordPhrase);
          $keyword_string = '';
          if (!empty($keyword_array) && is_array($keyword_array)) {
            $keyword_string = implode(' ', $keyword_array);
          }
          $statkeywords = $this->ReplaceKeywords($keyword_string);
          $statkeywords = MAS_Statistics_Utf8::keyword($statkeywords);
          if ($this->singlekeywords == '1') {
            $singlekeywords = explode(' ', $statkeywords);
            foreach ($singlekeywords as $keyword) {
              $keyword = trim($keyword);
              if ($keyword === '') {
                continue;
              }
              $this->IncreaseValue("count_search_keywords", $keyword);
              $this->RecordKeywordPage($keyword);
            }
          } else {
            $statkeywords = trim($statkeywords);
            if ($statkeywords !== '') {
              $this->IncreaseValue("count_search_keywords", $statkeywords);
              $this->RecordKeywordPage($statkeywords);
            }
          }
        }
        return;
      }

      $url = strtolower(substr((string) $refererParse['referer_label'], 0, 255));
        if (!preg_match('#^https?://#i', $url) && preg_match('/^[a-z0-9][a-z0-9.-]*\.[a-z]{2,}/i', $url)) {
          $url = 'https://' . ltrim($url, '/');
        }

        // Filter out invalid referrers (protocol-only, empty domains, etc.)
        // Skip if URL is just protocol without domain (http://, https://) or just a slash
        // This matches: "https://", "http://", "/", but NOT "https://example.com/"
        if (preg_match("/^(https?:\/\/)?(\/|$)$/i", trim($url))) {
          return; // Skip protocol-only or malformed URLs (no valid domain)
        }
        
        // Also skip if URL doesn't contain at least a domain (has dot or is IP-like)
        // Valid referrers (internal or external) should have a domain or IP
        if (!preg_match("/https?:\/\/[a-z0-9.-]+/i", $url)) {
          return; // No valid domain found in referrer
        }
        
        // Extract domain for storage (normalize to domain + first path segment)
        $pos=strpos($url,"/",7);
        if ($pos!=false) {
          $url=substr($url,0,$pos+1);
        }
        
        // Check if referer should be ignored (only for manually configured ignore list)
        // We allow internal referrers to be saved for tracking page navigation
        if ($this->ShouldIgnoreReferer($url)) {
          return; // Skip saving this referer (only if in manual ignore list)
        }
        
        // Ensure URL has a valid domain (more than just protocol)
        // Save both internal and external referrers
        if (strlen($url) > 8 && preg_match("/https?:\/\/[^\/]+\//i", $url)) {
          $this->IncreaseValue("count_referer", $url);
        }
    } else {
      // save empty referer string (browser does not support referer or truly no referer)
      //if ($_SERVER['HTTP_REFERER'] == '' || !isset($_SERVER['HTTP_REFERER'])) {
      //$this->IncreaseValue("count_referer", "");
      //}
    }
  }



  function GetResult($showwhat,$params) {
    //echo $showwhat;
    switch ($showwhat) {
      case "visitorip" : return $_SERVER["REMOTE_ADDR"];
      case "visitorcountry" : return $this->GetCountryName($this->DetectCountry($_SERVER["REMOTE_ADDR"]));
      case "visitorcountrycode" : return $this->DetectCountry($_SERVER["REMOTE_ADDR"]);
      case "day" :
        return $this->GetValue("count_day",date("Ymd",time()),0);
      case "week" :
        if ((date("W",time())>5) AND (date("j",time())==1)) {
          return $this->GetValue("count_week",(date("Y",time())-1).date("W",time()),0);
        } else {
          if ((date("W",time())>5) AND (date("m",time())==1)) {
            return $this->GetValue("count_week",(date("Y",time())-1).date("W",time()),0);
          } else {
            return $this->GetValue("count_week",date("YW",time()),0);
          }
        }
      case "month" : {
          return $this->GetValue("count_month",date("Ym",time()),0);
        }
      case "online" : {
          return $this->CountOnline();
        }
      case "active" : {
          return $this->CountActive();
        }
      case "toppages" : {
          $howmany=5;
          if (isset($params["howmany"])) $howmany=$params["howmany"];
          return $this->GetTopX($howmany);
        }
      case "pageviews" : {
          return $this->GetValue("count_total_pageviews","",0);
        }
      case "thispageviews" : {
          return $this->GetValue("count_access_page",$this->getcms("content_alias"),0);
        }
      case "thisurlviews" : {
          return $this->GetValue("count_access_url",$this->GetCurrentUrl());
        }
      case "lastreset" : {
          $ts = (int) $this->GetPreference("last_reset");
          if ($ts < 1) {
            return '';
          }
          $fmt = (string) $this->dateformat;
          if (strpos($fmt, '%') !== false) {
            return date('c', $ts);
          }
          return date($fmt, $ts);
        }
      case "total" :
      default : {
          return $this->GetValue("count_total","");
        }
    }
  }

  function Execute($showwhat,$params,&$ignored) {
    static $sessionDone = false;
    $this->ReadSettings();

    if (!$sessionDone) {
      $sessionDone = true;
      if (!$this->IgnoreVisitor()){
        $this->Log("*** STARTING SESSION ***");

        $this->IncreaseValue("count_total_pageviews");
        if (!$id=$this->ExistingVisitor()) {
          $gap = (int) $this->GetPreference('frontend_cleanup_interval', 120);
          if ($gap < 30) {
            $gap = 30;
          }
          $lastFeClean = (int) $this->GetPreference('frontend_cleanup_last', 0);
          if (time() - $lastFeClean >= $gap) {
            $this->CleanVisitors();
            $this->CleanReferers();
            $this->SetPreference('frontend_cleanup_last', (string) time());
          }
          $this->Log("User agent:".($_SERVER['HTTP_USER_AGENT'] ?? 'Not set'));
          $this->DoComplete();
        } else {
          $this->UpdateVisitor($id);
        }
        if ($this->GetPreference("jsdetects","0")=="1") {
          $this->CheckResolution();
          $this->CheckJavaScript();
        }
        $this->Log("*** ENDING SESSION ***");
        $ignored=false;
      } else {
        $ignored=true;
      }

      $this->Log("");

      $this->SendEmailStats();
    } else {
      $ignored=true;
    }
    return $this->GetResult($showwhat,$params);
  }

  function GetMaxResultValue($values) {
    $max=0;
    for($i=0;$i<count($values);$i++) {
      if ($values[$i]["value"]>$max) $max=$values[$i]["value"];
    }
    return $max;
  }
  function GetTotalResultValue($values) {
    $total=0;
    for($i=0;$i<count($values);$i++) {
      $total+=$values[$i]["value"];
    }
    return $total;
  }

  function ResetData($key="") {
    $db=$this->GetDb();
    $sql="DELETE FROM ".cms_db_prefix()."module_stat_data";
    $params=array();
    if ($key!="") {
      $sql.=" WHERE name=?";
      $params=array($key);
    }

    $db->Execute($sql,$params);
    $this->SetPreference("last_reset",time());
  }

  function ResetVisitors() {
    $db=$this->GetDb();
    $sql="DELETE FROM ".cms_db_prefix()."module_stat_visitors";
    $db->Execute($sql);
    $sql="DELETE FROM ".cms_db_prefix()."module_stat_visitortrack";
    $db->Execute($sql);
  }

  function ResetDebugLog() {
    $db=$this->GetDb();
    $sql="DELETE FROM ".cms_db_prefix()."module_stat_logstrings";
    $db->Execute($sql);
  }

  function GetLengthIndicator($units) {
    switch ($this->charttype) {
      case "text" : {
          $dotchar=$this->GetPreference("dotchar","&#8226;");
          $d="";
          for ($ii=0;$ii<$units;$ii++) $d.=$dotchar;
          return $d;
        }
      case "graphics" : {
          $gfx="<img alt=\"\"   src='../modules/MAS_Statistics/img/bar-left.gif' />";
          $gfx.="<img alt=\"\"  src='../modules/MAS_Statistics/img/bar-middle.gif' height=\"13\" width='".($units*4)."' />";
          $gfx.="<img alt=\"\"  src='../modules/MAS_Statistics/img/bar-right.gif' />";
          return $gfx;
        }
    }
  }

  /**
   * Rows per admin statistics table (0 = all). Preference is shared across Days, Browsers, Visitors, etc.
   *
   * @return int
   */
  function GetAdminStatPerPage() {
    $allowed = array(0, 5, 10, 15, 30, 50, 100);
    $v = (int) $this->GetPreference(self::PREF_ADMIN_STAT_PER_PAGE, 10);
    if (!in_array($v, $allowed, true)) {
      return 10;
    }
    return $v;
  }

  /**
   * Paginator bar for admin stat tables (Prev / page numbers / Next).
   *
   * @param int $totalRows
   * @param int $perPage 0 means all (caller should not render bar)
   * @param int $page     1-based
   * @return string HTML
   */
  function AdminStatisticsBuildPaginationBar($totalRows, $perPage, $page, $baseParams = null) {
    if ($perPage <= 0 || $totalRows <= $perPage) {
      return '';
    }
    $pageCount = (int) ceil($totalRows / $perPage);
    if ($pageCount < 1) {
      $pageCount = 1;
    }
    if ($page < 1) {
      $page = 1;
    }
    if ($page > $pageCount) {
      $page = $pageCount;
    }

    // Module block id must stay a string (e.g. m1). Casting to int breaks URLs (e.g. "m1" -> 0).
    $id = (string) $this->adminStatsNavId;
    $rid = $this->adminStatsNavReturnId;
    if (!is_array($baseParams)) {
      $baseParams = array('show' => (string) $this->adminStatsNavShow);
    }

    $info = htmlspecialchars(
      sprintf($this->Lang('admin_stat_page_info'), $page, $pageCount, $totalRows),
      ENT_QUOTES,
      'UTF-8'
    );

    $out = '<div class="statistics-pagination" style="margin:0.5rem 0;line-height:1.8;">';
    $out .= '<span style="color:#555;margin-right:0.75rem;">'.$info.'</span>';
    if ($page > 1) {
      // 7th arg is $onlyhref (not $inline). true = raw URL only; false = full <a>…</a>.
      $out .= $this->CreateLink($id, 'defaultadmin', $rid, '« '.$this->Lang('admin_stat_prev'), array_merge($baseParams, array('stat_page' => $page - 1)), '', false, true);
      $out .= ' &nbsp; ';
    }
    $window = 7;
    $start = max(1, $page - 3);
    $end = min($pageCount, $start + $window - 1);
    if ($end - $start < $window - 1) {
      $start = max(1, $end - $window + 1);
    }
    for ($p = $start; $p <= $end; $p++) {
      if ($p === $page) {
        $out .= '<strong>'.(int) $p.'</strong> ';
      } else {
        $out .= $this->CreateLink($id, 'defaultadmin', $rid, (string) $p, array_merge($baseParams, array('stat_page' => $p)), '', false, true);
        $out .= ' ';
      }
    }
    if ($page < $pageCount) {
      $out .= ' &nbsp; ';
      $out .= $this->CreateLink($id, 'defaultadmin', $rid, $this->Lang('admin_stat_next').' »', array_merge($baseParams, array('stat_page' => $page + 1)), '', false, true);
    }
    $out .= ' &nbsp; <span style="color:#777;margin:0 0.25rem;">|</span> &nbsp; ';
    $out .= htmlspecialchars($this->Lang('admin_stat_goto'), ENT_QUOTES, 'UTF-8').' ';
    $out .= $this->CreateFormStart($id, 'defaultadmin', $rid, 'get', '', true);
    foreach ($baseParams as $paramKey => $paramVal) {
      if ($paramKey === 'stat_page') {
        continue;
      }
      $out .= $this->CreateInputHidden($id, (string) $paramKey, (string) $paramVal);
    }
    $out .= '<input type="number" name="'.$id.'stat_page" value="'.(int)$page.'" min="1" max="'.(int)$pageCount.'" style="width:72px;padding:2px 4px;margin:0 4px;vertical-align:middle;" />';
    $out .= $this->CreateInputSubmit($id, 'admin_stat_goto_submit', $this->Lang('admin_stat_go'));
    $out .= $this->CreateFormEnd();
    $out .= '</div>';
    return $out;
  }

  /**
   * Per-page selector form (posts to savestatpagination).
   *
   * @param mixed $id
   * @param mixed $returnid
   * @param string $show
   */
  function ShowAdminStatisticsListControls($id, $returnid, $show, $extraParams = array()) {
    if (!$this->CheckPermission('View Statistics')) {
      return;
    }
    $cur = $this->GetAdminStatPerPage();
    $choices = array(
      $this->Lang('admin_stat_perpage_all') => '0',
      '5' => '5',
      '10' => '10',
      '15' => '15',
      '30' => '30',
      '50' => '50',
      '100' => '100',
    );
    $selected = (string) $cur;
    $hiddenParams = array('show' => (string) $show);
    if (is_array($extraParams)) {
      foreach ($extraParams as $k => $v) {
        $hiddenParams[(string) $k] = (string) $v;
      }
    }
    echo '<div class="pageoverflow stat-per-page-box" style="margin:8px 0 14px 0;padding:10px 12px;background:#f5f5f5;border:1px solid #ddd;border-radius:4px;">';
    echo '<p style="margin:0 0 8px 0;"><strong>'.htmlspecialchars($this->Lang('admin_stat_perpage_label'), ENT_QUOTES, 'UTF-8').'</strong></p>';
    echo $this->CreateFormStart($id, 'savestatpagination', $returnid, 'post', '', true);
    foreach ($hiddenParams as $paramKey => $paramVal) {
      echo $this->CreateInputHidden($id, $paramKey, $paramVal);
    }
    echo '<span style="margin-right:8px;">'.htmlspecialchars($this->Lang('admin_stat_perpage_prompt'), ENT_QUOTES, 'UTF-8').'</span>';
    echo $this->CreateInputDropDown($id, 'admin_stat_perpage', $choices, '', $selected);
    echo ' ';
    echo $this->CreateInputSubmit($id, 'admin_stat_perpage_submit', $this->Lang('admin_stat_perpage_apply'));
    echo $this->CreateFormEnd();
    echo '<p style="margin:8px 0 0 0;font-size:12px;color:#666;">'.htmlspecialchars($this->Lang('admin_stat_perpage_help'), ENT_QUOTES, 'UTF-8').'</p>';
    echo '</div>';
  }

}
