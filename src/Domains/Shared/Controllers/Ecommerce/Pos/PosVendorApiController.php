<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos;


use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Cart;
use Systha\Jwellery\Domains\Shared\Models\Coupon;

class PosVendorApiController extends Controller
{
    public function vendorClientList(Request $request) {
        $contact = auth('contact')->setToken($request->access_token)->user();
        $clientIds = Order::select('client_id')->where(["vendor_id"=>$contact->table_id])->groupBy('client_id')->get()->pluck('client_id');
        $clients = Client::whereIn('id',$clientIds)->get();
        return response(['data'=>$clients],200);
    }

    public function vendorCoupons(Request $request) {
        try {
            $contact = auth('contact')->setToken($request->access_token)->user();
            $copons = Coupon::select('id','name','code','type','description','min_price','value')->where([
                "vendor_id" =>$contact->table_id,
                "is_deleted"=>0,
            ])
            ->whereDate('start_date','<',now())
            ->whereDate('end_date','>',now())
            ->get();
            return response(["data"=>$copons],200);

        } catch (\Throwable $th) {
            return response(["error"=>$th->getMessage()],422);
        }
    }

    public function couponApply(Request $request) {
        try {
            DB::beginTransaction();
            Cart::instance($request->guest_token)->restore($request->guest_token);
            $oldCart = Cart::instance($request->guest_token)->content()->toArray();
            foreach($oldCart as $key => $item){
                $opt = $item['options'];
                $opt[2]->discount = [
                    "type" => $request->type,
                    "value" => $request->value,
                    "code" => $request->code,
                ];
                Cart::instance($request->guest_token)->update($item['rowId'], ['options' => $opt]);
            }
            Cart::instance($request->guest_token)->store($request->guest_token);
            DB::commit();
            return response(["message"=>"Coupon Applied"],200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response(["error"=>$th->getMessage()],422);
            //throw $th;
        }
    }
    public function couponRemove(Request $request) {
        try {
            DB::beginTransaction();
            Cart::instance($request->guest_token)->restore($request->guest_token);
            $oldCart = Cart::instance($request->guest_token)->content()->toArray();
            foreach($oldCart as $key => $item){
                $opt = $item['options'];
                $opt[2]->discount = [];
                Cart::instance($request->guest_token)->update($item['rowId'], ['options' => $opt]);
            }
            Cart::instance($request->guest_token)->store($request->guest_token);
            DB::commit();
            return response(["message"=>"Coupon Removed"],200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response(["error"=>$th->getMessage()],422);
        }
    }

    public function dailySummary(Request $request) {
        $contact = auth('contact')->setToken($request->access_token)->userOrFail();
        $orders = Order::where('vendor_id', $contact->table_id)
        ->with('tax')
        ->whereDate('created_at', date('Y-m-d'))
        ->get();

        $totalAmount = 0;
        $totalDiscount = 0;
        $totalTax = 0;
        foreach($orders as $order){
            $totalDiscount += $order->discount_amount;
            $totalAmount += $order->total_amount;
            $totalTax += $order->tax()->sum('applied_amount');
        }

        return response(["data"=>[
            "discount" =>$totalDiscount,
            "tax" =>$totalTax,
            "amount" =>$totalAmount,
        ]],200);
        
        return response(["total_amount"=>$data],200);
    }
}
