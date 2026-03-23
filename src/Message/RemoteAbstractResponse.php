<?php

namespace Omnipay\Nestpay\Message;

use Omnipay\Common\Message\AbstractResponse;
use Omnipay\Common\Message\RequestInterface;
use Omnipay\Nestpay\Helpers\Helper;

abstract class RemoteAbstractResponse extends AbstractResponse
{
    /** @var array<string, mixed> */
    protected $parsedData = [];

    /**
     * @param RequestInterface $request
     * @param string|array<string, mixed> $data
     */
    public function __construct(RequestInterface $request, $data)
    {
        parent::__construct($request, $data);

        if (is_string($data)) {
            $this->parsedData = Helper::parseXml($data);
        } elseif (is_array($data)) {
            $this->parsedData = $data;
        }
    }

    public function isSuccessful(): bool
    {
        return ($this->parsedData['Response'] ?? '') === 'Approved';
    }

    public function getMessage(): ?string
    {
        return $this->parsedData['ErrMsg'] ?? $this->parsedData['Response'] ?? null;
    }

    public function getCode(): ?string
    {
        return $this->parsedData['ProcReturnCode'] ?? null;
    }

    public function getTransactionReference(): ?string
    {
        return $this->parsedData['TransId'] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->parsedData;
    }

    public function getRedirectData()
    {
        return null;
    }

    public function getRedirectUrl(): string
    {
        return '';
    }
}
