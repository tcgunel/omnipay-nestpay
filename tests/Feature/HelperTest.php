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

    /**
     * Official "NestPay Hash Version 3" documentation (v2.1) example:
     * the hash covers every posted parameter, sorted A-Z, separators
     * escaped, storeKey appended last.
     */
    public function test_hash_3d_matches_nestpay_documentation_example(): void
    {
        $params = [
            'amount' => '95.93',
            'BillToCompany' => 'billToCompany',
            'BillToName' => 'name',
            'callbackUrl' => 'http://localhost:8080/SampleCodeJSPTest/GateResponseControl.jsp',
            'clientId' => '100200127',
            'currency' => '949',
            'failUrl' => 'http://localhost:8080/SampleCodeJSPTest/GenericVer3ResponseHandler',
            'hashAlgorithm' => 'ver3',
            'Instalment' => '',
            'lang' => 'tr',
            'okurl' => 'http://localhost:8080/SampleCodeJSPTest/GenericVer3ResponseHandler',
            'refreshTime' => '5',
            'rnd' => '87954458746',
            'storeType' => '3D',
            'TranType' => 'Auth',
        ];

        // Plaintext from the documentation, p.7 (storeKey TEST1234 appended).
        $plaintext = '95.93|billToCompany|name|http://localhost:8080/SampleCodeJSPTest/GateResponseControl.jsp|100200127|949|http://localhost:8080/SampleCodeJSPTest/GenericVer3ResponseHandler|ver3||tr|http://localhost:8080/SampleCodeJSPTest/GenericVer3ResponseHandler|5|87954458746|3D|Auth|TEST1234';

        self::assertSame(
            base64_encode(hash('sha512', $plaintext, true)),
            Helper::hash3D($params, 'TEST1234')
        );
    }

    public function test_hash_3d_escapes_separators_in_values(): void
    {
        $params = [
            'oid' => 'ORDER-256712jbs\j6b|',
        ];

        $plaintext = 'ORDER-256712jbs\\\\j6b\\|' . '|STOREKEY';

        self::assertSame(
            base64_encode(hash('sha512', $plaintext, true)),
            Helper::hash3D($params, 'STOREKEY')
        );
    }

    public function test_hash_3d_excludes_hash_encoding_and_countdown(): void
    {
        $params = [
            'amount' => '10.00',
            'oid' => 'ORDER-1',
        ];

        $withExtras = [
            'hash' => 'should-not-be-hashed',
            'encoding' => 'UTF-8',
            'countdown' => '30',
            'oid' => 'ORDER-1',
            'amount' => '10.00',
        ];

        self::assertSame(
            Helper::hash3D($params, 'KEY'),
            Helper::hash3D($withExtras, 'KEY')
        );
    }

    public function test_random_number(): void
    {
        $number = Helper::randomNumber();

        self::assertMatchesRegularExpression('/^\d{20}$/', $number);
        self::assertNotSame(Helper::randomNumber(), $number);
    }
}
