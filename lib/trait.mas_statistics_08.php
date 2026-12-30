<?php
/**
 * MAS_Statistics methods, part 8.
 * Kept under 500 lines.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

trait MAS_Statistics_Trait_08
{
  protected function statisticsShouldPersistDebugLog() {
    if ($this->debuglog != "1") {
      return false;
    }
    if ($this->statisticsIsAdminRequest()) {
      return true;
    }
    return ($this->debuglog_frontend === "1");
  }

  function Log($info, $level=1) {
    static $auditDebugWriteFailDone = false;
    if ($this->debuglog != "1") {
      return;
    }
    if ($level > $this->debugloglevel) {
      return;
    }
    if (!$this->statisticsShouldPersistDebugLog()) {
      return;
    }
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
    if ($info != "") {
      $info = "[".$ip."] ".$info;
    }
    $pad = max(0, 4 - (int)$level);
    $info = "[".substr("*****", 0, $pad)."]".$info;
    $db = cmsms()->GetDb();
    $newid = $db->GenID(cms_db_prefix()."module_stat_logstrings_seq");
    $query = "INSERT INTO ".cms_db_prefix()."module_stat_logstrings (id,time,info) VALUES (?,?,?)";
    $params = array($newid, time(), $info);
    $result = $db->Execute($query, $params);
    if (!$result) {
      @error_log('Statistics module: debug log insert failed');
      if (!$auditDebugWriteFailDone) {
        $auditDebugWriteFailDone = true;
        $this->Audit(0, $this->Lang('friendlyname'), $this->Lang('audit_debug_log_write_failed'));
      }
    }
  }

  function ShowDebuglines($id,$returnid,$params=array()) {
    if (!$this->CheckPermission('Administrate Statistics')) {
      echo $this->ShowErrors($this->Lang("nopermission"));
      return;
    }
    $db=cmsms()->GetDb();

    if ($this->GetPreference("maxlogage",-1)!=-1) {
      /*$sql="SELECT time FROM ".cms_db_prefix()."module_stat_logstrings";
			 $result=$db->Execute($sql);
			 if ($result && $result->RecordCount()>0) {
				if ($result->RecordCount()>$this->GetPreference("maxlogsize",1000)) {
				//echo $result->RecordCount();
				$sql="DELETE FROM ".cms_db_prefix()."module_stat_logstrings ORDER BY time DESC LIMIT ? OFFSET ?";
				$params=array($result->RecordCount()-$this->GetPreference("maxlogsize",1000),$this->GetPreference("maxlogsize",1000));
				$result=$db->Execute($sql,$params);
				}
				}*/
      $sql="DELETE FROM ".cms_db_prefix()."module_stat_logstrings WHERE time<?";
      $params=array(time()-$this->GetPreference("maxlogage",(3600*24*7)));
      $dbresult=$db->Execute($sql,$params);
      if ($dbresult) {
        $pruned=$db->Affected_Rows();
        if ($pruned>0) {
          $this->Log($pruned." expired lines pruned from the log");
        }
      }
    }

    $sql="SELECT * FROM ".cms_db_prefix()."module_stat_logstrings ORDER BY time DESC";
    $result=$db->Execute($sql);
    $loglines="";
    $count=0;
    if ($result && $result->RecordCount()) {
      echo $result->RecordCount()." ".$this->Lang("lines")."<br />";
      while ($row=$result->FetchRow()) {
        if ($row["info"]!="") {
          $loglines.=date("r",$row["time"])." ".$row["info"]."\n";
        } else {
          //echo "\n";
          $loglines.="\n";
        }
        $count++;
      }
    } else {
      $loglines=$this->Lang("nologlines");
    }
    $smarty = cmsms()->GetSmarty();
    $smarty->assign("loglines",$loglines);
    $smarty->assign("linecount",$count);
    if (isset($params["show"])) {
      $smarty->assign('show',$this->CreateInputHidden($id,"show",$params["show"]));
    }
    $smarty->assign("formstart",$this->CreateFormStart($id,"resetdata",$returnid,"post","",true));
    $smarty->assign("resetbutton",$this->CreateInputSubmit($id,"resetloglines",$this->Lang("resetloglines"),"","",$this->Lang("confirmresetloglines")));
    $smarty->assign("formend",$this->CreateFormEnd());

    echo $this->ProcessTemplate("debuglog.tpl");
  }

  function is_assoc($array) {
    return (is_array($array) && 0 !== count(array_diff_key($array, array_keys(array_keys($array)))));
  }

  function SmartyAssign($smartyinfo, $smartycontent="") {
    
    $smarty = NULL;
    if( statistics_utils::isCMS2() ) $smarty = $this->GetActionTemplateObject(); 
    if( !is_object($smarty) ) $smarty = cmsms()->GetSmarty();

    if (!is_array($smartyinfo)) {
      if ($smartyinfo!="" && $smartycontent!="") {
        $smarty->assign($smartyinfo, $smartycontent);
      }
      return;
    }
    //Ok it's an array
    if (!$this->is_assoc($smartyinfo)) return;
    foreach($smartyinfo as $smartyname=>$smartycontent) {
      if (is_array($smartycontent)) {
        $smarty->assign($smartyname, $smartycontent);
      } else {
        $smarty->assign($smartyname, $smartycontent);
      }
    }
  }


  /**
   * Assign *_grouped and *_human Smarty vars for statistics email templates.
   */
  function assignEmailStatFormats(array $values = array()) {
    $lib = MAS_STATISTICS_ROOT . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'class.statistics_numberformat.php';
    if (is_readable($lib)) {
      require_once $lib;
    }
    if (!class_exists('statistics_numberformat')) {
      return;
    }
    $labels = array(
      'about' => $this->Lang('statnum_about'),
      'thousand' => $this->Lang('statnum_thousand'),
      'million' => $this->Lang('statnum_million'),
      'billion' => $this->Lang('statnum_billion'),
    );
    $metrics = array(
      'total',
      'pageviews',
      'today',
      'thisweek',
      'thismonth',
      'thisyear',
      'totalsinceemail',
      'pageviewssinceemail',
    );
    if (count($values) === 0) {
      $smarty = NULL;
      if (statistics_utils::isCMS2()) {
        $smarty = $this->GetActionTemplateObject();
      }
      if (!is_object($smarty)) {
        $smarty = cmsms()->GetSmarty();
      }
      if (is_object($smarty)) {
        foreach ($metrics as $key) {
          $raw = $smarty->getTemplateVars($key);
          if ($raw !== NULL) {
            $values[$key] = $raw;
          }
        }
      }
    }
    $assigns = array();
    foreach ($metrics as $key) {
      if (!array_key_exists($key, $values)) {
        continue;
      }
      $fmt = statistics_numberformat::formatEmailStatValue($values[$key], $labels);
      $assigns[$key . '_grouped'] = $fmt['grouped'];
      $assigns[$key . '_human'] = $fmt['human'];
    }
    if (count($assigns) > 0) {
      $this->SmartyAssign($assigns);
      $root = $this->getStatsEmailSmarty();
      if (is_object($root)) {
        foreach ($assigns as $name => $content) {
          $root->assign($name, $content);
        }
      }
    }
  }

  /**
   * Push core statistics email variables onto root Smarty (admin action tpl fetch can be empty).
   *
   * @param array $emailStatValues
   */
  function assignStatsEmailCoreVarsToRoot(array $emailStatValues) {
    $root = $this->getStatsEmailSmarty();
    if (!is_object($root)) {
      return;
    }
    foreach ($emailStatValues as $name => $content) {
      $root->assign($name, $content);
    }
    $this->syncStatsEmailVarsToRootSmarty();
  }

  /**
   * Root Smarty used for statistics email (admin action templates return empty string: fetch).
   *
   * @return Smarty_CMS|null
   */
  function getStatsEmailSmarty() {
    $smarty = cmsms()->GetSmarty();
    return is_object($smarty) ? $smarty : null;
  }

  /**
   * Copy variables from the module action template to root Smarty for email rendering.
   */
  function syncStatsEmailVarsToRootSmarty() {
    $root = $this->getStatsEmailSmarty();
    if (!is_object($root)) {
      return;
    }
    $actionTpl = $this->GetActionTemplateObject();
    if (!is_object($actionTpl) || !method_exists($actionTpl, 'getTemplateVars')) {
      return;
    }
    $vars = $actionTpl->getTemplateVars();
    if (!is_array($vars)) {
      return;
    }
    foreach ($vars as $name => $value) {
      if (!is_string($name) || $name === '') {
        continue;
      }
      if (strpos($name, 'smarty') === 0) {
        continue;
      }
      $root->assign($name, $value);
    }
  }

  /**
   * Render statistics email HTML using root Smarty (fixes empty body in admin).
   *
   * @param string $data Template source
   * @return string
   */
  function ProcessStatsEmailTemplateFromData($data) {
    $data = (string) $data;
    if (trim($data) === '') {
      return '';
    }
    $this->syncStatsEmailVarsToRootSmarty();
    $smarty = $this->getStatsEmailSmarty();
    if (!is_object($smarty)) {
      return '';
    }
    // Do not use Smarty_CMS::fetch('string:'.$data): CMS validates the whole string as a
    // template id and rejects HTML containing "/" (e.g. </td>), returning an empty body.
    $parent = $smarty->get_template_parent();
    if (!is_object($parent)) {
      $parent = $smarty;
    }
    $tpl = $smarty->createTemplate('string:' . $data, null, null, $parent);
    if (!is_object($tpl)) {
      return '';
    }
    return (string) $tpl->fetch();
  }

  /**
   * @param string $reason
   */
  function logSendEmailStatsFailure($reason) {
    $reason = trim((string) $reason);
    if ($reason === '') {
      return;
    }
    $this->SetPreference('last_email_send_error', $reason);
    $this->Log('SendEmailStats: '.$reason);
    $this->Audit(0, $this->Lang('friendlyname'), 'SendEmailStats: '.$reason);
  }

}
