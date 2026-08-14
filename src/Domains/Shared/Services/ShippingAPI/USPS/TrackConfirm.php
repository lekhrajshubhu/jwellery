<?php

namespace Systha\Jwellery\Domains\Shared\Services\ShippingAPI\USPS;

use JsonSerializable;

class TrackConfirm implements JsonSerializable
{
    protected bool $testMode = false;

    protected array $packages = [];

    protected bool $successful = false;

    protected string $errorMessage = '';

    public function __construct(
        protected string $shipperNumber
    ) {
    }

    public function setTestMode(bool $enabled): self
    {
        $this->testMode = $enabled;

        return $this;
    }

    public function addPackage(string $trackingNumber): self
    {
        $this->packages[] = $trackingNumber;

        return $this;
    }

    public function getTracking(): self
    {
        $this->successful = ! empty($this->packages);

        return $this;
    }

    public function isSuccessful(): bool
    {
        return $this->successful;
    }

    public function getErrorMessage(): string
    {
        return $this->errorMessage ?: 'Tracking information is unavailable.';
    }

    public function jsonSerialize(): array
    {
        return [
            'shipper_number' => $this->shipperNumber,
            'test_mode' => $this->testMode,
            'packages' => $this->packages,
            'successful' => $this->successful,
        ];
    }
}
