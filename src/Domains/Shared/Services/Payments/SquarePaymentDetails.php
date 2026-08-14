<?php

namespace Systha\Jwellery\Domains\Shared\Services\Payments;

use Stringable;

class SquarePaymentDetails implements Stringable
{
    public function __construct(
        protected string $id,
        protected SquareCardDetails $cardDetails,
        protected SquareAmountMoney $amountMoney
    ) {
    }

    public function getCardDetails(): SquareCardDetails
    {
        return $this->cardDetails;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getAmountMoney(): SquareAmountMoney
    {
        return $this->amountMoney;
    }

    public function __toString(): string
    {
        return $this->id;
    }
}
