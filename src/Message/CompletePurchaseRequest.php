<?php

namespace Omnipay\Nestpay\Message;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Message\ResponseInterface;

class CompletePurchaseRequest extends RemoteAbstractRequest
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
            'Type' => 'Auth',
            'OrderId' => $this->getOrderId() ?? $this->getTransactionId(),
            'Total' => $this->getAmount(),
            'Currency' => $this->getCurrencyNumeric(),
            'Number' => $this->getMd(),
            'PayerTxnId' => $this->getXid(),
            'PayerSecurityLevel' => $this->getEci(),
            'PayerAuthenticationCode' => $this->getCavv(),
        ];
    }

    /**
     * @throws InvalidRequestException
     */
    protected function validateAll(): void
    {
        $this->validateSettings();

        $this->validate('amount', 'currency', 'md', 'xid', 'eci', 'cavv', 'mdStatus');

        $mdStatus = $this->getMdStatus();

        if ((string) $mdStatus !== '1') {
            throw new InvalidRequestException("3D Secure verification failed. mdStatus: {$mdStatus}");
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return ResponseInterface|CompletePurchaseResponse
     */
    public function sendData($data)
    {
        $responseBody = $this->postXml($data);

        return $this->createResponse($responseBody);
    }

    /**
     * @param string $data
     * @return CompletePurchaseResponse
     */
    protected function createResponse($data): CompletePurchaseResponse
    {
        return $this->response = new CompletePurchaseResponse($this, $data);
    }
}
