<?php

/**
 * Extra user-agent classification for Statistics (bots, monitors, API clients).
 * Used by BrowserSniffer before falling back to "Other".
 */
if (!class_exists('StatisticsUserAgent', false)) {
class StatisticsUserAgent
{
  /**
   * @param string $useragent
   * @param string $extrarobots Semicolon-separated extra robot tokens (module setting).
   * @param string|null $robotId Out: short id for Robot (...) label when applicable.
   * @return bool
   */
  public static function detectRobot($useragent, $extrarobots, &$robotId)
  {
    $ua = trim((string) $useragent);
    if ($ua === '' || $ua === 'unknown useragent') {
      return false;
    }

    if ($extrarobots !== '') {
      foreach (explode(';', $extrarobots) as $id) {
        $id = trim($id);
        if ($id !== '' && preg_match('/' . preg_quote($id, '/') . '/i', $ua)) {
          $robotId = $id;
          return true;
        }
      }
    }

    $named = array(
      'googlebot' => '#Googlebot|Google-InspectionTool|GoogleOther#i',
      'adsbot' => '#AdsBot-Google|Mediapartners-Google#i',
      'bingbot' => '#bingbot|BingPreview#i',
      'yandex' => '#YandexBot|YandexImages|YandexFavicons|YandexAccessibility#i',
      'baidu' => '#Baiduspider#i',
      'duckduckbot' => '#DuckDuckBot|DuckDuckGo-Favicons#i',
      'applebot' => '#Applebot#i',
      'facebook' => '#facebookexternalhit|Facebot|meta-externalagent|meta-webindexer#i',
      'twitter' => '#Twitterbot#i',
      'linkedin' => '#LinkedInBot#i',
      'discord' => '#Discordbot#i',
      'slack' => '#Slackbot|Slack-ImgProxy#i',
      'telegram' => '#TelegramBot#i',
      'whatsapp' => '#WhatsApp#i',
      'pinterest' => '#Pinterestbot#i',
      'semrush' => '#SemrushBot#i',
      'ahrefs' => '#AhrefsBot|AhrefsSiteAudit#i',
      'majestic' => '#MJ12bot|Majestic-12#i',
      'moz' => '#DotBot|rogerbot#i',
      'petal' => '#PetalBot#i',
      'mojeek' => '#MojeekBot#i',
      'sogou' => '#Sogou\s+web\s+spider|Sogou.*spider#i',
      'uptimerobot' => '#UptimeRobot#i',
      'uptimekuma' => '#Uptime-Kuma#i',
      'pingdom' => '#Pingdom|StatusCake#i',
      'gptbot' => '#GPTBot|ChatGPT-User#i',
      'oai-searchbot' => '#OAI-SearchBot#i',
      'claude' => '#ClaudeBot|Claude-User|anthropic-ai#i',
      'claude-searchbot' => '#Claude-SearchBot#i',
      'amazonbot' => '#Amazonbot#i',
      'amzn-searchbot' => '#Amzn-SearchBot#i',
      'bytespider' => '#Bytespider#i',
      'ccbot' => '#CCBot#i',
      'coccocbot' => '#coccocbot#i',
      'letsencrypt' => "#Let's Encrypt validation server#i",
      'weborama' => '#weborama-fetcher#i',
      'ias' => '#ias-ie/|IAS\s+Crawler#i',
      'recordedfuture' => '#RecordedFuture\s+Global\s+Inventory\s+Crawler#i',
      'peer39' => '#peer39_crawler#i',
    );

    foreach ($named as $id => $pattern) {
      if (preg_match($pattern, $ua)) {
        $robotId = $id;
        return true;
      }
    }

    if (preg_match('/\b(?:bot|spider|crawler)\b/i', $ua)
      && !preg_match('/\bcobot\b/i', $ua)) {
      if (preg_match('/\b([A-Za-z][A-Za-z0-9]*(?:-[A-Za-z0-9]+)*)(?:bot|Bot|BOT)\b/i', $ua, $m)) {
        $robotId = strtolower($m[1]);
        return true;
      }
      if (preg_match('/compatible;\s*([^\/;\s]+)/i', $ua, $m)) {
        $robotId = preg_replace('/[^a-z0-9_-]+/i', '', strtolower($m[1]));
        if ($robotId !== '') {
          return true;
        }
      }
      if (preg_match('/^([A-Za-z0-9][A-Za-z0-9._-]{1,60})\//', $ua, $m)) {
        $robotId = strtolower($m[1]);
        return true;
      }
      if (preg_match('/\b([A-Za-z][A-Za-z0-9_-]{2,40})\s+Crawler\b/i', $ua, $m)) {
        $robotId = preg_replace('/[^a-z0-9_-]+/i', '', strtolower($m[1]));
        if ($robotId !== '') {
          return true;
        }
      }
      $robotId = 'unknown-crawler';
      return true;
    }

    return false;
  }

  /**
   * Non-browser HTTP clients and app UAs (not counted as Robot (...)).
   *
   * @param string $useragent
   * @return string|null Label or null to defer.
   */
  public static function classifyBrowserFallback($useragent)
  {
    $ua = trim((string) $useragent);
    if ($ua === '' || $ua === 'unknown useragent') {
      return 'Empty or missing UA';
    }

    $clients = array(
      '#^curl/#i' => 'curl',
      '#^Wget/#i' => 'Wget',
      '#^python-requests/#i' => 'Python requests',
      '#^Python/[\d.]+ aiohttp/#i' => 'Python aiohttp',
      '#aiohttp/[\d.]+#i' => 'Python aiohttp',
      '#^Java/[\d.]+#i' => 'Java HTTP client',
      '#^Go-http-client/#i' => 'Go HTTP client',
      '#^okhttp/#i' => 'okhttp',
      '#^libwww-perl/#i' => 'Perl LWP',
      '#^PHP/[\d.]+#i' => 'PHP HTTP client',
      '#^Ruby/#i' => 'Ruby HTTP client',
      '#^axios/#i' => 'axios',
      '#^node-fetch/#i' => 'Node fetch',
      '#^PostmanRuntime/#i' => 'Postman',
      '#^insomnia/#i' => 'Insomnia',
      '#^HTTPie/#i' => 'HTTPie',
      '#^RestSharp/#i' => 'RestSharp',
      '#RobloxStudio/#i' => 'Roblox Studio',
      '#^Roblox/#i' => 'Roblox client',
      '#^RBX-Tracker/#i' => 'RBX-Tracker',
      '#HomeAssistant/#i' => 'Home Assistant',
      '#^WordPress/[\d.]+#i' => 'WordPress HTTP',
      '#^CMS Made Simple#i' => 'CMSMS internal',
      '#^acme\.sh/#i' => 'acme.sh',
      '#weborama-fetcher#i' => 'Weborama fetcher',
      '#ias-ie/#i' => 'IAS crawler',
    );

    foreach ($clients as $pattern => $label) {
      if (preg_match($pattern, $ua)) {
        return $label;
      }
    }

    return null;
  }

  /**
   * @param string $useragent
   * @return string|null
   */
  public static function classifyOsFallback($useragent)
  {
    $ua = trim((string) $useragent);
    if ($ua === '' || $ua === 'unknown useragent') {
      return 'Empty or missing UA';
    }

    if (preg_match('/^Roblox\//i', $ua)) {
      return 'Roblox';
    }
    if (preg_match('/Discordbot/i', $ua)) {
      return 'Server / bot';
    }
    if (preg_match('#^(curl/|Wget/|python-requests|Java/|Go-http-client|okhttp|aiohttp)#i', $ua)) {
      return 'HTTP client';
    }
    if (preg_match('/HomeAssistant/i', $ua)) {
      return 'Home Assistant';
    }

    $robotId = '';
    if (self::detectRobot($ua, '', $robotId)) {
      return 'Robot / automated';
    }

    return null;
  }
}
} // MAS coexistence guard
