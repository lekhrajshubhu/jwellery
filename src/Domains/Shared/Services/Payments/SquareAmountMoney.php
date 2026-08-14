<?php

namespace Systha\Jwellery\Domains\Shared\Services\Payments;

class SquareAmountMoney
{
    public function __construct(
        protected int $amount = 0
    ) {
    }

    public function getAmount(): int
    {
        return $this->amount;
    }
}
