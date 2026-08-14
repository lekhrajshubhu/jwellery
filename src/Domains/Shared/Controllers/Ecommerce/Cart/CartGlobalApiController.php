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

 namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Cart;

use http\Env\Response;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Google\Service\Adsense\Cell;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Enq;
use Systha\Jwellery\Domains\Shared\Models\Offer;
use Illuminate\Support\Facades\Session;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\firstimpression\Helpers\CmsHelper;
use Systha\Jwellery\Domains\Shared\Models\FrontendMenu;
use Systha\Jwellery\Domains\Shared\Models\StaticContent;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\Jwellery\Domains\Shared\Models\Firstimpression;
use Systha\Jwellery\Domains\Shared\Models\EmailSubscription;
use Systha\Jwellery\Domains\Shared\Models\VendorComponentPost;
use Systha\Jwellery\Domains\Shared\Models\VendorMenuComponent;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\APIBaseController;

class CartGlobalApiController extends APIBaseController
{
    public function __construct(Request $request)
    {
        parent::__construct($request);
    }
    public function addToCart(Request $request){
        try {
            $cart = json_decode($request->item_data);

            // return response(["data"=>$cart],200);
            $item = \Cart::instance($request->guest_token)->add((array)$cart);
            // \Cart::setDiscount($item->rowId, (float)$cart->options[2]->discount_percent);

            try {
               \Cart::store($request->guest_token);
            } catch (\Throwable $th) {
                \Cart::instance($request->guest_token)->restore($request->guest_token);
                \Cart::store($request->guest_token);
            }
            return response([
                "message"=>"Item added"
            ],200);
        } catch (\Throwable $th) {
            return response(["error"=> $th->getMessage()],422);
            //throw $th;
        }
    }

    public function carts(Request $request){

        \Cart::instance($request->guest_token)->restore($request->guest_token);
        $cart = \Cart::instance($request->guest_token)->content()->toArray();
        $cartItems = [];
        foreach ($cart as $c) {
            foreach ($c['options'] as  $opts) {
                foreach ($opts as $key => $option) {
                    if ($key == "vendor_id") {
                        if (isset($cartItems[$option])) {
                            $cartItems[$option]["data"][] = $c;
                            $cartItems[$option]["vendor"] = Vendor::find($option);
                        } else {
                            $cartItems[$option]["data"] = [$c];
                            $cartItems[$option]["vendor"] = Vendor::find($option);
                        }
                    }
                }
            }
        }
        // \Cart::setGlobalTax(0);
        \Cart::store($request->guest_token);
        $amountSubTotal = 0;
        $amountTax = 0;
        $amountTotal = 0;

        $amountSubTotal= implode("", explode(",",\Cart::instance($request->guest_token)->subtotal()));
        $amountTotal = implode("", explode(",",\Cart::instance($request->guest_token)->total()));
        $amountTax = implode("", explode(",",\Cart::instance($request->guest_token)->tax()));
        $amountDiscount = implode("", explode(",",\Cart::instance($request->guest_token)->discount()));


        return response([
            "data"=>$cartItems,
            "cart"=>$cart,
            "cart_total"=>[
                "sub_total" => $amountSubTotal,
                "tax" => $amountTax,
                "total" => $amountTotal,
                "discount" => $amountDiscount,
        ]],200);
    }
    public function vendorCarts(Request $request){
        $vendor = Vendor::find($request->vendor_id);
        \Cart::instance($request->guest_token)->restore($request->guest_token);
        $cart = \Cart::instance($request->guest_token)->content()->toArray();
        $taxFlat = 0;
        $taxPercent = 0;
        $isTaxPercent = 0;
        // if($vendor && $vendor->salesTax && $vendor->salesTax->type == 'percentage'){
        //     $isTaxPercent = 1;
        //     $taxPercent = $vendor->salesTax->value;
        // }else{
        //     $isTaxPercent = 0;
        //     $taxFlat = $vendor->salesTax->value;
        // }
        $subTotal = 0;
        $cartItems = [];
        foreach ($cart as $c) {
            foreach ($c['options'] as  $opts) {
                foreach ($opts as $key => $option) {
                    if ($key == "vendor_id" && $option == $request->vendor_id) {
                        $cartItems[] = $c;
                        $subTotal+= $c['subtotal'];
                    }
                }
            }
        }

        // \Cart::setGlobalTax(0);
        \Cart::store($request->guest_token);
        // $taxAmount = 0;
        $totalAmount = 0;

        // if($isTaxPercent){
        //     $taxAmount = ( $taxPercent / 100) * $subTotal;
        // }else{
        //     $taxAmount = $taxFlat;
        // }
        // $totalAmount = $subTotal + $taxAmount;
        $subTotal = \Cart::subTotal();
        $totalAmount = \Cart::total();
        $taxAmount = \Cart::tax();
        return response([
            "data"=>$cartItems,
            "vendor_payment_credential"=>$vendor->defaultPaymentCredential()->select('name','val1')->first(),
            "cart_total"=>[
                "sub_total" => $subTotal,
                "tax" => $taxAmount,
                "total" => $totalAmount,
                // "taxpercent" => $taxPercent,
        ]],200);
    }

    public function updateCart(Request $request, $cart){
        foreach ($cart as $cartItem) {
            $inv= Inventory::find($cartItem['id']);
            if($inv){
                if($request->access_token){
                    $user = auth()->setToken($request->access_token)->userOrFail();
                    if($user->client_type == 1){
                        \Cart::update($cartItem['rowId'], ['price' => $inv->selling_price]);
                    }else{
                        \Cart::update($cartItem['rowId'], ['price' => $inv->retail_price]);
                    }
                }else{
                    \Cart::update($cartItem['rowId'], ['price' => $inv->retail_price]);
                }
            }
        }
        \Cart::store($request->guest_token);
    }

    public function cartItemDelete($id){
        try {
            // $cart = \Cart::content();
            $cart = \Cart::content()->toArray();
            $cartItems = [];
            foreach ($cart as $c) {
                $amount = 0;
                foreach (Arr::collapse($c['options']) as $key => $option) {
                    if($key === "group_id"){
                        if(isset($cartItems[$option])){
                            $cartItems[$option][] = $c;
                        }else{
                            $cartItems[$option] = [$c];
                        }
                    }
                }
            }
           $itemsToDelete = $cartItems[$id];
            $deletedIds =[];
           foreach ($itemsToDelete as $key => $item) {
                $removedItem = \Cart::remove($item['rowId']);
           }
            $cart_item_count = sizeof(\Cart::content());
            $subtotal = \Cart::subtotal();
            return response([
                "sub_total" => $subtotal,
                "removed_item" => $id,
                "removed_ids" => $deletedIds,
                "cart_count"=>$cart_item_count,
                "message"=>"Deleted successfully",
            ],200);
        }catch (\Throwable $th){
            return response(["error"=>$th->getMessage()." ".$th->getLine()],422);
        }

    }
    public function cartItemUpdate(Request $request){
        try {
            $cart = \Cart::content()->toArray();
            $cartItems = [];
            foreach ($cart as $c) {
                $amount = 0;
                foreach (Arr::collapse($c['options']) as $key => $option) {
                    if($key === "group_id"){
                        if(isset($cartItems[$option])){
                            $cartItems[$option][] = $c;
                        }else{
                            $cartItems[$option] = [$c];
                        }
                    }
                }
            }
            $reqCartId = explode("_",$request->cart_id);
            $itemsToUpdate = $cartItems[$reqCartId[1]];
           foreach ($itemsToUpdate as $key => $item) {
                if($item['rowId']){
                    \Cart::update($item['rowId'], ['qty' => $request->qty]); // Will update the name
                }
           }
            $subtotal = \Cart::subtotal();
            // if($rowId){
            //     \Cart::update($rowId, ['qty' => $request->qty]); // Will update the name
            return response([
                "sub_total" => $subtotal,
                "message"=>"Success"
            ],200);
            // }else{
            //     return response(["error"=>"Failed to find item in cart"],422);
            // }
        }catch (\Throwable $th){
            return response(["error"=>$th->getMessage()." line".$th->getLine()],422);
        }

    }
    public function cartItemRemove(Request $request){
        $id = $request->row_id;
        // return response(["data"=>$id],200);
        try {
            \Cart::instance($request->guest_token)->restore($request->guest_token);
            $cart = \Cart::instance($request->guest_token)->content()->toArray();
            $cart = \Cart::content()->toArray();
            foreach ($cart as $key => $c) {
                if($c['rowId'] == $id){
                    \Cart::remove($c['rowId']);
                }
                // return response(["data"=>$c['rowId']],200);
            }
            \Cart::store($request->guest_token);
            return response(["message"=>'success'],200);
        } catch (\Throwable $th) {
            return response(["error"=>$th->getMessage()],200);
        }
    }

}
