<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Payment;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Systha\Jwellery\Domains\Shared\Services\Payments\SquareAmountMoney;
use Systha\Jwellery\Domains\Shared\Services\Payments\SquareCard;
use Systha\Jwellery\Domains\Shared\Services\Payments\SquareCardDetails;
use Systha\Jwellery\Domains\Shared\Services\Payments\SquarePaymentDetails;

class PaymentController extends Controller
{
    protected mixed $client = null;

    protected ?Request $request = null;

    public function withClient(mixed $client): static
    {
        $this->client = $client;

        return $this;
    }

    public function withRequest(Request $request): static
    {
        $this->request = $request;

        return $this;
    }

    public function initPayment(array $paymentData): array
    {
        return $this->buildGatewayPayload('authorize', $paymentData);
    }

    public function initSquarePayment(array $paymentData): SquarePaymentDetails
    {
        return $this->buildGatewayPayload('square', $paymentData);
    }

    public function initStripePayment(array $paymentData): array
    {
        return $this->buildGatewayPayload('stripe', $paymentData);
    }

    public function initPaypalPayment(array $paymentData): array
    {
        return $this->buildGatewayPayload('paypal', $paymentData);
    }

    protected function storePayment(Request $request, mixed $paymentDetails, mixed $order): mixed
    {
        return $this->buildStoredPayment('authorize', $paymentDetails, $order);
    }

    protected function storePaymentBySquare(Request $request, SquarePaymentDetails $paymentDetails, mixed $order): mixed
    {
        return $this->buildStoredPayment('square', $paymentDetails, $order);
    }

    protected function storePaymentByStripe(Request $request, mixed $paymentDetails, mixed $order): mixed
    {
        return $this->buildStoredPayment('stripe', $paymentDetails, $order);
    }

    protected function storePaymentByPaypal(Request $request, mixed $paymentDetails, mixed $order): mixed
    {
        return $this->buildStoredPayment('paypal', $paymentDetails, $order);
    }

    protected function buildGatewayPayload(string $gateway, array $paymentData): array|SquarePaymentDetails
    {
        if ($gateway === 'square') {
            $card = new SquareCard(
                (int) ($paymentData['payment_method_details']['card']['exp_month'] ?? 1),
                (string) ($paymentData['payment_method_details']['card']['brand'] ?? 'square'),
                (string) ($paymentData['payment_method_details']['card']['last4'] ?? '0000')
            );

            return new SquarePaymentDetails(
                (string) Str::uuid(),
                new SquareCardDetails($card),
                new SquareAmountMoney((int) round(((float) ($paymentData['amount'] ?? 0)) * 100))
            );
        }

        return [
            'gateway' => $gateway,
            'id' => (string) Str::uuid(),
            'payment_method_details' => $paymentData['payment_method_details'] ?? [
                'card' => [
                    'last4' => '0000',
                    'exp_month' => 1,
                    'exp_year' => 2030,
                    'newtwork' => $gateway,
                ],
                'type' => $gateway,
                'fingerprint' => null,
            ],
            'source' => $paymentData['source'] ?? [
                'name' => '',
                'address_zip' => '',
            ],
            'amount' => $paymentData['amount'] ?? 0,
            'balance_transaction' => $paymentData['balance_transaction'] ?? null,
        ];
    }

    protected function buildStoredPayment(string $gateway, mixed $paymentDetails, mixed $order): array
    {
        $paymentId = is_object($paymentDetails)
            ? ($paymentDetails->getId() ?? null)
            : ($paymentDetails['id'] ?? null);

        return [
            'status' => 'ok',
            'gateway' => $gateway,
            'order_id' => $order->id ?? null,
            'payment_id' => $paymentId,
        ];
    }
}
