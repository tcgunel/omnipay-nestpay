<?php

namespace Omnipay\Nestpay;

use Omnipay\Common\AbstractGateway;
use Omnipay\Common\Message\AbstractRequest;
use Omnipay\Nestpay\Message\CompletePurchaseRequest;
use Omnipay\Nestpay\Message\FetchTransactionRequest;
use Omnipay\Nestpay\Message\PurchaseRequest;
use Omnipay\Nestpay\Message\RefundRequest;
use Omnipay\Nestpay\Message\VoidRequest;
use Omnipay\Nestpay\Traits\PurchaseGettersSetters;

/**
 * NestPay (Asseco) Gateway
 *
 * Supports 12 Turkish banks using the NestPay/Asseco payment infrastructure.
 *
 * (c) Tolga Can Günel
 * 2015, mobius.studio
 * http://www.github.com/tcgunel/omnipay-nestpay
 *
 * @method \Omnipay\Common\Message\NotificationInterface acceptNotification(array $options = [])
 * @method \Omnipay\Common\Message\RequestInterface authorize(array $options = [])
 * @method \Omnipay\Common\Message\RequestInterface completeAuthorize(array $options = [])
 * @method \Omnipay\Common\Message\RequestInterface createCard(array $options = [])
 * @method \Omnipay\Common\Message\RequestInterface updateCard(array $options = [])
 * @method \Omnipay\Common\Message\RequestInterface deleteCard(array $options = [])
 */
class Gateway extends AbstractGateway
{
    use PurchaseGettersSetters;

    public function getName(): string
    {
        return 'Nestpay';
    }

    /**
     * @return array<string, mixed>
     */
    public function getDefaultParameters(): array
    {
        return [
            'clientIp' => '127.0.0.1',
            'bank' => '',
            'merchantUser' => '',
            'merchantPassword' => '',
            'merchantId' => '',
            'merchantStorekey' => '',
            'installment' => '',
            'secure' => false,
        ];
    }

    /**
     * @param array<string, mixed> $options
     * @return AbstractRequest|PurchaseRequest
     */
    public function purchase(array $options = [])
    {
        return $this->createRequest(PurchaseRequest::class, $options);
    }

    /**
     * @param array<string, mixed> $options
     * @return AbstractRequest|CompletePurchaseRequest
     */
    public function completePurchase(array $options = [])
    {
        return $this->createRequest(CompletePurchaseRequest::class, $options);
    }

    /**
     * @param array<string, mixed> $options
     * @return AbstractRequest|VoidRequest
     */
    public function void(array $options = [])
    {
        return $this->createRequest(VoidRequest::class, $options);
    }

    /**
     * @param array<string, mixed> $options
     * @return AbstractRequest|RefundRequest
     */
    public function refund(array $options = [])
    {
        return $this->createRequest(RefundRequest::class, $options);
    }

    /**
     * @param array<string, mixed> $options
     * @return AbstractRequest|FetchTransactionRequest
     */
    public function fetchTransaction(array $options = [])
    {
        return $this->createRequest(FetchTransactionRequest::class, $options);
    }
}
