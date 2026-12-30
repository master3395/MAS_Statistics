<?php

/**
 * Friendly labels for robot counter keys in admin charts.
 */
if (!class_exists('StatisticsRobotDisplay', false)) {
class StatisticsRobotDisplay
{
  /**
   * @param string $robotId seckey from count_robot
   * @return string
   */
  public static function formatLabel($robotId)
  {
    $id = trim((string) $robotId);
    if ($id === '') {
      return '';
    }

    $known = array(
      'crawl' => 'Unidentified crawler (legacy)',
      'search' => 'Unidentified search bot (legacy)',
      'unknown-crawler' => 'Unidentified crawler',
      'googlebot' => 'Googlebot',
      'bingbot' => 'Bingbot',
      'msnbot' => 'MSNBot',
      'yahoo' => 'Yahoo Slurp',
      'msn' => 'MSN',
      'semrush' => 'SemrushBot',
      'petal' => 'PetalBot',
      'majestic' => 'Majestic-12',
      'exabot' => 'Exabot',
      'pingdom' => 'Pingdom',
      'amzn-searchbot' => 'Amazon SearchBot',
      'claude-searchbot' => 'Claude SearchBot',
      'oai-searchbot' => 'OpenAI SearchBot',
      'facebook' => 'Facebook / Meta',
      'discord' => 'Discordbot',
      'gptbot' => 'OpenAI GPTBot',
      'claude' => 'Anthropic Claude',
      'ias' => 'IAS Crawler',
      'sogou' => 'Sogou spider',
      'ccbot' => 'Common Crawl (CCBot)',
      'coccocbot' => 'Cốc Cốc bot',
      'recordedfuture' => 'RecordedFuture crawler',
      'peer39' => 'Peer39 crawler',
    );

    if (isset($known[$id])) {
      return $known[$id];
    }

    $pretty = str_replace(array('-', '_'), ' ', $id);
    return ucwords($pretty);
  }
}
} // MAS coexistence guard
