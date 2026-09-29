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
        $installment = $this->getInstallment();

        $data = [
            'pan' => $this->getCardAttribute('getNumber'),
            'cv2' => $this->getCardAttribute('getCvv'),
            'Ecom_Payment_Card_ExpDate_Year' => $this->getCard() ? substr($this->getCard()->getExpiryYear(), -2) : null,
            'Ecom_Payment_Card_ExpDate_Month' => $this->getCard() ? str_pad((string) $this->getCard()->getExpiryMonth(), 2, '0', STR_PAD_LEFT) : null,
            'clientid' => $this->getMerchantId(),
            'amount' => $this->getAmount(),
            'oid' => $orderId,
            'okUrl' => $this->getReturnUrl(),
            'failUrl' => $this->getCancelUrl(),
            'rnd' => Helper::randomNumber(),
            'storetype' => '3d',
            'lang' => 'tr',
            'currency' => $this->getCurrencyNumeric(),
            'islemtipi' => 'Auth',
            'hashAlgorithm' => 'ver3',
        ];

        if ($installment && (int) $installment > 1) {
            $data['taksit'] = $installment;
        }

        // Hash Version 3 covers every parameter posted to the gate (except
        // `hash`/`encoding`), so the hash is computed from the complete form.
        $data['hash'] = Helper::hash3D($data, $this->getMerchantStorekey());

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
