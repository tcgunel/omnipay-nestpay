<?php

namespace Omnipay\Nestpay\Tests\Feature;

use Omnipay\Common\Exception\InvalidCreditCardException;
use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Nestpay\Message\PurchaseRequest;
use Omnipay\Nestpay\Message\PurchaseResponse;
use Omnipay\Nestpay\Tests\TestCase;

class PurchaseTest extends TestCase
{
    /**
     * @throws InvalidRequestException
     * @throws InvalidCreditCardException
     * @throws \JsonException
     */
    public function test_purchase_request(): void
    {
        $options = file_get_contents(__DIR__ . '/../Mock/PurchaseRequest.json');

        $options = json_decode($options, true, 512, JSON_THROW_ON_ERROR);

        $request = new PurchaseRequest($this->getHttpClient(), $this->getHttpRequest());

        $request->initialize($options);

        $data = $request->getData();

        self::assertSame('testUser', $data['Name']);
        self::assertSame('testPass', $data['Password']);
        self::assertSame('100100000', $data['ClientId']);
        self::assertSame('Auth', $data['Type']);
        self::assertSame('ORDER-12345', $data['OrderId']);
        self::assertSame('100.00', $data['Total']);
        self::assertSame('4355084355084358', $data['Number']);
        self::assertSame('12/30', $data['Expires']);
        self::assertSame('000', $data['Cvv2Val']);
        self::assertArrayNotHasKey('Taksit', $data);
    }

    public function test_purchase_request_with_installment(): void
    {
        $options = file_get_contents(__DIR__ . '/../Mock/PurchaseRequest.json');

        $options = json_decode($options, true, 512, JSON_THROW_ON_ERROR);

        $options['installment'] = '3';

        $request = new PurchaseRequest($this->getHttpClient(), $this->getHttpRequest());

        $request->initialize($options);

        $data = $request->getData();

        self::assertSame('3', $data['Taksit']);
    }

    public function test_purchase_request_validation_error(): void
    {
        $options = file_get_contents(__DIR__ . '/../Mock/PurchaseRequest-ValidationError.json');

        $options = json_decode($options, true, 512, JSON_THROW_ON_ERROR);

        $request = new PurchaseRequest($this->getHttpClient(), $this->getHttpRequest());

        $request->initialize($options);

        $this->expectException(InvalidRequestException::class);

        $request->getData();
    }

    public function test_purchase_request_invalid_bank(): void
    {
        $options = file_get_contents(__DIR__ . '/../Mock/PurchaseRequest.json');

        $options = json_decode($options, true, 512, JSON_THROW_ON_ERROR);

        $options['bank'] = 'invalid_bank';

        $request = new PurchaseRequest($this->getHttpClient(), $this->getHttpRequest());

        $request->initialize($options);

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('Invalid bank: invalid_bank');

        $request->getData();
    }

    public function test_purchase_3d_request(): void
    {
        $options = file_get_contents(__DIR__ . '/../Mock/PurchaseRequest3D.json');

        $options = json_decode($options, true, 512, JSON_THROW_ON_ERROR);

        $request = new PurchaseRequest($this->getHttpClient(), $this->getHttpRequest());

        $request->initialize($options);

        $data = $request->getData();

        self::assertSame('4355084355084358', $data['pan']);
        self::assertSame('000', $data['cv2']);
        self::assertSame('30', $data['Ecom_Payment_Card_ExpDate_Year']);
        self::assertSame('12', $data['Ecom_Payment_Card_ExpDate_Month']);
        self::assertSame('100100000', $data['clientid']);
        self::assertSame('100.00', $data['amount']);
        self::assertSame('ORDER-12345', $data['oid']);
        self::assertSame('https://example.com/payment/success', $data['okUrl']);
        self::assertSame('https://example.com/payment/fail', $data['failUrl']);
        self::assertSame('3d', $data['storetype']);
        self::assertSame('tr', $data['lang']);
        self::assertSame('Auth', $data['islemtipi']);
        self::assertSame('ver3', $data['hashAlgorithm']);
        self::assertNotEmpty($data['hash']);
        self::assertNotEmpty($data['rnd']);
        self::assertMatchesRegularExpression('/^\d+$/', (string) $data['rnd']);

        // Hash Version 3 must cover every parameter posted to the gate,
        // excluding `hash` itself (NestPay Hash Version 3 doc, section 2.1).
        $hashable = $data;
        unset($hashable['hash']);
        ksort($hashable, SORT_STRING | SORT_FLAG_CASE);

        $plaintext = implode(
            '|',
            array_map(static fn (mixed $value): string => (string) $value, array_values($hashable))
        ) . '|123456';

        self::assertSame(base64_encode(hash('sha512', $plaintext, true)), $data['hash']);
    }

    public function test_purchase_3d_response_is_redirect(): void
    {
        $options = file_get_contents(__DIR__ . '/../Mock/PurchaseRequest3D.json');

        $options = json_decode($options, true, 512, JSON_THROW_ON_ERROR);

        $request = new PurchaseRequest($this->getHttpClient(), $this->getHttpRequest());

        /** @var PurchaseResponse $response */
        $response = $request->initialize($options)->send();

        self::assertFalse($response->isSuccessful());
        self::assertTrue($response->isRedirect());
        self::assertSame('POST', $response->getRedirectMethod());
        self::assertNotEmpty($response->getRedirectUrl());
        self::assertNotEmpty($response->getRedirectData());
    }

    public function test_purchase_response_success(): void
    {
        $httpResponse = $this->getMockHttpResponse('PurchaseResponseSuccess.txt');

        $response = new PurchaseResponse($this->getMockRequest(), (string) $httpResponse->getBody());

        self::assertTrue($response->isSuccessful());
        self::assertFalse($response->isRedirect());
        self::assertSame('22302MsqJ11025', $response->getTransactionReference());
        self::assertSame('00', $response->getCode());
    }

    public function test_purchase_response_error(): void
    {
        $httpResponse = $this->getMockHttpResponse('PurchaseResponseError.txt');

        $response = new PurchaseResponse($this->getMockRequest(), (string) $httpResponse->getBody());

        self::assertFalse($response->isSuccessful());
        self::assertSame('05', $response->getCode());
        self::assertSame('Genel red - Loss card pick up', $response->getMessage());
    }
}
