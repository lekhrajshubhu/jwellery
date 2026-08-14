<?php

namespace Systha\Jwellery\Domains\Shared\Services\Payments;

class SquareCard
{
    public function __construct(
        protected int $expMonth = 1,
        protected string $cardBrand = 'square',
        protected string $last4 = '0000'
    ) {
    }

    public function getExpMonth(): int
    {
        return $this->expMonth;
    }

    public function getCardBrand(): string
    {
        return $this->cardBrand;
    }

    public function getLast4(): string
    {
        return $this->last4;
    }
}
