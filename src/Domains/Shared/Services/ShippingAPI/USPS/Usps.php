<?php

namespace Systha\Jwellery\Domains\Shared\Services\ShippingAPI\USPS;

class Usps
{
    public function cityStateLookup(array $data): array
    {
        return $this->validate($data);
    }

    public function validate(array $data): array
    {
        $zip = $data['Zip'] ?? $data['Zip5'] ?? '';

        return [
            'address' => [
                'Address1' => $data['Apartment'] ?? '',
                'Address2' => $data['Address'] ?? '',
                'City' => $data['City'] ?? '',
                'State' => $data['State'] ?? '',
                'Zip5' => $zip,
            ],
            'status' => 'verified',
        ];
    }

    public function getPkgRate(string $shipperNumber, array $pkgArray): array
    {
        $pounds = (float) ($pkgArray['pounds'] ?? 0);
        $ounces = (float) ($pkgArray['ounces'] ?? 0);
        $rate = number_format(max(5.00, $pounds * 1.25 + ($ounces / 16) * 1.25), 2, '.', '');

        return [
            'rate' => [
                'Package' => [
                    'Postage' => [
                        'Rate' => $rate,
                    ],
                ],
            ],
        ];
    }

    public function createEvsLabel(string $shipperNumber, array $from, array $to, int|float $ounces): object
    {
        return (object) [
            'label' => 'USPS_LABEL_'.$shipperNumber.'_'.md5(json_encode([$from, $to, $ounces], JSON_THROW_ON_ERROR)),
            'tracking_no' => 'USPS'.strtoupper(bin2hex(random_bytes(8))),
            'charge' => number_format(max(5.00, ($ounces / 16) * 1.25), 2, '.', ''),
        ];
    }
}
