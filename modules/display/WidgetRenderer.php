<?php
/**
 * Frontend {Statistics how="widget"}: Smarty templates + scoped CSS (see assets/css/statistics-widgets.css).
 */
if (!defined('CMS_VERSION')) {
  exit('Direct access not allowed');
}

if (!class_exists('StatisticsWidgetRenderer', false)) {
class StatisticsWidgetRenderer {

  private static $assetsEmitted = false;

  /** @var array */
  private static $smartyWidgetKeys = array(
    'stmod_label',
    'stmod_theme',
    'stmod_value_display',
    'stmod_value_raw',
    'stmod_animate',
    'stmod_progress_pct',
    'stmod_max',
    'stmod_donut_dash',
    'stmod_donut_rest',
  );

  /**
   * Compile widget markup from a file under modules/MAS_Statistics/templates/ (avoids module_file_tpl quirks
   * and keeps output consistent when SVG or other tags are filtered elsewhere).
   *
   * @param Statistics $mod
   * @param string $basename e.g. widget_card.tpl
   * @return string
   */
  private static function renderWidgetTemplate($mod, $basename) {
    if (!preg_match('/^widget_[a-z]+\.tpl$/', $basename)) {
      return '';
    }
    $dir = realpath(dirname(__FILE__) . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'templates');
    if ($dir === false || !is_dir($dir)) {
      return '';
    }
    $path = $dir . DIRECTORY_SEPARATOR . $basename;
    if (!is_readable($path)) {
      return '';
    }
    $src = ((is_readable($path)) ? file_get_contents($path) : false);
    if ($src === false || $src === '') {
      return '';
    }
    $out = $mod->ProcessTemplateFromData($src);
    self::clearStmodWidgetVars();
    return $out;
  }

  /**
   * Avoid stmod_* leaking into later Smarty fetches on the same request (e.g. main layout).
   */
  private static function clearStmodWidgetVars() {
    $smarty = cmsms()->GetSmarty();
    if (!is_object($smarty)) {
      return;
    }
    foreach (self::$smartyWidgetKeys as $key) {
      try {
        $smarty->clearAssign($key);
      } catch (Throwable $e) {
        $smarty->assign($key, null);
      }
    }
  }

  /**
   * @param Statistics $mod
   * @param string $what
   * @param mixed $value
   * @param array $params
   * @return string
   */
  public static function render($mod, $what, $value, $params) {
    $style = 'card';
    if (!empty($params['template']) && is_string($params['template'])) {
      $style = strtolower(trim($params['template']));
    }
    if (!empty($params['style']) && is_string($params['style'])) {
      $style = strtolower(trim($params['style']));
    }

    $allowed = array('plain', 'badge', 'pill', 'card', 'statrow', 'progress', 'toplist', 'donut', 'hbar');
    if (!in_array($style, $allowed, true)) {
      $style = 'card';
    }
    if ($style === 'toplist' && $what !== 'toppages') {
      $style = 'card';
    }

    $theme = 'light';
    if (!empty($params['theme']) && is_string($params['theme'])) {
      $t = strtolower(trim($params['theme']));
      if ($t === 'dark' || $t === 'light') {
        $theme = $t;
      }
    }

    $label = '';
    if (!empty($params['label']) && is_string($params['label'])) {
      $label = $params['label'];
    }

    $animate = isset($params['animate']) ? (int) $params['animate'] : 0;
    $max = isset($params['max']) ? (int) $params['max'] : 0;
    if ($max < 0) {
      $max = 0;
    }

    $cfg = cmsms()->GetConfig();
    $root = isset($cfg['root_url']) ? rtrim((string) $cfg['root_url'], '/') : '';
    $cssUrl = $root . '/modules/MAS_Statistics/assets/css/statistics-widgets.css';
    $jsUrl = $root . '/modules/MAS_Statistics/assets/js/statistics-countup.js';

    $out = '';
    if (!self::$assetsEmitted) {
      $out .= '<link rel="stylesheet" href="' . htmlspecialchars($cssUrl, ENT_QUOTES, 'UTF-8') . '" type="text/css" />' . "\n";
      $out .= '<script defer src="' . htmlspecialchars($jsUrl, ENT_QUOTES, 'UTF-8') . '"></script>' . "\n";
      self::$assetsEmitted = true;
    }

    if ($what === 'toppages') {
      if ($style === 'plain') {
        return $out . (string) $value;
      }
      $out .= '<div class="stmod-fe stmod-fe-toplist stmod-fe-theme-' . htmlspecialchars($theme, ENT_QUOTES, 'UTF-8') . '">';
      if ($label !== '') {
        $out .= '<div class="stmod-fe-label">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</div>';
      }
      $out .= (string) $value;
      $out .= '</div>';
      return $out;
    }

    $displayVal = (string) $value;
    $rawString = trim(strip_tags($displayVal));
    $isNumeric = is_numeric($rawString);
    $numVal = $isNumeric ? (float) $rawString : 0.0;

    if ($style === 'plain') {
      return $out . '<span class="stmod-fe stmod-fe-plain">' . htmlspecialchars($displayVal, ENT_QUOTES, 'UTF-8') . '</span>';
    }

    if ($style === 'progress' || $style === 'hbar' || $style === 'donut') {
      if (($style === 'donut' || $style === 'hbar') && $max <= 0 && $isNumeric) {
        $max = 100;
      }
      $pct = 0;
      if ($max > 0 && $isNumeric) {
        $pct = (int) min(100, max(0, round((100.0 * $numVal) / (float) $max)));
      }
      $circ = 2.0 * M_PI * 18.0;
      $dash = ($circ * (float) $pct) / 100.0;
      $rest = max(0.01, $circ - $dash);
      $smarty = cmsms()->GetSmarty();
      $smarty->assign('stmod_label', $label);
      $smarty->assign('stmod_theme', $theme);
      $smarty->assign('stmod_value_display', $displayVal);
      $smarty->assign('stmod_value_raw', $isNumeric ? (string) (int) $numVal : '');
      $smarty->assign('stmod_animate', ($animate && $isNumeric) ? 1 : 0);
      $smarty->assign('stmod_progress_pct', $pct);
      $smarty->assign('stmod_max', $max);
      $smarty->assign('stmod_donut_dash', round($dash, 2));
      $smarty->assign('stmod_donut_rest', round($rest, 2));
      if ($style === 'progress') {
        return $out . self::renderWidgetTemplate($mod, 'widget_progress.tpl');
      }
      if ($style === 'hbar') {
        return $out . self::renderWidgetTemplate($mod, 'widget_hbar.tpl');
      }
      return $out . self::renderWidgetTemplate($mod, 'widget_donut.tpl');
    }

    $smarty = cmsms()->GetSmarty();
    $smarty->assign('stmod_label', $label);
    $smarty->assign('stmod_theme', $theme);
    $smarty->assign('stmod_value_display', $displayVal);
    $smarty->assign('stmod_value_raw', $isNumeric ? (string) (int) $numVal : '');
    $smarty->assign('stmod_animate', ($animate && $isNumeric) ? 1 : 0);

    $tpl = 'widget_' . $style . '.tpl';
    return $out . self::renderWidgetTemplate($mod, $tpl);
  }
}
} // MAS coexistence guard
