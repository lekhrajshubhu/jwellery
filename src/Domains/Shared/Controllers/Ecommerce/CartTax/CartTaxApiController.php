<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\CartTax;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\StateTax;

class CartTaxApiController extends Controller
{
    public function cartTaxUpdate(Request $request){
        //   header('Access-Control-Allow-Origin:*');
        if($request->has('vendor_id')){
            $this->vendor = Vendor::find($request->vendor_id);
            try {
                DB::beginTransaction();
                $tax = StateTax::where(['state'=>$request->state_code, 'is_deleted'=>0])->first();
                // dd($tax->tax_value);
                $taxValue = 0;
                if($tax){
                    \Cart::instance($request->guest_token)->restore($request->guest_token);
                    \Cart::instance($request->guest_token)->setGlobalTax($tax->tax_value);
                    \Cart::store($request->guest_token);
                }else{
                    if($this->vendor && $this->vendor->salesTax){
                        \Cart::instance($request->guest_token)->restore($request->guest_token);
                        $taxValue = $this->vendor->salesTax->value;
                        \Cart::instance($request->guest_token)->setGlobalTax($taxValue);
                        \Cart::store($request->guest_token);
                        DB::commit();
                        return response(["message"=>"updated"],200);
                    }else{
                        \Cart::instance($request->guest_token)->restore($request->guest_token);
                        \Cart::setGlobalTax(0);
                        DB::commit();
                    }
                }
                DB::commit();
                return response(["data"=>$tax],200);
            } catch (\Throwable $th) {
                return response(["error"=>$th->getMessage()],422);
            }
        }else{
            return response(["error"=>"test"],200);
        }
    }
}
