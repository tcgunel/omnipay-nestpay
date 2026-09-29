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
     * Generate the 3D Secure request hash (Hash Version 3) per the NestPay
     * "Hash Version 3" specification:
     *
     * - Every parameter posted to the gate takes part in the hash; `hash`,
     *   `encoding` and `countdown` are excluded.
     * - Parameter names are sorted alphabetically (case-insensitive) and their
     *   values are joined with "|". Empty values are still included.
     * - Inside a value, "\" is escaped as "\\" and "|" as "\|".
     * - The store key is appended after a final "|".
     * - Result: base64(sha512(data)).
     *
     * @param array<string, mixed> $params Parameters to hash (will be sorted by key)
     * @param string $storekey Merchant store key
     * @return string
     */
    public static function hash3D(array $params, string $storekey): string
    {
        $params = array_filter(
            $params,
            static fn (mixed $value, string $key): bool => ! in_array(strtolower($key), ['hash', 'encoding', 'countdown'], true),
            ARRAY_FILTER_USE_BOTH
        );

        ksort($params, SORT_STRING | SORT_FLAG_CASE);

        $values = array_map(
            static fn (mixed $value): string => self::escapeHashValue((string) $value),
            array_values($params)
        );

        $hashString = implode('|', $values) . '|' . $storekey;

        return base64_encode(hash('sha512', $hashString, true));
    }

    /**
     * Escape a parameter value for the Hash Version 3 data string.
     */
    private static function escapeHashValue(string $value): string
    {
        return str_replace(['\\', '|'], ['\\\\', '\\|'], $value);
    }

    /**
     * Generate a random, digits-only value for the `rnd` parameter.
     */
    public static function randomNumber(int $length = 20): string
    {
        $value = '';

        for ($i = 0; $i < $length; $i++) {
            $value .= (string) random_int(0, 9);
        }

        return $value;
    }
}
