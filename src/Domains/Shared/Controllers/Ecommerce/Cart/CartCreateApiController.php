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
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\TaxMaster;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Models\InvoiceHead;
use Systha\Jwellery\Domains\Shared\Models\InvoiceItem;
use Systha\Jwellery\Domains\Shared\Models\PendingClient;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\Jwellery\Domains\Shared\Models\MessageSystem;
use App\Traits\CratesOnSkates\PendingClientsTrait;
use Systha\Jwellery\Domains\Shared\Models\PendingClientItem;
use App\Traits\CratesOnSkates\AdditionalChargesTrait;
use Systha\Jwellery\Domains\Shared\Models\VendorPaymentCredential;
use Systha\systhaecommerce\Http\Controllers\Order\OrderStoreController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Firebase\FirebaseNotificationApiController;

class CartCreateApiController extends Controller
{
    use ComponentsTrait, AdditionalChargesTrait, PendingClientsTrait;
    protected $tipAmount;
    //get cart on checkout modal
      //new item in cart
    public function cartCreate(Request $request) {
        try {
            if(is_null($request->cart_id)) {
                $cart = PendingClient::create([
                    'vendor_id' => $request->vendor_id,
                    'location_id' => $request->location_id,
                    'pickup_date' => $request->pickup_date ?? null,
                    'pickup_time' => $request->pickup_time ?? null
                ]);
            }else{
                $cart = PendingClient::find($request->cart_id);
                $cart->vendor_id = $request->vendor_id;
                $cart->is_pos = $request->is_pos ? 1 : 0;
                $cart->location_id = $request->location_id;
                $cart->pickup_date = $request->pickup_date ?? null;
                $cart->pickup_time = $request->pickup_time ?? null;
                $cart->update();
            }

            //check old items
            $oldCart = PendingClientItem::where([
                "pending_id" => $request->cart_id,
                "menu_id" => $request->id,
            ])->first();

            if($oldCart) {
                $menuItem = FoodMenuItem::find($request->id);
                $oldCart->quantity = $request->quantity;
                $oldCart->rate = $menuItem->price;
                $oldCart->update();
                return $this->varientCreate($cart,$oldCart,$request);
            }else{
                $menuItem = FoodMenuItem::find($request->id);
                $cartItem = PendingClientItem::create([
                    'menu_id' => $request->id,
                    'pending_id' => $cart->id,
                    'quantity' => $request->quantity,
                    'rate' => $menuItem->price,
                ]);

                if(!is_null($request->varients)) {
                    return $this->varientCreate($cart,$cartItem,$request);
                }
            }
            return response(["message"=>"success", "cart_id" => $cart->id],200);
        } catch (\Throwable $th) {
            return response(['message' =>'Error'.$th->getMessage().$th->getLine()],422);
        }
    }
      //new item varient
    public function varientCreate($cart, $cartItem, Request $request){
        $oldVarients = PendingClientItemVariant::select('variant_id')->where(['pending_client_item_id'=>$cartItem->id])
        ->get()
        ->pluck('variant_id')
        ->toArray();
        if(is_null($request->varients)) {
            $newVarients = [];
        }else{
            $newVarients = array_map('intval', explode(',', $request->varients));
        }
        if(sizeof($oldVarients)>0){
            $beDeleted =[];
            foreach($oldVarients as $old) {
                if (!in_array($old, $newVarients)){
                    $beDeleted[] =  $old;
                }
            }
            if(sizeof($beDeleted)) {
                foreach($beDeleted as $item) {
                    PendingClientItemVariant::where(['variant_id'=>$item,'pending_client_item_id'=>$cartItem->id])->first()->delete();
                }
            }
        }
        if(sizeof($newVarients) > 0) {
            $beAdded = array_diff($newVarients, $oldVarients);
            if(sizeof($beAdded)) {
                foreach($beAdded as $added) {
                    $varient = VariantItem::find($added);
                    PendingClientItemVariant::create([
                        "pending_client_item_id" => $cartItem->id,
                        "item_id" => $added,
                        "variant_id" => $added,
                        "rate" => $varient->value,
                    ]);
                }
            }
        }
        return response(['message'=>'Success','cart_id'=>$cart->id],200);
    }

    public function cartList(Request $request) {
        if(is_null($request->cart_id)){
            return response(["data"=>[], "total" => [],"gateway" => null],200);
        }
        $cart = PendingClient::find($request->cart_id);
        if(!$cart){
            return response(["data"=>[], "total" => [],"gateway" => null],422);
        }
        $cart->items;
        $vendorLocation = VendorLocation::find($cart->location_id);
        $cart["location"] =  $vendorLocation;
        $tips = [5,10,15];
        if(siteSettingsValue("tips")){
            $tips =  explode(",",siteSettingsValue('tips'));
        }
        $subTotal = 0;
        $taxamount = 0;
        $tipAmount = 0;
        if($cart){
            foreach ($cart->items as $key => $cartItem) {
                $subTotal += ($cartItem->quantity * $cartItem->rate);
                if($cartItem->varients){
                    foreach ($cartItem->varients as $key => $var) {
                        $subTotal += ($cartItem->quantity * $var->rate);
                    }
                }
            }
        }
        $vendor = $cart->vendor;
        $vendor['contact']= $vendor->contact;
        $vendor['currentLocation']= $vendor->activeLocation();
        $vendor['address'] = LocationLog::where([
            "table_name" => 'vendors',
            "table_id" => $vendor->id,
        ])->orderByDesc('created_at')->first();
        $tax_percent=0;
        if($vendor->salesTax){
            $taxamount =  $this->includeVendorTax($subTotal,$vendor->id)->taxAmount;
            $tax_percent =  $vendor->salesTax->value ??0;
        }
        $sum = $subTotal +$taxamount + $cart->tips_amount;

        $serviceChargeAmount = 0;
        if($vendor->is_service_charge) {
            $serviceChargeAmount = ($vendor->service_charge_percent / 100) * $subTotal;
        }

        $gateway = VendorPaymentCredential::where([
            'vendor_id' => $cart->vendor_id,
            'is_default' => 1,
            'is_deleted' =>0
        ])->first();

        $totalSum = (double)number_format(($sum + $serviceChargeAmount),2);
        $convenience_amount = 0;
        if($gateway && $gateway->convenience_fee){
            $convenience_amount = ($gateway->convenience_fee / 100) * $totalSum;
        }
        $totalSumWithConvenienceAmount = $totalSum + $convenience_amount;
        $total = [
            "commission" => $cart->vendor->is_service_charge ?? 0,
            "service_charge_percent" => $cart->vendor->is_service_charge,
            "service_charge_amount" => (double)number_format($serviceChargeAmount,2),
            "commission_amount" => (double)number_format($serviceChargeAmount,2),
            "convenience_fee" => $gateway ? $gateway->convenience_fee : 0,
            "convenience_amount" => (double)number_format($convenience_amount,2),
            "sub_total" => (double)number_format($subTotal,2),
            "tax_percent" => $tax_percent,
            "tax_amount" => (double)number_format($taxamount,2),
            "tip_amount" => $cart->tips_amount,
            "cash_total" => (double)number_format($totalSum,2),
            "card_total" => (double)number_format($totalSumWithConvenienceAmount,2),
        ];

        $cart["tips"] = $tips;

        return response(["data"=>$cart, "total" => $total,"gateway" => $gateway],200);
    }

    public function itemDelete(Request $request) {
        try {
            $item = PendingClientItem::find($request->cart_id);
            $item->varients()->delete();
            $item->delete();
            return response(["message"=>'Deleted successfully'],200);
        } catch (\Throwable $th) {
            return response(['message'=>"Failed to delete"],422);
        }
    }
    public function itemVarientDelete(Request $request) {
        try {
            $item = PendingClientItemVariant::find($request->id);
            $item->delete();
            return response(["message"=>'Deleted successfully'],200);
        } catch (\Throwable $th) {
            return response(['message'=>"Failed to delete"],422);
        }
    }

    public function qtyUpdate(Request $request){
        try {
            $cart = PendingClientItem::find($request->cart_id);
            $cart->quantity = $request->quantity;
            $cart->update();
            return response(['message'=>'Quantity update'],200);
        } catch (\Throwable $th) {
           return response(['message'=>'Failed to update'.$th->getMessage()],422);
        }
    }

    public function getCart(Request $request){
        $cartId = $request->cart_id;
        try {
            $subTotal = 0;
            $tax = TaxMaster::where('tax_code', 'sales_tax')->where('vendor_id', $request->vendor_id)->first();
            $taxamount = 0;

            $tipAmount = 0;
            $pc = PendingClient::find($cartId);
            $carts =  $pc->posCarts;
            if($carts){
                foreach ($carts as $key => $cart) {
                    $subTotal += ($cart->qty * $cart->rate);
                    if($cart->varients){
                        foreach ($cart->varients as $key => $var) {
                            if(sizeof($var->varient)){
                                $subTotal += ($cart->qty * $var->varient[0]->value);
                            }
                        }
                    }
                }
            }
            if($tax){
                if($tax->type == 'percentage'){
                    $taxamount = $tax->value/100 * $subTotal;
                }
                else{
                    $taxamount = $tax->value;
                }
            }
            $total = $subTotal + $taxamount + $pc->tips_amount;
            return response(['data'=>$pc,'total' => $total],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed to fetch'],422);
        }
    }
    
    public function salesTax(Request $request){
        $tipsAmount = 0;
        $tax = TaxMaster::select('value')->where([
            'tax_code'=>'sales_tax',
            'vendor_id' => $request->vendor_id,
            'is_deleted' => 0,
        ])->first();
        $gateway = VendorPaymentCredential::where([
            'vendor_id' => $request->vendor_id,
            'is_default' => 1,
            'is_deleted' =>0
        ])->first();

        if($request->has('pending_client') && isset($request->pending_client)){
            $pc = PendingClient::find($request->pending_client);
            $tipsAmount = $pc->tips_amount;
        }
        return response([
            'tax'=> $tax->value, 
            "tips_amount" =>$tipsAmount,
            "gateway" => $gateway
        ],200);
    }

    public function cartCount(Request $request) {
        $user = auth()->setToken($request->access_token)->userOrFail();
        if($user->table == 'clients'){
            $cartCount  = PosCart::where('client_id',$user->id)->count();
        }else{
            $cartCount = 0;
        }
        return response(['data'=>$cartCount],200);
    }
    
    //fetch all carts
    public function cartLists(Request $request) {

        $pc = PendingClient::where('email',$request->email)->first();
        if(is_null($pc)){
            return response(['data'=>[],'total' => []],200);
        }

        $carts = PosCart::leftJoin('food_menu_items as fm','fm.id',
            'pos_carts.food_menu_item_id')
            ->select('pos_carts.*','fm.id as item_id','fm.name','fm.profile_pic','fm.price')
            ->where('pos_carts.cart_id',$pc->id)
            ->get();
        $subTotal = 0;
        $tipAmount = 0;
        if($carts){
            foreach ($carts as $key => $cart) {
                $subTotal += ($cart->qty * $cart->rate);
            }
        }
        $vendor = $pc->vendor;
        $taxamount = 0;
        $tax_percent = 0;
        if($vendor->salesTax){
            $taxamount =  $this->includeVendorTax($subTotal,$vendor->id)->taxAmount;
            $tax_percent =  $vendor->salesTax->value ??0;
        }
        $sum = $subTotal +$taxamount + $pc->tips_amount;

        $serviceChargeAmount = 0;
        if($vendor->is_service_charge) {
            $serviceChargeAmount = ($vendor->service_charge_percent / 100) * $subTotal;
        }

        // return response(["commission"=>$serviceChargeAmount],200);
        $total = [
            "commission" => $pc->vendor->is_service_charge ?? 0,
            "is_service_charge" => $pc->vendor->is_service_charge,
            "commission_amount" => $serviceChargeAmount,
            "sub_total" =>$subTotal,
            "tax_percent" => $tax_percent,
            "tax_amount" => $taxamount,
            "tip_amount" => $pc->tips_amount,
            "total" => $sum + $serviceChargeAmount,
        ];
        $locations = VendorLocation::where('start_date','>=',date('Y-m-d'))
        ->where(['vendor_id'=>$pc->vendor_id,'is_deleted'=>0])->get();
        $key = "";
        if($vendor->default_payment == 'vendor') {
            $key = $vendor->defaultPaymentCredential->val1;
        }else{
            $crd = PaymentCredential::query()->where(['is_default' => '1', 'is_deleted' => 0, 'name' => 'stripe'])->first();
            $key =  $crd->val1 ?? 'pk_test_HWXJvemu3UMjLToQMuQXdVHf00hbtPgsPF';
        }
        return response(['data'=>$carts,'total' => $total, "locations"=>$locations,"stripe_key"=>$key],200);
    }

    public function fetch(Request $request, $cartId) {

        $pc = PendingClient::find($cartId);
        if(is_null($pc)){
            return response(['data'=>[],'total' => []],200);
        }
        $carts = PosCart::leftJoin('food_menu_items as fm','fm.id',
            'pos_carts.food_menu_item_id')
            ->select('pos_carts.*','fm.id as item_id','fm.name','fm.profile_pic','fm.price')
            ->where('pos_carts.cart_id',$cartId)
            ->get();
        $subTotal = 0;
        $tax = TaxMaster::where('tax_code', 'sales_tax')->where('vendor_id', $request->vendor_id)->first();
        $taxamount = 0;

        $tipAmount = 0;
        if($carts){
            foreach ($carts as $key => $cart) {
                $subTotal += ($cart->qty * $cart->rate);
                if($cart->varients){
                    foreach ($cart->varients as $key => $var) {
                        if(sizeof($var->varient)){
                            $subTotal += ($cart->qty * $var->varient[0]->value);
                        }
                    }
                }
            }
        }
        if($tax){
            if($tax->type == 'percentage'){
                $taxamount = $tax->value/100 * $subTotal;
            }
            else{
                $taxamount = $tax->value;
            }
        }
        $total = [
            "sub_total" =>$subTotal,
            "tax" => $tax->value,
            "tax_amount" => $taxamount,
            "tip_amount" => $pc->tips_amount,
            "total" =>$subTotal +$taxamount + $pc->tips_amount,
        ];
        return response(['data'=>$carts,'total' => $total],200);
    }

  

  

    //remove item from cart
    public function removeItem(Request $request){
        try {
            DB::beginTransaction();

            //find food menu item
            $item = PosCart::where([
                    'food_menu_item_id'=> $request->food_menu_id,
                    'cart_id' => $request->cart_id,
                    'client_id'=> $request->client_id
                ])->first();
            if($item){
                //delete food menu item's varients
                $varients = PosCartVarient::where('pos_cart_id',$item->id)->delete();
                //delete food menu item
                $item->delete();

                $cart = PendingClient::find($request->cart_id);
                //if cart do not have items, delete it
                if(sizeof($cart->posCarts) == 0){
                    $cart->delete();
                }
            }

            DB::commit();
            return response(['message'=>'Success'],200);

        } catch (\Throwable $th) {
            DB::rollback();
            return response(['message' => "Failed ".$th->getMessage()],422);
        }
    }

    public function checkout(Request $request){
        $cart = PosCart::where('client_id',$request->client_id)->get();
        return response(['message' =>$cart],200);
    }

    //checkout cart
    public function checkoutCart(Request $request){
        $client = auth('api')->setToken($request->access_token)->userOrFail();
        return response(["data"=>$client],200);
        try {
            // $cartController = new CartCheckoutController();

            switch ($request->payment_type) {
                case 'cash':
                    return $this->paymentByCash($request);
                    break;
                case 'card':
                    return $this->paymentByCard($request);
                    break;
                default:
                    return response(['message'=>'Unknown type of payment gateway detected -'.$request->payment_type],422);
                    break;
            }
            return;
            // DB::beginTransaction();
            // $client = auth('api')->setToken($request->access_token)->userOrFail();
            // $pc = PendingClient::where('email',$client->email)->first();
            // $grandTotal = 0;
            // foreach ($pc->posCarts as $cart) {
            //     $grandTotal+= ($cart->qty * $cart->rate);
            // }
            // $data =  [
            //         'user_id' => 1,
            //         'pickup_time' => now()->format('H:i:s'),
            //         'pickup_date' => now()->format('Y-m-d'),
            //         'client_id' => $client->id,
            //         // 'billing_addr_id' => $billingAddress->id,
            //         // 'shipping_addr_id' => $pickup->id,
            //         // 'pickup_addr_id' => $pickup->id,
            //         'order_no' => $this->orderNo(),
            //         'vendor_id' => $pc->vendor_id,
            //         // 'event_id' => isset($request->event_id) ? (int)$request->event_id:null,
            //         // 'location_id' => isset($request->location_id) ? (int)$request->location_id:null,
            //         'order_status' => "confirmed",
            //         'amount' => $grandTotal,
            //         'total_amount' => $grandTotal,
            //         // 'transaction_fee' => $transactionFee,
            //         // 'tips_amount' => $tipsAmount,
            //         // 'charge_tax' => 1,
            //         // 'zip_delivery_charge' => $this->deliveryZip? $this->deliveryZip->price : 0,
            //         // 'zip_pickup_charge' => $this->pickupZip ? $this->pickupZip->price : 0,
            //         // 'sales_rep' => $request->sales_rep?:"",
            //         'pickup_note' => $request->delivery_note?:"",
            //         'use_utensil' => $request->use_utensils == "Yes"? 1 : 0,
            //         // 'extra_note' => $request->extra_note,
            //         'fname' => $client->first_name,
            //         'lname' => $client->last_name,
            //         'email' => $client->email,
            //         'phone' => $client->phone,
            //         'pos_location_id' =>$request->vendor_location ??null,
            // ];

            // $order = Order::create($data);
            // $items = $this->purchasedItems($pc, $order);

            // $abc = $this->orderItems($order, $items);

            // PosCart::where('cart_id',$pc->id)->delete();
            // $pc->delete();
            // $invoice = $this->make_invoice($request, $order);
            // $this->invoiceItems($invoice, $items);

            // $items = OrderItem::leftJoin('food_menu_items','order_items.menu_item_id','food_menu_items.id')
            //         ->select('food_menu_items.*','order_items.quantity','order_items.amount')
            //         ->where('order_items.order_id',$order->id)
            //         ->get();
            // $total = 0;
            // $tax = 0;
            // foreach ($items as $item) {
            //     $total += ($item->price * $item->quantity);
            // }
            // $totalData = [
            //     "sub_total" => $total,
            //     "tax"=>0,
            //     "total" => $total+$tax
            // ];
            DB::commit();
            return response(['message'=>"Success","items"=>$items,"total" => $totalData],200);
        } catch (\Throwable $th) {
            //throw $th;
        }

    }

    public function paymentByCash(Request $request){
        try {
            DB::beginTransaction();

            $pickupAddress = $this->posPickupAddress($request);
            // return response(['data'=>$pickupAddress],200);
            // $billingAddress = $this->posBillingAddress($request);

            $order = $this->createOrder($request, $pickupAddress, $pickupAddress);
            $paymentData = $this->mapPaymentData($request, $order);

            // return response(['data'=>$paymentData],200);

            $newpayment = $this->storePaymentByCash($request, $paymentData, $order);
            // return response(['data' => $newpayment],200);
            $this->clearCart($request->cart_id);

            $client = auth('api')->setToken($request->access_token)->userOrFail();

            $pc = PendingClient::where('email',$client->email)->first();

            $vendor = $pc->vendor;

            $grandTotal = 0;
            foreach ($pc->posCarts as $cart) {
                $grandTotal+= ($cart->qty * $cart->rate);
            }


            $commission = 0;
            if($vendor->is_service_charge) {
                $commission = ($vendor->service_charge_percent / 100) * $grandTotal;
            }
            $taxAmount = $this->includeVendorTax($grandTotal,$vendor->id)->taxAmount;
            $grandTotal = $grandTotal  + $this->includeVendorTax($grandTotal,$vendor->id)->taxAmount;

            $totalAmount = $grandTotal + $commission;

            $data =  [
                    'user_id' => 1,
                    'pickup_time' => now()->format('H:i:s'),
                    'pickup_date' => now()->format('Y-m-d'),
                    'client_id' => $client->table_id,
                    // 'billing_addr_id' => $billingAddress->id,
                    // 'shipping_addr_id' => $pickup->id,
                    // 'pickup_addr_id' => $pickup->id,
                    'order_no' => $this->orderNo(),
                    'vendor_id' => $pc->vendor_id,
                    // 'event_id' => isset($request->event_id) ? (int)$request->event_id:null,
                    // 'location_id' => isset($request->location_id) ? (int)$request->location_id:null,
                    'order_status' => "confirmed",
                    'amount' =>  NumberHelper::amount_format($grandTotal),
                    'total_amount' => NumberHelper::amount_format($totalAmount),
                    // 'transaction_fee' => $transactionFee,
                    // 'tips_amount' => $tipsAmount,
                    // 'charge_tax' => 1,
                    // 'zip_delivery_charge' => $this->deliveryZip? $this->deliveryZip->price : 0,
                    // 'zip_pickup_charge' => $this->pickupZip ? $this->pickupZip->price : 0,
                    // 'sales_rep' => $request->sales_rep?:"",
                    'pickup_note' => $request->delivery_note?:"",
                    'use_utensil' => $request->use_utensils == "Yes"? 1 : 0,
                    // 'extra_note' => $request->extra_note,
                    'fname' => $client->first_name,
                    'lname' => $client->last_name,
                    'email' => $client->email,
                    'phone' => $client->phone,
                    'pos_location_id' =>$request->vendor_location ??null,
            ];

            // return response(["Data"=>$data],200);
            $order = Order::create($data);

            $items = $this->purchasedItems($pc, $order);

            $this->orderItems($order, $items);

            PosCart::where('cart_id',$pc->id)->delete();
            // $pc->delete();
            $invoice = $this->make_invoice($request, $order);
            $this->invoiceItems($invoice, $items);
            $items = OrderItem::leftJoin('food_menu_items','order_items.menu_item_id','food_menu_items.id')
                    ->select('food_menu_items.*','order_items.quantity','order_items.amount')
                    ->where('order_items.order_id',$order->id)
                    ->get();
            // $total = 0;
            // $tax = 0;
            // foreach ($items as $item) {
            //     $total += ($item->price * $item->quantity);
            // }

            // $totalData = [
            //     "sub_total" => $grandTotal,
            //     "commission_amount"=>$commission,
            //     "service_charge_percent"=>$vendor->service_charge_percent,
            //     "tax"=> $vendor->salesTax->value,
            //     "total" => $order['total_amount'],
            // ];

            $totalData = [
                "sub_total" => $grandTotal,
                "commission_amount"=>$commission,
                "service_charge_percent"=>$vendor->service_charge_percent,
                "tax_percent"=> $vendor->salesTax->value??0,
                "tax_amount"=> $taxAmount,
                "total" => $order['total_amount'],
            ];

            $paymentData = $this->mapPaymentData($request,$client, $order,$request->payment_type);

            $payment = $this->storePaymentByCash($request, $paymentData, $order,$invoice, $commission);

            $pc->delete();
            DB::commit();
            return response(['message'=>"Success","items"=>$items,"total" => $totalData,"payment"=>$payment],200);
        } catch (\Throwable $th) {
            //throw $th;
            DB::rollBack();
            return response(['message'=>"Failed".$th->getMessage().$th->getLine()],422);
        }

    }
    public function paymentByCard(Request $request){
        // return response(['message'=>$request->all()],200);
        try {
            DB::beginTransaction();
            $client = auth('api')->setToken($request->access_token)->userOrFail();
            // $pc = PendingClient::where('email',$client->email)->first();
            $pc = PendingClient::where('email',$client->email)->first();

            $vendor = $pc->vendor;

            $grandTotal = 0;
            foreach ($pc->posCarts as $cart) {
                $grandTotal+= ($cart->qty * $cart->rate);
            }


            $commission = 0;
            if($vendor->is_service_charge) {
                $commission = ($vendor->service_charge_percent / 100) * $grandTotal;
            }
            $taxAmount = $this->includeVendorTax($grandTotal,$vendor->id)->taxAmount;
            $grandTotal = $grandTotal  + $this->includeVendorTax($grandTotal,$vendor->id)->taxAmount;

            $totalAmount = $grandTotal + $commission;
            $data =  [
                    'user_id' => 1,
                    'pickup_time' => now()->format('H:i:s'),
                    'pickup_date' => now()->format('Y-m-d'),
                    'client_id' => $client->table_id,
                    // 'billing_addr_id' => $billingAddress->id,
                    // 'shipping_addr_id' => $pickup->id,
                    // 'pickup_addr_id' => $pickup->id,
                    'order_no' => $this->orderNo(),
                    'vendor_id' => $pc->vendor_id,
                    // 'event_id' => isset($request->event_id) ? (int)$request->event_id:null,
                    // 'location_id' => isset($request->location_id) ? (int)$request->location_id:null,
                    'order_status' => "confirmed",
                    'amount' => $grandTotal,
                    'total_amount' => $totalAmount,
                    // 'transaction_fee' => $transactionFee,
                    // 'tips_amount' => $tipsAmount,
                    // 'charge_tax' => 1,
                    // 'zip_delivery_charge' => $this->deliveryZip? $this->deliveryZip->price : 0,
                    // 'zip_pickup_charge' => $this->pickupZip ? $this->pickupZip->price : 0,
                    // 'sales_rep' => $request->sales_rep?:"",
                    'pickup_note' => $request->delivery_note?:"",
                    'use_utensil' => $request->use_utensils == "Yes"? 1 : 0,
                    // 'extra_note' => $request->extra_note,
                    'fname' => $client->first_name,
                    'lname' => $client->last_name,
                    'email' => $client->email,
                    'phone' => $client->phone,
                    'pos_location_id' =>$request->vendor_location ??null,
            ];

            $order = Order::create($data);
            $items = $this->purchasedItems($pc, $order);

            $this->orderItems($order, $items);

            // return response(["order"=>$order,"items"=>$items],200);
            // PosCart::where('cart_id',$pc->id)->delete();
            // $pc->delete();
            $invoice = $this->make_invoice($request, $order);
            $this->invoiceItems($invoice, $items);
            $items = OrderItem::leftJoin('food_menu_items','order_items.menu_item_id','food_menu_items.id')
                    ->select('food_menu_items.*','order_items.quantity','order_items.amount')
                    ->where('order_items.order_id',$order->id)
                    ->get();
            $total = 0;
            $tax = 0;
            foreach ($items as $item) {
                $total += ($item->price * $item->quantity);
            }
            // $totalData = [
            //     "sub_total" => $total,
            //     "tax"=>0,
            //     "total" => $total+$tax
            // ];

            $totalData = [
                "sub_total" => $grandTotal,
                "commission_amount"=>$commission,
                "service_charge_percent"=>$vendor->service_charge_percent,
                "tax_percent"=> $vendor->salesTax->value??0,
                "tax_amount"=> $taxAmount,
                "total" => $order['total_amount'],
            ];

            $orderController = new OrderStoreController();
            $paymentData = $this->mapPaymentData($request,$order->client, $order,$request->payment_type);
            // return response(['data'=>$paymentData],200);


            $paymentDetails = $orderController->withClient($order->client)->withRequest($request)->initStripePayment($paymentData);


            $newpayment = $orderController->storePaymentByStripe($request, $paymentDetails, $order);
            PosCart::where('cart_id',$pc->id)->delete();
            $pc->delete();

            DB::commit();
            return response(['message'=>'Order Success'],200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response(['message'=>'Failed to update',$th=>getMessage()],422);
        }
    }

    //checkout by cash pickup address
    protected function pickupAddress(Request $request):Address{
        return Address::create(array_merge($request->only([
            'first_name','last_name','email','phone','city','state','zip','add1']),[
            'address_type' => 'pickup']));
    }

    //checkout by cash CREATE ORDER
    protected function createOrder(Request $request,Address $pickup, Address $billingAddress){
        $posClient = Client::find($request->pos_id);
        $cart = PendingClient::find($request->cart_id);
        $client = Client::find($request->client_id);
        $total = $this->getTotalAmount($request);
        $vendor = Vendor::find($request->vendor_id);

        $commission = 0;
        if($vendor->is_service_charge) {
            $commission = ($vendor->service_charge_percent / 100) * $total;
        }
        $grandTotal = $total  + $this->includeVendorTax($total,$posClient->vendor_id)->taxAmount;

        $totalAmount =$grandTotal + $commission;


        // return $grandTotal;
        $transactionFee = 0;
        $tipsAmount = $cart->tips_amount;
        if($request->has('transaction_fee')){
            $transactionFee = $request->transaction_fee + (($request->convenience_fee / 100) * $grandTotal);
        }
        $data = array_merge(
            $request->only([
                'delivery_date','delivery_time', 'delivery_note', 'pickup_note', 'sales_rep'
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
                'event_id' => isset($request->event_id) ? (int)$request->event_id:null,
                'location_id' => isset($request->location_id) ? (int)$request->location_id:null,
                'order_status' => "confirmed",
                'amount' => $grandTotal,
                'total_amount' => $totalAmount,
                'transaction_fee' => $transactionFee,
                'tips_amount' => $tipsAmount,
                'charge_tax' => 1,
                'zip_delivery_charge' => $this->deliveryZip? $this->deliveryZip->price : 0,
                'zip_pickup_charge' => $this->pickupZip ? $this->pickupZip->price : 0,
                'sales_rep' => $request->sales_rep?:"",
                'pickup_note' => $request->delivery_note?:"",
                'use_utensil' => $request->use_utensils == "Yes"? 1 : 0,
                'extra_note' => $request->extra_note,
                'fname' => $request->first_name,
                'lname' => $request->last_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'pos_location_id' =>$request->intent_id ??null,
            ]
        );
        // return $data;

        $order = Order::create($data);
// return $order;
        $items = $this->purchasedItems($request, $order);

        $this->orderItems($order, $items);

        $invoice = $this->make_invoice($request, $order);

        $this->invoiceItems($invoice, $items);
        return $order;
    }

    //checkout by cash MAP PAYMENT DATA
    protected function mapPaymentData($request,$user,$order,$paymentType){
        $vendor = Vendor::find($order['vendor_id']);
        $data = [
            "first_name" => $user->fname,
            "last_name" => $user->lname,
            "name_per_card"=>$user->fname." ".$user->lname,
            "city" => $order->vlocation->city??"",
            "gateway" => $paymentType,
            "nonce" => $request->nonce??'',
            "stripeToken" => $request->stripeToken??null,
            "country" => "USA",
            "state" => $order->vlocation->state??"",
            "amount" => NumberHelper::amount_format($order['total_amount']),
            "inv_number" => $order['order_no'],
            "des" => "Order Completed",
            "vendor" => $order['vendor_id'],
        ];
        return $data;
    }

     //checkout by cash STORE PAYMENT DATA

    protected function storePaymentByCash(Request $request, $paymentData, Order $order,$invoice, $commission)
    {

        $invoice_id = $invoice->id??null;
        $paymentData = [
            'related' => 'orders',
            'related_id' => $order->id,
            'order_id' => $order->id,
            'payment_type' => "Cash",
            'gateway' => "-",
            'cr_last4' => "-",
            'cr_exp_month' => null,
            'cr_exp_year' => null,
            'transaction_id' => "-",
            'billing_zip_code' => $request->pickup_zip??null,
            'card_last_name' => "-",
            'amount' => NumberHelper::amount_format($order['total_amount']),
            'userc_id' => null,
            'ref_no' => "-",
            'invoice_id' => $invoice_id,
            'invoice_id' => "test"
            // 'userc_id' => Auth::id()
        ];

        // return $paymentData;
        $payment = save_update(new Payment(), $paymentData);
        // dd($payment->invoice);
        if ($payment->invoice) {
            $payment->invoice->update([
                'is_fully_paid' => 1,
            ]);
        } else {
            $payment->invoice->update([
                'is_fully_paid' => 0,
            ]);
        }

        // if ($payment->invoice) {
        //     if ((float) $payment->amount == $payment->invoice->amount + ($payment->invoice->amount * default_company('sales_tax') / 100)) {
        //         $payment->invoice->update([
        //             'is_fully_paid' => 1,
        //         ]);
        //     } else {
        //         $payment->invoice->update([
        //             'is_fully_paid' => 0,
        //         ]);
        //     }
        // }
        return $payment;
    }

    // PURCHASE ITEMS
    protected function purchasedItems(Request $request, Order $order) :array{

        $cart = PendingClient::find($request->cart_id);

        $orderItems = $cart->posCarts;
        $items = [];
        foreach($orderItems as $key => $item){
            $foodMenuItem = FoodMenuItem::find($item['food_menu_item_id']);
            $items[$key] = [
                'order_id' => $order->id,
                'menu_item_id' => $foodMenuItem->id,
                'quantity' => $item['qty'],
                'item_price' => $foodMenuItem['price'],
                'amount' => $foodMenuItem['price'],
                'vendor_id' => $foodMenuItem->menu->vendor->id,
                'delivery_date' => date('Y-m-d', strtotime($order->delivery_date)),
                'pickup_date' => date('Y-m-d', strtotime($order->pickup_date)),
                'varients' => sizeof($item->varients)? $item->varients : [],
            ];
        }
        return $items;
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
                        $var['variant_id'] = $varient['varient_id'];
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
            throw new Exception("Failed to checkout",422);
        }
    }

    // MAKE INVOICE
    public function make_invoice($request, $order)
    {
        $amount = $order->total_amount + $order->tips_amount;
        $inv_head = new InvoiceHead;
        $inv_head->related = 'orders';
        $inv_head->related = $order->id;
        $inv_head->order_id = $order->id;
        $inv_head->client_id = $order->client_id;
        $inv_head->invoice_no = $this->orderNo();
        $inv_head->package_amount = $order->package ? $order->package->price : $request->price;
        $inv_head->amount = (float) $amount;
        $inv_head->transaction_fee = $order->transaction_fee;
        $inv_head->type = "debit";
        // $inv_head->userc_id = Auth::id();
        $inv_head->save();
        $this->addOrderTax($order, $inv_head);
        return $inv_head;
    }

    // INVOICE ITEMS
    protected function invoiceItems(InvoiceHead $invoice, array $items = []) :array{
        $abc = $this->invoiceItemsFormatter($invoice, $items);
        InvoiceItem::insert($abc);
        return $items;
    }

    //INVOICE ITEM FORMATER
    protected function invoiceItemsFormatter(InvoiceHead $invoice, array $items){
        $invItems = [];
        foreach($items as $item){
            $invItems[] = [
                "quantity" => $item['quantity'],
                "amount" => $item['item_price'],
                "vendor_id" => $item['vendor_id'],
                "delivery_date" => $item['delivery_date'],
                "pickup_date" => $item['pickup_date'],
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
            if($tax){
                if($tax->type == 'percentage'){
                    $taxamount = ($tax->value/100) * $order->amount;
                }else{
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
            throw new Exception("Failed to update TAX",422);

        }
    }


    // ----------------------------- PAYMENT BY CARD --------------------- //

    // card payment PAYMENT BY CARD  update address
    public function paymentByCard11(Request $request){
        try {
            $cart = PendingClient::find($request->cart_id);
            $cart->first_name = $request->first_name??'';
            $cart->last_name = $request->last_name??'';
            $cart->email = $request->email??'';
            $cart->phone = $request->phone??'';
            $cart->pickup_addr1 = $request->pickup_addr1??'';
            $cart->pickup_addr2 = $request->pickup_addr2 ?? '';
            $cart->pickup_state = $request->pickup_state;
            $cart->pickup_city = $request->pickup_city??'';
            $cart->pickup_zip = $request->pickup_zip??'';
            $cart->update();
            return response(['message'=>'Cart updated'],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed'.$th->getMessage()],422);
        }
    }

    // payment collect and capture
    public function checkoutByCardCapture(Request $request) {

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
            return response(['message'=>'Order Success','order_id' => $order->id],200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response(['message'=>'Failed to update'.$th->getMessage()." line : ".$th->getLine()],422);
        }
    }

    //POS PICKUP ADDRESS
    public function posPickupAddress(Request $request) {
        try {
            $addr = $request->only(['first_name','last_name','email','phone']);
            $addr['add1'] = $request->pickup_addr1??'';
            $addr['state'] = $request->pickup_state;
            $addr['city'] = $request->pickup_city??'';
            $addr['zip'] = $request->pickup_zip??'';
            $addr['address_type'] = 'pickup';
            return Address::create($addr);
        } catch (\Throwable $th) {
           return response(['data'=>'Failed to create pickup address'],422);
        }
    }

    // POS POS BILLING ADDRESS
    public function posBillingAddress(Request $request) {
        try {
            $addr['add1'] = $request->billing_add1??'';
            $addr['add2'] = $request->billing_add2 ?? '';
            $addr['state'] = $request->billing_state;
            $addr['city'] = $request->billing_city??'';
            $addr['zip'] = $request->billing_postal_code??'';
            $addr['first_name'] = $request->billing_name??'';
            $addr['phone'] = $request->billing_phone??'';
            $addr['email'] = $request->billing_email??'';
            $addr['address_type'] = 'billing';
            return Address::create($addr);
        } catch (\Throwable $th) {
           return response(['data'=>'Failed to create pickup address'],422);
        }
    }

    // POS ORDER CREATE
    protected function createOrderPos(Request $request,$pickup, $billingAddress){

        $posClient = Client::find($request->client_id);
        $cart = PendingClient::find($request->cart_id);
        $total = $this->getTotalAmount($request);

        $grandTotal = $total  + $this->includeVendorTax($total,$posClient->vendor_id)->taxAmount;
        $grandTotal = $total;
        $transactionFee = 0;
        $tipsAmount = $cart->tips_amount;
        if($request->has('transaction_fee')){
            $transactionFee = $request->transaction_fee + (($request->convenience_fee / 100) * $grandTotal);
        }
        $data = array_merge(
            $request->only([
                'delivery_date','delivery_time', 'delivery_note', 'pickup_note', 'sales_rep'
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
                'event_id' => isset($request->event_id) ? (int)$request->event_id:null,
                'location_id' => isset($request->location_id) ? (int)$request->location_id:null,
                'order_status' => "confirmed",
                'amount' => $grandTotal,
                // 'total_amount' => $total  + $this->includeVendorTax($total,$request->vendor_id)->taxAmount,
                'total_amount' => $grandTotal,
                'transaction_fee' => $transactionFee,
                'tips_amount' => $tipsAmount,
                'charge_tax' => 1,
                'zip_delivery_charge' => $this->deliveryZip? $this->deliveryZip->price : 0,
                'zip_pickup_charge' => $this->pickupZip ? $this->pickupZip->price : 0,
                'sales_rep' => $request->sales_rep?:"",
                'pickup_note' => $request->delivery_note?:"",
                'use_utensil' => $request->use_utensils == "Yes"? 1 : 0,
                'extra_note' => $request->extra_note,
                'fname' => $request->first_name,
                'lname' => $request->last_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'pos_location_id' =>$request->intent_id,
            ]
        );

        $order = Order::create($data);

        $items = $this->purchasedItems($request, $order);

        $this->orderItems($order, $items);

        $invoice = $this->make_invoice($request, $order);

        $this->invoiceItems($invoice, $items);
        return $order;
    }


    // CALCULATE TOTAL AMOUNT FROM CART
    public function getTotalAmount(Request $request){

        $subTotal = 0;
            $tax = TaxMaster::where('tax_code', 'sales_tax')->where('vendor_id', $request->vendor_id)->first();
            $taxamount = 0;
            $pc = PendingClient::find($request->cart_id);
            $carts =  $pc->posCarts;
            if($carts){
                foreach ($carts as $key => $cart) {
                    $subTotal += ($cart->qty * $cart->rate);
                    if($cart->varients){
                        foreach ($cart->varients as $key => $var) {
                            if(sizeof($var->varient)){
                                $subTotal += ($cart->qty * $var->varient[0]->value);
                            }
                        }
                    }
                }
            }
            if($tax){
                if($tax->type == 'percentage'){
                    $taxamount = $tax->value/100 * $subTotal;
                }
                else{
                    $taxamount = $tax->value;
                }
            }
            $total = $subTotal + $taxamount + $pc->tips_amount;
            return round($total,2);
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
            "email" => $request->email,
            "name_per_card" => $request->payment_cardholder_name,
        ];
    }


    //POS PAYMENT DETAIL
    // public function posPaymentDetail(Request $request){
    //     try {
    //         DB::beginTransaction();
    //         $pickupAddress = $this->posPickupAddress($request);
    //         $billingAddress = $this->posBillingAddress($request);
    //         // return response(['pickup'=>$pickupAddress, 'billing'=>$billingAddress],200);
    //         return $order = $this->createOrderPos($request, $pickupAddress, $billingAddress);

    //         $paymentData = $this->mapPaymentCardData($request, $order);

    //         $newpayment = $this->storePaymentByPos($request, $paymentData, $order);

    //         $this->clearCart($request->client_id);

    //         DB::commit();
    //         return response(['message'=>'Order Success'],200);
    //     } catch (\Throwable $th) {
    //         DB::rollBack();
    //         return response(['message'=>'Failed to update',$th=>getMessage()],422);
    //     }
    // }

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
             'pos_capture'=> null,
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
    public function draftOrders(Request $request) {
        try {
            $draftOrders =  PendingClient::where(['vendor_id' => $request->vendor_id, 'is_pos'=>1])->get();
            $draftOrders = $draftOrders->filter( function($item) use($request) {
                return $item->id != $request->current_cart_id;
            });
            return response(['data'=>$draftOrders],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed to fetch draft ordrs'.$th->getMessage()],422);
            //throw $th;
        }
    }
     // DELIVER CART
    public function deliverOrders(Request $request) {
        try {
            $draftOrders =  PendingClient::where(['vendor_id' => $request->vendor_id, 'is_pos'=>1])->get();
            $draftOrders = $draftOrders->filter( function($item) use($request) {
                return $item->id != $request->current_cart_id;
            });
            return response(['data'=>$draftOrders],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed to fetch draft ordrs'.$th->getMessage()],422);
            //throw $th;
        }
    }

    //ORDER CREATED
    private function orderCreated(Order $order) : void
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
    protected function clearCart($cartId) {
        $pc = PendingClient::find($cartId);
            foreach ($pc->posCarts as $key => $cart) {
                if(sizeof($cart->varients)>0){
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
    protected function orderNo(){
        $order = Order::where('is_deleted', 0)->orderByDesc('created_at')->first();
        if(!$order){
            return "#FOOD-".str_pad(1,5,0,STR_PAD_LEFT);
        }
        $iterate = (int)str_replace('#FOOD-', "", $order->order_no) + 1;
        return "#FOOD-".str_pad($iterate, 5,0,STR_PAD_LEFT);
    }

    //TIPS AMOUNT
    public function tips(Request $request){
        try {
            $tip = PendingClient::find($request->cart_id);
            $tip->tips_amount = $request->tip_amount;
            $tip->update();
            return response(['message' =>'Tip amount updated'],200);
        } catch (\Throwable $th) {
            return response(['message' =>'Failed to add tip'],422);
        }

    }

    //PAYMENT GATEWAY
    public function paymentGateway($vendorId){
        try {
            //code...
            $vendor = Vendor::find($vendorId);
            $gateway = VendorPaymentCredential::where(['vendor_id' =>$vendor->id,'is_deleted'=>0, 'is_default'=>1])->first();
            $ways = [];
            if($gateway){
                // if($vendor->cash_on_pickup){
                //     $ways[] = [
                //         "name" =>"Payment at pickup",
                //         "gateway"=>"cash-on-delivery",
                //         "transaction_fee"=>0,
                //         "convenience_fee"=>0,
                //     ];
                // }
                if(($gateway->name =="paypal") && ($gateway->is_default==1)){
                    $ways = [
                        "name" =>"PayPal",
                        "gateway"=>"paypal",
                        "transaction_fee"=>$gateway->transaction_fee,
                        "convenience_fee"=>$gateway->convenience_fee,
                    ];

                }else{
                    $ways = [
                        "name" =>"Card",
                        "gateway"=>$gateway->name,
                        "transaction_fee"=>$gateway->transaction_fee,
                        "convenience_fee"=>$gateway->convenience_fee,
                    ];
                }
            }else {
                if($vendor->cash_on_pickup){
                    $ways = ["name" =>"Payment at pickup","gateway"=>"cash-on-delivery"];
                }
            }
            // return response(['gateway' =>$ways,"data"=>$gateway],200);
            return response(["data"=>$gateway],200);
        } catch (\Throwable $th) {
            return response(['message'=>$th->getMessage()],422);
        }
    }

}
