<?php
if (!defined('CMS_VERSION')) {
  exit('Direct access not allowed');
}

/**
 * Norwegian-style grouping and compact scale labels for statistics emails.
 */
if (!class_exists('statistics_numberformat', false)) {
class statistics_numberformat {

  /**
   * Grouped integer: space thousands, comma decimals (none for integers).
   *
   * @param int $n
   * @return string
   */
  public static function formatGroupedNb($n) {
    return number_format((int) $n, 0, ',', ' ');
  }

  /**
   * Compact human scale from 1 000 upward (e.g. around 16.7 million).
   *
   * @param int $n
   * @param array $labels Keys: about, thousand, million, billion
   * @return string Empty when n < 1000
   */
  public static function formatCompactNb($n, array $labels) {
    $n = (int) $n;
    if ($n < 1000) {
      return '';
    }
    $about = isset($labels['about']) ? trim((string) $labels['about']) : 'around';
    $thousand = isset($labels['thousand']) ? trim((string) $labels['thousand']) : 'thousand';
    $million = isset($labels['million']) ? trim((string) $labels['million']) : 'million';
    $billion = isset($labels['billion']) ? trim((string) $labels['billion']) : 'billion';
    $prefix = ($about !== '' ? $about . ' ' : '');

    if ($n >= 1000000000) {
      $val = $n / 1000000000.0;
      return $prefix . self::formatCompactDecimal($val) . ' ' . $billion;
    }
    if ($n >= 1000000) {
      $val = $n / 1000000.0;
      return $prefix . self::formatCompactDecimal($val) . ' ' . $million;
    }
    $val = $n / 1000.0;
    return $prefix . self::formatCompactDecimal($val) . ' ' . $thousand;
  }

  /**
   * One decimal with period separator; trim trailing .0.
   *
   * @param float $val
   * @return string
   */
  private static function formatCompactDecimal($val) {
    $s = number_format((float) $val, 1, '.', '');
    if (substr($s, -2) === '.0') {
      $s = substr($s, 0, -2);
    }
    return $s;
  }

  /**
   * Grouped display + optional compact line for email Smarty vars.
   *
   * @param mixed $raw Raw stat value (int/string) or lang text (e.g. first email)
   * @param array $labels Passed to formatCompactNb
   * @return array{grouped:string,human:string}
   */
  public static function formatEmailStatValue($raw, array $labels) {
    if (is_numeric($raw)) {
      $n = (int) round((float) $raw);
      return array(
        'grouped' => self::formatGroupedNb($n),
        'human' => self::formatCompactNb($n, $labels),
      );
    }
    return array(
      'grouped' => (string) $raw,
      'human' => '',
    );
  }
}
} // MAS coexistence guard
