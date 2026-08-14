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
use http\Env\Response;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Google\Service\Adsense\Cell;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Enq;
use Systha\Jwellery\Domains\Shared\Models\Offer;
use Illuminate\Support\Facades\Session;
use Systha\Jwellery\Domains\Shared\Models\StateTax;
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
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\ApiBaseController;

class FirstimpressionStateTaxApiController extends ApiBaseController
{
    public function __construct()
    {
        parent::__construct();
    }
    public function defaultSalesTax($request) {
        $tax = 0;
        if($this->vendor && $this->vendor->salesTax){
            \Cart::instance($request->guest_token)->restore($request->guest_token);
            if($this->vendor && $this->vendor->salesTax && $this->vendor->salesTax->type == 'percentage'){
                $tax = $this->vendor->salesTax->value;
                \Cart::instance($request->guest_token)->setGlobalTax($tax);
                \Cart::store($request->guest_token);
            }else{
                \Cart::instance($request->guest_token)->setGlobalTax($tax);
                \Cart::store($request->guest_token);
            }
            return response(["message"=>"updated"],200);
        }else{
            \Cart::instance($request->guest_token)->restore($request->guest_token);
            \Cart::setGlobalTax(0);
        }
    }
    public function cartTaxUpdate(Request $request){
        // header('Access-Control-Allow-Origin:*');

        $tax = null;
        $storeType = "RI";
        if($request->has('access_token')){
                $user = auth()->setToken($request->access_token)->userOrFail();
                $user= $user->user();
                if($user){
                    $storeType = $user->store_type;
                }
                if($storeType == 'RI'){
                    $this->defaultSalesTax($request);
                }else{
                    \Cart::instance($request->guest_token)->restore($request->guest_token);
                    \Cart::instance($request->guest_token)->setGlobalTax(0);
                    \Cart::store($request->guest_token);
                }
        }else{
            $tax = StateTax::where(['state'=>$request->state_code, 'is_deleted'=>0])->first();
            if($tax){
                \Cart::instance($request->guest_token)->restore($request->guest_token);
                \Cart::instance($request->guest_token)->setGlobalTax($tax->tax_value);
                \Cart::store($request->guest_token);
            }else{
                $this->defaultSalesTax($request);
            }
        }
        // $tax = \Cart::instance($request->guest_token)->tax();
        // dd($tax);
        return response(["data"=>$tax],200);
    }

}
