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
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Google\Service\Adsense\Cell;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Enq;
use Systha\Jwellery\Domains\Shared\Models\Offer;
use Illuminate\Support\Facades\Session;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
// use Systha\Jwellery\Domains\Shared\Models\Cart;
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

class CartPosApiController extends Controller
{
    public function addToCart(Request $request){
        try {

            // find current user
            // header('Access-Control-Allow-Origin:*');
            $contact = auth('contact')->setToken($request->access_token)->userOrFail();
            $cart = json_decode($request->item_data);

            // dd($cart);

            // $item = \Cart::instance($request->guest_token)->add((array)$cart);
            \Cart::instance($request->guest_token)->add((array)$cart);
            $cartItems = \Cart::instance($request->guest_token)->content()->toArray();
            // return response(["data"=>$cartItems],200);

            try {
                \Cart::store($request->guest_token);
             } catch (\Throwable $th) {
                 \Cart::instance($request->guest_token)->restore($request->guest_token);
                 \Cart::store($request->guest_token);
             }
            return response([
                "message"=>"Item added",
                "item" => $cartItems,
            ],200);
        } catch (\Throwable $th) {
            return response(["error"=> $th->getMessage()." line: ".$th->getLine()],422);
            //throw $th;
        }
    }
    // public function addToCart(Request $request){
    //     try {

    //         // find current user
    //         $contact = auth('contact')->setToken($request->access_token)->userOrFail();
        
    //         // find vendor
    //         $vendor = Vendor::find($contact->table_id);

    //         // get cart item data from request
    //         $cart = json_decode($request->item_data);

    //         // get existing cart items
    //         Cart::instance($request->guest_token)->restore($request->guest_token);
    //         $oldCart = Cart::instance($request->guest_token)->content()->toArray();
    //         // return response()->json(["data"=>count($oldCart)],200);
    //         // check if requested item exist or not
    //         $exist = null;
    //         if(count($oldCart)>0){
    //             foreach($oldCart as $item){
    //                 if($item['id'] == $cart->id){
    //                    $exist = $item;
    //                 }
    //             }
    //         }

    //         // if item exists, update quantity or add new item
    //         if($exist){
    //             $qty = $exist['qty']+$cart->qty;
    //             Cart::instance($request->guest_token)->update($exist['rowId'], ['qty' => $qty]);
    //         }else{
    //             $item = Cart::instance($request->guest_token)->add((array)$cart);
    //         }

    //         // setup tax
    //         $tax = 0;
    //         try {
    //             if($vendor && $vendor->salesTax && $vendor->salesTax->type == 'percentage'){
    //                 $tax = $vendor->salesTax->value;
    //                 Cart::setGlobalTax($tax);
    //                 Cart::store($request->guest_token);
    //             }else{
    //                 Cart::setGlobalTax($tax);
    //                 Cart::store($request->guest_token);
    //             }

    //         } catch (\Throwable $th) {
    //             Cart::instance($request->guest_token)->restore($request->guest_token);
    //             Cart::store($request->guest_token);
    //         }
    //         return response([
    //             "message"=>"Item added"
    //         ],200);
    //     } catch (\Throwable $th) {
    //         return response(["error"=> $th->getMessage()." line: ".$th->getLine()],422);
    //         //throw $th;
    //     }
    // }

    public function getPosCarts(Request $request){
        try {
            DB::beginTransaction();
            $contact = auth('contact')->setToken($request->access_token)->userOrFail();
            $tax = 0;
            $this->vendor = Vendor::find($contact->table_id);

            // if($this->vendor && $this->vendor->salesTax){
            //     \Cart::instance($request->guest_token)->restore($request->guest_token);
            //     \Cart::instance($request->guest_token)->setGlobalTax($this->vendor->salesTax->value);
            //     \Cart::store($request->guest_token);
            // }else{
            //     \Cart::instance($request->guest_token)->restore($request->guest_token);
            //     \Cart::instance($request->guest_token)->setGlobalTax(0);
            //     \Cart::store($request->guest_token);
            // }
            \Cart::instance($request->guest_token)->restore($request->guest_token);
            $cart = \Cart::instance($request->guest_token)->content()->toArray();
            $amountSubTotal = 0;
            $amountTax = 0;
            $amountTotal = 0;
    
          
    
     
            $amountSubTotal= implode("", explode(",",\Cart::instance($request->guest_token)->subtotal()));
            $amountTax = implode("", explode(",",\Cart::instance($request->guest_token)->tax()));
            // dd($amountTax);
            // $amountDiscount = implode("", explode(",",\Cart::instance($request->guest_token)->discount()));
            // $amountDiscount = \Cart::instance($request->guest_token)->dis_value;
            $cartTotalAmount = implode("", explode(",",\Cart::instance($request->guest_token)->total()));
            // dd($amountSubTotal);
            $amountDiscount =0;
            $item = null;
            $discount = null;
            // return response()->json(["data"=>$cart],200);
            if(collect($cart)->count()>0){
                $item  = collect($cart)->first();
                if($item){
                    if(isset($item['options'][2]->discount)){
                        $discount = $item['options'][2]->discount;
                        if($discount && $discount['value']){
                            if($discount['type'] == "flat"){
                                $amountDiscount = $discount['value'];
                            }else if($discount['type'] == 'percentage'){
                                $amountDiscount = ($discount['value'] / 100) * $cartTotalAmount;
                            }
                        }
                    }
                }
            }
            $amountTotal = $cartTotalAmount - $amountDiscount;
            $discount["amount"] = $amountDiscount;
    
    
            // holding cart
            DB::beginTransaction();
            $carts = DB::table('shoppingcart')->where('instance', $request->guest_token)
            ->where("identifier","!=",$request->guest_token)
            ->get();
            
            $cartDatas = [];
            foreach ($carts as $dbCart) {
                \Cart::instance($request->guest_token)->restore($dbCart->identifier);
                $dbCart->name = implode(" ",explode("_", $dbCart->identifier));
                $cartDatas[] = $dbCart;
            }
            DB::rollBack();
    
            $cart_list = [];
            foreach ($cart as $key => $cartValue) {
                $cart_list[] = $cartValue;
            }
            $cart_list = collect($cart_list)->map(function ($cartValue) {
                // $cartValue["type"] = $cartValue["options"][0]->type;
                $cartValue["type"] = "test";
                return $cartValue;
            })->toArray();
            $byGroup = $this->group_by("type", $cart_list);
            return response([
                "data"=>$cart,
                "cart_list"=>$cart_list,
                "group_cart_list"=>$byGroup,
                "cart_holdings" => $cartDatas,
                "cart_total"=>[
                    "sub_total" => $amountSubTotal,
                    "tax" => $amountTax,
                    "total" => $amountTotal,
                    "discount"=>$discount,
                    "has_discount" => $amountDiscount > 0 ? 1:0,
            ]],200);
        } catch (\Throwable $th) {
            //throw $th;
            // dd($th);
            \Cart::instance($request->guest_token)->destroy();
            return response()->json(["error"=>$th->getMessage()],422);
        }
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

    public function posCartItemDelete(Request $request){
        try {
            \Cart::instance($request->guest_token)->restore($request->guest_token);
            $cart = \Cart::instance($request->guest_token)->content()->toArray();
            $cart = \Cart::content()->toArray();
            foreach ($cart as $key => $c) {
                if($c['rowId'] == $request->rowId){
                    \Cart::remove($c['rowId']);
                }
            }
            \Cart::store($request->guest_token);
            return response(["message"=>"Deleted Successful"],200);
        }catch (\Throwable $th){
            return response(["error"=>$th->getMessage()],422);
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
    public function group_by($key, $data) {
        $result = array();
    
        foreach($data as $val) {
            if(array_key_exists($key, $val)){
                $result[$val[$key]][] = $val;
            }else{
                $result[""][] = $val;
            }
        }
    
        return $result;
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
