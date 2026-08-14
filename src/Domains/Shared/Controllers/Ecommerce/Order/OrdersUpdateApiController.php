<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Order;

use DateTime;
use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\OrderItem;

class OrdersUpdateApiController extends Controller
{
    public function archive(Request $request){
        try {
            Order::find($request->order_id);
            $order->status = "archive";
            $order->update();
            return response(['message'=>"Archived successfully"],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed to update'],422);
        }
    }

    public function orderItemConfirmed(Request $request) {
        try {
            //code...
            $orderItem = OrderItem::find($request->orderItemId);
            $orderItem->is_verified = 1;
            $orderItem->verified_by = $request->vendor_id;
            $orderItem->update();
            return response(["message"=>"Item Confirmed"],200);
        } catch (\Throwable $th) {
            return response(["message"=>"Failed to confirmed "],422);
        }
    }
}
