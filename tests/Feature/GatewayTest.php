<?php

namespace Omnipay\Nestpay\Tests\Feature;

use Omnipay\Nestpay\Constants\Bank;
use Omnipay\Nestpay\Message\CompletePurchaseRequest;
use Omnipay\Nestpay\Message\FetchTransactionRequest;
use Omnipay\Nestpay\Message\PurchaseRequest;
use Omnipay\Nestpay\Message\RefundRequest;
use Omnipay\Nestpay\Message\VoidRequest;
use Omnipay\Nestpay\Tests\TestCase;

class GatewayTest extends TestCase
{
    public function test_gateway_name(): void
    {
        self::assertSame('Nestpay', $this->gateway->getName());
    }

    public function test_gateway_default_parameters(): void
    {
        $defaults = $this->gateway->getDefaultParameters();

        self::assertArrayHasKey('bank', $defaults);
        self::assertArrayHasKey('merchantUser', $defaults);
        self::assertArrayHasKey('merchantPassword', $defaults);
        self::assertArrayHasKey('merchantId', $defaults);
        self::assertArrayHasKey('merchantStorekey', $defaults);
        self::assertArrayHasKey('installment', $defaults);
        self::assertArrayHasKey('secure', $defaults);
    }

    public function test_gateway_purchase(): void
    {
        $request = $this->gateway->purchase([
            'bank' => Bank::AKBANK,
            'amount' => '100.00',
        ]);

        self::assertInstanceOf(PurchaseRequest::class, $request);
    }

    public function test_gateway_complete_purchase(): void
    {
        $request = $this->gateway->completePurchase([
            'bank' => Bank::AKBANK,
            'amount' => '100.00',
        ]);

        self::assertInstanceOf(CompletePurchaseRequest::class, $request);
    }

    public function test_gateway_void(): void
    {
        $request = $this->gateway->void([
            'bank' => Bank::AKBANK,
            'transactionReference' => 'test123',
        ]);

        self::assertInstanceOf(VoidRequest::class, $request);
    }

    public function test_gateway_refund(): void
    {
        $request = $this->gateway->refund([
            'bank' => Bank::AKBANK,
            'transactionReference' => 'test123',
            'amount' => '50.00',
        ]);

        self::assertInstanceOf(RefundRequest::class, $request);
    }

    public function test_gateway_fetch_transaction(): void
    {
        $request = $this->gateway->fetchTransaction([
            'bank' => Bank::AKBANK,
            'orderId' => 'ORDER-12345',
        ]);

        self::assertInstanceOf(FetchTransactionRequest::class, $request);
    }
}
