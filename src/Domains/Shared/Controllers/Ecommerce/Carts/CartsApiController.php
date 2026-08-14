<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Carts;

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

class CartsApiController extends Controller
{
    use ComponentsTrait, AdditionalChargesTrait, PendingClientsTrait;
    use TemplateRenderTrait;
    protected $tipAmount, $vendor;
    protected $defaultPaymentCredential;
    protected $convenience_fee;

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
  
}



