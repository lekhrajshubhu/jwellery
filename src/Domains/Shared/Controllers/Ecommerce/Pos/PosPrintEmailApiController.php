<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos;

use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Category;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Models\ProductCategory;

class PosPrintEmailApiController extends Controller
{
    public function posPrintEmail(Request $request)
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
