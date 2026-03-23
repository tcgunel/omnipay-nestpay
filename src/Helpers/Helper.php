<?php

namespace Omnipay\Nestpay\Helpers;

use SimpleXMLElement;

class Helper
{
    /**
     * Build CC5Request XML string from an array of data.
     *
     * @param array<string, mixed> $data
     * @return string
     */
    public static function buildXml(array $data): string
    {
        $xml = new SimpleXMLElement('<CC5Request/>');

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $child = $xml->addChild($key);
                foreach ($value as $subKey => $subValue) {
                    $child->addChild($subKey, (string) $subValue);
                }
            } elseif ($value !== null && $value !== '') {
                $xml->addChild($key, (string) $value);
            }
        }

        $xmlString = $xml->asXML();

        if ($xmlString === false) {
            return '';
        }

        // Remove XML declaration
        return preg_replace('/<\?xml.*?\?>/', '', $xmlString) ?: '';
    }

    /**
     * Parse XML response string into an associative array.
     *
     * @param string $xmlString
     * @return array<string, mixed>
     */
    public static function parseXml(string $xmlString): array
    {
        $xml = @simplexml_load_string($xmlString);

        if ($xml === false) {
            return [];
        }

        $json = json_encode($xml);

        if ($json === false) {
            return [];
        }

        $array = json_decode($json, true);

        if (!is_array($array)) {
            return [];
        }

        return self::cleanParsedArray($array);
    }

    /**
     * Clean parsed XML array, converting empty arrays to empty strings.
     *
     * @param array<string, mixed> $array
     * @return array<string, mixed>
     */
    private static function cleanParsedArray(array $array): array
    {
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                if (empty($value)) {
                    $array[$key] = '';
                } else {
                    $array[$key] = self::cleanParsedArray($value);
                }
            }
        }

        return $array;
    }

    /**
     * Generate 3D Secure hash (ver3 algorithm).
     *
     * Hash = base64(sha512(sorted_params_pipe_separated + "|" + storekey))
     *
     * @param array<string, string> $params Parameters to hash (will be sorted by key)
     * @param string $storekey Merchant store key
     * @return string
     */
    public static function hash3D(array $params, string $storekey): string
    {
        ksort($params, SORT_NATURAL | SORT_FLAG_CASE);

        $hashString = implode('|', array_values($params)) . '|' . $storekey;

        return base64_encode(hash('sha512', $hashString, true));
    }
}
