<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Subscription;

use Exception;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\Jwellery\Domains\Shared\Models\Subscription;
use Systha\Jwellery\Domains\Shared\Models\SubscriptionCart;
use Systha\Jwellery\Domains\Shared\Models\PaymentCredential;
use Systha\Jwellery\Domains\Shared\Models\SubscriptionProduct;
use Systha\Jwellery\Domains\Shared\Support\StripeSub;
use Systha\Jwellery\Domains\Shared\Controllers\Payment\PaymentController;
use Systha\Jwellery\Domains\Shared\Models\SubscriptionPayment;

class SubscriptionApiController extends FoodtruckBaseController
{
    /**
     * @var StripeSub
     */
    protected $stripe;

    public function requestUser(Request $request)
    {
        if (app()->environment('development') && !$request->access_token) {
            return Contact::query()->find(6);
        }
        $user = auth('api')->setToken($request->access_token)->user();
        throw_unless($user, new Exception('Please login to continue..', 401));
        return $user;
    }

    public function plans(Request $request)
    {
        try {
            $user = $this->requestUser($request);
            $plans = SubscriptionProduct::query()->select([
                'subscription_products.*', 'types.value as type',
                DB::raw('subscriptions.id as subscription')
            ])
                ->leftJoin('lookups as types', 'types.id', 'subscription_products.type_id')
                ->leftJoin('subscriptions', function ($join) use ($user) {
                    $join->on('subscriptions.product_id', 'subscription_products.id');
                    $join->where('subscriptions.table_name', $user->table);
                    $join->where('subscriptions.table_id', $user->table_id);
                    $join->where('subscriptions.is_active', 1);
                })
                ->where('subscription_products.is_deleted', 0)
                ->where('subscription_products.is_active', 1)
                ->groupBy('subscription_products.id')
                ->get();
            return response()->json($plans);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage(),
            ], ($code = $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR) < 500 ? $code : 500);
        }
    }

    private function validateCustomerData(Request $request)
    {
        return $this->validate($request, [
            'name' => 'required',
            'email' => 'required|email',
            'phone' => 'required',
        ], [
            'required' => 'required',
            'email' => 'Invalid email address'
        ]);
    }

    public function validateStripeToken(Request $request)
    {
        $token = $this->validate($request, ['stripeToken' => 'required'], ['required' => 'required']);
        return $token['stripeToken'];
    }

    public function existingCustomer($user)
    {
        $sub = Subscription::query()
            ->where('table_name', $user->table)
            ->where('table_id', $user->table_id)
            ->where('is_active', 1)
            ->with('cart')
            ->first();

        return $sub->cart->customer_id ?? null;
    }

    public function createCustomer(array $data)
    {
        $customer = $this->stripe->createCustomer($data);
        return $customer->id;
    }

    public function createNewCustomerCard(string $token, string $customer_id)
    {
        $card = $this->stripe->createCard($token, $customer_id);
        return $card->id;
    }

    public function createSubscription($plan, $user, array $data)
    {
        $newSub = Subscription::query()->create([
            'table_name' => $user->table,
            'table_id' => $user->table_id,
            'product_id' => $plan->id,
            'type_id' => $plan->type_id,
            'cost' => $plan->price,
            'is_active' =>1,
            'start_date' => date('Y-m-d H:i:s'),
            'end_date' => $plan->endDate(date('Y-m-d H:i:s'))
        ]);
        $cart = $newSub->cart()->create($data);
        // create subscription on stripe
        $subscription = $this->stripe->createSubscription($cart);
        save_update($cart, ['subscription' => $subscription->id]);
        //create subscription payment
        $this->createSubscriptionPayment($newSub, $cart);
        return $newSub;
    }

    private function last_inv() : int
    {
        $inv = SubscriptionPayment::query()->latest('created_at')->value('invoice_number') ?: '0';
        $num = preg_replace('/[^\d]/', '', $inv);
        return is_numeric($num) ? (int) $num : 0;
    }

    private function createSubscriptionPayment(Subscription $subscription, SubscriptionCart $cart)
    {
        $card = $cart->cardInfo();
        // generate inv number from database
        $invoice_number = str_pad($this->last_inv() + 1, 5, '0', STR_PAD_LEFT);
        $subscription->payments()->save(new SubscriptionPayment([
            'gateway' => 'stripe',
            'cart_id' => $cart->id,
            'invoice_number' => $invoice_number,
            'payment_type' => $card->funding,
            'cr_last_4' => $card->last4,
            'cr_exp_month' => $card->exp_month,
            'cr_exp_year' => $card->exp_year,
            'cr_cardholder_name' => $card->name ?? $subscription->subscriberName(),
            'cr_billing_zip' => $card->address_zip,
            'amount' => $subscription->cost,
            'payment_id' => null,
            'description' => 'subscription payment',
            'is_active' => 1
        ]));
    }

    public function inactiveOtherSubscription($except)
    {
        Subscription::query()
            ->where('table_name', $except->table_name)
            ->where('table_id', $except->table_id)
            ->where('id', '!=', $except->id)
            ->update([
                'is_active' => 0
            ]);
    }

    public function subscribe(Request $request, SubscriptionProduct $plan)
    {
        try {
            DB::beginTransaction();
            $this->stripe = new StripeSub();

            $user = $this->requestUser($request);
            $data = $this->validateCustomerData($request);
            $stripeToken = $this->validateStripeToken($request);
            if (!$customer = $this->existingCustomer($user)) {
                $customer = $this->createCustomer($data);
            }
            $card = $this->createNewCustomerCard($stripeToken, $customer);
            $subscription = $this->createSubscription($plan, $user, [
                'customer_id' => $customer,
                'card_id' => $card,
                'plan_id' => $plan->product_id,
            ]);
            $this->inactiveOtherSubscription($subscription);
            // commit
            DB::commit();
            return response()->json($subscription, Response::HTTP_CREATED);
        } catch (\Illuminate\Validation\ValidationException $validation) {
            return response()->json($validation->errors(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage() . "{$th->getFile()}:{$th->getLine()}",
            ], ($code = $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR) < 500 ? $code : 500);
        }
    }

    public function retrieveSubscription(Request $request, Subscription $sub)
    {
        try {
            $user = $this->requestUser($request);
            $existingSub = $this->existingSubscription($sub->product, $user);
            throw_unless($existingSub, new Exception('No subscription matched', 404));
            throw_unless($existingSub->id == $sub->id, new Exception('Subscription plan dit not match', 400));
            $client = new StripeSub();
            $subscription = $client->retrieveSubscription($sub->cart->subscription);
            return response()->json($subscription);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage() . "{$th->getFile()}:{$th->getLine()}",
            ], ($code = $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR) < 500 ? $code : 500);
        }
    }

    public function paymentIntents(Request $request)
    {
        try {
            $user = $this->requestUser($request);
            $subscription = $this->mySubscription($user);
            throw_unless($subscription, new Exception("You dont have any subscription", 400));
            $client = new StripeSub();
            return response()->json($subscription->payments);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage() . "{$th->getFile()}:{$th->getLine()}",
            ], ($code = $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR) < 500 ? $code : 500);
        }
    }

    private function mySubscription($user)
    {
        return Subscription::query()
            ->where('table_name', $user->table)
            ->where('table_id', $user->table_id)
            ->where('is_active', 1)
            ->with('cart')
            ->first();
    }

    public function existingSubscription($plan, $user)
    {
        return Subscription::query()
            ->where('table_name', $user->table)
            ->where('table_id', $user->table_id)
            ->where('product_id', $plan->id)
            ->where('is_active', 1)
            ->with('cart')
            ->first();
    }

    public function cancelSubscription(Subscription $sub)
    {
        $subscription = $this->stripe->cancelSubscription($sub->cart->subscription);
        return save_update($sub, [
            'is_active' => 0,
            'remarks' => $subscription->status ?? 'canceled',
        ]);
    }

    public function cancel(Request $request, SubscriptionProduct $plan)
    {
        try {
            DB::beginTransaction();
            $this->stripe = new StripeSub();
            $user = $this->requestUser($request);
            $sub = $this->existingSubscription($plan, $user);
            throw_unless($sub, new Exception('Subscription plan not did not match.', 422));
            $this->cancelSubscription($sub);
            DB::commit();
            return response()->json(['status' => 'done']);
        } catch (\Illuminate\Validation\ValidationException $validation) {
            return response()->json($validation->errors(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage(),
            ], ($code = $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR) < 500 ? $code : 500);
        }
    }
    public function keyStripe(Request $request)
    {
        $key = PaymentCredential::select('val1', 'val2')->where(['name' => 'stripe', 'is_deleted' => 0])->first();
        return response(['data' => $key], 200);
    }

    public function findPlan($id)
    {
        $plan = SubscriptionProduct::leftJoin('lookups', 'lookups.id', 'subscription_products.type_id')
            ->select('subscription_products.*', 'lookups.value as plan_type')
            ->where('subscription_products.id', $id)
            ->first();
        return response(['data' => $plan], 200);
    }
}
