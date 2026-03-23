<?php

namespace Omnipay\Nestpay\Tests\Feature;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Nestpay\Message\VoidRequest;
use Omnipay\Nestpay\Message\VoidResponse;
use Omnipay\Nestpay\Tests\TestCase;

class VoidTest extends TestCase
{
    /**
     * @throws InvalidRequestException
     * @throws \JsonException
     */
    public function test_void_request(): void
    {
        $options = file_get_contents(__DIR__ . '/../Mock/VoidRequest.json');

        $options = json_decode($options, true, 512, JSON_THROW_ON_ERROR);

        $request = new VoidRequest($this->getHttpClient(), $this->getHttpRequest());

        $request->initialize($options);

        $data = $request->getData();

        self::assertSame('testUser', $data['Name']);
        self::assertSame('testPass', $data['Password']);
        self::assertSame('100100000', $data['ClientId']);
        self::assertSame('Void', $data['Type']);
        self::assertSame('22302MsqJ11025', $data['TransId']);
    }

    public function test_void_request_validation_error(): void
    {
        $options = file_get_contents(__DIR__ . '/../Mock/VoidRequest-ValidationError.json');

        $options = json_decode($options, true, 512, JSON_THROW_ON_ERROR);

        $request = new VoidRequest($this->getHttpClient(), $this->getHttpRequest());

        $request->initialize($options);

        $this->expectException(InvalidRequestException::class);

        $request->getData();
    }

    public function test_void_response_success(): void
    {
        $httpResponse = $this->getMockHttpResponse('VoidResponseSuccess.txt');

        $response = new VoidResponse($this->getMockRequest(), (string) $httpResponse->getBody());

        self::assertTrue($response->isSuccessful());
        self::assertSame('22302VdqJ11025', $response->getTransactionReference());
        self::assertSame('00', $response->getCode());
    }

    public function test_void_response_error(): void
    {
        $httpResponse = $this->getMockHttpResponse('VoidResponseError.txt');

        $response = new VoidResponse($this->getMockRequest(), (string) $httpResponse->getBody());

        self::assertFalse($response->isSuccessful());
        self::assertSame('05', $response->getCode());
        self::assertSame('Iptal edilecek islem bulunamadi', $response->getMessage());
    }
}
