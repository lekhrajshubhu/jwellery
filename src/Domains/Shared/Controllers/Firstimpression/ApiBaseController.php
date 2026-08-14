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

namespace Systha\Jwellery\Domains\Shared\Controllers\Firstimpression;

use http\Env\Response;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;

class ApiBaseController extends Controller
{
    protected $template, $vendor;
    public function __construct()
    {
        // Keep the base controller side-effect free for route discovery.
        $this->vendor = Vendor::find(1);
    }
    // public function updateCart(Request $request){
    //     \Cart::instance($request->guest_token)->restore($request->guest_token);
    //     $cart = \Cart::instance($request->guest_token)->content()->toArray();
    //     if($cart){
    //         foreach ($cart as $cartItem) {
    //             $inv= Inventory::find($cartItem['id']);
    //             if($inv){
    //                 if($request->access_token){
    //                     $user = auth()->setToken($request->access_token)->userOrFail();
    //                     if($user->user()->client_type == 1){
    //                         \Cart::update($cartItem['rowId'], ['price' => $inv->selling_price]);
    //                     }else{
    //                         \Cart::update($cartItem['rowId'], ['price' => $inv->retail_price]);
    //                     }
    //                 }else{
    //                     \Cart::update($cartItem['rowId'], ['price' => $inv->retail_price]);
    //                 }
    //             }
    //         }
    //         \Cart::store($request->guest_token);
    //     }else{
    //         \Cart::store($request->guest_token);
    //     }
    //     return $cart;
    // }

    
}
