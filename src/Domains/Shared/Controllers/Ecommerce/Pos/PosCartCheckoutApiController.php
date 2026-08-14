<?php

/**
 * THIS INTELLECTUAL PROPERTY IS COPYRIGHT Ⓒ 2020
 * SYSTHA TECH LLC. ALL RIGHT RESERVED
 * -----------------------------------------------------------
 * SALES@SYSTHATECH.COM
 * 512 903 2202
 * WWW.SYSTHATECH.COM
 * -----------------------------------------------------------
 */

 namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos;
use Systha\Jwellery\Domains\Shared\Models\SmsLog;
use Systha\Jwellery\Domains\Shared\Models\OnlineMail;
use Systha\Jwellery\Domains\Shared\Models\Maintenance;
use Illuminate\Support\Arr;
use Jenssegers\Agent\Agent;
use App\Mail\SendOnlineMail;
use Systha\Jwellery\Domains\Shared\Models\EmailTemplate;
use Illuminate\Http\Request;
use pdt256\Shipping\Package;
use App\Helpers\NumberHelper;
use pdt256\Shipping\Shipment;
use pdt256\Shipping\USPS\Rate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Systha\Jwellery\Domains\Shared\Models\Contact;
// use Systha\Jwellery\Domains\Shared\Models\Transaction;
use Systha\Jwellery\Domains\Shared\Models\Payment;
use Systha\Jwellery\Domains\Shared\Models\Cart;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\StateTax;
use Systha\Jwellery\Domains\Shared\Models\TaxMaster;
use Systha\Jwellery\Domains\Shared\Models\OrderTax;
use Systha\Jwellery\Domains\Shared\Services\Payments\SquarePaymentDetails;
use Systha\Jwellery\Domains\Shared\Models\Shipping;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Models\ChatMessage;
use Systha\Jwellery\Domains\Shared\Models\InvoiceHead;
use Systha\Jwellery\Domains\Shared\Models\VendorDefault;
use Systha\Jwellery\Domains\Shared\Models\SignatureLog;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\systhaecommerce\Mail\ClientOrderMail;
use Systha\Jwellery\Domains\Shared\Models\PendingClient;
use Systha\Jwellery\Domains\Shared\Support\OrderMapper;
use Systha\Jwellery\Domains\Shared\Support\NotifyFactory;
use Systha\Jwellery\Domains\Shared\Models\VendorClientLocation;
use Systha\Jwellery\Domains\Shared\Services\ShippingAPI\USPS\Usps;
use Systha\Jwellery\Domains\Shared\Support\TemplateRenderTrait;
use Systha\Jwellery\Domains\Shared\Models\DailyCashDenomination;
use Systha\Jwellery\Domains\Shared\Services\ProgrammableSMS\SMSSender;
use Systha\Jwellery\Domains\Shared\Services\ShippingAPI\USPS\Usps as SysthaUsps;
use Systha\Jwellery\Domains\Shared\Controllers\Payment\PaymentController;
use Systha\firstimpression\Http\Controllers\Order\VendorOrderCreatedMail;
use Systha\firstimpression\Http\Controllers\Order\VendorClientOrderCreatedMail;

class PosCartCheckoutApiController extends PaymentController
{
    protected $vendor, $invoice, $host;
    public function orderNo()
    {
        $order = Order::where('is_deleted', 0)->orderByDesc('created_at')->first();
        if (!$order) {
            return "#ORDR-" . str_pad(1, 5, 0, STR_PAD_LEFT);
        }
        $iterate = (int)str_replace('#ORDR-', "", $order->order_no) + 1;
        return "#ORDR-" . str_pad($iterate, 5, 0, STR_PAD_LEFT);
    }
    public function posCheckoutByCard(Request $request) {
        // return response(["data"=>$request->all()],200);
        try {
            DB::beginTransaction();
            $order = $this->createOrderPos($request);
            $paymentData = $this->mapPaymentCardData($request, $order);
            $newpayment = $this->storePaymentByPos($request, $paymentData, $order);
            DB::commit();
            // Cart::remove();
            return response(['message'=>'Order Success','order_id' => $order->id],200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response(['message'=>'Failed to update'.$th->getMessage()." line : ".$th->getLine()],422);
        } 
    }
       protected function storePaymentByPos(Request $request, $paymentData, Order $order)
     {
         $invoice_id = NULL;
         if (count($order->invoices) === 1) {
             $invoice_id = $order->invoices[0]->id;
         }
         $amount = $paymentData['amount'];

         $paymentData = [
            //  'related' => 'orders',
            //  'related_id' => $order->id,
             'order_id' => $order->id,
             'payment_type' => "POS",
             'gateway' => $request->payment_network??'',
             'cr_last4' => $request->payment_last4??'',
             'cr_exp_month' => $request->payment_exp_month??'',
             'cr_exp_year' => $request->payment_exp_year??'',
             'transaction_id' =>  $request->id??'',
             'billing_zip_code' => $request->billing_zip??'',
             'card_last_name' => $request->payment_cardholder_name??'',
             'amount' => NumberHelper::amount_format($amount),
             'userc_id' => null,
             'ref_no' => $request->intent_id??'',
            //  'pos_capture'=> null,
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
     // POS ORDER CREATE
     protected function createOrderPos(Request $request){

        // $posClient = Client::find($request->client_id);
        $contact = auth('contact')->setToken($request->access_token)->user();
        $this->vendor = Vendor::find($contact->table_id);

        // return response(["vendor"=>$this->vendor],200);
        \Cart::instance($request->guest_token)->restore($request->guest_token);
        $cart = \Cart::instance($request->guest_token)->content()->toArray();

        $sub_total = implode("", explode(",",\Cart::subtotal()));
        $total = implode("", explode(",",\Cart::total()));

         // 1. CLIENT CREATE
        $this->client = $this->createClient($request, $this->vendor ? $this->vendor->id : NULL);

        // $cart = PendingClient::find($request->cart_id);
        // $total = $this->getTotalAmount($request);

        // $grandTotal = $total  + $this->includeVendorTax($subTotal,$posClient->vendor_id)->taxAmount;
        $grandTotal = $total;
        $transactionFee = 0;
        // $tipsAmount = $cart->tips_amount;
        // if($request->has('transaction_fee')){
        //     $transactionFee = $request->transaction_fee + (($request->convenience_fee / 100) * $grandTotal);
        // }
        $data = array_merge(
            $request->only([
                'delivery_date','delivery_time', 'delivery_note', 'pickup_note', 'sales_rep'
            ]),
            [
                // 'user_id' => 1,
                // 'pickup_time' => now()->format('H:i:s'),
                'pickup_date' => now()->format('Y-m-d'),
                'client_id' => $this->client->id,
                'is_pos'=>1,
                // 'billing_addr_id' => $billingAddress->id,
                // 'shipping_addr_id' => $pickup->id,
                // 'pickup_addr_id' => $pickup->id,
                'order_no' => $this->orderNo(),
                'vendor_id' => $contact->table_id,
                // 'event_id' => isset($request->event_id) ? (int)$request->event_id:null,
                // 'location_id' => isset($request->location_id) ? (int)$request->location_id:null,
                'order_status' => "confirmed",
                'amount' => $grandTotal,
                // 'total_amount' => $total  + $this->includeVendorTax($total,$request->vendor_id)->taxAmount,
                'total_amount' => $grandTotal,
                // 'transaction_fee' => $transactionFee,
                // 'tips_amount' => $tipsAmount,
                'charge_tax' => 1,
                // 'zip_delivery_charge' => $this->deliveryZip? $this->deliveryZip->price : 0,
                // 'zip_pickup_charge' => $this->pickupZip ? $this->pickupZip->price : 0,
                'sales_rep' => $request->sales_resp?:"",
                // 'pickup_note' => $request->delivery_note?:"",
                // 'use_utensil' => $request->use_utensils == "Yes"? 1 : 0,
                // 'extra_note' => $request->extra_note,
                // 'fname' => $request->first_name,
                // 'lname' => $request->last_name,
                // 'email' => $request->email?? rand()."@gmail.com",
                // 'phone_no' => $request->phone??'',
                'pos_location_id' =>$request->intent_id,
                'reader_id' =>$contact->pos_reader_id,
            ]
        );
        // return response(["data"=>$data],200);
        $order = Order::create($data);
        // return response(["data"=>$order],200);

        $items = $this->purchasedItems($request, $order, $contact);
        // return response(["data"=>$items],200);

        // $this->orderItems($order, $items);

        // $invoice = $this->make_invoice($request, $order);
        $invoice = $this->makeOrderInvoice($order);

        // $this->invoiceItems($invoice, $items);
        return $order;
    }
  // PURCHASE ITEMS
  protected function purchasedItems(Request $request,Order $order, $contact) :array{

    // // $cart = PendingClient::find($request->cart_id);

    // $orderItems = $cart->items;

    // $items = [];
    // foreach($orderItems as $key => $item){
    //     $foodMenuItem = FoodMenuItem::find($item['menu_id']);
    //     $items[$key] = [
    //         'order_id' => $order->id,
    //         'menu_item_id' => $foodMenuItem->id,
    //         'quantity' => $item['quantity'],
    //         'item_price' => $foodMenuItem['price'],
    //         'amount' => $foodMenuItem['price'],
    //         'vendor_id' => $foodMenuItem->menu->vendor->id,
    //         'delivery_date' => date('Y-m-d', strtotime($order->delivery_date)),
    //         'pickup_date' => date('Y-m-d', strtotime($order->pickup_date)),
    //         'varients' => sizeof($item->varients)? $item->varients : [],
    //     ];
    // }
    // return $items;
       // header('Access-Control-Allow-Origin:*');
       \Cart::instance($request->guest_token)->restore($request->guest_token);
       \Cart::store($request->guest_token);

       $cart = \Cart::instance($request->guest_token)->content()->toArray();

       $order_items = [];
       // $sub_total = implode("", explode(",",\Cart::subtotal()));
       // $total_amount = implode("", explode(",",\Cart::total()));
       // $discount = implode("", explode(",",\Cart::discount()));
    //    $order = Order::create([
    //        'table_name' => 'orders',
    //        'location_id' => $request->location_id ?: NULL,
    //        'order_no' => $this->orderNo(),
    //        'order_status' => 'confirmed',
    //        'shipping_status' => '',
    //        "is_pos" =>1,
    //        'client_id' => $this->client ? $this->client->id : NULL,
    //        'vendor_id' => $vendor_id ?: NULL,
    //        'user_id' => $this->client ? $this->client->user_id : NULL,
    //        // 'shipping_addr_id' => $shipping->id,
    //        // 'billing_addr_id' => $billing ? $billing->id : $shipping->id,
    //        'extra_note' => $request->extra_note ? $request->extra_note : '',
    //        'userc_id' => Auth::id() ?: NULL,
    //        'created_at' => date('Y-m-d H:i:s'),
    //        // 'amount' => $sub_total,
    //        // 'discount_amount' => $discount,
    //        // 'total_amount' => $total_amount,
    //        'created_at' => date('Y-m-d H:i:s'),
    //    ]);

       $engraving_lines = [];
       $itemRowsIds = explode(',',$request->rows_ids);
       $subTotal = 0;
       $grandTotal = 0;
       $discountTotal = 0;
       foreach(\Cart::content()->toArray() as $key => $inv) {
           // header('Access-Control-Allow-Origin:*');
           // dd($key, $request->rows_ids);
        //    if(in_array($key,$itemRowsIds)){
               $inventory = Inventory::find($inv['id']);
            //    $subTotal+= ($inventory->amount * $inv['qty']);
            //    $discountTotal += ($inventory->amount * ($inv['options'][2]->discount_percent/100));
               // $grandTotal += ($subTotal - $discountTotal);
               $formattedItem = [
                   'vendor_id' => $contact->table_id,
                   'inventory_id' => $inventory->id,
                   'quantity' => $inv['qty'],
                   'item_price' => $inventory->amount,
                //    'discount_amount' => $inventory->amount * ($inv['options'][2]->discount_percent/100),
                //    'offer_code' => $inv['options'][3]->offer_code??'',
                //    'amount' => (float)$inventory->amount - ((float)$inventory->amount * ((float)$inv['options'][2]->discount_percent/100)),
                   'amount' => (float)$inventory->amount,
                //    'group_img' => $inventory->thumbnail ? $inventory->thumbnail->file_name:'noimage.png',
                   'created_at' => $order->created_at,
               ];
               $order->items()->create($formattedItem);
               $order_items[] = $formattedItem;
               \Cart::remove($key);
        //    }

       }
       $order->amount = $subTotal;
       $order->discount_amount = $discountTotal;
       $order->total_amount = $subTotal;
       $order->update();

       // dd($subTotal, $order);
       // dd($order->items->sum('amount'));
    //    return $order;
    return $order_items;
}

// ORDERS ITEMS
protected function orderItems(Order $order, array $items = []):array{

    try {
        foreach($items as $orderItem){
            $varients = $orderItem['varients'];
            unset($orderItem['varients']);
            $orderItem['created_at'] = now();
            $orderItem['updated_at'] = now();
            $orderItemId = DB::table('order_items')->insertGetId($orderItem);
            if(sizeof($varients) > 0){

                $itemVarients = collect($varients)->map(function($varient,$index) use($order, $orderItem, $orderItemId){

                    $var['order_id'] = $order['id'];
                    $var['item_id'] = $orderItem['menu_item_id'];
                    $var['order_item_id'] = $orderItemId;
                    $var['variant_id'] = $varient['item_id'];
                    $var['items'] = $varient['qty'];
                    // $var['amount'] = $varient['rate'] * $orderItem['quantity'];
                    $var['amount'] = $varient['rate'] * $varient['qty'];
                    $var['items'] = $orderItem['quantity'];
                    $var['amount'] = $varient['rate'] * $orderItem['quantity'];
                    $var['created_at'] = now();
                    $var['updated_at'] = now();
                    return $var;
                })->toArray();
                OrderVariants::insert($itemVarients);
            }
        }
        return $items;
    } catch (\Throwable $th) {
        throw new Exception("Failed to checkout".$th->getMessage(),422);
    }
}
    // POS MAP PAYMENT DATA
    protected function mapPaymentCardData(Request $request, $order) :array{
        $tax = TaxMaster::where('tax_code', 'sales_tax')->where('vendor_id', $order->vendor_id)->first();
        $taxamount = 0;
        if($tax){
            if($tax->type == 'percentage'){
                $taxamount = $tax->value/100 * $order->amount;
            }
            else{
                $taxamount = $tax->value;
            }
        }
        return [
            "first_name" => $request->first_name,
            "last_name" => $request->last_name,
            "gateway" => $request->payment_network,
            "nonce" => $request->nonce??'',
            "stripeToken" => $request->stripeToken??null,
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
            "email" => $request->email ?? rand()."@gmail.com",
            "name_per_card" => $request->payment_cardholder_name,
        ];
    }







    public function posCartCheckout(Request $request)
    {
        //   header('Access-Control-Allow-Origin:*');
        //   dd("here");
        // return response(["data"=>$request->all()],200);
        DB::beginTransaction();
        try {

            $contact = auth('contact')->setToken($request->access_token)->user();
            $this->vendor = Vendor::find($contact->table_id);

            // \Cart::instance($request->guest_token)->restore($request->guest_token);
            // $cart = \Cart::instance($request->guest_token)->content()->toArray();
 
            // \Cart::instance($request->guest_token)->restore($request->guest_token);
            // $cartItems = \Cart::instance($request->guest_token)->content()->toArray();
            // if($this->vendor && $this->vendor->salesTax){
            //     \Cart::instance($request->guest_token)->setGlobalTax($this->vendor->salesTax->value);
            // }else{
            //     \Cart::instance($request->guest_token)->setGlobalTax(0);
            // }
            // \Cart::store($request->guest_token);

            // $sub_total = implode("", explode(",",\Cart::subtotal()));
            // $total_amount = implode("", explode(",",\Cart::total()));
            // $tax = implode("", explode(",",\Cart::tax()));
            // dd($tax);
             // 1. CLIENT CREATE
            $this->client = $this->createClient($request, $this->vendor ? $this->vendor->id : NULL);

            // 2. SHIPPING AND BILLING ADDRESS
            $shipping = null;
            if($request->shipping){
                $shipping = $this->createShipping($request);
            }
            // return response(["data"=>$shipping],200);

            // 3. CREATE ORDER
            $order = $this->createNewOrder($request, $shipping, $this->vendor ? $this->vendor->id : NULL);
            // dd($order);
            // return response(['data'=>$order],200);
            // 4. ORDER INVOICE
            $invoice = $this->makeOrderInvoice($order);
            $this->invoice = $invoice;

       
            // 5. TAX
            // header('Access-Control-Allow-Origin:*');
            // $tax = null;
            if (\Cart::tax()) {
                // dd("here");
                $tamount = implode("", explode(",",\Cart::tax()));
                $this->addOrderTax($request, $order, $tamount);
            }
            // dd("here down");
            // return response()->json(["data"=>$tax],200);

            // 6. PAYMENT
            // return response(['data'=>$this->client],200);
            $this->makePayment($request, $order);
            
            // deno record
            $deno = json_decode($request->deno,true);
            $deno_out = json_decode($request->deno_out,true);
            $this->saveCurrencyDenoIn($deno, $order, $contact);
            $this->saveCurrencyDenoOut($deno_out, $order, $contact);

         
            $this->sendNotificationAlt($order);

            $conversation = $order->conversation()->create([
                "title" => $order->order_no,
                "userc_id" => $this->client->id,
            ]);

            // insert member in conversation

            $conversation->members()->updateOrCreate([
                "table_name" => 'clients',
                "table_id" => $this->client->id,
            ]);
            $conversation->members()->updateOrCreate([
                "table_name" => 'vendors',
                "table_id" => $this->vendor->id,
            ]);


            // $client = \Systha\Jwellery\Domains\Auth\Models\Client::find($this->client->id);
            // $client->sendMessage($this->vendor,
            //     implode('<br/>', [
            //     "New order received",
            //     "<a href='#' class='order' data-order='$order->id'>Go To Order</a>",
            //     // "<a href='/#/order/$order->id'>Go To $order->order_no</a>",
            //     // $clientName = "Name : $client->fname $client->lname",
            //     // $addr = "Address : $shipping->add1",
            //     // $addr1 = "$shipping->city, $shipping->state - $shipping->zip",
            // ]), $conversation->id, "New Order Received");


            \Cart::instance($request->guest_token)->restore($request->guest_token);

            // $email_template = "Ecommerce::mail.order_invoice_mail";
            // // $mail_from =  $order->vendor->email;
            // $vendor = Vendor::find($order->vendor_id);
            // $mail_from = $vendor->contact->email;

            // if ($request->email_template) {
            //     $email_template = $this->template->template_location . "::" . $request->email_template;
            // }
            // $enc_string = $client->email . '|' . explode('#', $order->order_no)[1] . '|' . $request->zip;
            // $tracking_url_encoded = base64_encode($enc_string);


            // $host = "https://www.".$this->host;

            // //email to client
            // $a=$this->sendEmail(new ClientOrderMail($order, $this->invoice, $email_template, $tracking_url_encoded,$client->email,"Thank you for shopping with us.", $host) , $client->email);

            // // email to vendor
            // $this->sendEmail(new ClientOrderMail($order, $this->invoice, $email_template, $tracking_url_encoded,$mail_from,"Order Placed", $host) , $mail_from);


            DB::commit();

            return response([
                // 'conversations'=>$conversation,
                // "order_items"=>$formattedItems,
                "order"=>$order,
                "message"=>"Order success"
            ],200);
        } catch (\Exception $e) {
            return response(['message' => $e->getMessage()." line: ".$e->getLine()], 422);
            DB::rollBack();
        }
    }
    /**
     * Store new client of not logged in of does not exist
     *
     * @param [type] $request
     * @return void
     */
    public function saveCurrencyDenoIn($deno, $order, $contact){
        foreach ($deno as $key => $value) {
            $order->deno()->create([
                "deno_money" => $key,
                "count" => $value,
                // "is_pos"=>1,
                "staff_id" => $contact->id,
            ]);
        }
    }
    public function saveCurrencyDenoOut($deno_out, $order, $contact){
        foreach ($deno_out as $key => $value) {
            $order->deno()->create([
                "deno_money" => $key,
                "count" => $value,
                "deno_in"=>0,
                "staff_id" => $contact->id,
            ]);
        }
    }
    public function createClient($request)
    {
        // $client = null;
        if($request->email){
            $fname = "";
            $lname = "";
            $name = explode(" ",$request->full_name);
            if(sizeof($name)>2){
                $fname = $name[0];
                array_shift($name);
                $lname = implode(" ",$name);
            }
            else if(sizeof($name) == 2){
                $fname = $name[0];
                $lname = $name[1];
            }else{
                $fname = $request->full_name;
                $lname = "";
            }
            $client = Client::where('email', $request->email)->where('is_deleted', 0)->first();
            if($client){
                return $client;
            }else{
                $client = Client::create([
                    'fname' => $fname,
                    'lname' => $lname,
                    'email' => $request->email,
                    'phone_no' => "",
                    'is_active' => 1,
                    'state' => 'publish',
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                $client->contact()->create([
                    'fname' => $fname,
                    'lname' => $lname,
                    "email"=>$request->email,
                    'mobile_no' => "",
                    'mobile_no' => "",
                ]);
                $client->address()->create([
                    'add1' => $request->add1??'',
                    'add2' => $request->add2 ?? '',
                    'city' => $request->city ??'',
                    'state' => $request->state??'',
                    'zip' => $request->zip??'',
                    'country' => $request->country??'',
                    'country_code' => $request->country_code??'',
                    'lon' => $request->lng??'',
                    'lat' => $request->lat??'',
                ]);
                return $client;
            }
        }else{
            $email = rand()."@gmail.com";
            $client = Client::create([
                'fname' => 'pos',
                'lname' => 'pos',
                'email' => $email,
                'phone_no' => "",
                'is_active' => 1,
                'state' => 'publish',
                'created_at' => date('Y-m-d H:i:s')
            ]);
            $client->contact()->create([
                "email"=>$email,
                'mobile_no' => "",
                'mobile_no' => "",
            ]);
            $client->address()->create([
                'add1' => $request->add1??'',
                'add2' => $request->add2 ?? '',
                'city' => $request->city ??'',
                'state' => $request->state??'',
                'zip' => $request->zip??'',
                'country' => $request->country??'',
                'country_code' => $request->country_code??'',
                'lon' => $request->lng??'',
                'lat' => $request->lat??'',
            ]);
            return $client;
        }
        return $client;
    }


    /**
     * Create or update client contact information
     *
     * @param [type] $client
     * @param [type] $request
     * @return void
     */
    public function storeClientContact($client, $request)
    {
        if($client->contact){
            $client->contact()->update([
                "email"=>$request->email,
                'mobile_no' => $request->phone_no,
                'mobile_no' => $request->phone_no,
            ]);
        }else {
            $client->contact()->create([
                "email"=>$request->email,
                'mobile_no' => $request->phone_no,
                'mobile_no' => $request->phone_no,
            ]);
        }


        // $client->contact()->update([
        //     "email"=>$request->email,
        //     'mobile_no' => $request->phone_no,
        //     'mobile_no' => $request->phone_no,
        // ])
        // if(!$contact){
        //     $data = [
        //         'mobile_no' => $request->phone_no,
        //         'email' => $request->email,
        //         // 'password' => Hash::make($request->password),
        //     ];
        //     $client->contact()->create($data);
        //     // $client->contact()->create(array_merge($data));
        // }
    }


    /**
     * Create or update Client address info
     *
     * @param [type] $client
     * @param [type] $request
     * @return void
     */
    public function storeClientAddress($client, $request)
    {
        $data = [
            'add1' => $request->add1??'',
            'add2' => $request->add2 ?? '',
            'city' => $request->city ??'',
            'state' => $request->state??'',
            'zip' => $request->zip??'',
            'country' => $request->country??'',
            'country_code' => $request->country_code??'',
            'lon' => $request->lng??'',
            'lat' => $request->lat??'',
        ];
        $address = $client->address;
        if ($address) {
            $client->address()->update(
                array_merge($data, ['useru_id' => Auth::id()])
            );
        } else {
            $client->address()->create(array_merge($data, ['userc_id' => Auth::id()]));
        }
    }

    /**
     * Create new payment profile for client
     *
     * @param [type] $client
     * @param [type] $request
     * @return void
     */
    public function createClientPaymentProfile($client, $request)
    {
        dd($client, $request->all());
    }



    public function createNewOrder($request, $shipping, $vendor_id = NULL)
    {
        // header('Access-Control-Allow-Origin:*');
        \Cart::instance($request->guest_token)->restore($request->guest_token);
        \Cart::store($request->guest_token);

        $cart = \Cart::instance($request->guest_token)->content()->toArray();

        $sub_total = implode("", explode(",",\Cart::subtotal()));
        $cartTotal = implode("", explode(",",\Cart::total()));
        $total_amount = $cartTotal -  $request->discount_amount??0;

        $order = Order::create([
            'table_name' => 'orders',
            'location_id' => $request->location_id ?: NULL,
            'order_no' => $this->orderNo(),
            'order_status' => 'confirmed',
            'shipping_status' => '',
            "is_pos" =>1,
            'client_id' => $this->client ? $this->client->id : NULL,
            'vendor_id' => $vendor_id ?: NULL,
            'user_id' => $this->client ? $this->client->user_id : NULL,
            'shipping_addr_id' => $shipping ? $shipping->id:null,
            // 'billing_addr_id' => $billing ? $billing->id : $shipping->id,
            'extra_note' => $request->extra_note ? $request->extra_note : '',
            'userc_id' => Auth::id() ?: NULL,
            'created_at' => date('Y-m-d H:i:s'),
            'amount' => $sub_total,
            'discount_amount' => $request->discount_amount??0,
            'total_amount' => $total_amount,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $itemDiscount = 0;
        if($request->discount_amount){
            $itemDiscount = number_format($request->discount_amount / count($cart), 2);
            $order->discount()->create([
                "code" => $request->discount_code,
                "amount" => $request->discount_amount,
            ]);
        }
        foreach(\Cart::content()->toArray() as $key => $inv) {
        
                $inventory = Inventory::find($inv['id']);
           
                $formattedItem = [
                    'vendor_id' => $vendor_id,
                    'inventory_id' => $inventory->id,
                    'quantity' => $inv['qty'],
                    'item_price' => $inventory->amount,
                    'amount' => $inventory->amount,
                    'discount_amount' => $itemDiscount,
                    'offer_code' => $request->discount_code,
              
                ];
         
                $order->items()->create($formattedItem);

        }
  
        return $order;
    }

    public function checkInventory(Inventory $inventory)
    {
        dd($inventory);
    }

    public function createShipping($request)
    {
        return Address::create([
            // 'first_name' => $request->fname,
            // 'middle_name' => $request->mname ?: '',
            // 'last_name' => $request->lname ?: '',
            'add1' => $request->add1,
            'add2' => $request->apt ?: '',
            'city' => $request->city,
            'state' => $request->state,
            'zip' => $request->zip,
            'lat' => $request->lat ?: '',
            'lon' => $request->lng ?: '',
            'country' => $request->country ?: '',
            'country_code' => $request->country_code ?: '',
            "address_type" => "shipping_billing"
        ]);
    }

    public function createBilling($request)
    {
        return Address::create([
            'table' => 'clients',
            'table_id' => $this->client->id,
            'first_name' => $request->bill_fname,
            'middle_name' => $request->bill_mname ?: '',
            'last_name' => $request->bill_lname ?: '',
            'city' => $request->bill_city,
            'state' => $request->bill_state,
            'zip' => $request->bill_zip,
            'add1' => $request->bill_add1,
            'add2' => $request->bill_apt ?: '',
            'country' => $request->country ?: '',
            'country_code' => $request->country_code ?: '',
            "address_type" => "shipping_billing"
        ]);
    }

    public function invoiceNo()
    {
        $inv = InvoiceHead::where('is_deleted', 0)->orderByDesc('created_at')->first();
        if (!$inv) {
            $iterate = 1;
        } else {
            $iterate = (int)str_replace('#INV-', "", $inv->invoice_no) + 1;
        }
        return "#INV-" . str_pad($iterate, 5, 0, STR_PAD_LEFT);
    }

    public function makeOrderInvoice($order)
    {
        $invoice = InvoiceHead::create([
            'table_name' => 'orders',
            'table_id' => $order->id,
            'client_id' => $order->client_id,
            'invoice_no' => $this->invoiceNo(),
            'vendor_id' => $order->vendor_id,
            'amount' => $order->total_amount,
            'created_at' => date('Y-m-d H:i:s'),
            'userc_id' => Auth::id() ?: NULL
        ]);

        foreach ($order->items as $key => $item) {
            $invoice->items()->create([
                'vendor_id' => $invoice->vendor_id,
                'quantity' => $item->quantity,
                'amount' => $item->amount,
                'created_at' => $invoice->created_at,
                'userc_id' => $invoice->userc_id,
            ]);
        }

        return $invoice;
    }



  
    public function addOrderTax($request, $order, $taxAmount){
        $ordertax = null;
        // header('Access-Control-Allow-Origin:*');
        if($request->state){
            // dd("here");
            $tax = StateTax::where(['state'=>$request->state, 'is_deleted'=>0])->first();
            // dd($taxAmount);
            if($tax){
                $data = [
                    'type' => $tax->tax_type,
                    'tax_value' => $tax->tax_value,
                    'tax_code' => "State Tax - ".$request->state,
                    'applied_amount' => $taxAmount,
                    'order_id' => $order->id,
                ];
                $ordertax = OrderTax::create($data);
            }else{
                $tax = $this->vendor->salesTax;
                if($tax){
                    $data = [
                        'type' => $tax->type,
                        'tax_value' => $tax->value,
                        'tax_code' => "sales_tax",
                        'applied_amount' => $taxAmount,
                        'order_id' => $order->id,
                    ];
                    $ordertax = OrderTax::updateOrCreate($data);
                }
            }
        }else{
            $tax = $this->vendor->salesTax;
            if($tax){
                $data = [
                    'type' => $tax->type,
                    'tax_value' => $tax->value,
                    'tax_code' => "sales_tax",
                    'applied_amount' => $taxAmount,
                    'order_id' => $order->id,
                ];
                $ordertax = OrderTax::updateOrCreate($data);
            }
        }

        return $ordertax;
    }
    // public function addOrderTax($order, $taxAmount)
    // {
    //     $tax = $this->vendor->salesTax;
    //     $data = [
    //         'type' => $tax->type??'',
    //         'tax_value' => $tax->value??'',
    //         'tax_code' => "sales_tax",
    //         'applied_amount' => $taxAmount??0
    //     ];
    //     OrderTax::updateOrCreate(['order_id' => $order->id], $data);
    //     // return $ordertax;
    // }



    /**
     * Send SMSs
     *
     */
    public function sendOrderSms($request, $order)
    {
        $request->request->add(['phone_number' => $request->phone_no]);

        $template = EmailTemplate::where('code', 'order_notification')
            ->where('is_deleted', 0)
            ->orderByDesc('updated_at')
            ->first();
        $message = (new OrderMapper($order))->mapper($template);
        $this->validate($request, [
            "phone_number" => "required"
        ]);

        if (default_company('send_order_sms') && default_company('send_order_sms') !== "true") {
            return response()->json(['message' => 'Send sms feature has been turned off'], 401);
        }

        $sms = new SMSSender(default_company('sms_sid'), default_company('sms_auth_token'));
        $response = $sms->sendSms(
            $request->phone_number,
            default_company('sms_phone_number'),
            $message
        );
        $res = json_decode($response, true);
        if ($res['status'] === 400 || $res['status'] === 500 || $res['status'] === 401) {
            SmsLog::create([
                "user_id" => Auth::id(),
                "is_sent" => 0,
                "error" => $res['message'],
                "userc_id" => Auth::id(),
                "phone_number" => $request->phone_number,
                "table_id" => $order->id,
                "table_name" => 'orders',
                "created_at" => now()
            ]);
            return $res['message'];
        }
        return SmsLog::create([
            "user_id" => Auth::id(),
            "is_sent" => 1,
            "userc_id" => Auth::id(),
            "message" => $res['body'],
            "phone_number" => $request->phone_number,
            "table_id" => $order->id,
            "table_name" => 'orders',
            "created_at" => now()
        ]);
    }

    public function sendNotificationAlt(Order $order)
    {
        NotifyFactory::notify($order, new OrderMapper($order), [
            'url' => 'admin/order/detail/' . $order->id,
            'code' => 'order_notification'
        ]);
    }




    public function makePayment(Request $request, Order $order)
    {
        // DB::beginTransaction();
        // try {
        $total_amount = $order->total_amount;

        $status = 'confirmed';
        $order->update(['order_status' => $status, 'total_amount' => $total_amount]);

        // dd($request->check_payment);
        if ($request->check_payment == 2) {
            $paymentData = $this->mapPaymentData($request, $order);
            if ($request->gateway == 'square') {
                $paymentDetails = $this->withClient($this->client)->withRequest($request)->initSquarePayment($paymentData);
                $newpayment = $this->storePaymentBySquare($request, $paymentDetails, $order);
            } elseif ($request->gateway == 'authourize') {
                $paymentDetails = $this->withClient($this->client)->withRequest($request)->initPayment($paymentData);
                $newpayment = $this->storePayment($request, $paymentDetails, $order);
            } elseif ($request->gateway == 'stripe') {
                $paymentDetails = $this->withClient($this->client)->withRequest($request)->initStripePayment($paymentData);
                $newpayment = $this->storePaymentByStripe($request, $paymentDetails, $order);
                 // save transaction
                //  Transaction::create([
                //     "transaction_type" => "payment",
                //     "client_type" => $this->client->client_type == 1?'store':'client',
                //     "vendor_id" => $this->vendor->id,
                //     "store_id" => $this->client->client_type==1? $this->client->id:null,
                //     "client_id" => $this->client->client_type==1? null : $this->client->id,
                //     "order_id" => $order->id,
                //     "invoice_id" => $this->invoice->id,
                //     "amount" => $order->total_amount,
                //     "payment_id" => $newpayment->id,
                //     "description" => $order->order_no. " invoice paid",
                //     "created_at" => now(),
                // ]);
            } elseif ($request->gateway == 'paypal') {
                $paymentDetails = $this->withClient($this->client)->withRequest($request)->initPaypalPayment($paymentData);
                $newpayment = $this->storePaymentByPaypal($request, $paymentDetails, $order);
            } else {
                $paymentData = $this->mapPaymentData($request, $order);
                $newpayment = $this->storePaymentByCash($request, $paymentData, $order);
            }
        } else {
            $paymentData = $this->mapPaymentData($request, $order);
            $newpayment = $this->storePaymentByCash($request, $paymentData, $order);
        }

        //     DB::commit();
        //     return response()->json([
        //         'data' => $order,
        //         'message' => 'Appointment Status changed Successfully.'
        //     ]);
        // } catch (\Exception $e) {
        //     DB::rollBack();
        //     return response(["message" => $e->getMessage(), "line" => $e->getLine(), "file" => $e->getFile()], 500);
        // }
    }



    /**
     * Maps Data According to Payment Geteway
     *
     * @param Request $request
     * @param [type] $order
     * @return array
     */
    protected function mapPaymentData(Request $request, $order): array
    {
        /*
        * Request Sanitization
        *
        * Comment by Nabin Sapkota
        * this piece of code is only for current frontend.
        * You should always name your input fields in your frontend template accordingly.
        *
        */
        // if (!$request->code) {
        //     $request->request->add(['code' => $request->security_code]);
        // };
        // if (!$request->expy) {
        //     $request->request->add(['expy' => "20" . explode('/', $request->exp_date)[1]]);
        // };
        // if (!$request->expm) {
        //     $request->request->add(['expm' => explode('/', $request->exp_date)[0]]);
        // };
        // if (!$request->name_per_card) {
        //     $request->request->add(['name_per_card' => $order->client->fullName]);
        // };
        /**
         * End of Request Sanitization
         */

        return array_merge(
            [
                "first_name" => $order->client->fname,
                "last_name" => $order->client->lname,
                "email" => $order->client->email,
                "gateway" => $request->gateway ?: '-',
                "nonce" => $request->nonce ?: '-',
                "stripeToken" => $request->stripeToken ?: '-',
                "country" => $request->country??'',
                'name_per_card' =>  $request->fname." ".$request->lname,
                // "amount" => NumberHelper::amount_format($order->amount),
                "amount" => $order->total_amount,
                "inv_number" => $order->order_no,
                "des" => "Order Made Successfully",
                "vendor" => $order->vendor,
            ],
            ["card" => str_replace(" ", "", $request->card ?: $request->card_num)],
            $request->only([
                'code', 'expy', 'expm', 'zip', 'email', 'name_per_card'
            ])
        );
    }



    /**
     * Store Payment Details
     *
     * @param Request $request
     * @param [type] $paymentDetails
     * @param Order $order
     * @return Payment
     */
    protected function storePaymentByCash(Request $request, $paymentData, Order $order)
    {
        $contact = auth('contact')->setToken($request->access_token)->userOrFail();
        $dailyDenomination = DailyCashDenomination::where([
            "contact_id" => $contact->id,
            "is_closed" =>0,
            "deno_date" => date('Y-m-d')
        ])->first();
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
            'billing_zip_code' => $request->delivery_zip,
            'card_last_name' => "-",
            'amount' => $order->amount,
            'userc_id' => Auth::id() ??'',
            'ref_no' => "-",
            'invoice_id' => $invoice_id,
            'staff_id' => $contact->id,
            'daily_denomination_id' => $dailyDenomination ? $dailyDenomination->id:null,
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

    /**
     * Store Payment Details
     *
     * @param Request $request
     * @param [type] $paymentDetails
     * @param Order $order
     * @return Payment
     */
    protected function storePaymentBySquare(Request $request, SquarePaymentDetails $paymentDetails, mixed $order): mixed
    {
        $month = $paymentDetails->getCardDetails()->getCard()->getExpMonth();
        $paymentData = [
            // 'order_id' => $order->id,
            'table_id' => $order->id,
            'table_name' => 'orders',
            'payment_type' => $paymentDetails->getCardDetails()->getCard()->getCardBrand(),
            'gateway' => "Square",
            'cr_last4' => $paymentDetails->getCardDetails()->getCard()->getLast4(),
            'cr_exp_month' => $month,
            'cr_exp_year' => $request['expm'],
            'transaction_id' => $paymentDetails->getId(),
            'billing_zip_code' => $request->delivery_zip,
            'card_last_name' => $request->name_per_card ?: $this->name_per_card,
            'amount' => $paymentDetails->getAmountMoney()->getAmount() / 100,
            'ref_no' => $paymentDetails->getId(),
            // 'userc_id' => Auth::id()
        ];
        return Payment::create($paymentData);
    }

    /**
     * Store Payment Details
     *
     * @param Request $request
     * @param [type] $paymentDetails
     * @param Order $order
     * @return Payment
     */
    public function storePaymentByStripe(Request $request, mixed $paymentDetails, mixed $order): mixed
    {
        $contact = auth('contact')->setToken($request->access_token)->userOrFail();
        $dailyDenomination = DailyCashDenomination::where([
            "contact_id" => $contact->id,
            "is_closed" =>0,
            "deno_date" => date('Y-m-d')
        ])->first();
        $month = $paymentDetails['payment_method_details']['card']['exp_month'];
        $month = $month < 10 ? "0$month" : $month;
        $paymentData = [
            'order_id' => $order->id,
            'table_id' => $order->id,
            'table_name' => 'orders',
            'payment_type' => $paymentDetails['payment_method_details']['card']['brand'],
            'gateway' => "Stripe",
            'cr_last4' => $paymentDetails['payment_method_details']['card']['last4'],
            'cr_exp_month' => $month,
            'cr_exp_year' => $request['expm'],
            'transaction_id' => $paymentDetails['id'],
            'billing_zip_code' => $request->delivery_zip,
            'card_last_name' => $request->name_per_card ?? $request->lname,
            'amount' => $paymentDetails['amount'] / 100,
            'ref_no' => $paymentDetails['id'],
            "staff_id" => $contact->id,
            "daily_denomination_id" => $dailyDenomination->id,
            // 'userc_id' => Auth::id()
        ];
        return Payment::create($paymentData);
    }

    /**
     * Store Payment Details
     *
     * @param Request $request
     * @param [type] $paymentDetails
     * @param Order $order
     * @return Payment
     */
    protected function storePaymentByPaypal(Request $request, mixed $paymentDetails, mixed $order): mixed
    {
        $cnum = explode('x', $paymentDetails['data']['credit_card']['number']);
        $card_num = $cnum[array_key_last($cnum)];
        $month = $paymentDetails['data']['credit_card']['expire_month'];
        $month = $month < 10 ? "0$month" : $month;
        $paymentData = [
            // 'order_id' => $order->id,
            'table_id' => $order->id,
            'table_name' => 'orders',
            'payment_type' => $paymentDetails['data']['credit_card']['type'],
            'gateway' => "Paypal",
            'cr_last4' => $card_num,
            'cr_exp_month' => $month,
            'cr_exp_year' => $paymentDetails['data']['credit_card']['expire_year'],
            'transaction_id' => $paymentDetails['data']['id'],
            'billing_zip_code' => $request->delivery_zip,
            'card_last_name' => $request->name_per_card ?: $this->name_per_card,
            'amount' => $paymentDetails['data']['amount']['total'],
            'ref_no' => $paymentDetails['data']['id'],
            // 'userc_id' => Auth::id()
        ];
        return Payment::create($paymentData);
    }

    public function makeSignature(Request $request, Order $order, $type)
    {
        $agent = new Agent();
        $signature = new SignatureLog();
        $signature->signature = $request->signature;
        if ($type === "pickup") {
            $signature->type = "Pickup";
            $message = "Pickup Signature signed Successfully";
        } else {
            $signature->type = "Delivery";
            $message = "Delivery Signature signed Successfully";
        }
        $signature->order_id = $order->id;
        $signature->fingerprint = request()->fingerprint();
        $signature->ip = request()->ip();
        $signature->operating_system = $agent->platform();
        $signature->browser = $agent->browser();
        $signature->device = $agent->device();
        $signature->signature_by = $request->signature_by;
        $signature->userc_id = null;
        $signature->save();

        if ($type === "pickup") {
            $order->order_status = "picked_up";
            $order->update();
            \Systha\Jwellery\Domains\Shared\Support\NotifyFactory::notify($order, new OrderMapper($order), [
                'url' => 'admin/order/detail/' . $order->id,
                'code' => 'order_pickup'
            ]);
        } else {
            $order->order_status = "delivered";
            $order->update();
            \Systha\Jwellery\Domains\Shared\Support\NotifyFactory::notify($order, new OrderMapper($order), [
                'url' => 'admin/order/detail/' . $order->id,
                'code' => 'order_delivery'
            ]);
        }

        return response()->json([
            "message" => $message,
            "data" => $signature
        ]);
    }


    // review Mail
    public function reviewMail(Order $order)
    {
        $email_temp = EmailTemplate::where('code', 'review_mail')->first();
        if (!$email_temp) return response([
            'error' => 'Email Template not found!'
        ], 500);
        $logo = '<img src="' . URL::to('/') . '/admin/companylogo" style="width: 120px;" class="main-logo">';
        $email_temp->temp_html = str_replace("{" . 'logo' . "}", $logo, $email_temp->temp_html);

        $link = '';

        foreach ($order->items as $key =>  $item) {
            $url = URL::to("/Ecommerce/products/review/" . $order->id . "/" . $item->id);
            $link .= '<a href="' . $url . '">Link ' . ($key + 1) . '</a> &nbsp;';
        }

        $template = [
            'body' => $this->customTemplateRenderer(
                $this->clientFieldMapper($order->client, $link),
                $email_temp->temp_html
            ),
            'subject' => $email_temp->subject ?? '',
        ];
        $t = $order->client->contact ? $order->client->contact->email : $order->client->email;
        $data = [
            'message' => $template['body'],
            'to' => $t,
            'subject' => $template['subject'],
            'table' => 'reviews',
            'table_id' => $order->id
        ];
        $mail_id = $this->queuePendingEmail($data);
        if ($mail_id) {
            return response([
                'message' => 'Queued email to pending client'
            ], 200);
        } else {
            return response([
                'message' => $mail_id
            ], 500);
        }
    }

    protected function queuePendingEmail($data)
    {
        $to = [];
        array_push($to, $data['to']);
        $mail = new OnlineMail();
        $mail->table = $data['table'];
        $mail->table_id = $data['table_id'];
        $mail->user_id = $this->vendor->id;
        $mail->from_email = $this->vendor->email;
        $mail->from_name = $this->vendor->name;
        $mail->to_email = json_encode($to);
        $mail->subject = $data['subject'];
        $mail->body = $data['message'];
        $mail->html_body = $data['message'];
        $mail->mail_folder = 'queued';
        $mail->is_active = 1;
        $mail->message_date = now();
        $mail->save();
        return $mail;
    }


    public function getLoyaltyPointRate()
    {
        $maintenance = Maintenance::where(['code' => 'loyalty_point_rate', 'is_deleted' => 0])->first();
        if (!$maintenance) return 0.01;
        if ($maintenance->is_numeric_value) {
            return $maintenance->numeric_value;
        }
        return floatval($maintenance->string_value);
    }


    // for shipping

    /**
     * Send API request to USPS shipping API
     *
     * @return void
     */
    public function queueForShipment($request, $order, $shipping, $vendor)
    {
        $destination_address = $this->makeDestinationAddressForShipping($shipping);
        // if (!isset($destination_address['error'])) {
        $origin_address = $this->makeOriginAddressForShipping($order, $vendor);
        $price_array = $this->getShippingRates($order, $origin_address, $destination_address);
        $set_shipping_price = $this->setRatesOnDatabase($order, $price_array);
        $labels = $this->generateShippingLabels($order, $destination_address, $origin_address);
        // }
        // $shippings = $this->createShipping($order, $destination_address, $origin_address, $labels);
        // return $shippings;
    }


    /**
     * Make destination address using USPS standard
     *
     * @param object $shipping
     * @return array
     */
    public function makeDestinationAddressForShipping($shipping)
    {
        $data = [
            'Apartment' => $shipping->add2,
            'Address' => $shipping->add1,
            'City' => $shipping->city,
            'State' => $shipping->state,
            'Zip' => $shipping->zip,
        ];
        $destination = new SysthaUsps();
        $return_add = $destination->validate($data);
        return $return_add;
    }

    /**
     * Make Origin address using USPS standards
     *
     * @param object $order
     * @param object $vendor
     * @return void
     */
    public function makeOriginAddressForShipping($order, $vendor)
    {
        if ($order->location_id) {
            $location = VendorClientLocation::find($order->location_id);
        } else {
            $location = $vendor->locations()->latest()->first();
        }

        $data = [
            'Apartment' => $location->add1,
            'Address' => $location->add2,
            'City' => $location->city,
            'State' => $location->state,
            'Zip' => $location->zip,
        ];
        $origin = new SysthaUsps();
        $return_add = $origin->validate($data);
        return $return_add;
    }

    // public function getShippingRates($order, $origin_address, $destination_address)
    // {
    //     $shipment = new Shipment;
    //     $shipment
    //         ->setFromIsResidential(false)
    //         ->setFromStateProvinceCode($origin_address['address']['State'])
    //         ->setFromPostalCode($origin_address['address']['Zip5'])
    //         ->setFromCountryCode('US')
    //         ->setToIsResidential(true)
    //         ->setToPostalCode($destination_address['address']['Zip5'])
    //         ->setToCountryCode('US');

    //     foreach ($order->items as $key => $item) {
    //         $weight_kg = floatval($item->inventory->product->weight);
    //         $wt_in_pounds = $weight_kg * 2.205;
    //         $pounds = floor($wt_in_pounds);
    //         $ounces = $wt_in_pounds - $pounds;
    //         array_push($pkg_array, [
    //             'pounds' => $pounds,
    //             'ounces' => $ounces,
    //             'origin' => $origin_address['address']['Zip5'],
    //             'destination' => $destination_address['address']['Zip5'],
    //         ]);
    //         $package = new Package;
    //         $package
    //             ->setLength(0)
    //             ->setWidth(0)
    //             ->setHeight(0)
    //             ->setWeight($pounds);

    //         $shipment->addPackage($package);
    //     }

    //     $usps = new Rate([
    //         'prod'     => true,
    //         'username' => '180SYSTH7577',
    //         'password' => '032JC55HT400',
    //         'shipment' => $shipment,
    //         'approvedCodes'  => [
    //             '1', // 1-3 business days
    //             '4', // 2-8 business days
    //         ],
    //     ]);
    //     // $rate = new Usps();
    //     // $rate->getRate($pkg_array);
    //     return $usps;
    // }


    /**
     * Get shipping price for all items on order
     *
     * @param object $order
     * @param object $origin_address
     * @param object $destination_address
     * @return array
     */
    public function getShippingRates($order, $origin_address, $destination_address)
    {
        $rates = new SysthaUsps();
        $pkg_array = [];
        foreach ($order->items as $item) {
            $weight_kg = $item->inventory->product->weight;
            $conv_wt = $weight_kg * 2.205;
            $pounds = floor($conv_wt);
            $ounces = $conv_wt - $pounds;
            array_push($pkg_array, [
                'pounds' => $pounds,
                'ounces' => $ounces,
                'origin' => $origin_address['address']['Zip5'],
                'destination' => $destination_address['address']['Zip5'],
            ]);
        }
        return $rates->getPkgRate($pkg_array);
    }


    public function setRatesOnDatabase($order, $prices)
    {
        foreach ($order->items as $key => $item) {
            $item->shipping_cost_cents = $prices[$key]['Price'];
            $item->update();
        }
    }

    /**
     * Generate Shipping Label and tracking number
     *
     * @param object $order
     * @param array $destination_address
     * @param array $origin_address
     * @return void
     */
    public function generateShippingLabels($order, $destination_address, $origin_address)
    {
        $labels = new SysthaUsps();
        $from = [
            'fname' => 'Suman',
            'lname' => 'Thapa',
            'company' => 'Systha Tech LLC',
            'add2' => $origin_address['address']['Address2'],
            'city' => $origin_address['address']['City'],
            'state' => $origin_address['address']['State'],
            'zip' => $origin_address['address']['Zip5'],
        ];
        $to = [
            'name' => $order->client->fullName,
            'add2' => $destination_address['address']['Address2'],
            'city' => $destination_address['address']['City'],
            'state' => $destination_address['address']['State'],
            'zip' => $destination_address['address']['Zip5'],
            'apt' => $destination_address['address']['Address1'],
        ];
        $response_array = [];
        foreach ($order->items as $key => $item) {
            $weight_kg = $item->inventory->product->weight;
            $ounces = $weight_kg * 35.274;
            $label = $labels->createOpenLabel($from, $to, $ounces);
            $shipping = $this->storeShipping($order, $item, $origin_address, $destination_address, $label);
            array_push($response_array, $shipping);
        }
        return $response_array;
    }

    public function storeShipping($order, $item, $origin_address, $destination_address, $label)
    {
        $shipped_in_group = 0;
        $shipped_single = 0;
        if ($order->items()->count() > 1) {
            $shipped_in_group = 1;
            $shipped_single = 1;
        }
        $shipping = Shipping::create([
            'vendor_id' => $order->vendor_id ?: NULL,
            'client_id' => $order->client_id ?: NULL,
            'order_item_id' => $item->id,
            'tracking_no' => $label['tracking_no'],
            'tracking_url' => 'https://tools.usps.com/go/TrackConfirmAction_input',
            'item_weight' => $item->inventory->product->weight,
            'shipping_cost' => $item->shipping_cost_cents,
            'order_no' => $order->order_no,
            'shipping_provider' => $item->inventory->product->shipping_method ?: 'USPS',
            'status' => 'shipped',
            'shipped_by' => Auth::id() ?: NULL,
            'shipped_in_group' => $shipped_in_group,
            'shipped_single' => $shipped_single,
            'created_at' => date('Y-m-d H:i:s'),
            'userc_id' => Auth::id() ?: NULL
        ]);

        $shipping->origin()->create([
            'address1' => $origin_address['address']['Address1'],
            'address2' => $origin_address['address']['Address2'],
            'city' => $origin_address['address']['City'],
            'state' => $origin_address['address']['State'],
            'zip5' => $origin_address['address']['Zip5'],
            'zip4' => $origin_address['address']['Zip4'],
        ]);
        $shipping->destination()->create([
            'address1' => $destination_address['address']['Address1'],
            'address2' => $destination_address['address']['Address2'],
            'city' => $destination_address['address']['City'],
            'state' => $destination_address['address']['State'],
            'zip5' => $destination_address['address']['Zip5'],
            'zip4' => $destination_address['address']['Zip4'],
        ]);

        return $shipping;
    }

    public function sendEmail($mailable, $toEmail) {
        // $t = $mailable->order->client->contact ? $mailable->order->client->contact->email : $mailable->order->client->email;
        $t = $toEmail;
        // $mailable = new VendorOrderCreatedMail($order);
        $vendor_email = $toEmail;

        $data = [
            'message' => $mailable->render(),
            'to' =>  $vendor_email,
            'subject' => $mailable->subject,
            'table' => 'orders',
            'table_id' => $mailable->order->id
        ];



        // $mail_id = $this->makeOnlineMailLog($data);
        // $vendor->update([
        //     'no_of_email' => $vendor->no_of_email?$vendor->no_of_email+1:1
        // ]);
        $mail_id = $this->queuePendingOrderEmail($data);

        $try_email =  $this->sendOnlineMail($t, [], $data['message'], $mailable->subject, $mail_id);

        if($try_email){
            return response([
                'message' => 'Email sent successfully',
                // 'vendor' => $vendor
            ]);
        }else{
            return response([
                'message' => 'Error'
            ], 500);
        }

    }
    protected function queuePendingOrderEmail($data)
    {
        // dd($data);
        $to = [];
        array_push($to, $data['to']);
        $mail = new OnlineMail();
        $mail->table = $data['table'];
        $mail->table_id = $data['table_id'];
        $mail->user_id = $this->vendor->id;
        $mail->from_email = $this->vendor->email;
        $mail->from_name = $this->vendor->name;
        $mail->to_email = json_encode($to);
        $mail->subject = $data['subject'];
        $mail->body = $data['message'];
        $mail->html_body = $data['message'];
        $mail->mail_folder = 'queued';
        $mail->is_active = 1;
        $mail->message_date = now();
        $mail->save();
        return $mail;
    }
    protected function sendOnlineMail($to, $cc, $message, $subject, $mail){

        // $emailSetup = getDefault('email_setup');
        $emailSetup = VendorDefault::where(['is_deleted'=>0,'property'=>'email_setup','vendor_id'=>$this->vendor->id])->first();
        $emailSetupValue = $emailSetup->value;
        $data = explode(":", $emailSetupValue);


        // header('Access-Control-Allow-Origin:*');
        // dd(getDefault('company_email'),$data);
        if(count($data) > 3){
            $configurations['to'] = $to;
            $configurations['cc'] = $cc;
            $configurations['smtp_port'] = $data[1];
            $configurations['subject'] = $subject;
            $configurations['content_message'] = $message;
            $configurations['id'] = $mail->id;
            $configurations['smtp_host'] =   $data[0];
            $configurations['smtp_username'] = $data[2];
            $configurations['smtp_password'] = \Illuminate\Support\Facades\Crypt::encryptString($data[3]);
            if(isset($data[4])){
                $configurations['smtp_encryption'] = $data[4];
            }

            $configurations['from_name'] = isset($data[5])?$data[5]:$data[2];
            $configurations['from_email'] = $data[2];
            // header('Access-Control-Allow-Origin:*');
            // dd($configurations);

            try{
                // $t = app()->makeWith('sendOnlineMail.mailer', $configurations);
                $t = app()->makeWith('sendOnlineMail.mailer', $configurations);
                // $t = Mail::to($to)->send(new SendOnlineMail($subject, $message, $mail->id, $configurations));
                $mail->update([
                    'mail_folder' => 'SENT',
                    'is_active' => 0
                ]);
                return $t;
            }catch(\Exception $e){
                return response(["error"=>$e->getMessage()],200);
                //header('Access-Control-Allow-Origin:*');
                //dd($e->getMessage(),$e->getLine(),$e->getFile());
            }
        }
    }
}
