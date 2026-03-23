<?php

namespace Omnipay\Nestpay\Message;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Message\AbstractRequest;
use Omnipay\Nestpay\Constants\Bank;
use Omnipay\Nestpay\Helpers\Helper;
use Omnipay\Nestpay\Traits\PurchaseGettersSetters;

abstract class RemoteAbstractRequest extends AbstractRequest
{
    use PurchaseGettersSetters;

    /** @var string */
    protected $endpoint = '';

    /**
     * @throws InvalidRequestException
     */
    protected function validateSettings(): void
    {
        $this->validate('merchantUser', 'merchantPassword', 'merchantId', 'bank');

        $bank = $this->getBank();

        if (!Bank::isValid($bank)) {
            throw new InvalidRequestException("Invalid bank: {$bank}");
        }
    }

    /**
     * Get the API endpoint URL for the current bank.
     *
     * @return string
     */
    protected function getApiUrl(): string
    {
        return Bank::getApiUrl($this->getBank(), (bool) $this->getTestMode());
    }

    /**
     * Get the 3D Secure endpoint URL for the current bank.
     *
     * @return string
     */
    public function get3DUrl(): string
    {
        return Bank::get3DUrl($this->getBank(), (bool) $this->getTestMode());
    }

    /**
     * Build XML body and send POST request to NestPay API.
     *
     * @param array<string, mixed> $data
     * @return string
     */
    protected function postXml(array $data): string
    {
        $xml = Helper::buildXml($data);

        $httpResponse = $this->httpClient->request(
            'POST',
            $this->getApiUrl(),
            [
                'Content-Type' => 'application/x-www-form-urlencoded',
            ],
            http_build_query(['DATA' => $xml])
        );

        return (string) $httpResponse->getBody();
    }

    /**
     * Get card attribute safely.
     *
     * @param string $key
     * @return mixed
     */
    protected function getCardAttribute(string $key)
    {
        return $this->getCard() ? $this->getCard()->$key() : null;
    }

    abstract protected function createResponse($data);
}
