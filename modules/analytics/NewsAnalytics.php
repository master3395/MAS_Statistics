<?php
/**
 * News module analytics for Statistics (page views, articles, tags).
 *
 * @package Statistics
 */

if (!defined('CMS_VERSION')) {
    exit('Direct access not allowed');
}

if (!class_exists('StatisticsNewsAnalytics', false)) {
class StatisticsNewsAnalytics
{
    /** @var Statistics */
    private $parent;

    public function __construct($parentModule)
    {
        $this->parent = $parentModule;
    }

    /**
     * Record one frontend hit (once per request).
     */
    public static function recordHit($parentModule)
    {
        static $done = false;
        if ($done || !is_object($parentModule)) {
            return;
        }
        $done = true;

        $path = self::normalizeRequestPath();
        if ($path === '') {
            return;
        }

        if (self::isNewsArticlePath($path, $articleId, $returnId)) {
            $parentModule->IncreaseValue('count_news_article', (string) $articleId);
            $parentModule->IncreaseValue('count_news_article_path', $path);
            return;
        }

        if (self::isNewsIndexPath($path)) {
            $parentModule->IncreaseValue('count_news_index', 'news');
            $tag = isset($_GET['tag']) ? trim((string) $_GET['tag']) : '';
            if ($tag === '' && isset($_GET['cntnt01tag'])) {
                $tag = trim((string) $_GET['cntnt01tag']);
            }
            if ($tag !== '') {
                $parentModule->IncreaseValue('count_news_tag', strtolower($tag));
            }
        }
    }

    /**
     * Admin tab output.
     */
    public function renderAdminTab($id, $returnid, $params)
    {
        $smarty = cmsms()->GetSmarty();
        $config = cmsms()->GetConfig();
        $root = rtrim($config['root_url'], '/');

        $perPage = $this->parent->GetAdminStatPerPage();
        $page = (int) $this->parent->adminStatsNavPage;
        if ($page < 1) {
            $page = 1;
        }

        $newsIndexViews = (int) $this->parent->GetValue('count_news_index', 'news', 0);
        $newsPageViews = (int) $this->parent->GetValue('count_access_page', 'news', 0);

        $articleTotal = $this->getArticleStatRowCount();
        $articleOffset = 0;
        $articleLimit = $articleTotal;
        if ($perPage > 0 && $articleTotal > $perPage) {
            $pageCount = (int) ceil($articleTotal / $perPage);
            if ($page > $pageCount) {
                $page = $pageCount;
            }
            if ($page < 1) {
                $page = 1;
            }
            $articleOffset = ($page - 1) * $perPage;
            $articleLimit = $perPage;
        } else {
            $page = 1;
        }

        $articleRows = $this->getTopArticles($articleLimit, $articleOffset);
        $tagLimit = ($perPage > 0) ? $perPage : 30;
        $tagRows = $this->parent->GetValues('count_news_tag', 'value', 'DESC', $tagLimit, 0);
        if (!is_array($tagRows)) {
            $tagRows = array();
        }

        $urlLimit = ($perPage > 0) ? $perPage : 50;
        $urlRows = $this->getTopNewsUrls($urlLimit);

        $navParams = array('activetab' => 'newsstatistics');
        $pagination = $this->parent->AdminStatisticsBuildPaginationBar($articleTotal, $perPage, $page, $navParams);

        $smarty->assign('newsstatistics_title', $this->parent->Lang('newsstatistics'));
        $smarty->assign('newsstatistics_intro', $this->parent->Lang('newsstatistics_help'));
        $smarty->assign('news_index_views', $newsIndexViews);
        $smarty->assign('news_page_views', $newsPageViews);
        $smarty->assign('news_article_rows', $articleRows);
        $smarty->assign('news_article_total', $articleTotal);
        $smarty->assign('news_article_row_offset', $articleOffset);
        $smarty->assign('news_article_page', $page);
        $smarty->assign('news_url_rows', $urlRows);
        $smarty->assign('news_tag_rows', $tagRows);
        $smarty->assign('news_stat_pagination_top', $pagination);
        $smarty->assign('news_stat_pagination_bottom', $pagination);
        $smarty->assign('counturlaccess_on', ($this->parent->counturlaccess === '1'));
        $smarty->assign('root_url', $root);
        $smarty->assign('settings_url', $this->parent->CreateLink($id, 'defaultadmin', $returnid, '', array('activetab' => 'settings'), '', true));

        return $this->parent->ProcessTemplate('newsstatistics.tpl');
    }

    /**
     * @return int
     */
    private function getArticleStatRowCount()
    {
        $count = $this->parent->GetValuesCount('count_news_article');
        if ($count > 0) {
            return $count;
        }
        $fallback = $this->buildArticleStatsFromUrls(500000);
        return count($fallback);
    }

    /**
     * @return string Normalized path e.g. /news/3750/212/slug
     */
    public static function normalizeRequestPath()
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        if (!is_string($uri)) {
            return '';
        }
        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = '/';
        }
        $path = '/' . trim($path, '/');
        if (strlen($path) > 1) {
            $path = rtrim($path, '/');
        }
        return strtolower($path);
    }

    /**
     * @return bool
     */
    public static function isNewsArticlePath($path, &$articleId = 0, &$returnId = 0)
    {
        $articleId = 0;
        $returnId = 0;
        if (!preg_match('#^/news/(\d+)/(\d+)(?:/|$)#', $path, $m)) {
            return false;
        }
        $articleId = (int) $m[1];
        $returnId = (int) $m[2];
        return $articleId > 0;
    }

    /**
     * @return bool
     */
    public static function isNewsIndexPath($path)
    {
        if ($path === '/news') {
            return true;
        }
        if (strpos($path, '/news/category/') === 0) {
            return true;
        }
        return false;
    }

    /**
     * Top articles with titles from News module.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getTopArticles($limit = 100, $offset = 0)
    {
        $limit = max(1, min(500, (int) $limit));
        $offset = max(0, (int) $offset);
        $stats = $this->parent->GetValues('count_news_article', 'value', 'DESC', $limit, $offset);
        if (!is_array($stats)) {
            $stats = $this->buildArticleStatsFromUrls($limit + $offset);
            if ($offset > 0) {
                $stats = array_slice($stats, $offset, $limit);
            }
        }

        $articleIds = array();
        foreach ($stats as $row) {
            $articleId = (int) ($row['label'] ?? 0);
            if ($articleId > 0) {
                $articleIds[$articleId] = true;
            }
        }
        $metaById = $this->loadArticleMetaBatch(array_keys($articleIds));
        $pathsById = $this->loadStoredPathsBatch(array_keys($articleIds));

        $rows = array();
        foreach ($stats as $row) {
            $articleId = (int) $row['label'];
            $views = (int) $row['value'];
            if ($articleId < 1) {
                continue;
            }
            $title = '';
            $status = '';
            if (isset($metaById[$articleId])) {
                $title = (string) ($metaById[$articleId]['title'] ?? '');
                $status = (string) ($metaById[$articleId]['status'] ?? '');
            }
            $storedPath = isset($pathsById[$articleId]) ? (string) $pathsById[$articleId] : '';
            $publicUrl = $this->resolvePublicArticleUrl($articleId, $storedPath);
            $rows[] = array(
                'article_id' => $articleId,
                'title' => $title !== '' ? $title : ('Article #' . $articleId),
                'views' => $views,
                'status' => $status,
                'url' => $publicUrl,
            );
        }

        return $rows;
    }

    /**
     * @param array<int> $articleIds
     * @return array<int, array{title: string, status: string}>
     */
    private function loadArticleMetaBatch(array $articleIds)
    {
        $out = array();
        if (count($articleIds) < 1) {
            return $out;
        }
        $articleIds = array_map('intval', $articleIds);
        $articleIds = array_values(array_filter($articleIds, function ($id) {
            return $id > 0;
        }));
        if (count($articleIds) < 1) {
            return $out;
        }
        $db = cmsms()->GetDb();
        $prefix = CMS_DB_PREFIX;
        $placeholders = implode(',', array_fill(0, count($articleIds), '?'));
        try {
            $rows = $db->GetArray(
                'SELECT news_id, news_title, status FROM ' . $prefix . 'module_news WHERE news_id IN (' . $placeholders . ')',
                $articleIds
            );
            if (!is_array($rows)) {
                return $out;
            }
            foreach ($rows as $art) {
                $id = (int) ($art['news_id'] ?? 0);
                if ($id < 1) {
                    continue;
                }
                $out[$id] = array(
                    'title' => (string) ($art['news_title'] ?? ''),
                    'status' => (string) ($art['status'] ?? ''),
                );
            }
        } catch (Exception $e) {
            return $out;
        }
        return $out;
    }

    /**
     * @param array<int> $articleIds
     * @return array<int, string> article_id => path
     */
    private function loadStoredPathsBatch(array $articleIds)
    {
        $out = array();
        if (count($articleIds) < 1) {
            return $out;
        }
        $pathRows = $this->parent->GetValues('count_news_article_path', 'value', 'DESC', 5000, 0);
        if (!is_array($pathRows)) {
            return $out;
        }
        foreach ($pathRows as $row) {
            $path = (string) ($row['label'] ?? '');
            if ($path === '' || strpos($path, '/news/') === false) {
                continue;
            }
            if (!preg_match('#/news/(\d+)/#', $path, $m)) {
                continue;
            }
            $articleId = (int) $m[1];
            if ($articleId < 1 || isset($out[$articleId])) {
                continue;
            }
            if (!in_array($articleId, $articleIds, true)) {
                continue;
            }
            $out[$articleId] = $path;
        }
        return $out;
    }

    /**
     * Fallback: parse legacy count_access_url rows.
     *
     * @return array<int, array{label: string, value: int}>
     */
    private function buildArticleStatsFromUrls($limit)
    {
        $urls = $this->parent->GetValues('count_access_url', 'value', 'DESC', 2000);
        if (!is_array($urls)) {
            return array();
        }
        $byId = array();
        foreach ($urls as $row) {
            $key = (string) ($row['label'] ?? '');
            $views = (int) ($row['value'] ?? 0);
            $articleId = 0;
            if (preg_match('#/news/(\d+)/#', $key, $m)) {
                $articleId = (int) $m[1];
            } elseif (preg_match('#cntnt01articleid=(\d+)#', $key, $m)) {
                $articleId = (int) $m[1];
            }
            if ($articleId < 1) {
                continue;
            }
            if (!isset($byId[$articleId])) {
                $byId[$articleId] = 0;
            }
            $byId[$articleId] += $views;
        }
        arsort($byId);
        $out = array();
        $n = 0;
        $lim = max(1, (int) $limit);
        foreach ($byId as $id => $count) {
            $out[] = array('label' => (string) $id, 'value' => $count);
            $n++;
            if ($n >= $lim) {
                break;
            }
        }
        return $out;
    }

    /**
     * @return array<int, array{label: string, value: int}>
     */
    private function getTopNewsUrls($limit = 50)
    {
        $limit = max(1, min(200, (int) $limit));
        $urls = $this->parent->GetValues('count_access_url', 'value', 'DESC', 2000);
        if (!is_array($urls)) {
            return array();
        }
        $out = array();
        foreach ($urls as $row) {
            $label = strtolower((string) ($row['label'] ?? ''));
            if (strpos($label, '/news') === false && strpos($label, 'news') === false) {
                continue;
            }
            $out[] = array(
                'label' => $row['label'],
                'value' => (int) $row['value'],
            );
            if (count($out) >= $limit) {
                break;
            }
        }
        return $out;
    }

    /**
     * @param int|string $pathOrEmpty
     */
    private function resolvePublicArticleUrl($articleId, $pathOrEmpty)
    {
        $config = cmsms()->GetConfig();
        $root = rtrim($config['root_url'], '/');
        if (is_string($pathOrEmpty) && $pathOrEmpty !== '' && strpos($pathOrEmpty, '/news/') === 0) {
            return $root . $pathOrEmpty;
        }
        $news = cms_utils::get_module('News');
        if ($news) {
            $opsFile = dirname(__FILE__) . '/../../../News/lib/class.news_ops.php';
            if (is_file($opsFile)) {
                require_once $opsFile;
            }
            try {
                $article = news_ops::get_article_by_id((int) $articleId, false, true);
                if ($article && !empty($article->moreurl)) {
                    return (string) $article->moreurl;
                }
            } catch (Exception $e) {
    error_log('[MAS] ' . $e->getMessage());
}
        }
        return $root . '/news/' . (int) $articleId;
    }
}
} // MAS coexistence guard
