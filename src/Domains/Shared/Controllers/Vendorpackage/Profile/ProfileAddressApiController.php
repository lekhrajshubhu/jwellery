<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Profile;

use Systha\Jwellery\Domains\Shared\Models\ReportLog;
use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use App\Http\Controllers\Report\BaseReportController;
use Tymon\JWTAuth\Exceptions\UserNotDefinedException;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;

class ProfileAddressApiController extends Controller
{
    //update profile from contact table
    public function profileAddress(Request $request) {
        try {
            // DB::beginTransaction();
            $contact = auth('contact')->setToken($request->access_token)->userOrFail();
            if($contact->table =='vendors'){
                $user = Vendor::find($contact->table_id);
            }
            if($contact->table == 'clients'){
                $user = Client::find($contact->table_id);
            }

            // return response(["data"=>$user],200);

            if($request->has('id')){
                $addr = Address::find($request->id);
                $addr->title = $request->title;
                $addr->place_id = $request->place_id;
                $addr->add1 = $request->add1;
                $addr->direction_desc = $request->direction_desc;
                $addr->city = $request->city;
                $addr->state = $request->state;
                $addr->zip = $request->zip;
                $addr->country = $request->country;
                $addr->lat = $request->lat;
                $addr->lon = $request->lng;

                $addr->first_name = $request->first_name;
                $addr->last_name = $request->last_name;
                $addr->phone = $request->phone;
                $addr->phone_alt = $request->phone_alt;
                // return response(["data"=>$addr],200);
                $addr->update();
                // DB::commit();
                return response(["message"=>"Address updated", "addr"=>$addr],200);
            }else{
               $addr = $user->address()->create([
                    'title' => $request->title,
                    'place_id'  => $request->place_id,
                    'add1'  => $request->add1,
                    'direction_desc'  => $request->direction_desc,
                    'city'  => $request->city,
                    'state' => $request->state,
                    'zip'  => $request->zip,
                    'country'  => $request->country,
                    'lat'  => $request->lat,
                    'lon'  => $request->lng,
                    'address_type'  => $request->address_type,

                    'first_name' => $request->first_name,
                    'last_name' => $request->last_name,
                    'phone' => $request->phone,
                    'phone_alt' => $request->phone_alt,

                ]);
                // DB::commit();
                return response(["message"=>"Address Added"],200);
            }
        } catch (\Throwable $th) {
            // DB::rollBack();
            return response(["error"=>"Error : ".$th->getMessage()],422);
        }
    }

    public function findAddress($addrId) {
        $addr = Address::find($addrId);
        return response(["data"=>$addr],200);
    }
}
