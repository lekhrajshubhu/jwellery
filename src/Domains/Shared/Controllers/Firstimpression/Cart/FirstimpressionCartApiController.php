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

namespace Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Cart;

use Exception;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Gloudemans\Shoppingcart\FacadesCart;
use Systha\Jwellery\Domains\Shared\Models\Cart;
use Systha\Jwellery\Domains\Shared\Models\StateTax;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\ApiBaseController;

class FirstimpressionCartApiController extends ApiBaseController
{
    public function __construct()
    {
        parent::__construct();
    }
    public function addToCart(Request $request){
        try {

            // header('Access-Control-Allow-Origin:*');
            $data = json_decode($request->item_data);
            // dd($data);
            foreach ($data as $key => $value) {
                // dd($value);
                Cart::instance($request->guest_token)->add((array)$value);
            }
            try {
               Cart::store($request->guest_token);
            } catch (\Throwable $th) {
                Cart::instance($request->guest_token)->restore($request->guest_token);
                Cart::store($request->guest_token);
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

        Cart::instance($request->guest_token)->restore($request->guest_token);
        $cart = Cart::instance($request->guest_token)->content()->toArray();
        Cart::instance($request->guest_token)->store($request->guest_token);
        // header('Access-Control-Allow-Origin:*');

        $cartItems = [];
        $amountSubTotal = 0;
        $amountTax = 0;
        $amountTotal = 0;
        if (sizeof($cart)>0){
            // $this->updateCart($request, $cart);
            foreach ($cart as $c) {
                $amount = 0;
                foreach ($c['options'] as  $opts) {
                    foreach ($opts as $key => $option) {
                        if ($key === "group_id") {
                            if (isset($cartItems[$option])) {
                                $cartItems[$option]["data"][] = $c;
                                $cartItems[$option]["qty"] = $c['qty'];
                                $cartItems[$option]["price"] += $c['qty'] * $c['price'];
                                $cartItems[$option]["type"] = isset($c['options'][2]) ? $c['options'][2]->type:'';
                                $cartItems[$option]["inventory_code"] = isset($c['options'][5]) ? $c['options'][5]->inventory_code:'';
                                $cartItems[$option]["prints"] = isset($c['options'][4])?$c['options'][4]->prints:'';
                                $cartItems[$option]["group_image"] = isset($c['options'][1]) ? $c['options'][1]->group_image:'';
                            } else {
                                $cartItems[$option]["data"] = [$c];
                                $cartItems[$option]["qty"] = $c['qty'];
                                $cartItems[$option]["price"] = $c['qty'] * $c['price'];
                                $cartItems[$option]["type"] = isset($c['options'][2]) ? $c['options'][2]->type:'';
                                $cartItems[$option]["inventory_code"] = isset($c['options'][5]) ? $c['options'][5]->inventory_code:'';
                                $cartItems[$option]["prints"] = isset($c['options'][4])?$c['options'][4]->prints:'';
                                $cartItems[$option]["group_image"] = isset($c['options'][1]) ? $c['options'][1]->group_image:'';
                            }
                        }
                    }
                }
            }
            $cartTax = new FirstimpressionStateTaxApiController();
            $cartTax->cartTaxUpdate($request);
         
            $amountSubTotal= implode("", explode(",",Cart::instance($request->guest_token)->subtotal()));
            $amountTotal = implode("", explode(",",Cart::instance($request->guest_token)->total()));
            
            $amountTax = implode("", explode(",",Cart::instance($request->guest_token)->tax()));
        }
        $taxRate  = 0;
        if($amountTax){
            $taxRate = ($amountTax / $amountSubTotal) * 100; 
            $taxRate = amountFormat($taxRate)."%";
        }
        // header('Access-Control-Allow-Origin:*');
        // dd("test");
        return response([
            "data"=>$cartItems,
            "cart_total"=>[
                "sub_total" => $amountSubTotal,
                "tax" => $amountTax,
                // "tax_rate" => $taxRate,
                "total" =>  $amountTotal,
        ]],200);
    }

    public function updateCart(Request $request, $cart){
        $storeType = "RI";
        $realStoreType = "RI";
        if($request->access_token){
            $user = auth()->setToken($request->access_token)->userOrFail();
            $user= $user->user();
            if($user){
                $storeType = $user->store_type;
                $realStoreType = $user->store_type;
                if($storeType=="FIR" || $storeType=="FHR"){
                    $storeType="RI";
                }
            }else{
                $storeType = 'RI';
            }
        }
        // header('Access-Control-Allow-Origin:*');
        foreach ($cart as $cartItem) {
            $inv= Inventory::find($cartItem['id']);
            $newInventory = $inv;
            if($inv->code){
                $newInventory= Inventory::where(["code"=>$inv->code,"store_type"=> $storeType])->first();
            }else{
                $newInventory= Inventory::where(["title_code"=>$inv->title_code,"store_type"=> $storeType])->first();
            }
            if($newInventory){
                $amount = in_array($realStoreType, ["RI","FIR","FHR"])? $newInventory['retail_price'] : $newInventory['amount']; 
                Cart::update($cartItem['rowId'], ['id' => $newInventory->id]); 
                Cart::update($cartItem['rowId'], ['price' => $amount]); 
            }
        }
        Cart::store($request->guest_token);

        // $tax = new FirstimpressionStateTaxApiController();
        // $tax->cartTaxUpdate($request);
    }

    public function cartItemDelete($id){
        try {
            // $cart = Cart::content();
            $cart = Cart::content()->toArray();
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
                $removedItem = Cart::remove($item['rowId']);
           }
            $cart_item_count = sizeof(Cart::content());
            $subtotal = Cart::subtotal();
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
    public function requestUser(Request $request)
    {
        $usr = auth('contact')->setToken($request->access_token)->user();
        throw_unless($usr, new Exception('Please login to continue..', 401));
        return $usr;
    }
    public function cartTaxUpdate(Request $request){
        // header('Access-Control-Allow-Origin:*');
            $tax = StateTax::where(['state'=>$request->state_code, 'is_deleted'=>0])->first();
            // dd($tax);
            if($tax){
                Cart::instance($request->guest_token)->restore($request->guest_token);
                Cart::instance($request->guest_token)->setGlobalTax($tax->tax_value);
                Cart::store($request->guest_token);
            }else{
                $tax = 0;
          
                if($this->vendor && $this->vendor->salesTax){
                    Cart::instance($request->guest_token)->restore($request->guest_token);
                    if($this->vendor && $this->vendor->salesTax && $this->vendor->salesTax->type == 'percentage'){
                        $tax = $this->vendor->salesTax->value;
                        Cart::instance($request->guest_token)->setGlobalTax($tax);
                        Cart::store($request->guest_token);
                    }else{
                        Cart::instance($request->guest_token)->setGlobalTax($tax);
                        Cart::store($request->guest_token);
                    }
                    return response(["message"=>"updated"],200);
                }else{
                    Cart::instance($request->guest_token)->restore($request->guest_token);
                    Cart::setGlobalTax(0);
                }
            }
            return response(["data"=>$tax],200);
    }
    public function cartItemUpdate(Request $request){
        try {
            $cart = Cart::content()->toArray();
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
                    Cart::update($item['rowId'], ['qty' => $request->qty]); // Will update the name
                }
           }
            $subtotal = Cart::subtotal();
            return response([
                "sub_total" => $subtotal,
                "message"=>"Success"
            ],200);
        }catch (\Throwable $th){
            return response(["error"=>$th->getMessage()." line".$th->getLine()],422);
        }

    }
    public function cartItemRemove(Request $request){
        $id = $request->row_id;
        try {
            Cart::instance($request->guest_token)->restore($request->guest_token);
            $cart = Cart::instance($request->guest_token)->content()->toArray();
            $cart = Cart::content()->toArray();
            foreach ($cart as $key => $c) {
                if($c['options'][0]->group_id == $id){
                    Cart::remove($c['rowId']);
                }
            }
            Cart::store($request->guest_token);
            return response(["message"=>'success'],200);
        } catch (\Throwable $th) {
            return response(["error"=>$th->getMessage()],200);
        }
    }

}
