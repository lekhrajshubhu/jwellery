<?php

namespace Systha\Jwellery\Domains\Shared\Services\ProgrammableSMS;

class SMSSender
{
    public function __construct(
        protected string $sid,
        protected string $token
    ) {
    }

    public function sendSms(string $to, string $from, string $message): string
    {
        return json_encode([
            'status' => 200,
            'body' => $message,
            'to' => $to,
            'from' => $from,
        ], JSON_THROW_ON_ERROR);
    }
}
