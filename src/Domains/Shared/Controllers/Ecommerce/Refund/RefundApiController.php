<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Refund;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\OrderItem;
use Systha\Jwellery\Domains\Shared\Models\OrderReturn;
use Systha\Jwellery\Domains\Shared\Models\OrderReturnDetail;
use Tymon\JWTAuth\Exceptions\UserNotDefinedException;

class RefundApiController extends Controller
{

    public function request(Request $request){
        try {
            $client = auth('contact')->setToken($request->access_token)->userOrFail();
            $vendor = Vendor::first();
            $client->user()->sendMessage($vendor, implode('<br/>', [
                "Order Return Request",
                "<a href='/#/order/$request->order_id'>Go To Order</a>",
                $clientName = "Name : $client->fname $client->lname",
                $addr = $request->reason??"Requested",
                // $addr1 = "$newAddress->city, $newAddress->state - $newAddress->zip"
                // $addr1 = "test"s
            ]));
            return response(['data'=>"success"],200);
            //code...
        } catch (\Throwable $th) {
            return response(['error'=>$th->getMessage()." ".$th->getLine(). " ".$th->getFile()],422);
            //throw $th;
        }
    }

    public function fetchReturnRequest(Request $request)
    {
        try {
            // return response(['req'=>$request->all()],200);
            if($request->orderId){
                $order = Order::find($request->orderId);
                $orderItems = $order->items()->has('returnRequest')->get();
                return response(['items'=>$orderItems],200);
            }
        } catch (\Throwable $th) {
            return response(['error'=>$th->getMessage()." ".$th->getLine(). " ".$th->getFile()],422);
            //throw $th;
        }
    }

    public function approve(Request $request)
    {
        $items = OrderItem::where('is_deleted', 0)->whereIn('id', Arr::except($request->all(),'access_token'))->orderBy('created_at', 'desc')->get();

        DB::beginTransaction();

        try {
            if ($items) {
                foreach ($items as $k => $v) {
                    # code...

                    // update order item status
                    OrderItem::where('is_deleted', 0)->where('id', $v->id)->update(['status' => 'return approved']);
                    Order::where('is_deleted', 0)->where('id', $v->order_id)->update(['order_status' => 'return approved']);

                    $orderReturn = OrderReturn::updateOrCreate(
                        [
                            'order_no' => $v->order->order_no,
                            'order_id' => $v->order_id,
                            'order_item_id' => $v->id,
                            'vendor_id' => $v->order->vendor_id ?: NULL,
                        ],
                        [
                            'date' => date('Y-m-d H:i:s'),
                            'order_no' => $v->order->order_no,
                            'item_name' => $v->inventory->product->name . ' ( ' . $v->inventory->name . ' )',
                            'order_id' => $v->order_id,
                            'order_item_id' => $v->id,
                            'vendor_id' => $v->order->vendor_id ?: NULL,
                            'price' => $v->amount,
                            'tax' => $v->order->tax ? $v->order->tax->applied_amount : NULL,
                            'created_at' => date('Y-m-d H:i:s'),
                            'userc_id' => Auth::id() ?: NULL,
                        ]
                    );

                    OrderReturnDetail::updateOrCreate(
                        [
                            'order_return_id' => $orderReturn->id,
                            'order_id' => $orderReturn->order_id,
                            'vendor_id' => $orderReturn->vendor_id ?: NULL,
                        ],
                        [
                            'order_return_id' => $orderReturn->id,
                            'order_id' => $orderReturn->order_id,
                            'vendor_id' => $orderReturn->vendor_id ?: NULL,
                            'return_reason' => $request->return_reason,
                            'comment' => $request->comment,
                            'status' => $v->status,
                            'userc_id' => Auth::id() ?: NULL,
                        ]
                    );
                }


                // send mail to vendor and client
                // $mailOrderItems = $this->mailOrderItems($request);
                // dd($mailOrderItems);
                // $this->sendReturnEmails($mailOrderItems);
            }
            DB::commit();
            return response(['message' => 'Return Request Approved!'], 200);
        } catch (\Exception $e) {
            // dd($e->getMessage(),$e->getLine());
            DB::rollBack();
            return response(["message" => $e->getMessage()], 500);
        }
    }

}
