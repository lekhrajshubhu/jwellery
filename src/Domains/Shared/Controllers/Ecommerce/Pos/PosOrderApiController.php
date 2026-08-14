<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos;

use Exception;
use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Illuminate\Http\Request;
// use Systha\Jwellery\Domains\Auth\Models\Client;
// use Systha\Jwellery\Domains\Shared\Models\SmsLog;
// use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Illuminate\Support\Facades\DB;
// use App\Http\Controllers\Controller;
// use Systha\Jwellery\Domains\Shared\Models\Contact;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Support\OrderMapper;
use Systha\Jwellery\Domains\Shared\Services\ProgrammableSMS\SMSSender;
use Systha\systhaecommerce\Http\Controllers\Order\OrderStoreController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Firebase\FirebaseNotificationApiController;
// use Systha\FoodTruck\Lib\Mapper\OrderMapper;
// use Systha\FoodTruck\Lib\ProgrammableSMS\SMSSender;
// use Systha\FoodTruck\Http\Controllers\Api\V2\ClientDefaultController as Controller;
// use Systha\FoodTruck\Http\Controllers\Order\OrderStoreController;
// use Systha\FoodTruck\Traits\CratesOnSkates\AdditionalChargesTrait;
// use Systha\FoodTruck\Http\Controllers\Api\V2\Firebase\FirebaseNotificationApiController;
// use Systha\FoodTruck\Mail\SendOrderDetailMail;
// use Systha\Jwellery\Domains\Shared\Models\EmailTemplate;
// use Systha\Jwellery\Domains\Shared\Models\Order;
// use Systha\Jwellery\Domains\Shared\Models\OrderItem;
// use Systha\Jwellery\Domains\Shared\Models\SmsLog;
// use Systha\Jwellery\Domains\Shared\Models\TaxMaster;
// use Systha\Jwellery\Domains\Shared\Models\Vendor;

class PosOrderApiController extends Controller
{
    // use AdditionalChargesTrait;
    // $vendorId, $status,$eventId
    public function orderList(Request $request)
    {
        // return response(["data"=>$request->all()],200);
        // return response()
        $contact = auth('contact')->setToken($request->access_token)->userOrFail();
        $orders = Order::where([
            // "is_pos"=>1,
            "vendor_id"=>$contact->table_id,
        ])
        ->with('items','shippingAddr', 'client')
        ->orderByDesc('created_at')
        ->paginate(10);

        // return response(["Data"=>$user],200);
        // $orders = Order::leftJoin('order_items', 'orders.id', 'order_items.order_id')
        //     ->leftJoin('addresses', 'addresses.id', 'orders.billing_addr_id')
        //     ->leftJoin('payments', 'payments.order_id', 'orders.id')
        //     ->leftJoin('clients', 'clients.id', 'orders.client_id')
        //     ->leftJoin('vendors', 'orders.vendor_id', 'vendors.id')
        //     ->leftJoin('contacts', function($join) {
        //         $join->where('contacts.table','vendors')
        //         ->on('contacts.table_id','vendors.id');
        //     })
        //     ->select('orders.id as order_id', 'orders.status', 'orders.created_at', 'orders.order_no', 'orders.total_amount',
        //         'orders.tips_amount', 'orders.vendor_id', 'orders.client_id',
        //         'orders.delivery_date', 'orders.pickup_time', 'orders.pickup_date', 'orders.delivery_time', 'orders.order_status',
        //         'orders.pickup_addr_id',
        //         //  'orders.fname', 'orders.lname', 'orders.email',
        //         DB::raw('date(orders.pickup_date) as group_pickup_date'),
        //         'addresses.add1', 'addresses.city', 'addresses.state as address_state', 'addresses.zip',
        //         'payments.payment_type', 'payments.cr_last4',
        //         // DB::raw("ifnull(CONCAT(orders.fname,' ', orders.lname), CONCAT(clients.fname,' ',clients.lname)) as customer_name"),
        //         // DB::raw("ifnull(orders.phone, clients.phone_no) as phone"),
        //         'vendors.name as truck_name', DB::raw("ifnull(contacts.phone_no, contacts.mobile_no) as truck_phone"),
        //     )
        //     // ->when($request->order_no, function ($wh) use ($request) {
        //     //     $wh->where('orders.order_no', 'like', "%$request->order_no%");
        //     // })
        //     ->when($request->status, function ($wh, $st) use ($request) {
        //         $wh->where('orders.status', $request->status);
        //     })
        //     // ->when($request->pickup_date, function ($wh, $st) use ($request) {
        //     //     $wh->whereDate('orders.pickup_date','>=',$request->pickup_date);
        //     // })
            
        //     // ->when($request->order_status, function ($wh, $st) use ($request) {
        //     //     $wh->where('orders.order_status', $request->order_status);
        //     // })

        //     // ->where('orders.is_pos',1)
        //     ->groupBy('orders.id')
        //     ->orderBy('group_pickup_date', 'asc')
        //     ->get()
        //     ->groupBy('group_pickup_date');

        return response(['data' => $orders], 200);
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
    public function ordersAll(Request $request)
    {
        $datas = Order::leftJoin('clients', 'clients.id', 'orders.useru_id')
            ->select('orders.*', DB::raw("concat(clients.fname, ' ', clients.lname) as client_name"))
            ->where('orders.vendor_id', $request->vendor_id)
            ->with('items')
            ->whereIn('orders.status', ['new', 'preparing'])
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
                $wh->whereDate('orders.pickup_date', '=', $request->pickup_date);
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
        $order = Order::find($request->order_id);
        $order->client;
        $order->vendor->contact;
        $order->items;
        $order->payment;
        // return response()->json(["data"=>$order->client]);
        $tax = TaxMaster::where(['tax_code' => 'sales_tax', 'vendor_id' => $request->vendor_id])->pluck('value')->first();
        return response(["data"=>$order],200);
        // $subTotal = 0;
        // $items = $order->items;
        // foreach ($order->items as $item) {
        //     $subTotal += $item['amount'];
        //     if (sizeof($item['varients']) > 0) {
        //         foreach ($item['varients'] as $var) {
        //             $subTotal += $var['amount'];
        //         }
        //     }
        // }
      
        // $taxAmount = (($tax / 100) * $subTotal);
        // $total = round(($subTotal + $taxAmount), 2);

        // // $order = Order::where('id', $request->order_id)
        // //     ->with(['client','pickupAddr', 'deliveryAddr', 'items.varients'])
        // //     ->first();
        // //    return response(["data"=>$order],200);
        
        // $totalData = [
        //     'tax_amount' => $taxAmount,
        //     'tips' => $order->tips_amount,
        //     'sub_total' => $subTotal,
        //     'tax_percentage' => $tax,
        //     'service_charge' => $order->service_charge,
        //     'total' => $order->total_amount,
        //     'payment_by' => $order->payment ? $order->payment->payment_type:'',
        //     'last_digit' => $order->payment ? $order->payment->cr_last4:'',
        // ];

        // return response([
        //     'data' => $order,
        //     'totalData' => $totalData,
        //     'tax_amount' => $taxAmount,
        //     'tips' => $order->tips_amount,
        //     'sub_total' => $subTotal,
        //     'tax_percentage' => $tax,
        //     'total' => $order->total_amount,
        //     'payment_by' => $order->payment ? $order->payment->payment_type:'',
        //     'last_digit' => $order->payment ? $order->payment->cr_last4:'',
        // ], 200);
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
        // switch($request->status){
        //     case 'accept':
        //         break;
        //     case 'reject':
        //         break;
        //     default:
        // }
        try {
            DB::beginTransaction();
            $order = Order::query()->find($request->order_id);
            $order->status = $request->status;
            $order->useru_id = $request->client_id;
            $order->deliver_by = $request->deliver_by ?? null;
            if (isset($order->deliver_by)) {
                $order->deliverd_on = now();
            }
            $order->update();
            DB::commit();
            return response(["data"=>"Success"],200);
            $notification = [];
            // message
            if (strtolower($order->status) == 'ready') {

                // $orderController = new OrderStoreController();
                // $paymentDetails = $orderController->withClient($order->client)->withRequest($request)->initStripePayment($this->paymentData($order));
                // $newpayment = $orderController->storePaymentByStripe($request, $paymentDetails, $order);


                if(siteSettingsValue('sms_on_order_receive_ready')) {
                    $this->textMessage($order->client, "Order Ready [#$order->id]. \nYour order is ready for pick up");
                }
                $order->vendor->sendMessage($order->client, implode('<br/>', [
                    "Order Ready",
                    "<a href='/#/order/$order->id'>Go To Order</a>",
                    "Your order is ready for pick up",
                ]));
                $notification['message'] = 'Your order is ready for pick up';
                try {
                    $firebase = new FirebaseNotificationApiController();
                    $firebase->sendNotification($order->client->contact, $order->vendor->contact, 'Order Ready', 'Your order is ready for pick up');
                    $notification['firebase'] = 'sent';
                } catch (\Exception $exception) {
                    Log::error($exception->getMessage(), [
                        'context' => 'firebase-notification','file' => $exception->getFile(),'line' => $exception->getLine()
                    ]);
                    $notification['firebase'] = $exception->getMessage();
                }
            }
            DB::commit();
            return response(['message' => "Success", 'data' => $notification], 200);
            $message = $this->sms($order);
            DB::commit();
            return response(['message' => "Success", 'data' => $message], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response(['message' => "Failed - " . $th->getMessage()], 422);
        }
    }

    function paymentData(Order $order) : array {
        $data = [];
        $payment_data = json_decode($order->payment_data);
        if(isset($payment_data->payment_gateway)) {
            $data['payment_gateway'] = $payment_data->payment_gateway;
        }
        if(isset($payment_data->vendor)) {
            $data['vendor'] = $payment_data->vendor;
        }
        return array_merge((array) $payment_data, $data);
    }

    private function getPhone($contact) : string {
        $phone =  $contact->mobile_no ?? $contact->phone_no;
        $phone = preg_replace('/[^0-9]/', '', $phone);
        return '+1' . $phone;
    }
    private function textMessage($client, $message)
    {
        $log = SmsLog::query()->create([
            'user_id' => 1, 'phone_number' => $this->getPhone($client->contact),'message' => $message,
            'table_name' => $client->getTable(),'table_id' => $client->id,
        ]);
        try {
            $sms_sid = default_company('sms_sid');
            $sms_auth_token = default_company('sms_auth_token');
            $phone_number = default_company('phone_number');
            throw_unless($sms_sid, new Exception('Sms SID not configured [default company]'));
            throw_unless($sms_auth_token, new Exception('Sms Auth Token not configured [default company]'));
            throw_unless($phone_number, new Exception('Phone number not configured [default company]'));
            $smsSender = new SMSSender($sms_sid, $sms_auth_token);
            $smsSender->sendSms($this->getPhone($client->contact), $phone_number, $message);
        } catch (\Throwable $th) {
            $log->is_sent = 0;
            $log->error = $th->getMessage();
            $log->save();
            Log::error($th->getMessage(), [
                'context' => 'Order Ready text sms', 'file' => $th->getFile(), 'line' => $th->getLine(),
            ]);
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
        // $vendor =  Vendor::find($request->vendor_id);
        $clientId = Vendor::find($request->client_id);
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
            ->where('order_items.vendor_id', $vendor->id)
            ->when($request->delivery_date != null, function ($wh) use ($request) {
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
            ->when($request->order_status != null, function ($wh, $st) use ($request) {
                $wh->where('orders.order_status', $request->order_status);
            })
            ->when($request->status != null, function ($wh, $st) use ($request) {
                if ($request->status !== 'all') {
                    $wh->where('orders.status', $request->status);
                }
            })
            ->when($request->has('event_id'), function ($wh, $eventId) {
                $wh->where('orders.event_id', (int) $eventId);
            })
            ->whereNotNull('order_items.menu_item_id')
            ->groupBy('orders.id')
            ->orderBy('group_delivery_date', 'asc')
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

    public function posOrderDetail(Request $request){
        try{
            $order = Order::find($request->order_id);
            $order->items;
            $order->client;
            $order->shippingAddr;
            $order->vendor->vendorLocations;
            $order->tax;
            $order->returnRequest;
            
            return response(['data'=> $order], 200);
        }catch (\Throwable $th) {
            return response(['error'=> $th->getMessage()], 422);
        }
    }    
}
