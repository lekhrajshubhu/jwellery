<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Shipping;

use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\VendorDefault;

class ShippingApiController extends Controller
{
    protected string $baseUrl = 'https://api.shipengine.com';
    protected ?string $apiKey = null;

    public function sendRequest(array $header, string $url, string $method, mixed $data): array|string
    {
        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_POSTFIELDS => $data,
            CURLOPT_HTTPHEADER => $header,
        ]);

        $response = curl_exec($curl);
        curl_close($curl);

        $json = json_decode((string) $response, true);

        return $json ?: (string) $response;
    }

    public function getcarriers(string $vendorId = ''): array|string
    {
        if ($vendorId !== '') {
            $this->apiKey = VendorDefault::where('property', 'shipping_api')
                ->where('vendor_id', $vendorId)
                ->first()['value'] ?? null;
        }

        return $this->sendRequest(
            [
                'Host: api.shipengine.com',
                'API-Key: '.$this->apiKey,
            ],
            "{$this->baseUrl}/v1/carriers",
            'GET',
            []
        );
    }

    public function validateAddress(object $order, array $data): array|string
    {
        $this->apiKey = VendorDefault::where('property', 'shipping_api')
            ->where('vendor_id', $order->vendor_id)
            ->first()['value'] ?? null;

        return $this->sendRequest(
            [
                'Host: api.shipengine.com',
                'API-Key: '.$this->apiKey,
                'Content-Type: application/json',
            ],
            "{$this->baseUrl}/v1/addresses/validate",
            'POST',
            json_encode($data)
        );
    }
}
