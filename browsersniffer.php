<?php
require_once dirname(__FILE__) . '/lib/class.statistics_useragent.php';
if (!class_exists('BrowserSniffer', false)) {
class BrowserSniffer {
  var $useragent = "";
  var $robot = "";
  var $smartphone = "";
  var $oses = array(
      "win" => "Windows",
      "linux" => "Linux",
      "mac" => "MacOS",
      "freebsd" => "FreeBSD",
      "netbsd" => "NetBSD",
      "sun" => "SunOS"
  );
  var $browsers = array(
      "firefox" => "Firefox",
      "chrome" => "Chrome",
      "safari" => "Safari",
      "opera" => "Opera",
      "netscape" => "Netscape",
      "konqueror" => "Konqueror"
  );
  var $robots = array(
      "msnbot",
      "cuill",
      "exabot",
      "msn",
      "googlebot",
      "yahoo",
      "jeeves"
  );
  var $smartphones = array(
      "iPhone" => "iPhone/iPod", // Apple iPhone
      "iPod" => "iPhone/iPod", // Apple iPod touch
      "Android" => "Android", // 1.5+ Android
      "dream" => "Android", // Pre 1.5 Android
      "CUPCAKE" => "Android", // 1.5+ Android
      "BlackBerry9500" => "BlackBerry", // Storm
      "BlackBerry9530" => "BlackBerry", // Storm
      "webOS" => "Palm", // Palm Pre Experimental
      "incognito" => "iPhone/iPod", // Other iPhone browser
      "webmate" => "iPhone/iPod",     // Other iPhone browser
      "SymbianOS" => "Symbian" //Symbian
  );

  function __construct() {
    if (isset($_SERVER['HTTP_USER_AGENT'])) {
    $this->useragent = $_SERVER['HTTP_USER_AGENT'];
    } else {
      $this->useragent = "";
    }
    if ($this->useragent == "") $this->useragent = "unknown useragent";
  }

  function GetBrowser($extrarobots="") {
    // Check for robots first
    if ($this->IsRobot($extrarobots)) {
      return "Robot (" . $this->robot . ")";
    }
    
    // Internet Explorer detection (check before Edge)
    if (preg_match("/msie/i", $this->useragent)) {
      if (preg_match("/msie 6\.0/i", $this->useragent))
          return "Internet Explorer 6";
      if (preg_match("/msie 7\.0/i", $this->useragent))
          return "Internet Explorer 7";
      if (preg_match("/msie 8\.0/i", $this->useragent))
          return "Internet Explorer 8";
      if (preg_match("/msie 9\.0/i", $this->useragent))
          return "Internet Explorer 9";
      if (preg_match("/msie 10\.0/i", $this->useragent))
          return "Internet Explorer 10";
      if (preg_match("/msie 11\.0/i", $this->useragent))
          return "Internet Explorer 11";
      return "Internet Explorer";
    }
    
    // Modern desktop browsers (check in order of specificity)
    // Edge detection must come before Chrome (since Edge UA contains "Chrome")
    if (preg_match("/Edg\/(\d+)/i", $this->useragent, $matches)) {
      // Chromium-based Edge (with version)
      $version = isset($matches[1]) ? $matches[1] : '';
      return "Microsoft Edge" . ($version ? " " . $version : "");
    }
    if (preg_match("/Edg(?:\/|A)/i", $this->useragent)) {
      // Legacy EdgeHTML Edge or Edge without version
      if (preg_match("/Edge\/(\d+)/i", $this->useragent, $matches)) {
        $version = isset($matches[1]) ? $matches[1] : '';
        return "Microsoft Edge (Legacy)" . ($version ? " " . $version : "");
      }
      return "Microsoft Edge (Legacy)";
    }
    if (preg_match("/Edg/i", $this->useragent)) {
      // Fallback for any other Edge variant
      return "Microsoft Edge";
    }
    
    if (preg_match("/Brave/i", $this->useragent)) {
      return "Brave Browser";
    }
    
    if (preg_match("/Vivaldi/i", $this->useragent)) {
      return "Vivaldi";
    }
    
    if (preg_match("/Arc/i", $this->useragent)) {
      return "Arc Browser";
    }
    
    if (preg_match("/DuckDuckGo/i", $this->useragent)) {
      return "DuckDuckGo Browser";
    }
    
    if (preg_match("/OPR\/(\d+)/i", $this->useragent)) {
      if (preg_match("/Opera GX/i", $this->useragent)) {
        return "Opera GX";
      }
      return "Opera";
    }
    
    if (preg_match("/YaBrowser/i", $this->useragent)) {
      return "Yandex Browser";
    }
    
    if (preg_match("/Tor/i", $this->useragent) || preg_match("/TorBrowser/i", $this->useragent)) {
      return "Tor Browser";
    }
    
    // Mobile browsers (check before generic desktop browsers)
    if (preg_match("/SamsungBrowser/i", $this->useragent)) {
      return "Samsung Internet";
    }
    
    if (preg_match("/UCBrowser/i", $this->useragent) || preg_match("/UCWEB/i", $this->useragent)) {
      return "UC Browser";
    }
    
    if (preg_match("/OPiOS/i", $this->useragent) || preg_match("/Opera Mini/i", $this->useragent)) {
      return "Opera Mini";
    }
    
    if (preg_match("/Opera Mobi/i", $this->useragent) || preg_match("/Opera Mobile/i", $this->useragent)) {
      return "Opera Mobile";
    }
    
    if (preg_match("/Firefox.*Mobile/i", $this->useragent) || preg_match("/FxiOS/i", $this->useragent)) {
      return "Firefox Mobile";
    }
    
    if (preg_match("/CriOS/i", $this->useragent)) {
      return "Chrome Mobile";
    }
    
    if (preg_match("/EdgA/i", $this->useragent) || preg_match("/EdgiOS/i", $this->useragent)) {
      return "Edge Mobile";
    }
    
    if (preg_match("/HuaweiBrowser/i", $this->useragent) || preg_match("/HwBrowser/i", $this->useragent)) {
      return "Huawei Browser";
    }
    
    if (preg_match("/MiuiBrowser/i", $this->useragent)) {
      return "Mi Browser";
    }
    
    // Android Chrome reports Mobile Safari; detect before generic Safari match
    if (preg_match("/Chrome\/[\d.]+/i", $this->useragent) && preg_match("/Mobile/i", $this->useragent)) {
      return "Chrome Mobile";
    }

    // Standard desktop browsers (check after mobile variants)
    foreach ($this->browsers as $id => $browser) {
      if (preg_match("/" . $id . "/i", $this->useragent)) {
        // Make sure it's not a mobile variant already detected
        if (!preg_match("/Mobile/i", $this->useragent) || $browser == "Safari") {
          return $browser;
    }
      }
    }
    
    if (preg_match("/Firefox\/[\d.]+/i", $this->useragent) && preg_match("/Mobile|Android/i", $this->useragent)) {
      return "Firefox Mobile";
    }

    $fallback = StatisticsUserAgent::classifyBrowserFallback($this->useragent);
    if ($fallback !== null) {
      return $fallback;
    }

    return "Other";
  }

  function GetOS($extrarobots="") {
    // Check for robots first
    if ($this->IsRobot($extrarobots)) {
      return "Robot (" . $this->robot . ")";
    }
    
    // Mobile OS detection (check before desktop)
    if (preg_match("/Android (\d+)(?:\.(\d+))?/i", $this->useragent, $matches)) {
      $major = isset($matches[1]) ? (int)$matches[1] : 0;
      if ($major >= 10) {
        return "Android " . $major;
      }
      // Map older versions
      $versionMap = array(
        1 => "Android 1.0",
        2 => "Android 2.x",
        3 => "Android 3.x",
        4 => "Android 4.x",
        5 => "Android 5.x",
        6 => "Android 6.x",
        7 => "Android 7.x",
        8 => "Android 8.x",
        9 => "Android 9"
      );
      if (isset($versionMap[$major])) {
        return $versionMap[$major];
      }
      return "Android";
    }
    
    if (preg_match("/iPhone OS (\d+)[._](\d+)/i", $this->useragent, $matches) || 
        preg_match("/OS (\d+)[._](\d+)/i", $this->useragent, $matches)) {
      $major = isset($matches[1]) ? (int)$matches[1] : 0;
      $minor = isset($matches[2]) ? (int)$matches[2] : 0;
      
      // iOS 13-26 with minor versions (including 26.1)
      if ($major >= 13 && $major <= 26) {
        if ($minor > 0) {
          return "iOS " . $major . "." . $minor;
        }
        return "iOS " . $major;
      }
      
      // Older iOS versions
      if ($major >= 9 && $major < 13) {
        return "iOS " . $major;
      }
      return "iOS";
    }
    
    if (preg_match("/iPad.*OS (\d+)[._](\d+)/i", $this->useragent, $matches)) {
      $major = isset($matches[1]) ? (int)$matches[1] : 0;
      if ($major >= 13) {
        return "iPadOS " . $major;
      }
      return "iPadOS";
    }
    
    if (preg_match("/HarmonyOS/i", $this->useragent)) {
      return "HarmonyOS";
    }
    
    // Desktop OS detection
    if (preg_match("/Windows NT 10\.0/i", $this->useragent)) {
      if (preg_match("/Windows 11/i", $this->useragent) || preg_match("/Windows NT 10\.0; Win64; x64/i", $this->useragent)) {
        // Check for Windows 11 indicators
        if (preg_match("/Windows 11/i", $this->useragent)) {
          return "Windows 11";
        }
        // Windows 11 may not always explicitly state it
        return "Windows 10/11";
      }
      return "Windows 10";
    }
    
    if (preg_match("/Windows NT 6\.3/i", $this->useragent)) {
      return "Windows 8.1";
    }
    
    if (preg_match("/Windows NT 6\.2/i", $this->useragent)) {
      return "Windows 8";
    }
    
    if (preg_match("/Windows NT 6\.1/i", $this->useragent)) {
      return "Windows 7";
    }
    
    if (preg_match("/Windows NT 6\.0/i", $this->useragent)) {
      return "Windows Vista";
    }
    
    if (preg_match("/Windows NT 5\./i", $this->useragent)) {
      return "Windows XP";
    }
    
    if (preg_match("/Mac OS X 10[._](\d+)/i", $this->useragent, $matches)) {
      $version = isset($matches[1]) ? (int)$matches[1] : 0;
      $macVersions = array(
        15 => "macOS Catalina",
        16 => "macOS Big Sur",
        17 => "macOS Monterey",
        18 => "macOS Ventura",
        19 => "macOS Sonoma"
      );
      if (isset($macVersions[$version])) {
        return $macVersions[$version];
      }
      return "macOS";
    }
    
    if (preg_match("/Mac OS X/i", $this->useragent)) {
      return "macOS";
    }
    
    if (preg_match("/CrOS/i", $this->useragent)) {
      return "ChromeOS";
    }
    
    // Linux distributions
    if (preg_match("/Ubuntu/i", $this->useragent)) {
      return "Ubuntu";
    }
    
    if (preg_match("/Debian/i", $this->useragent)) {
      return "Debian";
    }
    
    if (preg_match("/Fedora/i", $this->useragent)) {
      return "Fedora";
    }
    
    if (preg_match("/Arch/i", $this->useragent)) {
      return "Arch Linux";
    }
    
    // Standard OS detection
    foreach ($this->oses as $id => $os) {
      if (preg_match("/" . $id . "/i", $this->useragent)) {
        return $os;
      }
    }

    $osFallback = StatisticsUserAgent::classifyOsFallback($this->useragent);
    if ($osFallback !== null) {
      return $osFallback;
    }
    
    return "Other";
  }

  function IsRobot($extrarobots="") {
    $robotId = '';
    if (StatisticsUserAgent::detectRobot($this->useragent, $extrarobots, $robotId)) {
      $this->robot = $robotId;
      return true;
    }
    $robots = $this->robots;
    if ($extrarobots != "") {
      $robots = array_merge($robots, explode(";", $extrarobots));
    }
    foreach ($robots as $id) {
      $id = trim($id);
      if ($id != "" && preg_match("/\b" . preg_quote($id, "/") . "\b/i", $this->useragent)) {
        $this->robot = $id;
        return true;
      }
    }
    return false;
  }

  function IsSmartPhone($extrasmartphones="") {
    $smartphones = $this->smartphones;
    if ($extrasmartphones != "") {
      $extrasmartphones_array = explode(";", $extrasmartphones);
      foreach ($extrasmartphones_array as $extra) {
        $parts = explode("=", trim($extra));
        if (count($parts) == 2) {
          $smartphones[trim($parts[0])] = trim($parts[1]);
        }
      }
    }
    
    // Tablets first (iPad variants)
    if (preg_match("/iPad/i", $this->useragent)) {
      if (preg_match("/iPad Pro/i", $this->useragent)) {
        $this->smartphone = "iPad Pro";
        return true;
      }
      if (preg_match("/iPad Mini/i", $this->useragent)) {
        $this->smartphone = "iPad Mini";
        return true;
      }
      if (preg_match("/iPad Air/i", $this->useragent)) {
        $this->smartphone = "iPad Air";
        return true;
      }
      $this->smartphone = "iPad";
      return true;
    }
    
    // Android tablets
    if (preg_match("/Android/i", $this->useragent)) {
      if (preg_match("/SM-T/i", $this->useragent)) {
        $this->smartphone = "Samsung Galaxy Tab";
        return true;
      }
      if (preg_match("/KF[A-Z]{2,4}/i", $this->useragent) || preg_match("/Kindle Fire/i", $this->useragent)) {
        $this->smartphone = "Amazon Fire Tablet";
        return true;
      }
      if (preg_match("/Lenovo.*Tab/i", $this->useragent) || preg_match("/TB-/i", $this->useragent)) {
        $this->smartphone = "Lenovo Tab";
        return true;
      }
      if (preg_match("/MatePad/i", $this->useragent) || preg_match("/MRX/i", $this->useragent)) {
        $this->smartphone = "Huawei MatePad";
        return true;
      }
      if (preg_match("/Surface/i", $this->useragent)) {
        $this->smartphone = "Microsoft Surface";
        return true;
      }
    }
    
    // Smartphones - Samsung
    if (preg_match("/SM-[A-Z]\d{3}/i", $this->useragent) || preg_match("/Samsung/i", $this->useragent)) {
      if (preg_match("/SM-T/i", $this->useragent)) {
        // Already handled as tablet
        return false;
      }
      $this->smartphone = "Samsung Galaxy";
      return true;
    }
    
    // Google Pixel
    if (preg_match("/Pixel/i", $this->useragent)) {
      $this->smartphone = "Google Pixel";
      return true;
    }
    
    // Huawei devices
    if (preg_match("/Huawei/i", $this->useragent) || preg_match("/HWI-[A-Z]/i", $this->useragent) || preg_match("/ELE-/i", $this->useragent) || preg_match("/VOG-/i", $this->useragent)) {
      if (!preg_match("/MatePad/i", $this->useragent)) {
        $this->smartphone = "Huawei";
        return true;
      }
    }
    
    // Xiaomi devices
    if (preg_match("/Xiaomi/i", $this->useragent) || preg_match("/Redmi/i", $this->useragent) || preg_match("/POCO/i", $this->useragent) || preg_match("/Mi \d+/i", $this->useragent)) {
      $this->smartphone = "Xiaomi";
      return true;
    }
    
    // OnePlus
    if (preg_match("/OnePlus/i", $this->useragent) || preg_match("/ONEPLUS/i", $this->useragent)) {
      $this->smartphone = "OnePlus";
      return true;
    }
    
    // Oppo
    if (preg_match("/OPPO/i", $this->useragent) || preg_match("/CPH/i", $this->useragent)) {
      $this->smartphone = "Oppo";
      return true;
    }
    
    // Vivo
    if (preg_match("/Vivo/i", $this->useragent) || preg_match("/vivo/i", $this->useragent)) {
      $this->smartphone = "Vivo";
      return true;
    }
    
    // Realme
    if (preg_match("/Realme/i", $this->useragent) || preg_match("/RMX/i", $this->useragent)) {
      $this->smartphone = "Realme";
      return true;
    }
    // Nokia
    if (preg_match("/Nokia/i", $this->useragent) || preg_match("/TA-/i", $this->useragent)) {
      $this->smartphone = "Nokia";
      return true;
    }
    // Sony Xperia
    if (preg_match("/Xperia/i", $this->useragent) || preg_match("/Sony/i", $this->useragent)) {
      $this->smartphone = "Sony Xperia";
      return true;
    }
    // Motorola
    if (preg_match("/Motorola/i", $this->useragent) || preg_match("/Moto/i", $this->useragent) || preg_match("/XT\d+/i", $this->useragent)) {
      $this->smartphone = "Motorola";
      return true;
    }
    
    // Standard smartphone detection
    foreach ($smartphones as $id => $phonetype) {
      if (preg_match("/" . preg_quote($id, "/") . "/i", $this->useragent)) {
        $this->smartphone = $phonetype;
        return true;
      }
    }
    return false;
  }
}
} // MAS coexistence guard
