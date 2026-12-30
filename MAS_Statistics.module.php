<?php
# Statistics. A plugin for CMS - CMS Made Simple
# Copyright (c) 2004-10 by Morten Poulsen <morten@poulsen.org>
#
#CMS - CMS Made Simple
#(c)2004 by Ted Kulp (wishy@users.sf.net)
#This project's homepage is: http://cmsmadesimple.sf.net
#
#This program is free software; you can redistribute it and/or modify
#it under the terms of the GNU General Public License as published by
#the Free Software Foundation; either version 2 of the License, or
#(at your option) any later version.
#
#This program is distributed in the hope that it will be useful,
#but WITHOUT ANY WARRANTY; without even the implied warranty of
#MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.	See the
#GNU General Public License for more details.
#You should have received a copy of the GNU General Public License
#along with this program; if not, write to the Free Software
#Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA
#
#$Id$

if (!defined('MAS_STATISTICS_ROOT')) {
  define('MAS_STATISTICS_ROOT', dirname(__FILE__));
}

if (!function_exists('fnmatch')) {
  function fnmatch($pattern, $string) {
    return @preg_match('/^' . strtr(addcslashes($pattern, '\\.+^$(){}=!<>|'), array('*' => '.*', '?' => '.?')) . '$/i', $string);
  }
}

require_once dirname(__FILE__) . '/lib/class.statistics_keyword_merge.php';
require_once dirname(__FILE__) . '/lib/class.statistics_search_referrer.php';
require_once dirname(__FILE__) . '/lib/class.statistics_country_display.php';
require_once dirname(__FILE__) . '/lib/class.statistics_host_tld.php';
require_once dirname(__FILE__) . '/lib/class.statistics_referer_replay.php';
require_once dirname(__FILE__) . '/lib/class.statistics_robot_display.php';
require_once dirname(__FILE__) . '/lib/class.statistics_visitor.php';
require_once dirname(__FILE__) . '/lib/class.mas_statistics_utf8.php';
require_once dirname(__FILE__) . '/lib/class.mas_statistics_geoip.php';
require_once dirname(__FILE__) . '/lib/mas_common_loader.php';
require_once dirname(__FILE__) . '/lib/class.mas_statistics_docs.php';

require_once dirname(__FILE__) . '/lib/trait.mas_statistics_01.php';
require_once dirname(__FILE__) . '/lib/trait.mas_statistics_02.php';
require_once dirname(__FILE__) . '/lib/trait.mas_statistics_03.php';
require_once dirname(__FILE__) . '/lib/trait.mas_statistics_04.php';
require_once dirname(__FILE__) . '/lib/trait.mas_statistics_05.php';
require_once dirname(__FILE__) . '/lib/trait.mas_statistics_06.php';
require_once dirname(__FILE__) . '/lib/trait.mas_statistics_07.php';
require_once dirname(__FILE__) . '/lib/trait.mas_statistics_08.php';
require_once dirname(__FILE__) . '/lib/trait.mas_statistics_09.php';
require_once dirname(__FILE__) . '/lib/trait.mas_statistics_10.php';

class MAS_Statistics extends CMSModule {
  // Preference constants
  const PREF_ADMIN_SECTION = 'adminsection';
  /** Email report layout: current (classic table) or fancy (styled HTML). */
  const PREF_EMAIL_DESIGN = 'email_design';
  /** Smarty/HTML body for fancy design; classic design continues to use preference `emailtemplate`. */
  const PREF_EMAIL_TEMPLATE_FANCY = 'emailtemplate_fancy';
  /** Admin statistics list views: rows per page (0 = show all). Shared across all stat sub-tabs. */
  const PREF_ADMIN_STAT_PER_PAGE = 'admin_stat_per_page';
  /** Default email report subject; %s = site root URL, %t = sitename. */
  const DEFAULT_EMAIL_SUBJECT = 'Statistical information from %s';

  /** When debuglog is on: if 0, lines only in admin; if 1, also log on frontend hits. */
  const PREF_DEBUGLOG_FRONTEND = 'debuglog_frontend';

  /** Upper bound for GetValues LIMIT (defense in depth). */
  const GETVALUES_MAX_LIMIT = 500000;

  var $geoipurl="http://geolite.maxmind.com/download/geoip/database/GeoLiteCountry/GeoIP.dat.gz";

  //After how many minutes should a user be considered inactive
  //default : 5 minutes
  var $activelimit;

  //After how many minutes should a user be considered not accessing the site anymore
  //upon a new visit the user will be considered new and counted
  //default : 30 minutes
  var $visitorlimit;

  var $gonetokeep;

  //From Frank
  //How many days/weeks/months/years/browsers/OS'es/countries should be shown in the
  //statistic pages
  //default:
  //  days:      31 days
  //  weeks:     52 weeks
  //  months:    12 months
  //  years:     10 years
  //  browsers:  all
  //  OS'es:     all
  //  countries: all
  var $showdaylimit;
  var $showweeklimit;
  var $showmonthlimit;
  var $showyearlimit;
  var $showbrowserlimit;
  var $showoslimit;
  var $showcountrylimit;
  var $showpageslimit;
  var $showrefererlimit;
  var $expirytime;
  var $ignoreips;
  var $ignorevisitors;
  var $ignorepages;
  var $ignorereferers;
  var $ignorerobots;
  var $extrarobots;
  var $ignoreadmins;
  var $dateformat;
  var $charttype;
  var $iconset;
  var $jsdetects;
  var $visitortracking;
  var $debuglog;
  /** @var string '0'|'1' */
  var $debuglog_frontend;
  var $iphandling;
  var $statemail;
  var $emailinterval;
  var $lastemailtime;
  var $countrydetection;
  var $keywordreplacements;
  var $counturlaccess;
  var $filterinternalreferers;
  var $singlekeywords;
  var $jqplotx;
  var $jqploty;
  var $gfxnumbers;
  var $usepiecharts;
  var $keywordlimit;
  var $debugloglevel;
  var $topxtemplate;
  var $emailtemplate;
  /** Fancy email template body (from preference + default file defaultemail_fancy.tpl). */
  var $emailtemplate_fancy;
  var $emailsubject;
  var $adminsection;

  /** Max rows for admin Visitors / ShowOnline lists (preference visitor_list_limit). */
  var $visitorlistlimit;

  /** Current admin Stats sub-view (for pagination links): set from function.statistics.php */
  var $adminStatsNavId = 0;
  var $adminStatsNavReturnId = 0;
  var $adminStatsNavShow = 'summary';
  var $adminStatsNavPage = 1;

	function getcms($name)
	{
		$gCms = cmsms();
		
    //$contentobj = $gCms->variables['content_obj'];
    $contentobj = statistics_utils::GetCurremtContentObj();
    
    
		if ($contentobj != null)
		{
			switch ($name)
			{
				case 'content_id':
				{
					return $contentobj->Id();
				}
				case 'content_title':
				{
					return $contentobj->Name();
				}
				case 'content_alias':
				{
					return $contentobj->Alias();
				}
				case 'content_menutext':
				{
					return $contentobj->MenuText();
				}
				case 'content_titleattribute':
				{
					return $contentobj->TitleAttribute();
				}
				case 'content_hierarchy':
				{
					return $contentobj->Hierarchy();
				}
				case 'content_id_hierarchy':
				{
					return $contentobj->IdHierarchy();
				}
				case 'content_type':
				{
					return $contentobj->Type();
				}
				case 'content_props':
				{
					return $contentobj->mProperties->mPropertyNames;
				}
				case 'content_metadata':
				{
					return $contentobj->Metadata();
				}
				case 'content_created_date':
				{
					return $contentobj->GetCreationDate();
				}
				case 'content_modified_date':
				case 'content_last_modified_date':
				{
					return $contentobj->GetModifiedDate();
				}
				case 'content_last_modified_by_id':
				{
					return $contentobj->LastModifiedBy();
				}
				default:
				{
					return null;
				}
			}
		}
	}


  use MAS_Statistics_Trait_01;
  use MAS_Statistics_Trait_02;
  use MAS_Statistics_Trait_03;
  use MAS_Statistics_Trait_04;
  use MAS_Statistics_Trait_05;
  use MAS_Statistics_Trait_06;
  use MAS_Statistics_Trait_07;
  use MAS_Statistics_Trait_08;
  use MAS_Statistics_Trait_09;
  use MAS_Statistics_Trait_10;
}
