<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
// use Systha\Jwellery\Domains\Shared\Models\Pos;
// use Systha\Jwellery\Domains\Auth\Models\Client;
// use Systha\Jwellery\Domains\Shared\Models\Address;
// use Systha\Jwellery\Domains\Shared\Models\PosClient;
use Systha\Jwellery\Domains\Shared\Models\Pos;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\Jwellery\Domains\Shared\Models\PosClient;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\UserNotDefinedException;
// use Systha\FoodTruck\Http\Controllers\Api\V2\ClientDefaultController as Controller;

class PosClientApiController extends Controller
{
    public function updateDeviceLocation(Request $request){
        try {
            $client = Client::find($request->client_id);
            $client->pos_location_id = $request->id;
            $client->update();
            return response(['message'=>'Success','location_id'=>$client->pos_location_id],200);
            //code...
        } catch (\Throwable $th) {
            return response(['message' => 'Failed to update'.$th->getMessage()],422);
            //throw $th;
        }
    }

    public function updateDeviceReader(Request $request){
        try {
            $client = Client::find($request->client_id);
            $client->pos_reader_id = $request->pos_reader_id ?$request->pos_reader_id:$request->id;
            $client->update();
            if(isset($request->device_type)){
                $exist = Pos::where('pos_id',$request->id)->first();
                if(!$exist){
                    $pos = Pos::create([
                        "pos_id" => $request->id,
                        "device_type" => $request->device_type,
                        "device_version" => $request->device_sw_version,
                        "ip_address" => $request->ip_address,
                        "label" => $request->label,
                        "location" => $request->location,
                        "serial_number" => $request->serial_number,
                        "vendor_id" => $client->vendor_id,
                    ]);
                    $clientPOS = PosClient::where([
                        "client_id" => $client->id,
                        "pos_id" => $pos->id,
                    ])->first();
                    if(!$clientPOS){
                        PosClient::create([
                            "client_id" => $client->id,
                            "pos_id" => $pos->id,
                        ]);
                    }
                }
            }
            return response([
                'message'=>'Success',
                'reader_id'=>$client->pos_reader_id
            ],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed'],422);
        }
    }

    public function updateAddress(Request $request) {
        try {
            //code...
            $client = auth()->setToken($request->access_token)->userOrFail();
            // return response(["data"=>$user],200);
            // $client = Client::find($request->client_id);
            if($request->has('id')){
                $addr = Address::find($request->id);
                $addr->add1 = $request->add1;
                $addr->add2 = $request->add2;
                $addr->city = $request->city;
                $addr->state = $request->state;
                $addr->zip = $request->zip;
                $addr->country = $request->country;
                $addr->lat = $request->lat;
                $addr->lon = $request->lng;
                $addr->update();
            }else{
                $client->address()->create([
                    'add1'  => $request->add1,
                    'add2'  => $request->add2,
                    'city'  => $request->city,
                    'state' => $request->state,
                    'zip'  => $request->zip,
                    'country'  => $request->country,
                    'lat'  => $request->lat,
                    'lon'  => $request->lng,
                ]);
            }
            return response(["message"=>"Address updated"],200);
        } catch (\Throwable $th) {
            return response(["message"=>"Failed to update address".$th->getMessage()],422);
        }
    }

    public function updateProfile(Request $request) {
        try {
            $client = Client::find($request->client_id);
            $client->fname = $request->fname ? $request->fname : $client->fname;
            $client->lname = $request->lname ?$request->lname : $client->lname;
            $client->email = $request->email ? $request->email: $client->email;
            $client->phone_no = $request->mobile_no;
            $client->update();
            $client->contact()->update([
                "email" => $request->email,
                "mobile_no" => $request->mobile_no,
                "phone_no" => $request->mobile_no,
            ]);
            return response(["message"=>"Profile updated successfully"],200);
        } catch (\Throwable $th) {
            return response(["message"=>"Failed to update profile". $th->getMessage()],422);
        }
    }
    public function posDeliveryClient($vendorId){
        $clients = Client::select(DB::raw("concat(fname,' ', lname) as text"), 'id')
        ->where(['is_delivery_staff'=>1,'is_deleted'=>0])
        ->get();
        return response(['data' => $clients],200);
    }
    public function posCheckPhone(Request $request){
        try {
            if($request->phone){
                $check = Contact::where('phone_no',$request->phone)->first();
                return response(["data"=>$check],200);
            }
        } catch (\Throwable $th) {
            return response(["error"=>$th->getMessage()],422);
        }
    }
    public function posCheckEmail(Request $request){
        try {
            if($request->email){
                $check = Contact::where('email',$request->email)->first();
                return response(["data"=>$check],200);
            }
        } catch (\Throwable $th) {
            return response(["error"=>$th->getMessage()],422);
        }
    }
}
