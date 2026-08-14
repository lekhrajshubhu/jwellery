<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\OrderItem;
use Systha\Jwellery\Domains\Shared\Models\OrderReturn;
use Systha\Jwellery\Domains\Shared\Models\ChatConversation;
use Systha\Jwellery\Domains\Shared\Models\OrderReturnDetail;

class PosReturnRequestApiController extends Controller
{
    public function posReturnRequest(Request $request)
    {
        $request->validate([
            'return_reason' => 'required',
        ], [
            'return_reason.required' => 'Please specify your reason for a return',
        ]);
    
        // return response()->json(["data"=>json_decode($itemIds, true)])->setStatusCode(Response::HTTP_OK);
        // $itemIds = json_decode($request->input('item_id'), true);
        // $items = OrderItem::where('is_deleted', 0)->whereIn('id', $itemIds)->orderBy('created_at', 'desc')->get();
        $item = OrderItem::find($request->item_id);
        // $item = $request->item_id;
        // return response(["data"=>$items],200);
        DB::beginTransaction();
 
        try {
            // if ($items) {
 
                // foreach ($items as $key => $item) {
                        $item->update(['status' => 'return request']);
                        Order::where('is_deleted', 0)->where('id', $item->order_id)->update(['status' => 'return request']);
 
                        $orderReturn = OrderReturn::updateOrCreate([
                            'order_no' => $item->order->order_no,
                            'order_id' => $item->order_id,
                            'order_item_id' => $item->id,
                            'vendor_id' => $item->order->vendor_id ?: NULL,
                        ],
                        [
                            'order_no' => $item->order->order_no,
                            'item_name' => $item->inventory->product->name . ' ( ' . $item->inventory->name . ' )',
                            'order_id' => $item->order_id,
                            'order_item_id' => $item->id,
                            'vendor_id' => $item->order->vendor_id ?: NULL,
                            'price' => $item->amount,
                            'tax' => $item->order->tax ? $item->order->tax->applied_amount : NULL,
                         
                            // 'userc_id' => Auth::id() ?: NULL,
                        ]
                        );
 
                        OrderReturnDetail::updateOrCreate([
                            'order_return_id' => $orderReturn->id,
                            'order_id' => $orderReturn->order_id,
                            'vendor_id' => $orderReturn->vendor_id ?: NULL,
                        ],
                        [
                            'order_return_id' => $orderReturn->id,
                            'order_id' => $orderReturn->order_id,
                            'vendor_id' => $orderReturn->vendor_id ?: NULL,
                            'return_reason' => $request->return_reason,
                            'status' => 'received',
                            // 'userc_id' => Auth::id() ?: NULL,
                        ]);
 
                // }
 
                // send mail to vendor and client
                // $mailOrderItems = $this->mailOrderItems($request);
                // $this->sendReturnEmails($mailOrderItems, $request,'Order Return Request Received');
            // }
 
            // $item = OrderItem::where('is_deleted', 0)->whereIn('id', $itemIds)->get();
 
            // if(sizeof($item)>0){
                $order = Order::find($item->order_id);
                // dd($order->client_id);
                // $shipping = $order->shippingAddr;
                $conversation = ChatConversation::where(["table_name"=>'orders', "table_id"=>$order->id])->first();
                if(!$conversation){
                    $conversation = ChatConversation::create(["table_name"=>'orders',"table_id"=>$order->id,"is_deleted"=>0]);
                }
                // dd($conversation);
                $client = \Systha\Jwellery\Domains\Auth\Models\Client::find($order->client_id);
                // dd($order->vendor_id,$client);
 
                $client->sendMessage(Vendor::find($order->vendor_id), implode('<br/>', [
                    "Order Return Request",
                    // "<a href='/#/order-detail/$order->id'>$order->order_no</a>"
                ]), $conversation->id,'Order Return Request');
            // }
 
            DB::commit();
            return response(['message' => 'Return Request processed!'], 200);
        } catch (\Exception $e) {
            // dd($e->getMessage(),$e->getLine());
            DB::rollBack();
            return response(["message" => $e->getMessage()], 500);
        }
    }
}
