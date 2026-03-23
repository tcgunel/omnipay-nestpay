<?php

namespace Omnipay\Nestpay\Tests\Feature;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Nestpay\Message\CompletePurchaseRequest;
use Omnipay\Nestpay\Message\CompletePurchaseResponse;
use Omnipay\Nestpay\Tests\TestCase;

class CompletePurchaseTest extends TestCase
{
    /**
     * @throws InvalidRequestException
     * @throws \JsonException
     */
    public function test_complete_purchase_request(): void
    {
        $options = file_get_contents(__DIR__ . '/../Mock/CompletePurchaseRequest.json');

        $options = json_decode($options, true, 512, JSON_THROW_ON_ERROR);

        $request = new CompletePurchaseRequest($this->getHttpClient(), $this->getHttpRequest());

        $request->initialize($options);

        $data = $request->getData();

        self::assertSame('testUser', $data['Name']);
        self::assertSame('testPass', $data['Password']);
        self::assertSame('100100000', $data['ClientId']);
        self::assertSame('Auth', $data['Type']);
        self::assertSame('ORDER-12345', $data['OrderId']);
        self::assertSame('100.00', $data['Total']);
        self::assertSame('435508:0694E6B1E44D3BABB0E0A6B0B93B97A4E1F87BE48C2D0089FA574F26865E5D61:4333:##100100000', $data['Number']);
        self::assertSame('MDAwMDAwMDAwMDAwMDAwMDQ5Mjk=', $data['PayerTxnId']);
        self::assertSame('05', $data['PayerSecurityLevel']);
        self::assertSame('AAABBDYJggAAAAAlIIBBEAAAAA==', $data['PayerAuthenticationCode']);
    }

    public function test_complete_purchase_request_validation_error_md_status(): void
    {
        $options = file_get_contents(__DIR__ . '/../Mock/CompletePurchaseRequest-ValidationError.json');

        $options = json_decode($options, true, 512, JSON_THROW_ON_ERROR);

        $request = new CompletePurchaseRequest($this->getHttpClient(), $this->getHttpRequest());

        $request->initialize($options);

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('3D Secure verification failed');

        $request->getData();
    }

    public function test_complete_purchase_response_success(): void
    {
        $httpResponse = $this->getMockHttpResponse('CompletePurchaseResponseSuccess.txt');

        $response = new CompletePurchaseResponse($this->getMockRequest(), (string) $httpResponse->getBody());

        self::assertTrue($response->isSuccessful());
        self::assertSame('22302MsqJ11030', $response->getTransactionReference());
        self::assertSame('00', $response->getCode());
    }

    public function test_complete_purchase_response_error(): void
    {
        $httpResponse = $this->getMockHttpResponse('CompletePurchaseResponseError.txt');

        $response = new CompletePurchaseResponse($this->getMockRequest(), (string) $httpResponse->getBody());

        self::assertFalse($response->isSuccessful());
        self::assertSame('99', $response->getCode());
        self::assertSame('Dogrulama Hatasi', $response->getMessage());
    }
}
