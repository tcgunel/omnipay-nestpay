<?php

namespace Omnipay\Nestpay\Tests\Feature;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Nestpay\Message\RefundRequest;
use Omnipay\Nestpay\Message\RefundResponse;
use Omnipay\Nestpay\Tests\TestCase;

class RefundTest extends TestCase
{
    /**
     * @throws InvalidRequestException
     * @throws \JsonException
     */
    public function test_refund_request(): void
    {
        $options = file_get_contents(__DIR__ . '/../Mock/RefundRequest.json');

        $options = json_decode($options, true, 512, JSON_THROW_ON_ERROR);

        $request = new RefundRequest($this->getHttpClient(), $this->getHttpRequest());

        $request->initialize($options);

        $data = $request->getData();

        self::assertSame('testUser', $data['Name']);
        self::assertSame('testPass', $data['Password']);
        self::assertSame('100100000', $data['ClientId']);
        self::assertSame('Credit', $data['Type']);
        self::assertSame('22302MsqJ11025', $data['TransId']);
        self::assertSame('50.00', $data['Total']);
    }

    public function test_refund_request_validation_error(): void
    {
        $options = file_get_contents(__DIR__ . '/../Mock/RefundRequest-ValidationError.json');

        $options = json_decode($options, true, 512, JSON_THROW_ON_ERROR);

        $request = new RefundRequest($this->getHttpClient(), $this->getHttpRequest());

        $request->initialize($options);

        $this->expectException(InvalidRequestException::class);

        $request->getData();
    }

    public function test_refund_response_success(): void
    {
        $httpResponse = $this->getMockHttpResponse('RefundResponseSuccess.txt');

        $response = new RefundResponse($this->getMockRequest(), (string) $httpResponse->getBody());

        self::assertTrue($response->isSuccessful());
        self::assertSame('22302CrqJ11025', $response->getTransactionReference());
        self::assertSame('00', $response->getCode());
    }

    public function test_refund_response_error(): void
    {
        $httpResponse = $this->getMockHttpResponse('RefundResponseError.txt');

        $response = new RefundResponse($this->getMockRequest(), (string) $httpResponse->getBody());

        self::assertFalse($response->isSuccessful());
        self::assertSame('05', $response->getCode());
        self::assertSame('Iade edilecek islem bulunamadi', $response->getMessage());
    }
}
