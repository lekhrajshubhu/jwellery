<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Auth;

use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\UserNotDefinedException;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\AuthBaseController as Controller;

class ProfileUpdateApiController extends Controller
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
        // return response(["data"=>$request->all()],200);
        try {
            $contact = auth('contact')->setToken($request->access_token)->userOrFail();
            // return response(["data"=>$contact],200);
            $contact->email = $request->email ? $request->email : $contact->email;
            $contact->phone_no = $request->mobile_no ? $request->mobile_no : $contact->phone_no;
            $contact->fname = $request->fname ? $request->fname : $contact->fname;
            $contact->lname = $request->lname ? $request->lname : $contact->lname;
            $contact->profile_pic = $request->profile_pic ? $request->profile_pic :"";
            $contact->update();

            if($contact->contact_type == 'admin'){
                $contact->user()->update([
                    "email" => $request->email,
                    "fname" => $request->fname,
                    "lname" => $request->lname,
                    "phone_no" => $request->mobile_no,
                    // "mobile_no" => $request->mobile_no,
                    // "profile_pic" => $request->profile_pic ? $request->profile_pic: $contact->contact->profile_pic,
                ]);
            }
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
            $contact = auth('contact')->setToken($request->access_token)->userOrFail();
            if($contact->contact_type =='admin'){
                if($request->has('address_id')){
                    $contact->user()->address()->update([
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
                    return response(["message"=>"Address updated successfully"],200);
                }else{
                    $contact->user()->address()->create([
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
            }
        } catch (\Throwable $th) {
            return response(["error"=>$th->getMessage()],422);
        }

    }

}
