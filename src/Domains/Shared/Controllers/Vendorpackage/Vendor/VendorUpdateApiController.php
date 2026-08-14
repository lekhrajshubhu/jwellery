<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Vendor;

use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\DefaultCompany;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;


class VendorUpdateApiController extends Controller
{
    public function updateSetting(Request $request) {
        try {
            $user = auth('api')->setToken($request->access_token)->userOrFail();
            $vendor = $user->user();
            $vendor->cash_on_pickup = $request->cash_on_pickup == 'true'?1:0;
            $vendor->default_payment = $request->default_payment;
            $vendor->is_service_charge = $request->is_service_charge == 'true'?1:0;
            $vendor->service_charge_percent = $request->service_charge_percent;
            $vendor->vendor_order_email = $request->vendor_order_email == 'true'?1:0;
            $vendor->update();
            return response(["message"=>'Settings updated successfully'],200);
        } catch (\Throwable $th) {
            return response(["message"=>'Failed to update setting'],422);
        }
    }

    public function vendorWorkingHourUpdate(Request $request) {
        try {
            $vs = VendorSchedule::find($request->id);
            $data = $request->only('open','close','is_open');
            $vs->update($data);
            return response(["message"=>"success"],200);
        } catch (\Throwable $th) {
            return response(["error"=>"Failed"],200);
            //throw $th;
        }
    }
    public function vendorWorkingHours(Request $request) {
        try {
            $user = auth('api')->setToken($request->access_token)->userOrFail();
            $vendor = $user->user();

            // $vendor->schedules;
            if(count($vendor->schedules)>0){
                return response(['data'=>$vendor->schedules],200);
            }else{
                $vendor->schedules()->create([
                    "day"=>"Sunday",
                    "open"=>"00:00:00",
                    "close"=>"00:00:00",
                    "is_open"=>0,
                ]);
                $vendor->schedules()->create([
                    "day"=>"Monday",
                    "open"=>"00:00:00",
                    "close"=>"00:00:00",
                    "is_open"=>0,
                ]);
                $vendor->schedules()->create([
                    "day"=>"Tuesday",
                    "open"=>"00:00:00",
                    "close"=>"00:00:00",
                    "is_open"=>0,
                ]);
                $vendor->schedules()->create([
                    "day"=>"Wednesday",
                    "open"=>"00:00:00",
                    "close"=>"00:00:00",
                    "is_open"=>0,
                ]);
                $vendor->schedules()->create([
                    "day"=>"Thursday",
                    "open"=>"00:00:00",
                    "close"=>"00:00:00",
                    "is_open"=>0,
                ]);
                $vendor->schedules()->create([
                    "day"=>"Friday",
                    "open"=>"00:00:00",
                    "close"=>"00:00:00",
                    "is_open"=>0,
                ]);
                $vendor->schedules()->create([
                    "day"=>"Saturday",
                    "open"=>"00:00:00",
                    "close"=>"00:00:00",
                    "is_open"=>0,
                ]);
                return response(['data'=>$vendor->schedules],200);
            }
            

            // $vs = VendorSchedule::find($request->id);
            // $data = $request->only('open','close','is_open');
            // $vs->update($data);
            // return response(["message"=>"success"],200);
        } catch (\Throwable $th) {
            return response(["error"=>"Failed"],200);
            //throw $th;
        }
    }
}
