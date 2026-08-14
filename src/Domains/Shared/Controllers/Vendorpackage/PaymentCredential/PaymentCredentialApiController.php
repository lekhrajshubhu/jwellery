<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\PaymentCredential;

use Exception;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;
use Systha\Jwellery\Domains\Shared\Models\VendorPaymentCredential;


class PaymentCredentialApiController extends Controller
{
    /**
     * @var StripeSub
     */
    protected $stripe;

    public function requestUser(Request $request)
    {
        $user = auth('api')->setToken($request->access_token)->user();
        throw_unless($user, new Exception('Please login to continue..', 401));
        return $user;
    }

    public function paymentCredential(Request $request){
        $request->validate([
            "name" => "required",
            "val1" => "required",
            "is_default" => "required",
            "vendor_id" => "required",
        ]);

        if($request->has('id')){
            $vpc = VendorPaymentCredential::find($request->id);
            $vpc->val1 = $request->val1??null;
            $vpc->val2 = $request->val2??null;
            $vpc->val3 = $request->val3??null;
            $vpc->vendor_id = $request->vendor_id??null;
            $vpc->status = $request->status??null;
            $vpc->is_default = $request->is_default?1:0;
            $vpc->service_charge = $request->service_charge??0;
            $vpc->name = $request->name??"";
            $vpc->update();
            return response(["status"=>"OK","message"=>"Credential Updated"],200);
        }else{
            VendorPaymentCredential::create([
                "val1" => $request->val1,
                "val2" => $request->val2,
                "val3" => $request->val3,
                "vendor_id" => $request->vendor_id,
                "name" => $request->name,
                "status" => $request->status,
                "service_charge" => $request->service_charge,
                "is_default" => $request->is_default,
            ]);
            return response(["status"=>"OK","message"=>"Credential Added"],200);
        }
    }
}
