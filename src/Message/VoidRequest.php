<?php

namespace Omnipay\Nestpay\Message;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Message\ResponseInterface;

class VoidRequest extends RemoteAbstractRequest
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
            'Type' => 'Void',
            'TransId' => $this->getTransactionReference(),
        ];
    }

    /**
     * @throws InvalidRequestException
     */
    protected function validateAll(): void
    {
        $this->validateSettings();

        $this->validate('transactionReference');
    }

    /**
     * @param array<string, mixed> $data
     * @return ResponseInterface|VoidResponse
     */
    public function sendData($data)
    {
        $responseBody = $this->postXml($data);

        return $this->createResponse($responseBody);
    }

    /**
     * @param string $data
     * @return VoidResponse
     */
    protected function createResponse($data): VoidResponse
    {
        return $this->response = new VoidResponse($this, $data);
    }
}
