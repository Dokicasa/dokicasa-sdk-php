<?php

declare(strict_types=1);

namespace Dokicasa\Exception;

/**
 * 400 AMOUNT_NOT_ENOUGH: crediti o saldo insufficienti.
 */
class InsufficientFundsException extends ApiException
{
    public function missingAmount(): ?float
    {
        return $this->number('missing_amount');
    }

    public function walletBalance(): ?float
    {
        return $this->number('wallet_balance');
    }

    public function totalAmount(): ?float
    {
        return $this->number('total_amount');
    }

    /** Link per acquistare crediti. */
    public function checkoutLink(): ?string
    {
        $value = is_array($this->body) ? ($this->body['checkout_link'] ?? null) : null;

        return is_string($value) ? $value : null;
    }

    private function number(string $key): ?float
    {
        $value = is_array($this->body) ? ($this->body[$key] ?? null) : null;

        return is_int($value) || is_float($value) || (is_string($value) && is_numeric($value)) ? (float) $value : null;
    }
}
