<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Auth;

use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\UserNotDefinedException;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;

class ProfileVendorUpdateApiController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }
    public function updateProfile(Request $request){
        $request->validate([
            "fname" =>'required',
            "lname" =>'required',
            "email" =>'required',
            "mobile_no" =>'required',
        ]);
        try {
            $user = auth()->setToken($request->access_token)->userOrFail();
            $user->email = $request->email ? $request->email : $user->email;
            $user->phone_no = $request->mobile_no ? $request->mobile_no : $user->phone_no;
            $user->fname = $request->fname ? $request->fname : $user->fname;
            $user->lname = $request->lname ? $request->lname : $user->lname;
            $user->profile_pic = $request->profile_pic ? $request->profile_pic : $user->profile_pic;
            $user->update();
            return response()->json(['message'=>"Profile updated successfully"],200);
        } catch (\Throwable $th) {
            //throw $th;
            return response(['message'=>$th->getMessage()],422);
        }
    }

    public function updateAddress(Request $request){
        $request->validate([
            "add1"=>'required',
            "city"=>'required',
            "state"=>'required',
            "zip"=>'required',
            "country"=>'required',
            "country_code"=>'required',
        ]);
        try {
            $user = auth()->setToken($request->access_token)->userOrFail();
            $user = $user->user();
            if($request->has('id')){
                $user->address()->update([
                    "add1" => $request->add1,
                    "add2" => $request->add2 ? $request->add2:'',
                    "city" => $request->city,
                    "state" => $request->state,
                    "zip" => $request->zip,
                    "lat" => $request->lat,
                    "lon" => $request->lng,
                    "country" => $request->country,
                    "country_code" => $request->country_code,
                ]);
                return response(["message"=>"Address updated successfully"],200);
            }else{
                $user->address()->create([
                    "add1" => $request->add1,
                    "add2" => $request->add2,
                    "city" => $request->city,
                    "state" => $request->state,
                    "zip" => $request->zip,
                    "lat" => $request->lat,
                    "lon" => $request->lng,
                    "country" => $request->country,
                    "country_code" => $request->country_code,
                ]);
                return response(["message"=>"Address added successfully"],200);
            }
        } catch (\Throwable $th) {
            return response(["error"=>"Failed to update address".$th->getMessage()],422);
        }

    }

}
