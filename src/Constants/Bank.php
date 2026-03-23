<?php

namespace Omnipay\Nestpay\Constants;

class Bank
{
    public const AKBANK = 'akbank';
    public const ALTERNATIFBANK = 'alternatifbank';
    public const ANADOLUBANK = 'anadolubank';
    public const CARDPLUS = 'cardplus';
    public const HALKBANK = 'halkbank';
    public const INGBANK = 'ingbank';
    public const ISBANKASI = 'isbankasi';
    public const FINANSBANK = 'finansbank';
    public const SEKERBANK = 'sekerbank';
    public const TEB = 'teb';
    public const TURKIYEFINANS = 'turkiyefinans';
    public const ZIRAATBANKASI = 'ziraatbankasi';

    public const TEST_API_URL = 'https://entegrasyon.asseco-see.com.tr/fim/api';
    public const TEST_3D_URL = 'https://entegrasyon.asseco-see.com.tr/fim/est3Dgate';

    /**
     * @var array<string, array<string, string>>
     */
    public const BANKS = [
        self::AKBANK => [
            'api' => 'https://www.sanalakpos.com/fim/api',
            '3d' => 'https://www.sanalakpos.com/fim/est3Dgate',
            'test_panel' => 'https://entegrasyon.asseco-see.com.tr/akbank/report/user.login',
        ],
        self::ALTERNATIFBANK => [
            'api' => 'https://sanalpos.abank.com.tr/fim/api',
            '3d' => 'https://sanalpos.abank.com.tr/fim/est3Dgate',
        ],
        self::ANADOLUBANK => [
            'api' => 'https://anadolusanalpos.est.com.tr/fim/api',
            '3d' => 'https://anadolusanalpos.est.com.tr/fim/est3Dgate',
        ],
        self::CARDPLUS => [
            'api' => 'https://sanalpos.card-plus.net/fim/api',
            '3d' => 'https://sanalpos.card-plus.net/fim/est3Dgate',
        ],
        self::HALKBANK => [
            'api' => 'https://sanalpos.halkbank.com.tr/fim/api',
            '3d' => 'https://sanalpos.halkbank.com.tr/fim/est3Dgate',
        ],
        self::INGBANK => [
            'api' => 'https://sanalpos.ingbank.com.tr/fim/api',
            '3d' => 'https://sanalpos.ingbank.com.tr/fim/est3Dgate',
        ],
        self::ISBANKASI => [
            'api' => 'https://sanalpos.isbank.com.tr/fim/api',
            '3d' => 'https://sanalpos.isbank.com.tr/fim/est3Dgate',
            'test_api' => 'https://istest.asseco-see.com.tr/fim/api',
            'test_3d' => 'https://istest.asseco-see.com.tr/fim/est3Dgate',
        ],
        self::FINANSBANK => [
            'api' => 'https://www.fbwebpos.com/fim/api',
            '3d' => 'https://www.fbwebpos.com/fim/est3Dgate',
        ],
        self::SEKERBANK => [
            'api' => 'https://sanalpos.sekerbank.com.tr/fim/api',
            '3d' => 'https://sanalpos.sekerbank.com.tr/fim/est3Dgate',
        ],
        self::TEB => [
            'api' => 'https://sanalpos.teb.com.tr/fim/api',
            '3d' => 'https://sanalpos.teb.com.tr/fim/est3Dgate',
        ],
        self::TURKIYEFINANS => [
            'api' => 'https://sanalpos.turkiyefinans.com.tr/fim/api',
            '3d' => 'https://sanalpos.turkiyefinans.com.tr/fim/est3Dgate',
        ],
        self::ZIRAATBANKASI => [
            'api' => 'https://sanalpos2.ziraatbank.com.tr/fim/api',
            '3d' => 'https://sanalpos2.ziraatbank.com.tr/fim/est3Dgate',
            'test_api' => 'https://torus-stage-ziraat.asseco-see.com.tr/fim/api',
            'test_3d' => 'https://torus-stage-ziraat.asseco-see.com.tr/fim/est3Dgate',
        ],
    ];

    /**
     * Get the API URL for a given bank.
     *
     * @param string $bank
     * @param bool $testMode
     * @return string
     */
    public static function getApiUrl(string $bank, bool $testMode = false): string
    {
        if ($testMode) {
            $bankConfig = self::BANKS[$bank] ?? [];

            return $bankConfig['test_api'] ?? self::TEST_API_URL;
        }

        return self::BANKS[$bank]['api'] ?? self::TEST_API_URL;
    }

    /**
     * Get the 3D Secure URL for a given bank.
     *
     * @param string $bank
     * @param bool $testMode
     * @return string
     */
    public static function get3DUrl(string $bank, bool $testMode = false): string
    {
        if ($testMode) {
            $bankConfig = self::BANKS[$bank] ?? [];

            return $bankConfig['test_3d'] ?? self::TEST_3D_URL;
        }

        return self::BANKS[$bank]['3d'] ?? self::TEST_3D_URL;
    }

    /**
     * Check if a bank identifier is valid.
     *
     * @param string $bank
     * @return bool
     */
    public static function isValid(string $bank): bool
    {
        return array_key_exists($bank, self::BANKS);
    }
}
