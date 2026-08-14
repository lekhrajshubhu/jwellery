<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Sales;

use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;

class SalesApiController extends Controller
{
    public function salesSummary(Request $request)
    {
        $user = auth('contact')->setToken($request->access_token)->userOrFail();
        // $orders = Order::sum('amount');
        // $orders =  Order::whereDate('updated_at', DB::raw('CURDATE()'))->where('status','completed');
        // $total = $orders->sum('total_amount');
        // $tax = $orders->sum('tax_amt');
        // $tips = $orders->sum('tips_amount');
        // $convenienceFee = $orders->sum('convenience_fee');
        // $serviceCharge = $orders->sum('service_charge');
        // $subTotal = $orders->sum('amount');
        // $totalOrders = $orders->count();

        $subTotal = 0;
        $tax = 0;
        $convenienceFee = 0;
        $serviceCharge = 0;
        $tips = 0;
        $total = 0;
        $totalOrders = 0;

        $data = [
            "sub_total" => $subTotal,
            "tax" => $tax,
            "convenience_fee" => $convenienceFee,
            "service_charge" => $serviceCharge,
            "tips" => $tips,
            "total" => $total,
            "total_orders" => $totalOrders,
        ];

        return response(["total_amount"=>$data],200);
    
    }
}
