<?php

namespace Omnipay\Nestpay\Tests\Feature;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Nestpay\Message\FetchTransactionRequest;
use Omnipay\Nestpay\Message\FetchTransactionResponse;
use Omnipay\Nestpay\Tests\TestCase;

class FetchTransactionTest extends TestCase
{
    /**
     * @throws InvalidRequestException
     * @throws \JsonException
     */
    public function test_fetch_transaction_request(): void
    {
        $options = file_get_contents(__DIR__ . '/../Mock/FetchTransactionRequest.json');

        $options = json_decode($options, true, 512, JSON_THROW_ON_ERROR);

        $request = new FetchTransactionRequest($this->getHttpClient(), $this->getHttpRequest());

        $request->initialize($options);

        $data = $request->getData();

        self::assertSame('testUser', $data['Name']);
        self::assertSame('testPass', $data['Password']);
        self::assertSame('100100000', $data['ClientId']);
        self::assertSame('ORDER-12345', $data['OrderId']);
        self::assertSame(['ORDERSTATUS' => 'QUERY'], $data['Extra']);
    }

    public function test_fetch_transaction_request_validation_error(): void
    {
        $options = file_get_contents(__DIR__ . '/../Mock/FetchTransactionRequest-ValidationError.json');

        $options = json_decode($options, true, 512, JSON_THROW_ON_ERROR);

        $request = new FetchTransactionRequest($this->getHttpClient(), $this->getHttpRequest());

        $request->initialize($options);

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('The orderId or transactionId parameter is required');

        $request->getData();
    }

    public function test_fetch_transaction_response_success(): void
    {
        $httpResponse = $this->getMockHttpResponse('FetchTransactionResponseSuccess.txt');

        $response = new FetchTransactionResponse($this->getMockRequest(), (string) $httpResponse->getBody());

        self::assertTrue($response->isSuccessful());
        self::assertSame('22302MsqJ11025', $response->getTransactionReference());
        self::assertSame('00', $response->getCode());
    }

    public function test_fetch_transaction_response_error(): void
    {
        $httpResponse = $this->getMockHttpResponse('FetchTransactionResponseError.txt');

        $response = new FetchTransactionResponse($this->getMockRequest(), (string) $httpResponse->getBody());

        self::assertFalse($response->isSuccessful());
        self::assertSame('05', $response->getCode());
        self::assertSame('Siparis bulunamadi', $response->getMessage());
    }
}
