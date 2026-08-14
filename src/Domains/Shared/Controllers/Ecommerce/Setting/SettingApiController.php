<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Setting;

use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\UserNotDefinedException;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Controller;

class SettingApiController extends Controller
{
    public function __construct()
    {
        // $this->middleware('auth:api', ['except' => ['login']]);
    }
    public function profileUpdate(Request $request){
        try {
            $contact = auth()->setToken($request->access_token)->userOrFail();
            $contact->phone_no = $request->phone_no;
            $contact->update();

            $vendor = Vendor::find($contact->vendor->id);
            $vendor->name = $request->name;
            $vendor->update();
            $address = Address::find($vendor->address->id);
            $address->add1 = $request->add1;
            $address->city = $request->city;
            $address->state = $request->state;
            $address->zip = $request->zip;
            $address->update();
            return response(['message' =>'Updated Successfully'],200);
        } catch (\Throwable $th) {
            return response()->json(['error'=> $th->getMessage()],422);
        }
    }
}
