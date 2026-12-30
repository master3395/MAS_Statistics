<?php
/**
 * MAS_Statistics methods, part 3.
 * Kept under 500 lines.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

trait MAS_Statistics_Trait_03
{
  function ShowSomeChart($title,$icon,$values,$label,$total=-1,$max=-1,$dotslabel="&nbsp;") {
    if (!$values) {
      $this->ShowNoStats($title);
      return;
    }
    $fullValues = $values;
    $totalRows = count($fullValues);
    $perPage = $this->GetAdminStatPerPage();
    $page = (int) $this->adminStatsNavPage;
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
      $values = array_slice($fullValues, $offset, $perPage);
    } else {
      $page = 1;
      $offset = 0;
    }

    $pagination = $this->AdminStatisticsBuildPaginationBar($totalRows, $perPage, $page);

    $smarty = cmsms()->GetSmarty();
    $smarty->assign("title",$title);
    $smarty->assign("icon",$icon);
    $maxdots=$this->GetPreference("maxdots",32);

    $headers=array("#",$label,$this->lang("count"));


    if ($total>0) $headers[]="%";
    if ($max>0) $headers[]=$dotslabel;
    $smarty->assign("headers",$headers);
    $rows=array();
    for ($i=0; $i<count($values);$i++) {
      $rawValue = (int) (isset($values[$i]["value"]) ? $values[$i]["value"] : 0);
      $row=array(($offset + $i + 1), $values[$i]["label"], $this->FormatAdminStatNumber($rawValue));
      if ($total>0) {
        $percent=round(($rawValue / $total) * 100);
        $row[]=$percent."%";
      }
      if ($max>0) {
        $dots=round(($rawValue / $max) * $maxdots);
        $row[]=$this->GetLengthIndicator($dots);
      }
      $rows[]=$row;
    }
    $smarty->assign("rows",$rows);
    $smarty->assign('rowcount',count($rows));
    $smarty->assign('iconset',$this->iconset);
    if ($pagination !== '') {
      echo $pagination;
    }
    echo $this->ProcessTemplate("stattable.tpl");
    if ($pagination !== '') {
      echo $pagination;
    }

  }

  function ShowTextChart($type) {
    switch ($type) {
      case "days" :
        $values=$this->GetDayValues();
        $this->ShowSomeChart($this->lang("Days"),"days.png",$values,$this->lang("Day"),-1,$this->GetMaxResultValue($values));
        break;
      case "weekdays" :
        $values=$this->GetWeekDayValues();

        $this->ShowSomeChart($this->lang("weekdays"),"weekdays.png",$values,$this->lang("Weekday"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values));

        break;
      case "timeofday" :
        $values=$this->GetTimeOfDayValues();

        $this->ShowSomeChart($this->lang("timeofday"),"times.png",$values,$this->lang("timeofday"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values));

        break;
      case "weeks" :
        $values=$this->GetWeekValues();

        $this->ShowSomeChart($this->lang("Weeks"),"weeks.png",$values,$this->lang("Week"),-1,$this->GetMaxResultValue($values));

        break;
      case "months" :
        $values=$this->GetMonthValues();

        $this->ShowSomeChart($this->lang("Months"),"months.png",$values,$this->lang("Month"),-1,$this->GetMaxResultValue($values));

        break;
      case "years" :
        $values=$this->GetYearValues();

        $this->ShowSomeChart($this->lang("Years"),"years.png",$values,$this->lang("Year"),-1,$this->GetMaxResultValue($values));

        break;
      case "browsers" :
        $browserPack=$this->PrepareClientValuesForDisplay($this->GetBrowserValues());
        $values=$browserPack["values"];
        $this->EchoLegacyOtherNotice($browserPack["legacy_other"]);
        $this->EchoLegacyOtherInvestigation($browserPack["legacy_other"], "browser");
        $chartValues=$browserPack["chart_values"];
        $this->ShowSomeChart($this->lang("Browsers"),"browsers.png",$values,$this->lang("Browser"),$this->GetTotalResultValue($chartValues),$this->GetMaxResultValue($chartValues));

        break;
      case "oses" :
        $osPack=$this->PrepareClientValuesForDisplay($this->GetOsValues());
        $values=$osPack["values"];
        $this->EchoLegacyOtherNotice($osPack["legacy_other"]);
        $this->EchoLegacyOtherInvestigation($osPack["legacy_other"], "os");
        $chartValues=$osPack["chart_values"];
        $this->ShowSomeChart($this->lang("OSes"),"oses.png",$values,$this->lang("OS"),$this->GetTotalResultValue($chartValues),$this->GetMaxResultValue($chartValues));

        break;

      case "smartphones" :
        $values=$this->GetSmartphoneValues();

        $this->ShowSomeChart($this->lang("smartphones"),"smartphones.png",$values,$this->lang("smartphone"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values));

        break;
      case "countries" :
        $this->EchoCountryLegacyTldNotice();
        $values=$this->GetCountryValues();
        $this->ShowSomeChart($this->lang("Countries"),"countries.png",$values,$this->lang("Country"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values));

        break;
      case "hosttld" :
        echo '<p class="pageinput" style="max-width:900px;">' . htmlspecialchars($this->Lang('stat_host_tld_tab_help'), ENT_QUOTES, 'UTF-8') . '</p>';
        $values = $this->GetHostTldValues();
        $this->ShowSomeChart($this->Lang('stat_host_tld_tab'), 'countries.png', $values, $this->Lang('stat_host_tld_tab'), $this->GetTotalResultValue($values), $this->GetMaxResultValue($values));

        break;
      case "pagesaccess" :
        $values=$this->GetPageValues();

        $this->ShowSomeChart($this->lang("pages"),"pages.png",$values,$this->Lang("page"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values),$this->Lang("pageaccess"));

        break;
      case "pagesfirst" :
        $values=$this->GetFirstPageValues();

        $this->ShowSomeChart($this->lang("firstpages"),"",$values,$this->Lang("page"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values),$this->Lang("firstpagehits"));

        break;
      case "pageslast" :
        $values=$this->GetLastPageValues();

        $this->ShowSomeChart($this->lang("lastpages"),"",$values,$this->Lang("page"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values),$this->Lang("lastpagehits"));

        break;
      case "referers" :
        $values=$this->GetRefererValues();

        $this->ShowSomeChart($this->lang("referers"),"referers.png",$values,$this->Lang("referers"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values));

        break;
      case "searchengines" :
        $values=$this->GetSearchEngineValues();

        $this->ShowSomeChart($this->lang("searchengines"),"searchengines.png",$values,$this->Lang("searchengines"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values));

        break;
      case "robots" :
        $this->EchoRobotLegacyVagueNotice();
        $values=$this->GetRobotValues();
        $this->ShowSomeChart($this->lang("robots"),"robots.png",$values,$this->Lang("robots"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values));
        break;
      case "searchkeywords" :
        $values=$this->GetSearchKeywordValues();
        $this->ShowSomeChart($this->lang("keyword"),"",$values,$this->Lang("keyword"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values));
        break;
      case "screenresolutions" :
        $values=$this->GetScreenResolutionValues();
        $this->ShowSomeChart($this->lang("screenresolutions"),"resolutions.png",$values,$this->Lang("screenresolution"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values));
        break;
      case "colordepths" :
        $values=$this->GetColordepthValues();

        $this->ShowSomeChart($this->lang("colordepths"),"",$values,$this->Lang("colordepth"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values));

        break;
      default : echo "Unknown stattype";
        return;
    }
  }

  function GenerateJQPlotLines($type, $title,$icon,$values) {
    $jqlabels="";
    $jqvalues="";
    $maxvalue=0;
    if (!is_array($values)) $values=array();
    foreach ($values as $value) {
      if ($jqlabels!="") $jqlabels.=",";
      if ($jqvalues!="") $jqvalues.=",";
      $jqlabels.="'".$value["label"]."'";
      //$jqvalues.="'".$value["value"]."'";
      $jqvalues.="['".$value["label"]."',".$value["value"]."]";
      if ($value["value"]>$maxvalue) $maxvalue=$value["value"];
    }
    $config = cmsms()->GetConfig();
    $smarty = cmsms()->GetSmarty();
    $smarty->assign('rooturl',$config["root_url"]);
    $smarty->assign('jqplotx',$this->jqplotx);
    $smarty->assign('jqploty',$this->jqploty);
    $smarty->assign('title',$title);
    $smarty->assign('count',count($values));
    $smarty->assign('icon',$icon);
    $smarty->assign('values',$jqvalues);
    $smarty->assign('maxvalue',str_replace(',','.',($maxvalue*1.1)));
    //$smarty->assign('labels',$jqlabels);
    echo $this->ProcessTemplate("jqlines.tpl");
  }

  function GenerateJQPlotBars($type, $title,$icon,$values) {
    $jqlabels="";
    $jqvalues="";
    //print_r($values);
    $maxvalue=0;
    if (!is_array($values)) $values=array();
    foreach ($values as $value) {
      if ($jqlabels!="") $jqlabels.=",";
      if ($jqvalues!="") $jqvalues.=",";
      $jqlabels.="'".$value["label"]."'";
      //$jqvalues.="'".$value["value"]."'";
      $jqvalues.="['".str_replace('&nbsp;',' ', $value["label"])."',".$value["value"]."]";
      if ($value["value"]>$maxvalue) $maxvalue=$value["value"];
    }
    $config = cmsms()->GetConfig();
    $smarty = cmsms()->GetSmarty();
    $smarty->assign('rooturl',$config["root_url"]);
    $smarty->assign('title',$title);
    $smarty->assign('icon',$icon);
    $smarty->assign('jqplotx',$this->jqplotx);
    $smarty->assign('jqploty',$this->jqploty);
    $smarty->assign('values',$jqvalues);
    $smarty->assign('maxvalue',str_replace(',','.',($maxvalue*1.1)));
    $smarty->assign('labels',$jqlabels);
    echo $this->ProcessTemplate("jqbars.tpl");
  }

  function GenerateJQPlotPie($type, $title,$icon,$values) {
    //$jqlabels="";
    $jqvalues="";
    if (!is_array($values)) $values=array();
    foreach ($values as $value) {
      //if ($jqlabels!="") $jqlabels.=",";
      if ($jqvalues!="") $jqvalues.=",";
      //$jqlabels.="'".$value["label"]."'";
      //$jqvalues.="'".$value["value"]."'";
      $jqvalues.="['".$value["label"]."',".$value["value"]."]";
    }

    $config = cmsms()->GetConfig();
    $smarty = cmsms()->GetSmarty();
    $smarty->assign('rooturl',$config["root_url"]);
    $smarty->assign('title',str_replace("'","",$title));
    //$smarty->assign('title',$title);
    $smarty->assign('icon',$icon);
    $smarty->assign('jqplotx',$this->jqplotx);
    $smarty->assign('jqploty',$this->jqploty);
    $smarty->assign('values',$jqvalues);
    //$smarty->assign('labels',$jqlabels);
    echo $this->ProcessTemplate("jqpie.tpl");
  }

  function ShowJQPlot($type) {
    $config = cmsms()->GetConfig();

    $result=true;
    //OK we have to make it...
    $title="";
    $icon="";
    switch ($type) {
      case "days" : {
          $icon="days.png";
          $title=$this->lang("Days");
          $values=$this->GetDayValues();
          $this->GenerateJQPlotLines("days",$title,$icon,$values);
          break;
        }

      case "weekdays" : {
          $icon="weekdays.png";
          $title=$this->lang("weekdays");
          $values=$this->GetWeekdayValues();
          $this->GenerateJQPlotLines("weekdays",$title,$icon,$values);
          break;
        }

      case "timeofday" : {
          $icon="times.png";
          $title=$this->lang("timeofday");
          $values=$this->GetTimeofdayValues();
          $this->GenerateJQPlotLines("timeofday",$title,$icon,$values);
          break;
        }

      case "weeks" : {
          $icon="weeks.png";
          $title=$this->lang("Weeks");
          $values=$this->GetWeekValues();
          $this->GenerateJQPlotLines("weeks",$title,$icon,$values);
          break;
        }

      case "months" : {
          $icon="months.png";
          $title=$this->lang("Months");
          $values=$this->GetMonthValues();
          $this->GenerateJQPlotLines("months",$title,$icon,$values);
          break;
        }

      case "years" : {
          $icon="years.png";
          $title=$this->lang("Years");
          $values=$this->GetYearValues();
          $this->GenerateJQPlotLines("years",$title,$icon,$values);
          break;
        }
      case "browsers" : {
          $icon="browsers.png";
          $title=$this->lang("Browsers");
          $browserPack=$this->PrepareClientValuesForDisplay($this->GetBrowserValues());
          $this->EchoLegacyOtherNotice($browserPack["legacy_other"]);
          $this->EchoLegacyOtherInvestigation($browserPack["legacy_other"], "browser");
          $values=$browserPack["chart_values"];
          if ($this->usepiecharts == "1") {
          $this->GenerateJQPlotPie("browsers",$title,$icon,$values);
          } else {
            $this->GenerateJQPlotBars("browsers",$title,$icon,$values);
          }
          break;
        }
      case "oses" : {
          $icon="oses.png";
          $title=$this->lang("OSes");
          $osPack=$this->PrepareClientValuesForDisplay($this->GetOsValues());
          $this->EchoLegacyOtherNotice($osPack["legacy_other"]);
          $this->EchoLegacyOtherInvestigation($osPack["legacy_other"], "os");
          $values=$osPack["chart_values"];
          if ($this->usepiecharts == "1") {
          $result=$this->GenerateJQPlotPie("oses",$title,$icon,$values);
          } else {
            $result=$this->GenerateJQPlotBars("oses",$title,$icon,$values);
          }
          break;
        }
      case "smartphones" : {
          $icon="smartphones.png";
          $title=$this->lang("smartphones");
          $values=$this->GetSmartphoneValues();
          if ($this->usepiecharts == "1") {
          $result=$this->GenerateJQPlotPie("smartphones",$title,$icon,$values);
          } else {
            $result=$this->GenerateJQPlotBars("smartphones",$title,$icon,$values);
          }
          break;
        }
      case "countries" : {
          $icon="countries.png";
          $title=$this->lang("Countries");
          $values=$this->GetCountryValues(false);
          if ($this->usepiecharts == "1") {
          $result=$this->GenerateJQPlotPie("countries",$title,$icon,$values);
          } else {
            $result=$this->GenerateJQPlotBars("countries",$title,$icon,$values);
          }
          break;
        }
      case "hosttld" : {
          echo '<p class="pageinput" style="max-width:900px;">' . htmlspecialchars($this->Lang('stat_host_tld_tab_help'), ENT_QUOTES, 'UTF-8') . '</p>';
          $icon = "countries.png";
          $title = $this->Lang('stat_host_tld_tab');
          $values = $this->GetHostTldValues(false);
          if ($this->usepiecharts == "1") {
            $result = $this->GenerateJQPlotPie("hosttld", $title, $icon, $values);
          } else {
            $result = $this->GenerateJQPlotBars("hosttld", $title, $icon, $values);
          }
          break;
        }
      case "pagesaccess" :
        $values=$this->GetPageValues();
        $this->ShowSomeChart($this->lang("pages"),"pages.png",$values,$this->Lang("page"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values),$this->Lang("pageaccess"));
        return;
      case "pagesfirst" :
        $values=$this->GetFirstPageValues();
        $this->ShowSomeChart($this->lang("firstpages"),"",$values,$this->Lang("page"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values),$this->Lang("firstpagehits"));
        return;
      case "pageslast" :
        $values=$this->GetLastPageValues();
        $this->ShowSomeChart($this->lang("lastpages"),"",$values,$this->Lang("page"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values),$this->Lang("lastpagehits"));
        return;
      case "referers" :
        $values=$this->GetRefererValues();
        $this->ShowSomeChart($this->lang("referers"),"referers.png",$values,$this->Lang("referers"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values));
        return;
      case "searchengines" :
        $values=$this->GetSearchEngineValues();
        $this->ShowSomeChart($this->lang("searchengines"),"searchengines.png",$values,$this->Lang("searchengines"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values));
        return;
      case "robots" :
        $this->EchoRobotLegacyVagueNotice();
        $values=$this->GetRobotValues();
        $this->ShowSomeChart($this->lang("robots"),"robots.png",$values,$this->Lang("robots"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values));
        return;
      case "searchkeywords" :
        $values=$this->GetSearchKeywordValues();
        $this->ShowSomeChart($this->lang("keyword"),"",$values,$this->Lang("keyword"),$this->GetTotalResultValue($values),$this->GetMaxResultValue($values));
        $this->ShowNoStats($this->lang("timeofday"));
        return;
      case "screenresolutions" :
        $icon="screenresolutions.png";
        $title=$this->lang("screenresolutions");
        $values=$this->GetScreenResolutionValues();
        if ($this->usepiecharts == "1") {
        $result=$this->GenerateJQPlotPie("screenresolutions",$title,$icon,$values);
        } else {
          $result=$this->GenerateJQPlotBars("screenresolutions",$title,$icon,$values);
        }
        break;
      case "colordepths" :
        $icon="colordepths.png";
        $title=$this->lang("colordepths");
        $values=$this->GetColordepthValues();
        if ($this->usepiecharts == "1") {
          $result=$this->GenerateJQPlotPie("colordepths",$title,$icon,$values);
        } else {
          $result=$this->GenerateJQPlotBars("colordepths",$title,$icon,$values);
        }
        break;

    }
  }

}
