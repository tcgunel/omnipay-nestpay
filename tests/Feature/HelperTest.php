<?php

namespace Omnipay\Nestpay\Tests\Feature;

use Omnipay\Nestpay\Helpers\Helper;
use Omnipay\Nestpay\Tests\TestCase;

class HelperTest extends TestCase
{
    public function test_build_xml(): void
    {
        $data = [
            'Name' => 'testUser',
            'Password' => 'testPass',
            'ClientId' => '100100000',
            'Type' => 'Auth',
        ];

        $xml = Helper::buildXml($data);

        self::assertStringContainsString('<CC5Request>', $xml);
        self::assertStringContainsString('<Name>testUser</Name>', $xml);
        self::assertStringContainsString('<Password>testPass</Password>', $xml);
        self::assertStringContainsString('<ClientId>100100000</ClientId>', $xml);
        self::assertStringContainsString('<Type>Auth</Type>', $xml);
        self::assertStringContainsString('</CC5Request>', $xml);
    }

    public function test_build_xml_with_nested_array(): void
    {
        $data = [
            'Name' => 'testUser',
            'Extra' => [
                'ORDERSTATUS' => 'QUERY',
            ],
        ];

        $xml = Helper::buildXml($data);

        self::assertStringContainsString('<Extra>', $xml);
        self::assertStringContainsString('<ORDERSTATUS>QUERY</ORDERSTATUS>', $xml);
        self::assertStringContainsString('</Extra>', $xml);
    }

    public function test_build_xml_skips_null_and_empty(): void
    {
        $data = [
            'Name' => 'testUser',
            'Empty' => '',
            'Null' => null,
            'Valid' => 'value',
        ];

        $xml = Helper::buildXml($data);

        self::assertStringContainsString('<Name>testUser</Name>', $xml);
        self::assertStringContainsString('<Valid>value</Valid>', $xml);
        self::assertStringNotContainsString('<Empty>', $xml);
        self::assertStringNotContainsString('<Null>', $xml);
    }

    public function test_parse_xml(): void
    {
        $xmlString = '<CC5Response>
			<OrderId>ORDER-12345</OrderId>
			<Response>Approved</Response>
			<ProcReturnCode>00</ProcReturnCode>
			<TransId>22302MsqJ11025</TransId>
			<ErrMsg></ErrMsg>
		</CC5Response>';

        $result = Helper::parseXml($xmlString);

        self::assertSame('ORDER-12345', $result['OrderId']);
        self::assertSame('Approved', $result['Response']);
        self::assertSame('00', $result['ProcReturnCode']);
        self::assertSame('22302MsqJ11025', $result['TransId']);
        self::assertSame('', $result['ErrMsg']);
    }

    public function test_parse_xml_invalid(): void
    {
        $result = Helper::parseXml('not-xml');

        self::assertSame([], $result);
    }

    public function test_hash_3d(): void
    {
        $params = [
            'clientid' => '100100000',
            'amount' => '100.00',
            'islemtipi' => 'Auth',
            'oid' => 'ORDER-12345',
            'okUrl' => 'https://example.com/success',
            'failUrl' => 'https://example.com/fail',
            'rnd' => '123456',
        ];

        $storekey = 'TESTSTOREKEY';

        $hash = Helper::hash3D($params, $storekey);

        self::assertNotEmpty($hash);

        // Verify it's base64 encoded
        self::assertNotFalse(base64_decode($hash, true));

        // Verify deterministic
        $hash2 = Helper::hash3D($params, $storekey);
        self::assertSame($hash, $hash2);
    }

    public function test_hash_3d_sorted(): void
    {
        $params1 = [
            'clientid' => '100100000',
            'amount' => '100.00',
            'oid' => 'ORDER-12345',
        ];

        $params2 = [
            'oid' => 'ORDER-12345',
            'amount' => '100.00',
            'clientid' => '100100000',
        ];

        $storekey = 'KEY';

        // Different order should produce same hash (sorted internally)
        self::assertSame(
            Helper::hash3D($params1, $storekey),
            Helper::hash3D($params2, $storekey)
        );
    }
}
