<?php

namespace Omnipay\Nestpay\Message;

use Omnipay\Common\Exception\InvalidCreditCardException;
use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Message\ResponseInterface;
use Omnipay\Nestpay\Helpers\Helper;

class PurchaseRequest extends RemoteAbstractRequest
{
    /**
     * @throws InvalidRequestException
     * @throws InvalidCreditCardException
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $this->validateAll();

        if ($this->getSecure()) {
            return $this->get3DData();
        }

        return $this->getNon3DData();
    }

    /**
     * Build data for non-3D (direct) purchase.
     *
     * @return array<string, mixed>
     */
    protected function getNon3DData(): array
    {
        $data = [
            'Name' => $this->getMerchantUser(),
            'Password' => $this->getMerchantPassword(),
            'ClientId' => $this->getMerchantId(),
            'Type' => 'Auth',
            'OrderId' => $this->getOrderId() ?? $this->getTransactionId(),
            'Total' => $this->getAmount(),
            'Currency' => $this->getCurrencyNumeric(),
            'Number' => $this->getCardAttribute('getNumber'),
            'Expires' => $this->getCard() ? $this->getCard()->getExpiryDate('m/y') : null,
            'Cvv2Val' => $this->getCardAttribute('getCvv'),
        ];

        $installment = $this->getInstallment();
        if ($installment && (int) $installment > 1) {
            $data['Taksit'] = $installment;
        }

        return $data;
    }

    /**
     * Build data for 3D Secure purchase (form POST to bank).
     *
     * @return array<string, mixed>
     */
    protected function get3DData(): array
    {
        $orderId = $this->getOrderId() ?? $this->getTransactionId();
        $amount = $this->getAmount();
        $currency = $this->getCurrencyNumeric();
        $installment = $this->getInstallment();
        $rnd = microtime();

        $hashParams = [
            'clientid' => $this->getMerchantId(),
            'amount' => $amount,
            'islemtipi' => 'Auth',
            'oid' => $orderId,
            'okUrl' => $this->getReturnUrl(),
            'failUrl' => $this->getCancelUrl(),
            'rnd' => $rnd,
        ];

        $hash = Helper::hash3D($hashParams, $this->getMerchantStorekey());

        $data = [
            'pan' => $this->getCardAttribute('getNumber'),
            'cv2' => $this->getCardAttribute('getCvv'),
            'Ecom_Payment_Card_ExpDate_Year' => $this->getCard() ? substr($this->getCard()->getExpiryYear(), -2) : null,
            'Ecom_Payment_Card_ExpDate_Month' => $this->getCard() ? str_pad((string) $this->getCard()->getExpiryMonth(), 2, '0', STR_PAD_LEFT) : null,
            'clientid' => $this->getMerchantId(),
            'amount' => $amount,
            'oid' => $orderId,
            'okUrl' => $this->getReturnUrl(),
            'failUrl' => $this->getCancelUrl(),
            'rnd' => $rnd,
            'storetype' => '3d',
            'lang' => 'tr',
            'currency' => $currency,
            'islemtipi' => 'Auth',
            'hashAlgorithm' => 'ver3',
            'hash' => $hash,
        ];

        if ($installment && (int) $installment > 1) {
            $data['taksit'] = $installment;
        }

        return $data;
    }

    /**
     * @throws InvalidRequestException
     * @throws InvalidCreditCardException
     */
    protected function validateAll(): void
    {
        $this->validateSettings();

        $this->validate('card', 'amount', 'currency');

        $this->getCard()->validate();

        if ($this->getSecure()) {
            $this->validate('merchantStorekey', 'returnUrl', 'cancelUrl');
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return ResponseInterface|PurchaseResponse
     */
    public function sendData($data)
    {
        if ($this->getSecure()) {
            return $this->createResponse($data);
        }

        $responseBody = $this->postXml($data);

        return $this->createResponse($responseBody);
    }

    /**
     * @param string|array<string, mixed> $data
     * @return PurchaseResponse
     */
    protected function createResponse($data): PurchaseResponse
    {
        return $this->response = new PurchaseResponse($this, $data);
    }
}
