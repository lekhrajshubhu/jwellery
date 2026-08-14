<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Cart;

use Exception;
use Systha\Jwellery\Domains\Shared\Models\Notification;
use Illuminate\Http\Request;
use App\Helpers\NumberHelper;
use App\Traits\ComponentsTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Systha\Jwellery\Domains\Shared\Models\Payment;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\TaxMaster;
use Systha\Jwellery\Domains\Shared\Models\OrderTax;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Models\InvoiceHead;
use Systha\Jwellery\Domains\Shared\Models\InvoiceItem;
use Systha\Jwellery\Domains\Shared\Models\PendingClient;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\systhaecommerce\Mail\ClientOrderMail;
use Systha\Jwellery\Domains\Shared\Models\MessageSystem;
use App\Traits\CratesOnSkates\PendingClientsTrait;
use Systha\Jwellery\Domains\Shared\Models\PendingClientItem;
use App\Traits\CratesOnSkates\AdditionalChargesTrait;
use Systha\Jwellery\Domains\Shared\Support\TemplateRenderTrait;
use Systha\Jwellery\Domains\Shared\Models\VendorPaymentCredential;
use Systha\systhaecommerce\Http\Controllers\Order\OrderStoreController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Firebase\FirebaseNotificationApiController;

class CartApiController extends Controller
{
    use ComponentsTrait, AdditionalChargesTrait, PendingClientsTrait;
    use TemplateRenderTrait;
    protected $tipAmount, $vendor;
    protected $defaultPaymentCredential;
    protected $convenience_fee;
    public function __construct(Request $request)
    {
        $h = request()->getHttpHost();
        $host = $h;
        if (strpos($h, 'www.') !== false) {
            $indexof = strpos($h, 'www.') + 4;
            $host = substr($h, $indexof, strlen($h) - 1);
        }
        $host = $request->host ? $request->host: $host;
        if(empty($host)){
            return response(['message'=>'host not set'],500);
        }
        $temp = VendorTemplate::where('host', $host)->where('is_active', 1)->where('is_deleted', 0)->first();
        // $temp = VendorTemplate::where('host', request()->getHttpHost())->where('is_active', 1)->first();
        // header("Access-Control-Allow-Origin:*");
        // dd($temp);
        if($temp){
            $this->template = $temp;
            $this->vendor = $temp->vendor;
        }

    }
    public function cartCreate(Request $request)
    {
        $inv = Inventory::find($request->inventory_id);

        if (is_null($request->cart_id)) {
            $pc = PendingClient::create([
                "first_name" => "guest",
                "last_name" => "guest",
                "vendor_id" => $request->vendor_id
            ]);
            PendingClientItem::create([
                "pending_id" => $pc->id,
                "vendor_id" => $request->vendor_id,
                "product_id" => (int)$request->product_id,
                "inventory_id" => $inv->id,
                "quantity" => (int)$request->quantity ?? 1,
                "fingerprint_name" => $request->fingerprint_name ? $request->fingerprint_name : '',
                "fingerprint" => $request->fingerprint ? $request->fingerprint : '',
                "engraving_line_1" => $request->engraving_line_1 ? $request->engraving_line_1 : '',
                "engraving_line_2" => $request->engraving_line_2 ? $request->engraving_line_2 : '',
                "engraving_line_3" => $request->engraving_line_3 ? $request->engraving_line_3 : '',
                "rate" => $inv->amount,
            ]);
            return response(["pc_id" => $pc->id], 200);
        } else {
            $pc = PendingClient::find($request->cart_id);

            $oldItem = PendingClientItem::where([
                "pending_id" => $pc->id,
                "vendor_id" => $request->vendor_id,
                "product_id" => (int)$request->product_id,
                "inventory_id" => $inv->id,
            ])->first();

            if ($oldItem) {

                // $oldItem->quantity = $request->quantity;
                // $oldItem->update();
                return response(["message" => "Same Item already exists in your cart"], 422);
            } else {
                PendingClientItem::create([
                    "pending_id" => $pc->id,
                    "vendor_id" => $request->vendor_id,
                    "product_id" => (int)$request->product_id,
                    "inventory_id" => $inv->id,
                    "quantity" => (int)$request->quantity,
                    "fingerprint_name" => $request->fingerprint_name ? $request->fingerprint_name : '',
                    "fingerprint" => $request->fingerprint ? $request->fingerprint : '',
                    "engraving_line_1" => $request->engraving_line_1 ? $request->engraving_line_1 : '',
                    "engraving_line_2" => $request->engraving_line_2 ? $request->engraving_line_2 : '',
                    "engraving_line_3" => $request->engraving_line_3 ? $request->engraving_line_3 : '',
                    "rate" => $inv->amount,
                ]);
            }
            return response(["pc_id" => $pc->id], 200);
        }
    }
    public function getVendorTax($total, $vendor_id)
    {
        if ($this->vendor && $this->vendor->salesTax) {
            if ($this->vendor->salesTax->type == 'flat') {
                return $this->vendor->salesTax->value;
            } else {
                return ($this->vendor->salesTax->value / 100) * $total;
            }
        }
        return 0;
    }
    protected function getCheckoutClient(Request $request)
    {
        $user_client = null;
        if ($request->access_token) {
            $user_client = auth('contact')->setToken($request->access_token)->userOrFail();
            $user_client = $user_client->user();
        }
        return $user_client;
    }
    // param as cart items [array]
    protected function checkoutCartSubTotal($items, $user_client){
        $subTotal = 0;
        if(sizeof($items)){
            foreach ($items as $item) {
                if ($user_client && $user_client->client_type == 1) {
                    $subTotal += ($item->quantity * $item->inventory->cost_price);
                } else {
                    $subTotal += ($item->quantity * $item->inventory->amount);
                }
            }
        }
        return $subTotal;
    }
    //calculate discount
    protected function checkoutCartDiscount($percentage, $amount){
        if($percentage && $amount){
            return ($percentage / $amount) * 100;
        }else{
            return 0;
        }
    }

    protected function checkoutPaymentGateway($vendor){
        $gateway = [];
        $paymentGateway = VendorPaymentCredential::where(['vendor_id' => $vendor->id, 'is_default' => 1])->first();
        if ($paymentGateway) {
            $gateway = [
                "name" => $paymentGateway->name,
                "key" => $paymentGateway->val1
            ];
        }
        return $gateway;

    }
    public function cartList(Request $request) {
        
        $this->vendor = null;
        if($request->vendor_id){
            $this->vendor = Vendor::find($request->vendor_id);
        }

        \Cart::instance($request->guest_token)->restore($request->guest_token);
        $cartItems = \Cart::instance($request->guest_token)->content()->toArray();
        // if($this->vendor && $this->vendor->salesTax){
        //     \Cart::instance($request->guest_token)->setGlobalTax($this->vendor->salesTax->value);
        // }else{
        //     \Cart::instance($request->guest_token)->setGlobalTax(0);
        // }
        \Cart::store($request->guest_token);
        // print_r(\Cart::content());
        $amountSubTotal = 0;
        $amountTax = 0;
        $amountTotal = 0;

        $amountSubTotal= implode("", explode(",",\Cart::instance($request->guest_token)->subtotal()));
        $amountTotal = implode("", explode(",",\Cart::instance($request->guest_token)->total()));
        $amountTax = implode("", explode(",",\Cart::instance($request->guest_token)->tax()));
        $amountDiscount = implode("", explode(",",\Cart::instance($request->guest_token)->discount()));


        return response([
            "data"=>$cartItems,
            "cart_total"=>[
                "sub_total" => $amountSubTotal,
                "tax" => $amountTax,
                "total" => $amountTotal,
                "discount" => $amountDiscount,
        ]],200);
    }
    // public function cartList(Request $request)
    // {
    //     $pc = PendingClient::find($request->cart_id);
    //     $user_client = $this->getCheckoutClient($request);
    //     $total = 0;
    //     $subTotal = 0;
    //     $discountAmount = 0;
    //     // header('Access-Control-Allow-Origin:*');
    //     // dd("here");
    //     if($request->has('vendor_id')){
    //         $this->vendor = Vendor::find($request->vendor_id);
    //     }

    //     // dd($this->vendor);
    //     try {
    //         //1. SUB TOTAL
    //         $subTotal = $this->checkoutCartSubTotal($pc->items, $user_client);

    //         //2. DISCOUNT
    //         if ($user_client && $user_client->discount) {
    //             $discountAmount = $this->checkoutCartDiscount($user_client->discount, $subTotal);
    //         }

    //         //2. TAX
    //         $taxAmount = (float) NumberHelper::amount_format($this->getVendorTax($subTotal, $pc->vendor->id));

    //         //4. TOTAL
    //         $grandTotal = $subTotal + $taxAmount + $pc->tips_amount - $discountAmount;

    //         $amount = [
    //             "amt_sub_total" => (float)number_format($subTotal, 2),
    //             "amt_tax" => (float)number_format($taxAmount, 2),
    //             "has_discount" => false,
    //             "discount" => [
    //                 "amount" => (float)number_format($discountAmount, 2),
    //                 "percentage" => $user_client->discount ??0,
    //             ],
    //             "amt_tips" => (float)$pc->tips_amt ? (float)number_format($pc->tips_amt, 2) : 0,
    //             "amt_grand_total" => (float)number_format($grandTotal, 2),
    //         ];

    //         //5. PAYMENT CREDIENTIALS
    //         $gateway = $this->checkoutPaymentGateway($this->vendor);

    //         //6. RESPONSE
    //         return response([
    //             'data' => $pc->items,
    //             'total' => $amount,
    //             "gateway" => $gateway,
    //         ], 200);
    //     } catch (\Throwable $th) {
    //         return response(['message' => 'Failed to fetch' . $th->getMessage() . " line: " . $th->getLine()], 422);
    //     }
    // }

    public function getDefaultPaymentCredientials()
    {
        $vendor = Vendor::first();
        $paymentGateway = VendorPaymentCredential::where(['vendor_id' => $vendor->id, 'is_default' => 1])->first();
        $gateway = [
            "name" => $paymentGateway->name,
            "key" => $paymentGateway->val1,
            "secret" => $paymentGateway->val2,
        ];
        $this->defaultPaymentCredential = $gateway;
        //  return $gateway;
    }
    public function qtyUpdate(Request $request)
    {
        // return response(["data"=>$request->all()],100);
        try {
            $cart = PendingClientItem::find($request->cart_id);
            $cart->quantity = $request->quantity;
            $cart->update();
            return response(['message' => 'Quantity update'], 200);
        } catch (\Throwable $th) {
            return response(['message' => 'Failed to update' . $th->getMessage()], 422);
        }
    }

    public function itemDelete(Request $request)
    {
        try {
            $item = PendingClientItem::find($request->cart_id);
            $item->delete();
            return response(['Success'], 200);
        } catch (\Throwable $th) {
            return response(['message' => "Failed to delete"], 422);
        }
    }

    //checkout cart
    public function checkoutCartOld(Request $request)
    {
        // return response(["data"=>$request->all()],200);
        try {
            switch ($request->payment_type) {
                case 'cash':
                    return $this->paymentByCash($request);
                case 'card':
                    return $this->paymentByCard($request);
                default:
                    return response(['message' => 'Unknown type of payment gateway detected -' . $request->payment_type], 422);
            }
            DB::commit();
            // return response(['message' => "Success", "items" => $items, "total" => $totalData], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response(['message' => "Failed" . $th->getMessage() . $th->getLine()], 422);
        }
    }

    public function checkoutCart(Request $request)
    {

        try {
            DB::beginTransaction();

            //1. SET PAYMENT CREDIEITNALS
            $this->getDefaultPaymentCredientials();

            //2. FIND CLIENT
            $client = $this->getCheckoutClient($request);
            if ($request->has('table_id')) {
                $client = Client::find($request->table_id);
            } else {
                $client = Client::where("email", $request->email)->first();
                if (!$client) {
                    $client = Client::create([
                        "fname" => $request->fname,
                        "lname" => $request->lname,
                        "email" => $request->email,
                        "phone_no" => $request->phone_no,
                    ]);
                }
                $client->contact()->create([
                    "fname" => $request->fname,
                    "lname" => $request->lname,
                    "email" => $request->email,
                    "phone_no" => $request->phone_no,
                    "mobile_no" => $request->phone_no,
                    "password" => bcrypt(trim(base64_decode($request->password))),
                ]);
            }

            //3. CREATE ADDRESS
            $address = Address::create([
                "add1" => $request->add1,
                "city" => $request->city,
                "state" => $request->state,
                "zip" => $request->zip_code,
                "country" => $request->country,
            ]);

            //4. PENDING CLIENT IN CART
            $pc = PendingClient::find($request->pcid);

            /** @var Vendor $vendor */
            $vendor = $pc->vendor;
            $subTotal = 0;
            $discountAmount = 0;

            //5. SUB TOTAL
            $subTotal = $this->checkoutCartSubTotal($pc->items, $client);

            //6. DISCOUNT
            if ($client && $client->discount) {
                $discountAmount = $this->checkoutCartDiscount($client->discount, $subTotal);
            }

            //7. TAX
            $taxAmount = (float) NumberHelper::amount_format($this->getVendorTax($subTotal, $pc->vendor->id));

            //8. TOTAL
            $grandTotal = $subTotal + $taxAmount + $pc->tips_amount - $discountAmount;

            $data =  [
                'user_id' => 1,
                'pickup_time' => now()->format('H:i:s'),
                'pickup_date' => now()->format('Y-m-d'),
                'client_id' => $client->id,
                'shipping_addr_id' => $address->id,
                'billing_addr_id' => $address->id,
                'pickup_addr_id' => $address->id,
                'order_no' => $this->orderNo(),
                'vendor_id' => $vendor->id,
                'order_status' => "confirmed",
                'status' => "pending",
                'shipping_status' => "pending",
                'amount' => $subTotal,
                'total_amount' => NumberHelper::amount_format($grandTotal),
                'discount_amount' => NumberHelper::amount_format($discountAmount),
                'pickup_note' => $request->delivery_note ?: "",
            ];

            //CREATE ORDER
            $order = Order::create($data);

            //SAVE TAX
            if ($taxAmount) {
                $orderTax = $this->createOrderTax($order,$taxAmount);
            }
            //SAVE DISCOUNT
            if ($discountAmount) {
                $orderTax = $this->createOrderDiscount($order);
            }

            $items = $this->purchasedItems($pc, $order);

            $invoice = $this->make_invoice($request, $order);

            $this->invoiceItems($invoice, $items);

            // $newAddress = Address::find($request->address_id);
            $newAddress = Address::find($address->id);

            // SAVE PAYMENT
            if($request->payment_type == 'cash'){
                //.1 PAYMENT BY CASH
                $paymentData = $this->mapPaymentData($request, $order->client, $order, $vendor->default_payment);
                $this->storePaymentByCash($request, $paymentData, $order);
            }else if($request->payment_type == 'card'){
                //2. PAYMENT BY CARD
                $orderController = new OrderStoreController();
                $paymentData = $this->mapPaymentData($request, $order->client, $order, $vendor->default_payment);
                $cli = \Systha\Jwellery\Domains\Auth\Models\Client::find($client->id);
                $paymentDetails = $orderController->withClient($cli)->withRequest($request)->initStripePayment($paymentData);
                $orderController->storePaymentByStripe($request, $paymentDetails, $order);
            }

            // create chat conversation
            $conversation = $order->conversation()->create([
                "title" => $order->order_no,
                "userc_id" => $client->id,
            ]);
            $conversation->members()->updateOrCreate([
                "table_name" => 'clients',
                "table_id" => $client->id,
            ]);
            $conversation->members()->updateOrCreate([
                "table_name" => 'vendors',
                "table_id" => $vendor->id,
            ]);

            // send text message
            $client->sendMessage($vendor, implode('<br/>', [
                "New order received",
                "<a href='#' class='order' data-order='$order->id'>Go To Order</a>",
                // "<a href='/#/order/$order->id'>Go To Order</a>",
                $clientName = "Name : $client->fname $client->lname",
                $addr = "Address : $newAddress->add1",
                $addr1 = "$newAddress->city, $newAddress->state - $newAddress->zip",
            ]), $conversation->id);


            // $clientName = "Name :" . $client->fname . " " . $client->lname;
            // $addr = "Address : $newAddress->add1";
            // $addr1 = $newAddress->city . " " . $newAddress->state . ' ' . $newAddress->zip;
            // try {
            //     $firebase = new FirebaseNotificationApiController();
            //     $firebase->sendNotification($vendor->contact, $client, 'New order received', "$clientName, $addr, $addr1");
            // } catch (\Exception $exception) {
            //     return response(['error' => $exception->getMessage()], 422);
            //     Log::error($exception->getMessage(), [
            //         'context' => 'firebase-notification',
            //         'file' => $exception->getFile(),
            //         'line' => $exception->getLine()
            //     ]);
            // }
            // PendingClientItem::where('pending_id', $pc->id)->delete();
            $this->orderEmailReceipt([
                'order' => $order,
                'client' => $client,
                'shipping' => $newAddress,
                'billing' => $newAddress,
                'message' => 'Order Created',
                'invoice' => $invoice,
            ]);
            $email_template = "Ecommerce::mail.order_invoice_mail";

            // $enc_string = $fdata['client']->email . '|' . explode('#', $fdata->order->order_no)[1] . '|' . $fdata['address']['zip'];
            $enc_string = $client->email . '|' . explode('#', $order->order_no)[1] . '|' . $newAddress->zip;
            $tracking_url_encoded = base64_encode($enc_string);


            // Mail::to($client->email)->send((new ClientOrderMail(
            //     $order, $invoice, $email_template, $tracking_url_encoded))
            // ->subject("Thank you for shopping with us."));
            // Mail::to($this->vendor->contact->email)->send((new ClientOrderMail(
            //     $order, $invoice, $email_template, $tracking_url_encoded))
            // ->subject("Order has been received"));
            $pc->items()->delete();
            $pc->delete();
            DB::commit();
            return response([
                'message' => "Success",
                "data" => [
                    'order' => $order,
                    'client' => $client,
                    'shipping' => $newAddress,
                    'billing' => $newAddress,
                    'message' => 'Order Created',
                    'invoice' => $invoice,
                ],
                "order_id" => $order->id
            ], 200);
        } catch (\Throwable $th) {
            // Log::error($exception->getMessage(), [
            //     'context' => 'new order',
            //     'file' => $exception->getFile(),
            //     'line' => $exception->getLine()
            // ]);
            DB::rollBack();
            return response(['message' => "Failed" . $th->getMessage() . "Line : " . $th->getLine() . " " . $th->getFile()], 422);
        }
    }





    public function paymentByCash(Request $request)
    {

        try {
            DB::beginTransaction();
            $this->getDefaultPaymentCredientials();
            $client = $this->getCheckoutClient($request);
            $address = Address::create([
                "add1" => $request->add1,
                "city" => $request->city,
                "state" => $request->state,
                "zip" => $request->zip_code,
                "country" => $request->country,
            ]);
            if ($request->has('table_id')) {
                $client = Client::find($request->table_id);
            } else {
                $client = Client::where("email", $request->email)->first();
                if (!$client) {
                    $client = Client::create([
                        "fname" => $request->fname,
                        "lname" => $request->lname,
                        "email" => $request->email,
                        "phone_no" => $request->phone_no,
                    ]);
                }
                $client->contact()->create([
                    "fname" => $request->fname,
                    "lname" => $request->lname,
                    "email" => $request->email,
                    "phone_no" => $request->phone_no,
                    "mobile_no" => $request->phone_no,
                    "password" => bcrypt(trim(base64_decode($request->password))),
                ]);
            }

            $pc = PendingClient::find($request->pcid);

            /** @var Vendor $vendor */
            $vendor = $pc->vendor;
            $subTotal = 0;
            $totalDiscount = 0;

            //1. SUB TOTAL
            $subTotal = $this->checkoutCartSubTotal($pc->items, $client);

            //2. DISCOUNT
            if ($client && $client->discount) {
                $discountAmount = $this->checkoutCartDiscount($client->discount, $subTotal);
            }

            //2. TAX
            $taxAmount = (float) NumberHelper::amount_format($this->getVendorTax($subTotal, $pc->vendor->id));

            //4. TOTAL
            $grandTotal = $subTotal + $taxAmount + $pc->tips_amount - $discountAmount;


            // if (isset($request->deals)) {
            //     $deals = json_decode($request->deals);
            //     foreach ($pc->items as $cart) {
            //         if ($client && $client->client_type == 1) {
            //             $amount = $cart->inventory->cost_price * $cart->quantity;
            //         } else {
            //             $amount = $cart->inventory->amount * $cart->quantity;
            //         }
            //         if (in_array($cart->product_id, $deals->products)) {
            //             $discount = $amount * ($deals->offer_value / 100);
            //             $totalDiscount += $discount;
            //             $subTotal += $amount;
            //         } else {
            //             $subTotal += $amount;
            //         }
            //     }
            // } else {
            //     foreach ($pc->items as $cart) {
            //         // $subTotal += $cart->quantity * $cart->inventory->amount;
            //         if ($client && $client->client_type == 1) {
            //             $subTotal += $cart->quantity * $cart->inventory->cost_price;
            //         } else {
            //             $subTotal += $cart->quantity * $cart->inventory->amount;
            //         }
            //     }
            // }

            // $taxAmount = (float) NumberHelper::amount_format($this->getVendorTax($subTotal, $vendor->id));

            // $totalAmount = ($subTotal - $totalDiscount) + $taxAmount;

            $data =  [
                'user_id' => 1,
                'pickup_time' => now()->format('H:i:s'),
                'pickup_date' => now()->format('Y-m-d'),
                'client_id' => $client->id,
                'shipping_addr_id' => $address->id,
                'billing_addr_id' => $address->id,
                'pickup_addr_id' => $address->id,
                'order_no' => $this->orderNo(),
                'vendor_id' => $vendor->id,
                'order_status' => "confirmed",
                'status' => "pending",
                'shipping_status' => "pending",
                'amount' => $subTotal,
                'total_amount' => NumberHelper::amount_format($grandTotal),
                'discount_amount' => NumberHelper::amount_format($discountAmount),
                'pickup_note' => $request->delivery_note ?: "",
            ];

            //CREATE ORDER
            $order = Order::create($data);

            //SAVE TAX
            if ($taxAmount) {
                $orderTax = $this->createOrderTax($order,$taxAmount);
            }
            //SAVE DISCOUNT
            if ($discountAmount) {
                $orderTax = $this->createOrderDiscount($order);
            }

            $items = $this->purchasedItems($pc, $order);

            $invoice = $this->make_invoice($request, $order);

            $this->invoiceItems($invoice, $items);

            // $newAddress = Address::find($request->address_id);
            $newAddress = Address::find($address->id);

            $totalData = [
                "sub_total" => $subTotal,
                "tax_amount" => $taxAmount,
                "total" => $order['total_amount'],
            ];


            $paymentData = $this->mapPaymentData($request, $order->client, $order, $vendor->default_payment);

            $this->storePaymentByCash($request, $paymentData, $order);

            // create chat conversation
            $conversation = $order->conversation()->create([
                "title" => $order->order_no,
                "userc_id" => $client->id,
            ]);
            $conversation->members()->updateOrCreate([
                "table_name" => 'clients',
                "table_id" => $client->id,
            ]);
            $conversation->members()->updateOrCreate([
                "table_name" => 'vendors',
                "table_id" => $vendor->id,
            ]);
            // send text message
            $client->sendMessage($vendor, implode('<br/>', [
                "New order received",
                // "<a href='/#/order/$order->id'>Go To Order</a>",
                "<a href='#' class='order' data-order='$order->id'>Go To Order</a>",
                $clientName = "Name : $client->fname $client->lname",
                $addr = "Address : $newAddress->add1",
                $addr1 = "$newAddress->city, $newAddress->state - $newAddress->zip",
            ]), $conversation->id);


            // $clientName = "Name :" . $client->fname . " " . $client->lname;
            // $addr = "Address : $newAddress->add1";
            // $addr1 = $newAddress->city . " " . $newAddress->state . ' ' . $newAddress->zip;
            // try {
            //     $firebase = new FirebaseNotificationApiController();
            //     $firebase->sendNotification($vendor->contact, $client, 'New order received', "$clientName, $addr, $addr1");
            // } catch (\Exception $exception) {
            //     return response(['error' => $exception->getMessage()], 422);
            //     Log::error($exception->getMessage(), [
            //         'context' => 'firebase-notification',
            //         'file' => $exception->getFile(),
            //         'line' => $exception->getLine()
            //     ]);
            // }
            // PendingClientItem::where('pending_id', $pc->id)->delete();
            $this->orderEmailReceipt([
                'order' => $order,
                'client' => $client,
                'shipping' => $newAddress,
                'billing' => $newAddress,
                'message' => 'Order Created',
                'invoice' => $invoice,
            ]);
            $email_template = "Ecommerce::mail.order_invoice_mail";

            // $enc_string = $fdata['client']->email . '|' . explode('#', $fdata->order->order_no)[1] . '|' . $fdata['address']['zip'];
            $enc_string = $client->email . '|' . explode('#', $order->order_no)[1] . '|' . $newAddress->zip;
            $tracking_url_encoded = base64_encode($enc_string);


            // Mail::to($client->email)->send((new ClientOrderMail(
            //     $order, $invoice, $email_template, $tracking_url_encoded))
            // ->subject("Thank you for shopping with us."));
            // Mail::to($this->vendor->contact->email)->send((new ClientOrderMail(
            //     $order, $invoice, $email_template, $tracking_url_encoded))
            // ->subject("Order has been received"));
            $pc->items()->delete();
            $pc->delete();
            DB::commit();
            return response([
                'message' => "Success",
                "data" => [
                    'order' => $order,
                    'client' => $client,
                    'shipping' => $newAddress,
                    'billing' => $newAddress,
                    'message' => 'Order Created',
                    'invoice' => $invoice,
                ],
                "order_id" => $order->id
            ], 200);
        } catch (\Throwable $th) {
            // Log::error($exception->getMessage(), [
            //     'context' => 'new order',
            //     'file' => $exception->getFile(),
            //     'line' => $exception->getLine()
            // ]);
            DB::rollBack();
            return response(['message' => "Failed" . $th->getMessage() . "Line : " . $th->getLine() . " " . $th->getFile()], 422);
        }
    }


    protected function storePaymentByCash(Request $request, $paymentData, Order $order)
    {
        $invoice_id = NULL;
        if (count($order->invoices) === 1) {
            $invoice_id = $order->invoices[0]->id;
        }
        $amount = $paymentData['amount'];
        $paymentData = [
            // 'order_id' => $order->id,
            'table_id' => $order->id,
            'table_name' => 'orders',
            'payment_type' => "Cash",
            'gateway' => "-",
            'cr_last4' => "-",
            'cr_exp_month' => null,
            'cr_exp_year' => null,
            'transaction_id' => "-",
            'billing_zip_code' => $request->zip,
            'card_last_name' => "-",
            'amount' => NumberHelper::amount_format($amount),
            'userc_id' => $order->client->id,
            'ref_no' => "-",
            'invoice_id' => $invoice_id
            // 'userc_id' => Auth::id()
        ];
        $payment = save_update(new Payment(), $paymentData);
        if ($payment->invoice) {
            if ((float) $payment->amount == $payment->invoice->amount) {
                $payment->invoice->update([
                    'is_fully_paid' => 1,
                ]);
            } else {
                $payment->invoice->update([
                    'is_fully_paid' => 0,
                ]);
            }
        }
        // Create Payment Journal
        return $payment;
    }

    public function paymentByCard(Request $request)
    {

        try {
            DB::beginTransaction();
            $this->getDefaultPaymentCredientials();
            $client = $this->getCheckoutClient($request);
            $address = Address::create([
                "add1" => $request->add1,
                "city" => $request->city,
                "state" => $request->state,
                "zip" => $request->zip_code,
                "country" => $request->country,
            ]);
            if ($request->has('table_id')) {
                $client = Client::find($request->table_id);
            } else {
                $client = Client::where("email", $request->email)->first();
                if (!$client) {
                    $client = Client::create([
                        "fname" => $request->fname,
                        "lname" => $request->lname,
                        "email" => $request->email,
                        "phone_no" => $request->phone_no,
                    ]);
                }
                $client->contact()->create([
                    "fname" => $request->fname,
                    "lname" => $request->lname,
                    "email" => $request->email,
                    "phone_no" => $request->phone_no,
                    "mobile_no" => $request->phone_no,
                    "password" => bcrypt(trim(base64_decode($request->password))),
                ]);

                // return response(["address"=>$client],200);
            }

            $pc = PendingClient::find($request->pcid);
            // return response(["vendor"=>$pc],200);
            /** @var Vendor $vendor */
            $vendor = $pc->vendor;
            $deals = null;
            $totalDiscount = 0;
            $subTotal = 0;
            if (isset($request->deals)) {
                $deals = json_decode($request->deals);
                foreach ($pc->items as $cart) {
                    if ($client && $client->client_type == 1) {
                        $amount = $cart->inventory->cost_price * $cart->quantity;
                    } else {
                        $amount = $cart->inventory->amount * $cart->quantity;
                    }
                    if (in_array($cart->product_id, $deals->products)) {
                        $discount = $amount * ($deals->offer_value / 100);
                        $totalDiscount += $discount;
                        $subTotal += $amount;
                    } else {
                        $subTotal += $amount;
                    }
                }
            } else {
                foreach ($pc->items as $cart) {
                    //check if client is client_vendor(client_type==1)
                    if ($client && $client->client_type == 1) {
                        $subTotal += $cart->quantity * $cart->inventory->cost_price;
                    } else {
                        $subTotal += $cart->quantity * $cart->inventory->amount;
                    }
                }
            }

            $taxAmount = (float) NumberHelper::amount_format($this->getVendorTax($subTotal, $vendor->id));

            $totalAmount = ($subTotal - $totalDiscount) + $taxAmount;

            $data =  [
                'user_id' => 1,
                'pickup_time' => now()->format('H:i:s'),
                'pickup_date' => now()->format('Y-m-d'),
                'client_id' => $client->id,
                // 'shipping_addr_id' => $request->address_id,
                'shipping_addr_id' => $address->id,
                // 'billing_addr_id' => $request->address_id,
                'billing_addr_id' => $address->id,
                // 'pickup_addr_id' => $request->address_id,
                'pickup_addr_id' => $address->id,
                'order_no' => $this->orderNo(),
                'vendor_id' => $vendor->id,
                'order_status' => "confirmed",
                'status' => "pending",
                'shipping_status' => "pending",
                'amount' => $subTotal,
                'total_amount' => NumberHelper::amount_format($totalAmount),
                'pickup_note' => $request->delivery_note ?: "",
            ];
            // return response(["Data"=>$data],200);
            $order = Order::create($data);
            if ($taxAmount) {
                $orderTax = $this->createOrderTax($order, $order->vendor->salesTax, $taxAmount);
            }
            if (isset($request->deals) && !is_null($deals)) {
                $orderTax = $this->createOrderDiscount($order, $deals, $totalDiscount);
            }

            $items = $this->purchasedItems($pc, $order);
            $invoice = $this->make_invoice($request, $order);
            $this->invoiceItems($invoice, $items);

            // $newAddress = Address::find($request->address_id);
            $newAddress = Address::find($address->id);
            $totalData = [
                "sub_total" => $subTotal,
                "tax_amount" => $taxAmount,
                "total" => $order['total_amount'],
            ];

            $orderController = new OrderStoreController();
            $paymentData = $this->mapPaymentData($request, $order->client, $order, $vendor->default_payment);
            $cli = \Systha\Jwellery\Domains\Auth\Models\Client::find($client->id);
            $paymentDetails = $orderController->withClient($cli)->withRequest($request)->initStripePayment($paymentData);
            $newpayment = $orderController->storePaymentByStripe($request, $paymentDetails, $order);
            // return response(["message"=>"test"],200);
            // create chat conversation
            $conversation = $order->conversation()->create([
                "title" => $order->order_no,
                "userc_id" => $client->id,
            ]);
            $conversation->members()->updateOrCreate([
                "table_name" => 'clients',
                "table_id" => $client->id,
            ]);
            $conversation->members()->updateOrCreate([
                "table_name" => 'vendors',
                "table_id" => $vendor->id,
            ]);
            // send text message
            $client->sendMessage($vendor, implode('<br/>', [
                "New order received",
                "<a href='#' class='order' data-order='$order->id'>Go To Order</a>",
                // "<a href='/#/order/$order->id'>Go To Order</a>",
                $clientName = "Name : $client->fname $client->lname",
                $addr = "Address : $newAddress->add1",
                $addr1 = "$newAddress->city, $newAddress->state - $newAddress->zip",
            ]), $conversation->id);


            // $clientName = "Name :" . $client->fname . " " . $client->lname;
            // $addr = "Address : $newAddress->add1";
            // $addr1 = $newAddress->city . " " . $newAddress->state . ' ' . $newAddress->zip;
            // try {
            //     $firebase = new FirebaseNotificationApiController();
            //     $firebase->sendNotification($vendor->contact, $client, 'New order received', "$clientName, $addr, $addr1");
            // } catch (\Exception $exception) {
            //     return response(['error' => $exception->getMessage()], 422);
            //     Log::error($exception->getMessage(), [
            //         'context' => 'firebase-notification',
            //         'file' => $exception->getFile(),
            //         'line' => $exception->getLine()
            //     ]);
            // }
            // PendingClientItem::where('pending_id', $pc->id)->delete();
            $this->orderEmailReceipt([
                'order' => $order,
                'client' => $client,
                'shipping' => $newAddress,
                'billing' => $newAddress,
                'message' => 'Order Created',
                'invoice' => $invoice,
            ]);
            $email_template = "Ecommerce::mail.order_invoice_mail";

            // $enc_string = $fdata['client']->email . '|' . explode('#', $fdata->order->order_no)[1] . '|' . $fdata['address']['zip'];
            $enc_string = $client->email . '|' . explode('#', $order->order_no)[1] . '|' . $newAddress->zip;
            $tracking_url_encoded = base64_encode($enc_string);


            // Mail::to($client->email)->send((new ClientOrderMail(
            //     $order, $invoice, $email_template, $tracking_url_encoded))
            // ->subject("Thank you for shopping with us."));
            // Mail::to($this->vendor->contact->email)->send((new ClientOrderMail(
            //     $order, $invoice, $email_template, $tracking_url_encoded))
            // ->subject("Order has been received"));
            $pc->items()->delete();
            $pc->delete();
            DB::commit();
            return response(['message' => "Success", "data" => [
                'order' => $order,
                'client' => $client,
                'shipping' => $newAddress,
                'billing' => $newAddress,
                'message' => 'Order Created',
                'invoice' => $invoice,
            ], "order_id" => $order->id], 200);
            // return response(['message'=>"Success","items"=>$items,"total" => $totalData,"payment"=>$newpayment],200);
        } catch (\Throwable $th) {
            // Log::error($exception->getMessage(), [
            //     'context' => 'new order',
            //     'file' => $exception->getFile(),
            //     'line' => $exception->getLine()
            // ]);
            DB::rollBack();
            return response(['message' => "Failed" . $th->getMessage() . "Line : " . $th->getLine() . " " . $th->getFile()], 422);
        }
    }
    // public function paymentByCard(Request $request)
    // {

    //     try {
    //         DB::beginTransaction();
    //         $this->getDefaultPaymentCredientials();
    //         $client = $this->getCheckoutClient($request);
    //         $address = Address::create([
    //             "add1" => $request->add1,
    //             "city" => $request->city,
    //             "state" => $request->state,
    //             "zip" => $request->zip_code,
    //             "country" => $request->country,
    //         ]);
    //         if ($request->has('table_id')) {
    //             $client = Client::find($request->table_id);
    //         } else {
    //             $client = Client::where("email", $request->email)->first();
    //             if (!$client) {
    //                 $client = Client::create([
    //                     "fname" => $request->fname,
    //                     "lname" => $request->lname,
    //                     "email" => $request->email,
    //                     "phone_no" => $request->phone_no,
    //                 ]);
    //             }
    //             $client->contact()->create([
    //                 "fname" => $request->fname,
    //                 "lname" => $request->lname,
    //                 "email" => $request->email,
    //                 "phone_no" => $request->phone_no,
    //                 "mobile_no" => $request->phone_no,
    //                 "password" => bcrypt(trim(base64_decode($request->password))),
    //             ]);

    //             // return response(["address"=>$client],200);
    //         }

    //         $pc = PendingClient::find($request->pcid);
    //         // return response(["vendor"=>$pc],200);
    //         /** @var Vendor $vendor */
    //         $vendor = $pc->vendor;
    //         $deals = null;
    //         $totalDiscount = 0;
    //         $subTotal = 0;
    //         if (isset($request->deals)) {
    //             $deals = json_decode($request->deals);
    //             foreach ($pc->items as $cart) {
    //                 if ($client && $client->client_type == 1) {
    //                     $amount = $cart->inventory->cost_price * $cart->quantity;
    //                 } else {
    //                     $amount = $cart->inventory->amount * $cart->quantity;
    //                 }
    //                 if (in_array($cart->product_id, $deals->products)) {
    //                     $discount = $amount * ($deals->offer_value / 100);
    //                     $totalDiscount += $discount;
    //                     $subTotal += $amount;
    //                 } else {
    //                     $subTotal += $amount;
    //                 }
    //             }
    //         } else {
    //             foreach ($pc->items as $cart) {
    //                 //check if client is client_vendor(client_type==1)
    //                 if ($client && $client->client_type == 1) {
    //                     $subTotal += $cart->quantity * $cart->inventory->cost_price;
    //                 } else {
    //                     $subTotal += $cart->quantity * $cart->inventory->amount;
    //                 }
    //             }
    //         }

    //         $taxAmount = (float) NumberHelper::amount_format($this->getVendorTax($subTotal, $vendor->id));

    //         $totalAmount = ($subTotal - $totalDiscount) + $taxAmount;

    //         $data =  [
    //             'user_id' => 1,
    //             'pickup_time' => now()->format('H:i:s'),
    //             'pickup_date' => now()->format('Y-m-d'),
    //             'client_id' => $client->id,
    //             // 'shipping_addr_id' => $request->address_id,
    //             'shipping_addr_id' => $address->id,
    //             // 'billing_addr_id' => $request->address_id,
    //             'billing_addr_id' => $address->id,
    //             // 'pickup_addr_id' => $request->address_id,
    //             'pickup_addr_id' => $address->id,
    //             'order_no' => $this->orderNo(),
    //             'vendor_id' => $vendor->id,
    //             'order_status' => "confirmed",
    //             'status' => "pending",
    //             'shipping_status' => "pending",
    //             'amount' => $subTotal,
    //             'total_amount' => NumberHelper::amount_format($totalAmount),
    //             'pickup_note' => $request->delivery_note ?: "",
    //         ];
    //         // return response(["Data"=>$data],200);
    //         $order = Order::create($data);
    //         if ($taxAmount) {
    //             $orderTax = $this->createOrderTax($order, $order->vendor->salesTax, $taxAmount);
    //         }
    //         if (isset($request->deals) && !is_null($deals)) {
    //             $orderTax = $this->createOrderDiscount($order, $deals, $totalDiscount);
    //         }

    //         $items = $this->purchasedItems($pc, $order);
    //         $invoice = $this->make_invoice($request, $order);
    //         $this->invoiceItems($invoice, $items);

    //         // $newAddress = Address::find($request->address_id);
    //         $newAddress = Address::find($address->id);
    //         $totalData = [
    //             "sub_total" => $subTotal,
    //             "tax_amount" => $taxAmount,
    //             "total" => $order['total_amount'],
    //         ];

    //         $orderController = new OrderStoreController();
    //         $paymentData = $this->mapPaymentData($request, $order->client, $order, $vendor->default_payment);
    //         $cli = \Systha\Jwellery\Domains\Auth\Models\Client::find($client->id);
    //         $paymentDetails = $orderController->withClient($cli)->withRequest($request)->initStripePayment($paymentData);
    //         $newpayment = $orderController->storePaymentByStripe($request, $paymentDetails, $order);
    //         // return response(["message"=>"test"],200);
    //         // create chat conversation
    //         $conversation = $order->conversation()->create([
    //             "title" => $order->order_no,
    //             "userc_id" => $client->id,
    //         ]);
    //         $conversation->members()->updateOrCreate([
    //             "table_name" => 'clients',
    //             "table_id" => $client->id,
    //         ]);
    //         $conversation->members()->updateOrCreate([
    //             "table_name" => 'vendors',
    //             "table_id" => $vendor->id,
    //         ]);
    //         // send text message
    //         $client->sendMessage($vendor, implode('<br/>', [
    //             "New order received",
    //             "<a href='/#/order/$order->id'>Go To Order</a>",
    //             $clientName = "Name : $client->fname $client->lname",
    //             $addr = "Address : $newAddress->add1",
    //             $addr1 = "$newAddress->city, $newAddress->state - $newAddress->zip",
    //         ]), $conversation->id);


    //         // $clientName = "Name :" . $client->fname . " " . $client->lname;
    //         // $addr = "Address : $newAddress->add1";
    //         // $addr1 = $newAddress->city . " " . $newAddress->state . ' ' . $newAddress->zip;
    //         // try {
    //         //     $firebase = new FirebaseNotificationApiController();
    //         //     $firebase->sendNotification($vendor->contact, $client, 'New order received', "$clientName, $addr, $addr1");
    //         // } catch (\Exception $exception) {
    //         //     return response(['error' => $exception->getMessage()], 422);
    //         //     Log::error($exception->getMessage(), [
    //         //         'context' => 'firebase-notification',
    //         //         'file' => $exception->getFile(),
    //         //         'line' => $exception->getLine()
    //         //     ]);
    //         // }
    //         // PendingClientItem::where('pending_id', $pc->id)->delete();
    //         $this->orderEmailReceipt([
    //             'order' => $order,
    //             'client' => $client,
    //             'shipping' => $newAddress,
    //             'billing' => $newAddress,
    //             'message' => 'Order Created',
    //             'invoice' => $invoice,
    //         ]);
    //         $email_template = "Ecommerce::mail.order_invoice_mail";

    //         // $enc_string = $fdata['client']->email . '|' . explode('#', $fdata->order->order_no)[1] . '|' . $fdata['address']['zip'];
    //         $enc_string = $client->email . '|' . explode('#', $order->order_no)[1] . '|' . $newAddress->zip;
    //         $tracking_url_encoded = base64_encode($enc_string);


    //         // Mail::to($client->email)->send((new ClientOrderMail(
    //         //     $order, $invoice, $email_template, $tracking_url_encoded))
    //         // ->subject("Thank you for shopping with us."));
    //         // Mail::to($this->vendor->contact->email)->send((new ClientOrderMail(
    //         //     $order, $invoice, $email_template, $tracking_url_encoded))
    //         // ->subject("Order has been received"));
    //         $pc->items()->delete();
    //         $pc->delete();
    //         DB::commit();
    //         return response(['message' => "Success", "data" => [
    //             'order' => $order,
    //             'client' => $client,
    //             'shipping' => $newAddress,
    //             'billing' => $newAddress,
    //             'message' => 'Order Created',
    //             'invoice' => $invoice,
    //         ], "order_id" => $order->id], 200);
    //         // return response(['message'=>"Success","items"=>$items,"total" => $totalData,"payment"=>$newpayment],200);
    //     } catch (\Throwable $th) {
    //         // Log::error($exception->getMessage(), [
    //         //     'context' => 'new order',
    //         //     'file' => $exception->getFile(),
    //         //     'line' => $exception->getLine()
    //         // ]);
    //         DB::rollBack();
    //         return response(['message' => "Failed" . $th->getMessage() . "Line : " . $th->getLine() . " " . $th->getFile()], 422);
    //     }
    // }


    public function orderEmailReceipt($fdata)
    {
        try {
            $email_template = "Ecommerce::mail.order_invoice_mail";

            $enc_string = $fdata['client']->email . '|' . explode('#', $fdata->order->order_no)[1] . '|' . $fdata['address']['zip'];
            $tracking_url_encoded = base64_encode($enc_string);

            Mail::to($fdata->client->email)->send((new ClientOrderMail(Order::find($fdata->order->id), $fdata['invoice'], $email_template, $tracking_url_encoded))->subject("Thank you for shopping with us."));

            if ($this->template->is_global) {
                Mail::to(getDefault('company_email'))->send((new ClientOrderMail(Order::find($fdata->order->id), $fdata['invoice'], $email_template, $tracking_url_encoded))->subject("Thank you for shopping with us."));
            } else {
                if ($this->vendor) {
                    Mail::to($this->vendor->contact->email)->send((new ClientOrderMail(Order::find($fdata->order->id), $fdata['invoice'], $email_template, $tracking_url_encoded))->subject("Thank you for shopping with us."));
                }
            }
            // return response(['message' => 'Failed to send email' . $th->getMessage()], 422);
        } catch (\Throwable $th) {
            return response(['message' => 'Failed to send email' . $th->getMessage()], 422);
        }
    }
    public function createOrderTax($order, $taxAmount)
    {
        return $order->tax()->create([
            "type" => $order->vendor->salesTax->type,
            "tax_value" => $order->vendor->salesTax->value,
            "tax_code" => $order->vendor->salesTax->tax_code,
            "applied_amount" => $taxAmount,
        ]);
    }
    public function createOrderDiscount($order, $deals=null)
    {
        return $order->discount()->create([
            "name" => $deals ? $deals->redeem_code:"-",
            "description" => $deals ? $deals->offer_value . " " . $deals->offer_type:'-',
            "code" => $deals->redeem_code??"discount",
            "amount" => $order->discount_amount??0,
        ]);
    }
    public function createOrderChat(Order $order, $user)
    {
        $order->conversation()->create([
            'title' => $order->order_no,
            'userc_id' => $user,
        ]);
    }

    //checkout by cash pickup address
    protected function pickupAdress(Request $request): Address
    {
        return Address::create(array_merge($request->only([
            'first_name', 'last_name', 'email', 'phone', 'city', 'state', 'zip', 'add1'
        ]), [
            'address_type' => 'pickup'
        ]));
    }

    //checkout by cash CREATE ORDER
    protected function createOrder(Request $request, Address $pickup, Address $billingAddress)
    {
        $posClient = Client::find($request->pos_id);
        $cart = PendingClient::find($request->cart_id);
        $client = Client::find($request->client_id);
        $total = $this->getTotalAmount($request);
        $vendor = Vendor::find($request->vendor_id);

        $commission = 0;
        if ($vendor->is_service_charge) {
            $commission = ($vendor->service_charge_percent / 100) * $total;
        }
        $grandTotal = $total  + $this->getVendorTax($total, $posClient->vendor_id);

        $totalAmount = $grandTotal + $commission;


        // return $grandTotal;
        $transactionFee = 0;
        $tipsAmount = $cart->tips_amount;
        if ($request->has('transaction_fee')) {
            $transactionFee = $request->transaction_fee + (($request->convenience_fee / 100) * $grandTotal);
        }
        $data = array_merge(
            $request->only([
                'delivery_date', 'delivery_time', 'delivery_note', 'pickup_note', 'sales_rep'
            ]),
            [
                'user_id' => 1,
                'pickup_time' => now()->format('H:i:s'),
                'pickup_date' => now()->format('Y-m-d'),
                'client_id' => $posClient->id,
                'billing_addr_id' => $billingAddress->id,
                'shipping_addr_id' => $pickup->id,
                'pickup_addr_id' => $pickup->id,
                'order_no' => $this->orderNo(),
                'vendor_id' => $request->vendor_id,
                'event_id' => isset($request->event_id) ? (int)$request->event_id : null,
                'location_id' => isset($request->location_id) ? (int)$request->location_id : null,
                'order_status' => "confirmed",
                'amount' => $grandTotal,
                'total_amount' => $totalAmount,
                'transaction_fee' => $transactionFee,
                'tips_amount' => $tipsAmount,
                'charge_tax' => 1,
                'zip_delivery_charge' => $this->deliveryZip ? $this->deliveryZip->price : 0,
                'zip_pickup_charge' => $this->pickupZip ? $this->pickupZip->price : 0,
                'sales_rep' => $request->sales_rep ?: "",
                'pickup_note' => $request->delivery_note ?: "",
                'use_utensil' => $request->use_utensils == "Yes" ? 1 : 0,
                'extra_note' => $request->extra_note,
                'fname' => $request->first_name,
                'lname' => $request->last_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'pos_location_id' => $request->intent_id ?? null,
            ]
        );
        // return $data;
        $order = Order::create($data);
        $items = $this->purchasedItems($request, $order);
        // $this->orderItems($order, $items);
        // $invoice = $this->make_invoice($request, $order);
        // $this->invoiceItems($invoice, $items);
        return $order;
    }

    //checkout by cash MAP PAYMENT DATA
    protected function mapPaymentData($request, $user, $order, $paymentType)
    {
        $vendor = Vendor::find($order['vendor_id']);
        $data = [
            "first_name" => $user->fname,
            "last_name" => $user->lname,
            "name_per_card" => $user->fname . " " . $user->lname,
            "city" => $order->vlocation->city ?? "",
            "gateway" => $paymentType,
            "nonce" => $request->nonce ?? '',
            "stripeToken" => $request->stripeToken ?? null,
            "country" => "USA",
            "state" => $order->vlocation->state ?? "",
            "amount" => NumberHelper::amount_format($order['total_amount']),
            "inv_number" => $order['order_no'],
            "des" => "Order Completed",
            "vendor" => $order->vendor,
        ];
        if ($paymentType == 'default_company') {
            $data['payment_gateway'] = $this->defaultPaymentCredential;
            unset($data['vendor']);
        }
        return $data;
    }
    // PURCHASE ITEMS
    protected function purchasedItems($pc, $order)
    {

        $dataFormat = [];
        foreach ($pc->items as $key => $item) {
            $formattedData = [
                'inv_id' => $item->inventory_id,
                'inventory_id' => $item->inventory_id,
                'vendor_id' => $order->vendor_id,
                'order_id' => $order['id'],
                'quantity' => $item['quantity'],
                'item_price' => $item->inventory->cost_price,
                'amount' => $item['quantity'] * $item->inventory->amount,
                "fingerprint_name" => $item->fingerprint_name ? $item->fingerprint_name : '',
                "fingerprint" => $item->fingerprint ? $item->fingerprint : '',
                "engraving_line_1" => $item->engraving_line_1 ? $item->engraving_line_1 : '',
                "engraving_line_2" => $item->engraving_line_2 ? $item->engraving_line_2 : '',
                "engraving_line_3" => $item->engraving_line_3 ? $item->engraving_line_3 : '',
                'delivery_date' => date('Y-m-d', strtotime($order->delivery_date)),
                'pickup_date' => date('Y-m-d', strtotime($order->pickup_date)),
            ];
            DB::table('order_items')->insertGetId($formattedData);
            $dataFormat[] = $formattedData;
        }
        return $dataFormat;
    }

    // ORDERS ITEMS
    protected function orderItems(Order $order, array $items = []): array
    {

        try {
            foreach ($items as $orderItem) {
                $orderItem['inv_id'] = $orderItem['id'];
                $orderItem['created_at'] = now();
                $orderItem['updated_at'] = now();
                // $orderItemId = DB::table('order_items')->insertGetId($orderItem);
            }
            // return true;
        } catch (\Throwable $th) {
            throw new Exception("Failed to checkout" . $th->getMessage() . $th->getLine(), 422);
        }
    }

    // MAKE INVOICE
    public function make_invoice($request, $order)
    {
        $amount = $order->total_amount + $order->tips_amount;
        $inv_head = new InvoiceHead;
        $inv_head->table_name = 'orders';
        $inv_head->table_id = $order->id;
        // $inv_head->order_id = $order->id;
        $inv_head->client_id = $order->client_id;
        $inv_head->invoice_no = $this->orderNo();
        $inv_head->is_fully_paid = true;
        // $inv_head->package_amount = (float)$order->total_amount;
        $inv_head->amount = (float) $amount;
        // $inv_head->transaction_fee = $order->transaction_fee;
        $inv_head->type = "debit";
        // $inv_head->userc_id = Auth::id();
        $inv_head->save();
        $this->addOrderTax($order, $inv_head);
        return $inv_head;
    }

    // INVOICE ITEMS
    protected function invoiceItems(InvoiceHead $invoice, array $items = []): array
    {
        $abc = $this->invoiceItemsFormatter($invoice, $items);
        InvoiceItem::insert($abc);
        return $items;
    }

    //INVOICE ITEM FORMATER
    protected function invoiceItemsFormatter(InvoiceHead $invoice, array $items)
    {
        $invItems = [];
        foreach ($items as $item) {
            $invItems[] = [
                "quantity" => $item['quantity'],
                "cost_price" => $item['item_price'],
                "amount" => $item['amount'],
                "vendor_id" => $item['vendor_id'] ?? null,
                // "delivery_date" => $item['delivery_date'],
                // "pickup_date" => $item['pickup_date'],
                "invoice_head_id" => $invoice->id,
            ];
        }
        return $invItems;
    }

    //ADD ORDER TAX
    public function addOrderTax($order, $invoice)
    {
        try {
            $tax = TaxMaster::where('tax_code', 'sales_tax')->where('vendor_id', $order->vendor_id)->first();
            $taxamount = 0;
            if ($tax) {
                if ($tax->type == 'percentage') {
                    $taxamount = ($tax->value / 100) * $order->amount;
                } else {
                    $taxamount = $tax->value;
                }
            }
            if ($order->charge_tax) {
                $data = [
                    'related' => 'orders',
                    'related_id' => $order->id,
                    'order_id' => $order->id,
                    'invoice_id' => $invoice->id,
                    'type' => "sales_tax",
                    'tax_value' => $taxamount,
                    'tax_code' => "sales_tax",
                    'applied_amount' => $taxamount
                ];
                $ordertax = save_update(new OrderTax(), $data);
                return $ordertax;
            }
            //code...
        } catch (\Throwable $th) {
            throw new Exception("Failed to update TAX", 422);
        }
    }

    // payment collect and capture
    public function checkoutByCardCapture(Request $request)
    {

        try {
            DB::beginTransaction();
            $pickupAddress = $this->posPickupAddress($request);
            $billingAddress = $this->posBillingAddress($request);

            // return response(['pickup'=>$pickupAddress,'billing'=>$billingAddress],200);

            $order = $this->createOrderPos($request, $pickupAddress, $billingAddress);

            $paymentData = $this->mapPaymentCardData($request, $order);
            $newpayment = $this->storePaymentByPos($request, $paymentData, $order);
            $this->clearCart($request->cart_id);
            DB::commit();
            return response(['message' => 'Order Success', 'order_id' => $order->id], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response(['message' => 'Failed to update' . $th->getMessage() . " line : " . $th->getLine()], 422);
        }
    }

    //POS PICKUP ADDRESS
    public function posPickupAddress(Request $request)
    {
        try {
            $addr = $request->only(['first_name', 'last_name', 'email', 'phone']);
            $addr['add1'] = $request->pickup_addr1 ?? '';
            $addr['state'] = $request->pickup_state;
            $addr['city'] = $request->pickup_city ?? '';
            $addr['zip'] = $request->pickup_zip ?? '';
            $addr['address_type'] = 'pickup';
            return Address::create($addr);
        } catch (\Throwable $th) {
            return response(['data' => 'Failed to create pickup address'], 422);
        }
    }

    // POS POS BILLING ADDRESS
    public function posBillingAddress(Request $request)
    {
        try {
            $addr['add1'] = $request->billing_add1 ?? '';
            $addr['add2'] = $request->billing_add2 ?? '';
            $addr['state'] = $request->billing_state;
            $addr['city'] = $request->billing_city ?? '';
            $addr['zip'] = $request->billing_postal_code ?? '';
            $addr['first_name'] = $request->billing_name ?? '';
            $addr['phone'] = $request->billing_phone ?? '';
            $addr['email'] = $request->billing_email ?? '';
            $addr['address_type'] = 'billing';
            return Address::create($addr);
        } catch (\Throwable $th) {
            return response(['data' => 'Failed to create pickup address'], 422);
        }
    }



    // POS MAP PAYMENT DATA
    protected function mapPaymentCardData(Request $request, $order): array
    {
        $tax = TaxMaster::where('tax_code', 'sales_tax')->where('vendor_id', $order->vendor_id)->first();
        $taxamount = 0;
        if ($tax) {
            if ($tax->type == 'percentage') {
                $taxamount = $tax->value / 100 * $order->amount;
            } else {
                $taxamount = $tax->value;
            }
        }
        return [
            "first_name" => $request->first_name,
            "last_name" => $request->last_name,
            "gateway" => $request->payment_network,
            "nonce" => $request->nonce ?? '',
            "stripeToken" => $request->stripeToken ?? null,
            "country" => "USA",
            "state" => $request->billing_state,
            "city" => $request->billing_city,
            "amount" => NumberHelper::amount_format($order->amount + $taxamount + $order->tips_amount),
            "inv_number" => $order->order_no,
            "des" => "Order Completed",
            "vendor" => $order->vendor,
            "expm" => $request->payment_exp_month,
            "expy" => $request->payment_exp_year,
            "zip" => $request->billing_postal_code,
            "email" => $request->email,
            "name_per_card" => $request->payment_cardholder_name,
        ];
    }


    // POS STORE PAYMENT DATA
    protected function storePaymentByPos(Request $request, $paymentData, Order $order)
    {
        $invoice_id = NULL;
        if (count($order->invoices) === 1) {
            $invoice_id = $order->invoices[0]->id;
        }
        $amount = $paymentData['amount'];

        $paymentData = [
            'related' => 'orders',
            'related_id' => $order->id,
            'order_id' => $order->id,
            'payment_type' => "POS",
            'gateway' => $request->payment_network ?? '',
            'cr_last4' => $request->payment_last4 ?? '',
            'cr_exp_month' => $request->payment_exp_month ?? '',
            'cr_exp_year' => $request->payment_exp_year ?? '',
            'transaction_id' =>  $request->id ?? '',
            'billing_zip_code' => $request->billing_zip ?? '',
            'card_last_name' => $request->payment_cardholder_name ?? '',
            'amount' => NumberHelper::amount_format($amount),
            'userc_id' => null,
            'ref_no' => $request->intent_id ?? '',
            'pos_capture' => null,
            'invoice_id' => $invoice_id
            // 'userc_id' => Auth::id()
        ];
        $payment = save_update(new Payment(), $paymentData);
        // dd($payment->invoice);
        if ($payment->invoice) {
            if ((float) $payment->amount == $payment->invoice->amount + ($payment->invoice->amount * default_company('sales_tax') / 100)) {
                $payment->invoice->update([
                    'is_fully_paid' => 1,
                ]);
            } else {
                $payment->invoice->update([
                    'is_fully_paid' => 0,
                ]);
            }
        }
        // Create Payment Journal
        return $payment;
    }

    // DRAFT CART
    public function draftOrders(Request $request)
    {
        try {
            $draftOrders =  PendingClient::where(['vendor_id' => $request->vendor_id, 'is_pos' => 1])->get();
            $draftOrders = $draftOrders->filter(function ($item) use ($request) {
                return $item->id != $request->current_cart_id;
            });
            return response(['data' => $draftOrders], 200);
        } catch (\Throwable $th) {
            return response(['message' => 'Failed to fetch draft ordrs' . $th->getMessage()], 422);
            //throw $th;
        }
    }
    // DELIVER CART
    public function deliverOrders(Request $request)
    {
        try {
            $draftOrders =  PendingClient::where(['vendor_id' => $request->vendor_id, 'is_pos' => 1])->get();
            $draftOrders = $draftOrders->filter(function ($item) use ($request) {
                return $item->id != $request->current_cart_id;
            });
            return response(['data' => $draftOrders], 200);
        } catch (\Throwable $th) {
            return response(['message' => 'Failed to fetch draft ordrs' . $th->getMessage()], 422);
            //throw $th;
        }
    }

    //ORDER CREATED
    private function orderCreated(Order $order): void
    {
        $vendor = $order->vendor;
        if (!$vendor->pick_up_time_interval) return;
        $event = $order->event;
        try {
            $start = $event->start_date;

            if ($last_order = $event->orders()->orderByDesc('created_at')->first()) {
                $start = "$last_order->pickup_date $last_order->pickup_time";
            }

            $pickup_date = Carbon::parse($start)->addMinutes($vendor->pick_up_time_interval);

            $order->pickup_date = $pickup_date->format('Y-m-d');
            $order->pickup_time = $pickup_date->format('H:i:s');
            $order->save();
        } catch (\Exception $exception) {
            $pickup_date = Carbon::parse($event->start_date)->addMinutes($vendor->pick_up_time_interval);

            $order->pickup_date = $pickup_date->format('Y-m-d');
            $order->pickup_time = $pickup_date->format('H:i:s');
            $order->save();
        }
    }

    //CLEAR CART
    protected function clearCart($cartId)
    {
        $pc = PendingClient::find($cartId);
        foreach ($pc->posCarts as $key => $cart) {
            if (sizeof($cart->varients) > 0) {
                $cart->varients()->delete();
            }
        }
        $pc->posCarts()->delete();
        return $pc->delete();

        //
        // return true;
        // $carts = Poscart::where('client_id',$clientId)->get();
        // foreach ($carts as $key => $cart) {
        //     if(sizeof($cart->varients)>0){
        //         $cart->varients()->delete();
        //     }
        //     $cart->delete();
        // }
        // return true;
    }

    //CREATE ORDER NO
    protected function orderNo()
    {
        $order = Order::where('is_deleted', 0)->orderByDesc('created_at')->first();
        if (!$order) {
            return "#ORDER-" . str_pad(1, 5, 0, STR_PAD_LEFT);
        }
        $iterate = (int)str_replace('#ORDER-', "", $order->order_no) + 1;
        return "#ORDER-" . str_pad($iterate, 5, 0, STR_PAD_LEFT);
    }

    //TIPS AMOUNT
    public function tips(Request $request)
    {
        try {
            $tip = PendingClient::find($request->cart_id);
            $tip->tips_amount = $request->tip_amount;
            $tip->update();
            return response(['message' => 'Tip amount updated'], 200);
        } catch (\Throwable $th) {
            return response(['message' => 'Failed to add tip'], 422);
        }
    }

    //PAYMENT GATEWAY
    public function paymentGateway($vendorId)
    {
        try {
            //code...
            $vendor = Vendor::find($vendorId);
            $gateway = VendorPaymentCredential::where(['vendor_id' => $vendor->id, 'is_deleted' => 0, 'is_default' => 1])->first();
            $ways = [];
            if ($gateway) {
                // if($vendor->cash_on_pickup){
                //     $ways[] = [
                //         "name" =>"Payment at pickup",
                //         "gateway"=>"cash-on-delivery",
                //         "transaction_fee"=>0,
                //         "convenience_fee"=>0,
                //     ];
                // }
                if (($gateway->name == "paypal") && ($gateway->is_default == 1)) {
                    $ways = [
                        "name" => "PayPal",
                        "gateway" => "paypal",
                        "transaction_fee" => $gateway->transaction_fee,
                        "convenience_fee" => $gateway->convenience_fee,
                    ];
                } else {
                    $ways = [
                        "name" => "Card",
                        "gateway" => $gateway->name,
                        "transaction_fee" => $gateway->transaction_fee,
                        "convenience_fee" => $gateway->convenience_fee,
                    ];
                }
            } else {
                if ($vendor->cash_on_pickup) {
                    $ways = ["name" => "Payment at pickup", "gateway" => "cash-on-delivery"];
                }
            }
            // return response(['gateway' =>$ways,"data"=>$gateway],200);
            return response(["data" => $gateway], 200);
        } catch (\Throwable $th) {
            return response(['message' => $th->getMessage()], 422);
        }
    }

    public function varientUpdate(Request $request)
    {
        $user = auth()->setToken($request->access_token)->userOrFail();
        $check = PosCart::where([
            'client_id' => $user->table_id,
            'food_menu_item_id' => $request->menuId
        ])->first();
        if (!$check) return;

        $posCart = PosCart::where([
            'client_id' => $user->table_id,
            'food_menu_item_id' => $request->menuId
        ])->first();

        $exists = $posCart->varients()->where([
            'varient_group_id' => $request->variant_id,
            'varient_id' => $request->id
        ])->first();

        if ($exists) {
            $exists->delete();
        } else {
            $item = VariantItem::find($request->id);
            $posCart->varients()->create([
                'varient_group_id' => $request->variant_id,
                'varient_id' => $request->id,
                'qty' => 1,
                'rate' => $item->value,
            ]);
        }
        return response(['data' => 'Success'], 200);
    }
}
