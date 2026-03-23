<?php

namespace Omnipay\Nestpay\Message;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Message\ResponseInterface;

class RefundRequest extends RemoteAbstractRequest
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
            'Type' => 'Credit',
            'TransId' => $this->getTransactionReference(),
            'Total' => $this->getAmount(),
            'Currency' => $this->getCurrencyNumeric(),
        ];
    }

    /**
     * @throws InvalidRequestException
     */
    protected function validateAll(): void
    {
        $this->validateSettings();

        $this->validate('transactionReference', 'amount', 'currency');
    }

    /**
     * @param array<string, mixed> $data
     * @return ResponseInterface|RefundResponse
     */
    public function sendData($data)
    {
        $responseBody = $this->postXml($data);

        return $this->createResponse($responseBody);
    }

    /**
     * @param string $data
     * @return RefundResponse
     */
    protected function createResponse($data): RefundResponse
    {
        return $this->response = new RefundResponse($this, $data);
    }
}
