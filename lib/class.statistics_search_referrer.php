<?php
if (!defined('CMS_VERSION')) {
    exit;
}

/**
 * Parse HTTP Referer for search engines vs normal referrers.
 */
if (!class_exists('StatisticsSearchReferrer', false)) {
class StatisticsSearchReferrer
{
    /**
     * @param string $referer Raw HTTP_REFERER
     * @return array{
     *   mode:string,
     *   engine:string,
     *   keyword_phrase:string,
     *   referer_label:string
     * }
     */
    public static function parse($referer)
    {
        $raw = trim((string) $referer);
        if ($raw === '') {
            return self::result('skip', '', '', '');
        }

        $normalized = self::normalizeUrl($raw);
        $engine = self::detectEngine($normalized);
        if ($engine === '') {
            return self::result('referer', '', '', self::refererLabel($normalized, $raw));
        }

        $keyword = self::extractKeyword($normalized, $engine);
        if ($keyword !== '') {
            return self::result('search', $engine, $keyword, '');
        }

        if (self::isLikelySearchUrl($normalized, $engine)) {
            return self::result('search', $engine, '', '');
        }

        return self::result('referer', '', '', self::refererLabel($normalized, $raw));
    }

    /**
     * @param string $mode
     * @param string $engine
     * @param string $keyword_phrase
     * @param string $referer_label
     * @return array
     */
    private static function result($mode, $engine, $keyword_phrase, $referer_label)
    {
        return array(
            'mode' => $mode,
            'engine' => $engine,
            'keyword_phrase' => $keyword_phrase,
            'referer_label' => $referer_label,
        );
    }

    /**
     * @param string $raw
     * @return string
     */
    private static function normalizeUrl($raw)
    {
        $url = strtolower(substr(urldecode(trim($raw)), 0, 2048));
        if (!preg_match('#^https?://#i', $url)) {
            if (preg_match('/^[a-z0-9][a-z0-9.-]*\.[a-z]{2,}(?:\/|$)/i', $raw)) {
                $url = 'https://' . $url;
            }
        }
        return $url;
    }

    /**
     * @param string $url
     * @return string Engine name or empty
     */
    private static function detectEngine($url)
    {
        $rules = array(
            'Google' => '/(www\.)?google\.(com|co\.uk|ca|au|de|fr|it|es|nl|be|ch|at|pl|cz|se|no|dk|fi|ru|jp|kr|cn|in|br|mx|ar)/i',
            'Bing' => '/(www\.)?bing\.(com|co\.uk|ca|au|de|fr|it|es|nl|be|ch|at|pl|cz|se|no|dk|fi|ru|jp|kr|cn|in|br|mx|ar)/i',
            'Yahoo' => '/yahoo\.com|search\.yahoo/i',
            'DuckDuckGo' => '/duckduckgo\.com/i',
            'Baidu' => '/baidu\.com/i',
            'Yandex' => '/yandex\.(com|ru)/i',
            'Ask' => '/ask\.com/i',
            'Ecosia' => '/ecosia\.org/i',
            'Startpage' => '/startpage\.com/i',
            'Qwant' => '/qwant\.com/i',
            'Swisscows' => '/swisscows\.com/i',
            'MSN' => '/search\.msn|live\.com/i',
            'AllTheWeb' => '/www\.alltheweb/i',
            'Looksmart' => '/looksmart\.com/i',
            'Ilse' => '/ilse\.nl/i',
            'AOL' => '/search\.aol\.com/i',
            'Naver' => '/search\.naver\.com/i',
            'Seznam' => '/seznam\.cz/i',
            'MetaGer' => '/metager\.org/i',
        );
        foreach ($rules as $name => $pattern) {
            if (preg_match($pattern, $url)) {
                return $name;
            }
        }
        return '';
    }

    /**
     * @param string $url
     * @param string $engine
     * @return string
     */
    private static function extractKeyword($url, $engine)
    {
        $paramsByEngine = array(
            'Google' => array('q', 'as_q', 'query', 'oq'),
            'Bing' => array('q', 'qs'),
            'Yahoo' => array('p', 'q', 'query'),
            'DuckDuckGo' => array('q', 'query'),
            'Baidu' => array('wd', 'word', 'q'),
            'Yandex' => array('text', 'q'),
            'Ask' => array('q', 'query'),
            'Ecosia' => array('q', 'query'),
            'Startpage' => array('query', 'q'),
            'Qwant' => array('q'),
            'Swisscows' => array('query', 'q'),
            'MSN' => array('q'),
            'AllTheWeb' => array('q', 'query'),
            'Looksmart' => array('qt', 'q'),
            'Ilse' => array('in', 'search_for', 'q'),
            'AOL' => array('q', 'query'),
            'Naver' => array('query', 'q'),
            'Seznam' => array('q'),
            'MetaGer' => array('q', 'query'),
        );
        $params = isset($paramsByEngine[$engine]) ? $paramsByEngine[$engine] : array('q', 'query', 'p');

        foreach ($params as $param) {
            $kw = self::readQueryParam($url, $param);
            if ($kw !== '') {
                return $kw;
            }
        }

        if (preg_match('/[\?&]url=([^&]+)/', $url, $m)) {
            $inner = urldecode($m[1]);
            foreach (array('q', 'p', 'query', 'as_q', 'wd', 'text') as $param) {
                $kw = self::readQueryParam($inner, $param);
                if ($kw !== '') {
                    return $kw;
                }
            }
        }

        return '';
    }

    /**
     * @param string $url
     * @param string $param
     * @return string
     */
    private static function readQueryParam($url, $param)
    {
        if (!preg_match('/[\?&]' . preg_quote($param, '/') . '=([^&]*)/', $url, $m)) {
            return '';
        }
        $value = trim(urldecode(str_replace('+', ' ', $m[1])));
        $value = preg_replace('/^["\']+|["\']+$/', '', $value);
        if ($value === '' || $value === ' ') {
            return '';
        }
        return $value;
    }

    /**
     * Search URL without extractable keyword (privacy / odd params).
     *
     * @param string $url
     * @param string $engine
     * @return bool
     */
    private static function isLikelySearchUrl($url, $engine)
    {
        if (!preg_match('#^https?://#i', $url)) {
            return false;
        }
        $pathOk = preg_match('#/(search|url|aclk|imgres|r/search|web/hp)#i', $url);
        if (!$pathOk && $engine !== 'DuckDuckGo') {
            return false;
        }
        return (bool) preg_match('/[\?&](q|p|query|wd|text|as_q|oq|in|search_for)=/i', $url);
    }

    /**
     * @param string $normalized
     * @param string $raw
     * @return string
     */
    private static function refererLabel($normalized, $raw)
    {
        if (preg_match('#^https?://#i', $normalized)) {
            $pos = strpos($normalized, '/', 8);
            if ($pos !== false) {
                return substr($normalized, 0, $pos + 1);
            }
            return $normalized . '/';
        }
        $label = strtolower(trim($raw));
        if (!preg_match('#^https?://#i', $label)) {
            $label = 'https://' . ltrim($label, '/');
        }
        if (substr($label, -1) !== '/') {
            $slash = strpos($label, '/', 8);
            if ($slash === false) {
                $label .= '/';
            }
        }
        return substr($label, 0, 255);
    }
}
} // MAS coexistence guard
