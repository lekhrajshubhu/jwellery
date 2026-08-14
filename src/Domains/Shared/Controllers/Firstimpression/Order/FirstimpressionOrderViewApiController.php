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

namespace Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Order;

use http\Env\Response;
use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Google\Service\Adsense\Cell;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Enq;
use Systha\Jwellery\Domains\Shared\Models\Offer;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Models\OrderItem;
use Systha\firstimpression\Helpers\CmsHelper;
use Systha\Jwellery\Domains\Shared\Models\FrontendMenu;
use Systha\Jwellery\Domains\Shared\Models\OrderReturn;
use Systha\Jwellery\Domains\Shared\Models\StaticContent;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\Jwellery\Domains\Shared\Models\Firstimpression;
use Systha\Jwellery\Domains\Shared\Models\EmailSubscription;
use Systha\Jwellery\Domains\Shared\Models\VendorComponentPost;
use Systha\Jwellery\Domains\Shared\Models\VendorMenuComponent;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\ApiBaseController;

class FirstimpressionOrderViewApiController extends ApiBaseController
{
    public function __construct()
    {
        parent::__construct();
    }   
    public function orderDetail($id){

        try {
            $order = Order::find($id);
            $order->tax;
            $order->payment;
            $order->client;
            $order->prints;
            $order->shippingAddr;
            $order->billingAddr;
            $order['shippings'] =$order->shipping()->select('tracking_number','created_at')->get();
            
            $order['return_requests'] = OrderReturn::where('order_id',$order->id)->with('reason')->get();
            
            $orderItems = $order->items()->get()->groupBy('group_id');
            // return $orderItems;
            $formattedItems = [];
            foreach ($orderItems as $key => $item) {
                 $amount = 0;
                 foreach ($item as $i) {
                     $amount += ($i['amount'] * $i['quantity']);
                 }
                 $formattedItems[$key]['group_image'] = Arr::collapse($orderItems[$key]->toArray())['group_img'];
                 $formattedItems[$key]['amount'] = $amount;
                 $formattedItems[$key]['qty'] = $item[0]['quantity'];
                 $formattedItems[$key]['status'] = $item[0]['status'];
                 $formattedItems[$key]['name'] = $item[0]->inventory->name;
                 $formattedItems[$key]['items'] = $item->toArray();
                 $formattedItems[$key]['is_shipped'] = $item[0]->is_shipped;
                 $formattedItems[$key]['inv_code'] = $item[0]->inv_code;
                 $formattedItems[$key]['prints'] = $order->prints()->where(["group_id"=>$key])->get();
            }
            return response(["order_items"=>(array)$formattedItems,"order"=>$order],200);
        } catch (\Throwable $th) {
            return response(["error"=>$th->getMessage()],422);
        }
    }
    public function group_by($key, $data) {
        $result = array();
        foreach ($data as $val) {
            if (array_key_exists('group_id', $val)) {
                $result[$val['group_id']][] = $val;
            } else {
                $result[""][] = $val;
            }
        }
        return $result;
    }

    public function orderListClient(Request $request){
        $user = auth('contact')->setToken($request->access_token)->userOrFail();
        if($user){
            $orders = Order::select('orders.billing_addr_id',
            'created_at','id','order_no','order_status',
            'order_type','shipping_addr_id','shipping_status',
            'status','amount','total_amount','wholesell_amount',
            DB::raw('date(orders.created_at) as order_date'))
            ->where([
                'client_id' => $user->table_id,
                'vendor_id' => $this->vendor->id,
            ])
            ->when($request->shipping_status, function ($wh, $st) use ($request) {
                $wh->where('orders.shipping_status', $request->shipping_status);
            })
            ->with('client','shippingAddr')
            ->orderByDesc('created_at')
            ->paginate(10);


            return response(["data"=>$orders,"user_id"=>$user->table_id],200);
        }
    }
    public function orderListVendor(Request $request){
        $user = auth('contact')->setToken($request->access_token)->userOrFail();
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
                if($request->shipping_status !='all'){
                    if($request->shipping_status =='archived'){
                        $wh->where('orders.status', $request->shipping_status);
                    }else{
                        $wh->where('orders.shipping_status', $request->shipping_status);
                        // ->where('orders.status','!=','archived');
                    }
                }
            })
            ->when($request->start_date && $request->end_date, function($wh) use($request) {
                $wh->whereBetween('orders.created_at', [$request->start_date, $request->end_date]);
            })

            ->with('client','shippingAddr')
            ->orderByDesc('created_at')
            ->paginate(10);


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

}
