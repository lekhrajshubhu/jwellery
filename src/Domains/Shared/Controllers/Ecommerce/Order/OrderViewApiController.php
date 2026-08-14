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

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Order;

use http\Env\Response;
use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Google\Service\Adsense\Cell;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Enq;
use Systha\Jwellery\Domains\Shared\Models\Offer;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Models\OrderItem;
use Systha\firstimpression\Helpers\CmsHelper;
use Systha\Jwellery\Domains\Shared\Models\FrontendMenu;
use Systha\Jwellery\Domains\Shared\Models\StaticContent;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\Jwellery\Domains\Shared\Models\ChatConversation;
use Systha\Jwellery\Domains\Shared\Models\Firstimpression;
use Systha\Jwellery\Domains\Shared\Models\EmailSubscription;
use Systha\Jwellery\Domains\Shared\Models\EcommerceShipping;
use Systha\Jwellery\Domains\Shared\Models\VendorComponentPost;
use Systha\Jwellery\Domains\Shared\Models\VendorMenuComponent;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\APIBaseController;

class OrderViewApiController extends APIBaseController
{
    public function __construct(Request $request)
    {
        parent::__construct($request);
    }
    public function orderDetail($id){

        try {
            $order = Order::find($id);
            // return response(['items'=>$order->items],200);
            $order->tax;
            $order->payment;
            $order->client;
            $order->shippingAddr;
            $order->billingAddr;
            $order->vendor;
            $checkShipping = EcommerceShipping::where('order_id',$order->id)->get();
            $shippings =[];
            if(count($checkShipping)){
                foreach ($order->items as $item) {
                    $item['shipping'] =  EcommerceShipping::select('tracking_number','shipment_provider')->where('tracking_number',$item['tracking_no'])->first();
                }
            }
            $conversation = ChatConversation::where([
                "table_name" =>"orders",
                "table_id" => $order->id,
            ])->first();
            
            return response(["data"=>$order,"conv_id"=>$conversation ? $conversation->id:null],200);
        } catch (\Throwable $th) {
            return response(["error"=>$th->getMessage()],422);
        }
    }

    public function orderList(Request $request){
        $user = auth('contact')->setToken($request->access_token)->userOrFail();
        $this->vendor = Vendor::find($request->vendor_id);
        if($user){

            $orders = Order::select('orders.billing_addr_id',
            'created_at','id','order_no','order_status',
            'order_type','shipping_addr_id','shipping_status',
            'status','amount','total_amount',
            DB::raw('date(orders.created_at) as order_date'))
            ->where([
                'client_id' => $user->table_id,
                'vendor_id' => $this->vendor->id,
            ])
            ->when($request->shipping_status, function ($wh, $st) use ($request) {
                $wh->where('orders.shipping_status', $request->shipping_status);
            })
            ->with('client','shippingAddr')
            ->orderBy('order_date','desc')
            ->paginate(3);


            return response(["data"=>$orders,"user_id"=>$user->id],200);
        }
    }
    public function orderVendorList(Request $request){
        $user = auth('contact')->setToken($request->access_token)->userOrFail();
        if($user->table =='vendors'){
            $this->vendor = Vendor::find($user->table_id);
        }
        if($user){

            $orders = Order::select('orders.billing_addr_id',
            'created_at','id','order_no','order_status',
            'order_type','shipping_addr_id','shipping_status',
            'status','amount','total_amount',
            DB::raw('date(orders.created_at) as order_date'))
            ->where([
                'vendor_id' => $this->vendor->id,
            ])
            ->when($request->shipping_status, function ($wh, $st) use ($request) {
                $wh->where('orders.shipping_status', $request->shipping_status);
            })
            ->with('client','shippingAddr')
            ->orderBy('order_date','desc')
            ->paginate(3);


            return response(["data"=>$orders,"user_id"=>$user->id],200);
        }
    }
    public function findOrder(Request $request)
    {
        $order = Order::where('id', $request->order_id)->with([
            'client', 'billingAddr',
            'pickupAddr', 'deliveryAddr',
            'items','payment',
            'discount','tax'
        ])->first();
        return response([
            'data' => $order,
        ], 200);
    }

    public function orderReturnRequest(Request $request) {
        return response(["data"=>$request->all()],200);
    }

    public function orderSearch(Request $request){
        try {
            $appointment = Order::where(function($query) use($request) {
                $query->where('order_no', 'LIKE', '%'.$request->search.'%');
                    // ->orWhere('sku','LIKE','%'.$request->search.'%');
            })
            ->with('client','conversation')
            ->get();
            return response(["data"=>$appointment],200);
        } catch (\Throwable $th) {
            //throw $th;
        }
    }

}
