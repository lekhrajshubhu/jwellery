<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Order;

use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\OrderItem;
use Systha\Jwellery\Domains\Shared\Models\EcommerceShipping;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\APIBaseController;

class OrdersApiController extends APIBaseController
{
    public function __construct(Request $request)
    {
        parent::__construct($request);
    }
    // $vendorId, $status,$eventId
    public function orders(Request $request)
    {
        $vendor = Vendor::find($request->vendor_id);
        $orders = Order::leftJoin('order_items', 'orders.id', 'order_items.order_id')
            ->leftJoin('addresses', 'addresses.id', 'orders.billing_addr_id')
            ->leftJoin('payments', 'payments.order_id', 'orders.id')
            ->leftJoin('clients', 'clients.id', 'orders.client_id')
            ->select('orders.id as order_id', 'orders.status', 'orders.created_at', 'orders.order_no', 'orders.total_amount',
                'orders.tips_amount',
                'orders.delivery_date', 'orders.pickup_time', 'orders.pickup_date', 'orders.delivery_time', 'orders.order_status',
                'orders.pickup_addr_id', 'orders.fname', 'orders.lname', 'orders.email',
                DB::raw('date(orders.pickup_date) as group_pickup_date'),
                'addresses.add1', 'addresses.city', 'addresses.state as address_state', 'addresses.zip',
                'payments.payment_type', 'payments.cr_last4',
                DB::raw("ifnull(CONCAT(orders.fname,' ', orders.lname), CONCAT(clients.fname,' ',clients.lname)) as customer_name"),
                DB::raw("ifnull(orders.phone, clients.phone_no) as phone")
            )
            ->where('order_items.vendor_id', $vendor->id)
            ->when($request->pickup_date, function ($wh) use ($request) {
                $wh->whereDate('orders.delivery_date', '=', $request->pickup_date);
            })
            ->when($request->start, function ($wh) use ($request) {
                $wh->where('orders.created_at', '>=', $request->start);
            })
            ->when($request->end, function ($wh) use ($request) {
                $wh->where('orders.created_at', '<=', $request->end);
            })
            ->when($request->order, function ($wh) use ($request) {
                $wh->where('orders.order_no', 'like', "%$request->order%");
            })
            ->when($request->order_status, function ($wh, $st) use ($request) {
                $wh->where('orders.order_status', $request->order_status);
            })
            ->when($request->status, function ($wh, $st) use ($request) {
                if ($request->status !== 'all') {
                    $wh->where('orders.status', $request->status);
                }
            })
            ->when($request->has('event_id'), function ($wh, $eventId) {
                $wh->where('orders.event_id', (int) $eventId);
            })
            ->whereNotNull('order_items.menu_item_id')
            ->groupBy('orders.id')
            ->orderBy('group_pickup_date', 'asc')
            ->get()
            ->groupBy('group_pickup_date');

        $refreshTime = SiteSetting::where('code', 'order_refresh_time')->first();
        if ($refreshTime) {
            $refreshTime = $refreshTime->value;
        } else {
            $refreshTime = 10000;
        }
        return response(['data' => $orders, 'refresh_time' => $refreshTime], 200);
    }
    public function orderSingle(Request $request)
    {
        // return response(['data'=>$request->all()],200);
        $datas = Order::leftJoin('clients', 'clients.id', 'orders.useru_id')
            ->select('orders.*', DB::raw("concat(clients.fname, ' ', clients.lname) as client_name"))
        // ->where('orders.vendor_id',$request->vendor_id)
            ->with('items')
            ->where('orders.order_no', 'like', "%$request->order_no%")
        // ->whereIn('orders.status',['new','preparing'])
            ->whereDate('orders.delivery_date', '=', $request->pickup_date)
            ->get();
        return response(['data' => $datas], 200);
    }
    public function ordersClients(Request $request) {
        $datas = Order::leftJoin('clients', 'clients.id', 'orders.useru_id')
        ->select('orders.*',DB::raw('date(orders.created_at) as created_date'))
        ->when(isset($request->shipping_status), function ($wh, $st) use ($request) {
            $wh->where('orders.shipping_status', $request->shipping_status);
        });
        // if($request->status == 'pending'){
        //     $datas = $datas->where('orders.shipping_status','!=','shipped');
        // }
        // if($request->status == 'delivered'){
        //     $datas = $datas->where('orders.shipping_status','shipped');
        // }
        // if($request->start_date && $request->end_date){
        //    $datas =  $datas->whereBetween('orders.created_at', [$request->start_date, $request->end_date]);
        // }
        $datas =  $datas->with('client','vendor')
        ->where('orders.client_id',$request->client_id)
        ->orderBy('orders.created_at','desc')
        ->get()
        ->groupBy('created_date');
        return response(['data' => $datas], 200);
    }
    
    // public function ordersAll(Request $request)
    // {
    //     $datas = Order::leftJoin('clients', 'clients.id', 'orders.useru_id')
    //         ->select('orders.*',DB::raw('date(orders.created_at) as created_date'));
    //         if($request->status){
    //             $allStatus =  explode(",",$request->status);
    //             // return response(['status'=>$allStatus],200);
    //             $status = [];
    //             foreach($allStatus as $stat){
    //                 if($stat !== 'all'){
    //                     array_push($status,$stat);
    //                 }
    //             }
    //             if(sizeof($status)){
    //                 foreach($status as $st){
    //                     if(strtolower($st)=='returned'){
    //                         $datas = $datas->orWhere('orders.order_status','refunded')->orWhere('orders.order_status','return approved');
    //                     }
    //                     else{
    //                         $datas = $datas->orWhere('orders.shipping_status',$st);
    //                     }
    //                 }
    //                 // $datas = $datas->whereIn('orders.shipping_status',$status);
    //             }
    //             else{
    //                 $datas = $datas->where('orders.shipping_status','!=','shipped');
    //             }
    //         }
    //         if($request->start_date && $request->end_date){
    //            $datas =  $datas->whereBetween('orders.created_at', [$request->start_date, $request->end_date]);
    //         }else{
    //             $datas =  $datas->whereDate('orders.created_at','>=',now());
    //         }
    //         $datas =  $datas->where('orders.vendor_id',$request->vendor_id)
    //         ->with('conversation')
    //         ->orderByDesc('orders.created_at')
    //         ->get()
    //         ->groupBy('created_date');
    //         return response(['data' => $datas], 200);

    //     $orders = OrderItem::leftJoin('orders', 'orders.id', 'order_items.order_id')
    //         ->leftJoin('addresses', 'addresses.id', 'orders.billing_addr_id')
    //         ->leftJoin('payments', 'payments.order_id', 'orders.id')
    //         ->leftJoin('clients', 'clients.id', 'orders.client_id')
    //         ->select('orders.id as order_id', 'orders.*',
    //             DB::raw('date(orders.delivery_date) as group_pickup_date'),
    //             'addresses.add1', 'addresses.city', 'addresses.state as address_state', 'addresses.zip',
    //             'payments.payment_type', 'payments.cr_last4',
    //             DB::raw("ifnull(CONCAT(orders.fname,' ', orders.lname), CONCAT(clients.fname,' ',clients.lname)) as customer_name"),
    //             DB::raw("ifnull(orders.phone, clients.phone_no) as phone")
    //         )
    //         ->where('order_items.vendor_id', $vendor->id)
    //         ->when($request->pickup_date, function ($wh) use ($request) {
    //             $wh->whereDate('orders.pickup_date', '=', $request->pickup_date);
    //         })
    //         ->when($request->start, function ($wh) use ($request) {
    //             $wh->where('orders.created_at', '>=', $request->start);
    //         })
    //         ->when($request->end, function ($wh) use ($request) {
    //             $wh->where('orders.created_at', '<=', $request->end);
    //         })
    //         ->when($request->order, function ($wh) use ($request) {
    //             $wh->where('orders.order_no', 'like', "%$request->order%");
    //         })
    //     // ->when($request->order_status, function($wh,$st) use($request){
    //     //     $wh->where('orders.order_status', $request->order_status);
    //     // })
    //         ->when($request->status, function ($wh, $st) use ($request) {
    //             if ($request->status !== 'all') {
    //                 $wh->where('orders.status', $request->status);
    //             }
    //         })
    //         ->when($request->has('event_id'), function ($wh, $eventId) {
    //             $wh->where('orders.event_id', (int) $eventId);
    //         })
    //         ->whereNotNull('order_items.menu_item_id')
    //         ->with('orders.items')
    //         ->groupBy('orders.id')
    //         ->orderBy('group_delivery_date', 'asc')
    //         ->get();
    //     // ->groupBy('group_pickup_date');

    //     $refreshTime = SiteSetting::where('code', 'order_refresh_time')->first();
    //     if ($refreshTime) {
    //         $refreshTime = $refreshTime->value;
    //     } else {
    //         $refreshTime = 10000;
    //     }
    //     return response(['data' => $orders, 'refresh_time' => $refreshTime], 200);
    // }

    public function ordersAll(Request $request)
    {
        try {
            $contact = auth('contact')->setToken($request->access_token)->userOrFail();

            if($contact->table == 'vendors'){
                $orders = Order::where([
                    "vendor_id" => $contact->table_id,
                ])
                ->when($request->status, function($wh, $status){
                    if($status !='all'){
                        $wh->where('order_status',$status);
                    }
                })
                ->with('client')
                ->get();

                return response(["data"=>$orders],200);
            }else{
                return response(["data"=>"Error"],422);
            }
        } catch (\Throwable $th) {
            return response(["data"=>$th->getMessage()],422);
        }
    }


    public function orderItemFind($id) {
       $item = OrderItem::find($id);
       $item->inventory;
       $item->order;
       return response(['data'=>$item],200);
    }
    public function ordersViewAll(Request $request)
    {
        $datas = Order::leftJoin('clients', 'clients.id', 'orders.useru_id')
            ->select('orders.*', DB::raw("concat(clients.fname, ' ', clients.lname) as client_name"))
            ->where('orders.vendor_id', $request->vendor_id)
            ->with('items')
            ->whereIn('orders.status', ['ready'])
            ->whereDate('orders.delivery_date', '=', $request->pickup_date)
            ->get();
        return response(['data' => $datas], 200);

        $orders = OrderItem::leftJoin('orders', 'orders.id', 'order_items.order_id')
            ->leftJoin('addresses', 'addresses.id', 'orders.billing_addr_id')
            ->leftJoin('payments', 'payments.order_id', 'orders.id')
            ->leftJoin('clients', 'clients.id', 'orders.client_id')
            ->select('orders.id as order_id', 'orders.*',
                DB::raw('date(orders.delivery_date) as group_pickup_date'),
                'addresses.add1', 'addresses.city', 'addresses.state as address_state', 'addresses.zip',
                'payments.payment_type', 'payments.cr_last4',
                DB::raw("ifnull(CONCAT(orders.fname,' ', orders.lname), CONCAT(clients.fname,' ',clients.lname)) as customer_name"),
                DB::raw("ifnull(orders.phone, clients.phone_no) as phone")
            )
            ->where('order_items.vendor_id', $vendor->id)
            ->when($request->pickup_date != null, function ($wh) use ($request) {
                $wh->whereDate('orders.delivery_date', '=', $request->pickup_date);
            })
            ->when($request->start != null, function ($wh) use ($request) {
                $wh->where('orders.created_at', '>=', $request->start);
            })
            ->when($request->end != null, function ($wh) use ($request) {
                $wh->where('orders.created_at', '<=', $request->end);
            })
            ->when($request->order != null, function ($wh) use ($request) {
                $wh->where('orders.order_no', 'like', "%$request->order%");
            })
        // ->when($request->order_status != null, function($wh,$st) use($request){
        //     $wh->where('orders.order_status', $request->order_status);
        // })
            ->when($request->status != null, function ($wh, $st) use ($request) {
                if ($request->status !== 'all') {
                    $wh->where('orders.status', $request->status);
                }
            })
            ->when($request->has('event_id'), function ($wh, $eventId) {
                $wh->where('orders.event_id', (int) $eventId);
            })
            ->whereNotNull('order_items.menu_item_id')
            ->with('orders.items')
            ->groupBy('orders.id')
            ->orderBy('group_delivery_date', 'asc')
            ->get();
        // ->groupBy('group_pickup_date');

        $refreshTime = SiteSetting::where('code', 'order_refresh_time')->first();
        if ($refreshTime) {
            $refreshTime = $refreshTime->value;
        } else {
            $refreshTime = 10000;
        }
        return response(['data' => $orders, 'refresh_time' => $refreshTime], 200);
    }

    public function findOrder(Request $request)
    {
        $order = Order::where('id', $request->order_id)->with([
            'client', 'billingAddr',
            'pickupAddr', 'deliveryAddr',
            'items','payment',
            'discount','tax'
        ])->first();
        $checkShipping = EcommerceShipping::where('order_id',$order->id)->get();
        $shippings =[];
        if(count($checkShipping)){
            foreach ($order->items as $item) {
                $item['shipping'] =  EcommerceShipping::select('tracking_number','shipment_provider')->where('tracking_number',$item['tracking_no'])->first();
            }
        }
        $shippings = EcommerceShipping::where('order_id', $order->id)->get();
        foreach ($shippings as $ship) {
            $ship['items'] = OrderItem::where(['tracking_no'=> $ship->tracking_number])->get();
        }
        $this->vendor = $this->vendor ? $this->vendor: $order->vendor;
        
        return response([
            'data' => $order,
            'vendor_locations' => $this->vendor->vendorLocations,
            'shipping' => $shippings,
        ], 200);
    }

    public function updateType(Request $request)
    {
        try {
            $order = Order::find($request->order_id);
            $order->order_type = $request->order_type;
            $order->update();
            return response(['message' => "Success"], 200);
        } catch (\Throwable $th) {
            return response(['message' => "Failed"], 422);
        }
    }
    public function updateStatus(Request $request)
    {
        try {
            DB::beginTransaction();
            $order = Order::find($request->order_id);
            $order->status = $request->status;
            if(isset($request->shipping_status)){
                $order->shipping_status = $request->shipping_status;
            }
            if($request->shipping_status == 'shipped') {
                OrderItem::where(['order_id'=>$order->id])->update(["is_shipped"=>1]);
            }
            // $order->useru_id = $request->client_id;
            // $order->deliver_by = $request->deliver_by ?? null;
            // if (isset($order->deliver_by)) {
            //     $order->deliverd_on = now();
            // }
            $order->update();
            // $message = $this->sms($order);
            DB::commit();
            return response(['message' => "Success", 'data' => "Success"], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response(['message' => "Failed - " . $th->getMessage()], 422);
        }
    }

    public function sms($order)
    {
        // dd($order);
        // $request->request->add(['phone_number' => $order->client->contact->mobile_no]);
        // $request->request->add(['phone_number' => '+15123378897']);
        // $phone_no = '+15123378897';
        $phone_no = "+1" . $order->client->phone_no;

        $template = EmailTemplate::where('code', 'order_status_changed')
            ->where('is_deleted', 0)
            ->orderByDesc('updated_at')
            ->first();
        $message = (new OrderMapper($order))->mapper($template);

        if (default_company('send_reservation_sms') && default_company('send_reservation_sms') !== "true") {
            return response()->json(['message' => 'Send sms feature has been turned off'], 401);
        }

        $sms = new SMSSender(default_company('sms_sid'), default_company('sms_auth_token'));
        $response = $sms->sendSms(
            $phone_no,
            default_company('sms_phone_number'),
            strip_tags($message)
        );
        $res = json_decode($response, true);
        if ($res['status'] === 400 || $res['status'] === 500 || $res['status'] === 401) {
            SmsLog::create([
                "user_id" => 1,
                "is_sent" => 0,
                "error" => $res['message'],
                "userc_id" => 1,
                "phone_number" => $phone_no,
                "table_id" => $order->id,
                "table_name" => 'orders',
                "created_at" => now(),
            ]);
            return $res['message'];
        }
        return SmsLog::create([
            "user_id" => 1,
            "is_sent" => 1,
            "userc_id" => 1,
            "message" => $res['body'],
            "phone_number" => $phone_no,
            "table_id" => $order->id,
            "table_name" => 'orders',
            "created_at" => now(),
        ]);
    }
    public function clientOrders(Request $request)
    {
        return response(["data"=>$request->all()],200);
        $orders = OrderItem::leftJoin('orders', 'orders.id', 'order_items.order_id')
            ->leftJoin('addresses', 'addresses.id', 'orders.billing_addr_id')
            ->leftJoin('clients', 'clients.id', 'orders.client_id')
            ->select('orders.id as order_id', 'orders.status', 'orders.created_at', 'orders.order_no', 'orders.amount',
                'orders.delivery_date', 'orders.delivery_time', 'orders.order_status',
                DB::raw('date(orders.delivery_date) as group_pickup_date'),
                'addresses.add1', 'addresses.city', 'addresses.state as address_state', 'addresses.zip',
                DB::raw("ifnull(CONCAT(orders.fname,' ', orders.lname), CONCAT(clients.fname,' ',clients.lname)) as customer_name"),
                DB::raw("ifnull(orders.phone, clients.phone_no) as phone")
            )

            // ->when($request->delivery_date, function ($wh) use ($request) {
            //     $wh->whereDate('orders.delivery_date', '=', $request->pickup_date);
            // })
            // ->when($request->start, function ($wh) use ($request) {
            //     $wh->where('orders.created_at', '>=', $request->start);
            // })
            // ->when($request->end, function ($wh) use ($request) {
            //     $wh->where('orders.created_at', '<=', $request->end);
            // })
            // ->when($request->order, function ($wh) use ($request) {
            //     $wh->where('orders.order_no', 'like', "%$request->order%");
            // })
            // ->when($request->order_status, function ($wh, $st) use ($request) {
            //     $wh->where('orders.order_status', $request->order_status);
            // })
            ->when($request->status, function ($wh, $st) use ($request) {
                    $wh->where('orders.status', $request->status);
            })
            // ->when($request->has('event_id'), function ($wh, $eventId) {
            //     $wh->where('orders.event_id', (int) $eventId);
            // })
            ->whereNotNull('order_items.menu_item_id')
            ->where('orders.client_id', $request->client_id)
            ->groupBy('orders.id')
            ->orderBy('orders.created_at', 'desc')
            ->get()
            ->groupBy('group_delivery_date');

        $refreshTime = SiteSetting::where('code', 'order_refresh_time')->first();
        if ($refreshTime) {
            $refreshTime = $refreshTime->value;
        } else {
            $refreshTime = 10000;
        }
        return response(['data' => $orders, 'refresh_time' => $refreshTime], 200);
    }

    public function orderEmailReceipt(Request $request)
    {
        try {
            $order = Order::find($request->order_id);
            if ($order->email) {
                $email = Mail::to($order->email)->send((new SendOrderDetailMail($order))->subject("New order {$order->order_no} received"));
                if ($email) {
                    return response(["message" => "Receipt has been sent to your email"], 200);
                } else {
                    return response(["message" => "Failed to send email"], 422);
                }
            } else {
                return response(["message" => "No email found"], 422);
            }
            //code...
        } catch (\Throwable $th) {
            return response(['message' => 'Failed to send email' . $th->getMessage()], 422);
        }
    }
}
