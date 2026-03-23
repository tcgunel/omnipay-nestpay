<?php

namespace Omnipay\Nestpay\Tests\Feature;

use Omnipay\Nestpay\Constants\Bank;
use Omnipay\Nestpay\Tests\TestCase;

class BankTest extends TestCase
{
    public function test_all_banks_valid(): void
    {
        $banks = [
            Bank::AKBANK,
            Bank::ALTERNATIFBANK,
            Bank::ANADOLUBANK,
            Bank::CARDPLUS,
            Bank::HALKBANK,
            Bank::INGBANK,
            Bank::ISBANKASI,
            Bank::FINANSBANK,
            Bank::SEKERBANK,
            Bank::TEB,
            Bank::TURKIYEFINANS,
            Bank::ZIRAATBANKASI,
        ];

        foreach ($banks as $bank) {
            self::assertTrue(Bank::isValid($bank), "Bank {$bank} should be valid");
        }
    }

    public function test_invalid_bank(): void
    {
        self::assertFalse(Bank::isValid('nonexistent_bank'));
    }

    public function test_bank_count(): void
    {
        self::assertCount(12, Bank::BANKS);
    }

    public function test_api_url_live(): void
    {
        self::assertSame('https://www.sanalakpos.com/fim/api', Bank::getApiUrl(Bank::AKBANK, false));
        self::assertSame('https://sanalpos.isbank.com.tr/fim/api', Bank::getApiUrl(Bank::ISBANKASI, false));
        self::assertSame('https://sanalpos2.ziraatbank.com.tr/fim/api', Bank::getApiUrl(Bank::ZIRAATBANKASI, false));
    }

    public function test_api_url_test_mode(): void
    {
        // Generic test URL for banks without custom test URLs
        self::assertSame(Bank::TEST_API_URL, Bank::getApiUrl(Bank::AKBANK, true));

        // Custom test URLs for isbank and ziraat
        self::assertSame('https://istest.asseco-see.com.tr/fim/api', Bank::getApiUrl(Bank::ISBANKASI, true));
        self::assertSame('https://torus-stage-ziraat.asseco-see.com.tr/fim/api', Bank::getApiUrl(Bank::ZIRAATBANKASI, true));
    }

    public function test_3d_url_live(): void
    {
        self::assertSame('https://www.sanalakpos.com/fim/est3Dgate', Bank::get3DUrl(Bank::AKBANK, false));
        self::assertSame('https://sanalpos.halkbank.com.tr/fim/est3Dgate', Bank::get3DUrl(Bank::HALKBANK, false));
    }

    public function test_3d_url_test_mode(): void
    {
        // Generic test URL
        self::assertSame(Bank::TEST_3D_URL, Bank::get3DUrl(Bank::AKBANK, true));

        // Custom test URLs
        self::assertSame('https://istest.asseco-see.com.tr/fim/est3Dgate', Bank::get3DUrl(Bank::ISBANKASI, true));
        self::assertSame('https://torus-stage-ziraat.asseco-see.com.tr/fim/est3Dgate', Bank::get3DUrl(Bank::ZIRAATBANKASI, true));
    }

    public function test_all_banks_have_api_and_3d_urls(): void
    {
        foreach (Bank::BANKS as $bankName => $config) {
            self::assertArrayHasKey('api', $config, "Bank {$bankName} missing 'api' URL");
            self::assertArrayHasKey('3d', $config, "Bank {$bankName} missing '3d' URL");
            self::assertNotEmpty($config['api'], "Bank {$bankName} has empty 'api' URL");
            self::assertNotEmpty($config['3d'], "Bank {$bankName} has empty '3d' URL");
        }
    }
}
