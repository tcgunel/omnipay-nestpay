<?php

namespace Omnipay\Nestpay\Message;

class FetchTransactionResponse extends RemoteAbstractResponse
{
    public function isSuccessful(): bool
    {
        return ($this->parsedData['Response'] ?? '') === 'Approved'
            || ($this->parsedData['ProcReturnCode'] ?? '') === '00';
    }
}
