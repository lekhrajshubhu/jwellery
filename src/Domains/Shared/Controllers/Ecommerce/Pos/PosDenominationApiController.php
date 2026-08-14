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
use Systha\Jwellery\Domains\Auth\Models\ClientMoneyChange;
use Systha\Jwellery\Domains\Shared\Models\DailyCashDenomination;

class PosDenominationApiController extends Controller
{
    public function posDailyDenomination(Request $request) {
        try {
            DB::beginTransaction();
            $contact = auth('contact')->setToken($request->access_token)->user();
            $denos = json_decode($request->deno,true);

            if(is_null($request->id)){
                $dailyDenomination = DailyCashDenomination::create([
                    "device_unique_id" =>$request->guest_token,
                    "contact_id" =>$contact->id,
                    "vendor_id" =>$contact->table_id,
                    "name"=> $request->name??"no name",
                    "deno_date"=> date('Y-m-d'),
                ]);
    
                foreach ($denos as $key => $deno) {
                    $dailyDenomination->items()->create([
                        "deno_money"=> $key,
                        "count" =>$deno,
                    ]);
                }
            }else{

                $dailyDenomination = DailyCashDenomination::find($request->id);
                $dailyDenomination->name = $request->name;
                $dailyDenomination->update();
                
                foreach ($denos as $key => $deno) {
                    $check = $dailyDenomination->items()->where([
                        "deno_money" => $key
                    ])->first();

                    if($check){
                        $check->count = $deno;
                        $check->update();
                    }else{
                        $dailyDenomination->items()->create([
                            "deno_money"=> $key,
                            "count" =>$deno,
                        ]);
                    }
                }
            }
            DB::commit();
           return response(["message"=>"Success"],200);
        } catch (\Throwable $th) {
            DB::rollback();
           return response(["message"=>$th->getMessage()],422);
        }
    }

    public function posStaffCashout(Request $request) {

        $contact = auth('contact')->setToken($request->access_token)->user();
        $dailyDenomination = DailyCashDenomination::where([
            "deno_date" => date('Y-m-d'),
            "device_unique_Id" => $request->guest_token,
            "vendor_id"=> $contact->table_id,
        ])
        ->with('assigned')
        ->orderBy('deno_money','desc')
        ->get();

        return response(["daily_denomination"=>$dailyDenomination],200);


    }

    public function posDailyDenominationList(Request $request) {
        $contact = auth('contact')->setToken($request->access_token)->user();
        $dailyDenomination = DailyCashDenomination::where([
            "device_unique_Id" => $request->guest_token,
            "vendor_id"=> $contact->table_id,
        ])
        ->when($request->selected_date, function ($query) use ($request) {
            $query->where("deno_date", $request->selected_date);
        })
        ->with('items','assigned','payments','paymentRefund')
        ->withSum('items','count')
        ->withSum('items','deno_money')
        ->withSum('payments','amount')
        ->withSum('paymentRefund','item_amount')
        ->orderBy('deno_date','desc')
        ->get()
        ->groupBy('deno_date');
        return response(["data"=>$dailyDenomination],200);
    }
    public function posDailyDenominationClose(Request $request) {

        try {
            $contact = auth('contact')->setToken($request->access_token)->user();
            $dailyDenomination = DailyCashDenomination::find($request->id);
            $dailyDenomination->assigned_id = $request->staff_id;
            $dailyDenomination->assigned_at = now();
            $dailyDenomination->is_closed = 1;
            $dailyDenomination->closed_at = now();
            $dailyDenomination->update();

            $cm = ClientMoneyChange::where([
                "staff_id" => $contact->id,
            ])
            ->update([
                "is_closed" =>1,
            ]);
            
            return response(["message"=>"Closed successfully"],200);
        } catch (\Throwable $th) {
            return response(["error"=>$th->getMessage()],422);
        }
    }

}
