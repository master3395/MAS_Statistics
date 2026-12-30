<?php
/**
 * MAS_Statistics methods, part 9.
 * Kept under 500 lines.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

trait MAS_Statistics_Trait_09
{
  function SendEmailStats($force=false) {
    $statemail=$this->GetPreference("statemail","");
    $emailinterval=(int)$this->GetPreference("emailinterval",-1);
    if (!$force && $emailinterval===-1) {
      return false;
    }
    $lastemailtime=$this->GetPreference("lastemailtime",0);

    if (!$force) {
      if ($lastemailtime>=(time()-$emailinterval)) {
        return false;
      }
      $this->SetPreference("lastemailtime",time());
    }
    if (trim((string)$statemail)==="") {
      $this->Log("Tried to send emailstats, but nowhere to send it...");
      return false;
    }
    
    if( statistics_utils::isCMS2() )
    {
      // Match admin Site Config mail test: default exceptions on; reset() loads mailprefs (From, SMTP, etc.)
      $cmsmailer = new cms_mailer();
    }
    else
    {
      $cmsmailer = $this->GetModuleInstance('CMSMailer');
    }
    
    $cmsmailer->reset();
    $fromAddr = trim((string)$cmsmailer->From);
    $fromOk = ($fromAddr !== '' && (function_exists('is_email') ? is_email($fromAddr) : (bool)filter_var($fromAddr, FILTER_VALIDATE_EMAIL)));
    if (!$fromOk) {
      $this->logSendEmailStatsFailure('Site mail From address is missing or invalid. Set it under Site Admin > Global Settings > Mail.');
      return false;
    }
    $addrCount = 0;
    foreach (explode(",",$statemail) as $email) {
      $email = trim((string)$email);
      if ($email === '') {
        continue;
      }
      $recvOk = (function_exists('is_email') ? is_email($email) : (bool)filter_var($email, FILTER_VALIDATE_EMAIL));
      if (!$recvOk) {
        $this->Log('SendEmailStats: skipping invalid statistics recipient address.');
        continue;
      }
      if (!$cmsmailer->AddAddress($email)) {
        $this->Log('SendEmailStats: AddAddress failed for a recipient.');
        continue;
      }
      $addrCount++;
    }
    if ($addrCount === 0) {
      $this->logSendEmailStatsFailure('No valid recipient addresses after parsing statemail.');
      return false;
    }

    $this->assignStatsEmailTopClientVars();
    $this->SmartyAssign(array(
            "total"=>$this->GetValue("count_total","",0),
            "pageviews"=>$this->GetValue("count_total_pageviews","",0),
            "today"=>$this->GetValue("count_day",date("Ymd",time()),0),
            /*"thisweek"=>$this->*/
            "thismonth"=>$this->GetValue("count_month",date("Ym",time()),0),
            "thisyear"=>$this->GetValue("count_year",date("Y",time()),0)
    ));

    if ((date("W",time())>5) AND (date("j",time())==1)) {
      $thisweek=$this->GetValue("count_week",(date("Y",time())-1).date("W",time()),0);
    } else {
      $thisweek=$this->GetValue("count_week",date("YW",time()),0);
    }
    $this->SmartyAssign("thisweek",$thisweek);



    $totalsinceemail=$this->GetPreference("totallastemail",-1);
    if ($totalsinceemail==-1) {
      $totalsinceemail_display=$this->Lang("firstemail");
      $this->SmartyAssign('totalsinceemail',$totalsinceemail_display);
    } else {
      $totalsinceemail=$this->GetValue("count_total","",0)-$totalsinceemail;
      if ($totalsinceemail>0) {
        $totalsinceemail_display=$totalsinceemail;
      } else {
        $totalsinceemail_display="0";
      }
      $this->SmartyAssign('totalsinceemail',$totalsinceemail_display);
    }
    $this->SetPreference("totallastemail",$this->GetValue("count_total","",0));

    $pageviewssinceemail=$this->GetPreference("pageviewssinceemail",-1);
    if ($pageviewssinceemail==-1) {
      $pageviewssinceemail_display=$this->Lang("firstemail");
      $this->SmartyAssign('pageviewssinceemail',$pageviewssinceemail_display);
    } else {
      $pageviewssinceemail=$this->GetValue("count_total_pageviews","",0)-$pageviewssinceemail;
      if ($pageviewssinceemail>0) {
        $pageviewssinceemail_display=$pageviewssinceemail;
      } else {
        $pageviewssinceemail_display="0";
      }
      $this->SmartyAssign('pageviewssinceemail',$pageviewssinceemail_display);
    }
    $this->SetPreference("pageviewssinceemail",$this->GetValue("count_total_pageviews","",0));
    $maxcountry=$this->GetMaxSeckey("count_country");
    //if (strlen($maxcountry)==2) */
    //echo $maxcountry;
    if (!$maxcountry) {
      $maxcountry=$this->Lang("noneyet");
    } else {
      $maxcountry=$this->GetCountryName($maxcountry);
    }
    //echo $maxcountry;
    //$rows[]=array($this->lang("mostpopularcountry"),$maxcountry);
    $this->SmartyAssign("topcountry",$maxcountry);

    $emailStatValues = array(
      'total' => $this->GetValue("count_total","",0),
      'pageviews' => $this->GetValue("count_total_pageviews","",0),
      'today' => $this->GetValue("count_day",date("Ymd",time()),0),
      'thisweek' => (isset($thisweek) ? $thisweek : $this->GetValue("count_week",date("YW",time()),0)),
      'thismonth' => $this->GetValue("count_month",date("Ym",time()),0),
      'thisyear' => $this->GetValue("count_year",date("Y",time()),0),
      'totalsinceemail' => $totalsinceemail_display,
      'pageviewssinceemail' => $pageviewssinceemail_display,
    );
    $this->assignEmailStatFormats($emailStatValues);
    $this->assignStatsEmailCoreVarsToRoot($emailStatValues);
    $rootSmarty = $this->getStatsEmailSmarty();
    if (is_object($rootSmarty)) {
      $maxcountry = $this->GetMaxSeckey('count_country');
      if (!$maxcountry) {
        $maxcountry = $this->Lang('noneyet');
      } else {
        $maxcountry = $this->GetCountryName($maxcountry);
      }
      $rootSmarty->assign('topcountry', $maxcountry);
    }

    $bodyHtml = '';
    $templateSrc = $this->GetActiveStatsEmailTemplateSource();
    try {
      $bodyHtml = $this->ProcessStatsEmailTemplateFromData($templateSrc);
    } catch (Throwable $e) {
      $this->logSendEmailStatsFailure('template error: '.$e->getMessage());
      $design = $this->GetPreference(self::PREF_EMAIL_DESIGN, 'current');
      if ($design === 'fancy') {
        $fallback = $this->GetFancyEmailTemplate(true);
      } else {
        $fallback = $this->GetEmailTemplate(true);
      }
      try {
        $bodyHtml = $this->ProcessStatsEmailTemplateFromData($fallback);
      } catch (Throwable $e2) {
        $this->logSendEmailStatsFailure('fallback template error: '.$e2->getMessage());
        return false;
      }
    }
    if (trim((string) $bodyHtml) === '') {
      $design = $this->GetPreference(self::PREF_EMAIL_DESIGN, 'current');
      if ($design === 'fancy') {
        $fallbackSrc = $this->GetFancyEmailTemplate(true);
      } else {
        $fallbackSrc = $this->GetEmailTemplate(true);
      }
      if (trim((string) $fallbackSrc) !== '' && trim((string) $fallbackSrc) !== trim((string) $templateSrc)) {
        try {
          $bodyHtml = $this->ProcessStatsEmailTemplateFromData($fallbackSrc);
        } catch (Throwable $e3) {
          $this->logSendEmailStatsFailure('empty body; fallback error: '.$e3->getMessage());
        }
      }
    }
    if (trim((string) $bodyHtml) === '') {
      $this->logSendEmailStatsFailure('email body empty after template processing (template bytes: '.strlen($templateSrc).')');
      return false;
    }
    $cmsmailer->SetBody($bodyHtml);
    $cmsmailer->IsHTML(true);
    $config = cmsms()->GetConfig();
    $subjectTpl=$this->GetPreference("emailsubject",self::DEFAULT_EMAIL_SUBJECT);
    if (trim((string)$subjectTpl)==="") {
      $subjectTpl=self::DEFAULT_EMAIL_SUBJECT;
    }
    $rootUrl = isset($config["root_url"]) ? (string)$config["root_url"] : '';
    $siteName = isset($this->cms->siteprefs['sitename']) ? (string)$this->cms->siteprefs['sitename'] : '';
    $subject=str_replace("%s",$rootUrl,$subjectTpl);
    $subject=str_replace("%t",$siteName,$subject);
    if (trim($subject)==="") {
      $subject=str_replace("%s",$rootUrl,self::DEFAULT_EMAIL_SUBJECT);
      $subject=str_replace("%t",$siteName,$subject);
    }
    $cmsmailer->SetSubject($subject);
    try {
      $ok = (bool)$cmsmailer->Send();
      if ($ok && !$cmsmailer->IsError()) {
        $this->SetPreference('last_email_send_error', '');
      }
      if (!$ok || $cmsmailer->IsError()) {
        $detail = isset($cmsmailer->ErrorInfo) ? trim((string)$cmsmailer->ErrorInfo) : '';
        if ($detail === '') {
          $detail = 'mailer Send() returned false (no ErrorInfo)';
        }
        $this->logSendEmailStatsFailure('send failed or mailer error. '.$detail);
        return false;
      }
      return true;
    } catch (Throwable $e) {
      $this->Log('SendEmailStats send error: '.$e->getMessage());
      return false;
    }
  }

  function FireDebug($message,$severity='message',$variables=array()) {
    if ($this->debuglog != "1") {
      return;
    }
    if (!$this->statisticsIsAdminRequest()) {
      return;
    }
    $firephpmodule=$this->GetModuleInstance('FirePHPDebug');
    if ($firephpmodule) {
      //Module found
      $firephpmodule->ConsoleMessage($this->GetName(),$message, $severity, $variables);
      //More code coming here
    } //else Module not found}
  }

  function OutputGfxText($value) {
    $config = cmsms()->GetConfig();
    switch ($this->gfxnumbers) {
      case "digidisplayer" : {
          return "\n<img src='".$config["root_url"]."/modules/MAS_Statistics/numbers/digidisplayer/statisticsoutput.php?value=".$value."' />\n";
        }
    }
  }

  function ShowDonationsTab() {
    return ($this->GetPreference("hidedonationstab")!=$this->GetVersion());
  }
}

