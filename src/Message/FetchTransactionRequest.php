<?php

namespace Omnipay\Nestpay\Message;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Message\ResponseInterface;

class FetchTransactionRequest extends RemoteAbstractRequest
{
    /**
     * @throws InvalidRequestException
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $this->validateAll();

        return [
            'Name' => $this->getMerchantUser(),
            'Password' => $this->getMerchantPassword(),
            'ClientId' => $this->getMerchantId(),
            'OrderId' => $this->getOrderId() ?? $this->getTransactionId(),
            'Extra' => [
                'ORDERSTATUS' => 'QUERY',
            ],
        ];
    }

    /**
     * @throws InvalidRequestException
     */
    protected function validateAll(): void
    {
        $this->validateSettings();

        if (!$this->getOrderId() && !$this->getTransactionId()) {
            throw new InvalidRequestException('The orderId or transactionId parameter is required');
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return ResponseInterface|FetchTransactionResponse
     */
    public function sendData($data)
    {
        $responseBody = $this->postXml($data);

        return $this->createResponse($responseBody);
    }

    /**
     * @param string $data
     * @return FetchTransactionResponse
     */
    protected function createResponse($data): FetchTransactionResponse
    {
        return $this->response = new FetchTransactionResponse($this, $data);
    }
}
