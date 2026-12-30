<?php
if (!defined('CMS_VERSION')) {
    exit;
}

/**
 * Distinguish real GeoIP countries from legacy superdomain TLD buckets in count_country.
 */
if (!class_exists('StatisticsCountryDisplay', false)) {
class StatisticsCountryDisplay
{
    /**
     * Seckeys stored when countrydetection=superdomain (reverse DNS TLD), not ISO countries.
     *
     * @return array<int, string>
     */
    public static function getLegacyNetworkTldSeckeys()
    {
        return array(
            'com', 'net', 'org', 'edu', 'gov', 'mil', 'int', 'biz', 'info', 'name', 'pro', 'eu',
            'arpa', 'localhost', 'network', 'adsl', 'reverse-dns', 'unknown', 'aspiegelbot',
        );
    }

    /**
     * @param string $seckey
     * @return bool
     */
    public static function isLegacyNetworkTld($seckey)
    {
        return in_array(strtolower(trim((string) $seckey)), self::getLegacyNetworkTldSeckeys(), true);
    }

    /**
     * @param array<int, array{label:string, value:mixed}> $rows
     * @return array{countries: array, network_tlds: array, has_tld: bool}
     */
    public static function partitionCountryRows($rows)
    {
        $countries = array();
        $networkTlds = array();
        if (!is_array($rows)) {
            return array('countries' => array(), 'network_tlds' => array(), 'has_tld' => false);
        }
        foreach ($rows as $row) {
            if (self::isLegacyNetworkTld($row['label'])) {
                $networkTlds[] = $row;
            } else {
                $countries[] = $row;
            }
        }
        return array(
            'countries' => $countries,
            'network_tlds' => $networkTlds,
            'has_tld' => count($networkTlds) > 0,
        );
    }
}
} // MAS coexistence guard
