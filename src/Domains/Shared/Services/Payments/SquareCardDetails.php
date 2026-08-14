<?php

namespace Systha\Jwellery\Domains\Shared\Services\Payments;

class SquareCardDetails
{
    public function __construct(
        protected SquareCard $card
    ) {
    }

    public function getCard(): SquareCard
    {
        return $this->card;
    }
}
