<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Validation;

use Systha\Jwellery\Domains\Shared\Models\User;
use Exception;
use Systha\Jwellery\Domains\Shared\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\Jwellery\Domains\Shared\Models\LocationLog;
use Systha\Jwellery\Domains\Shared\Controllers\Payment\PaymentController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\FoodtruckBaseController;

class ValidationApiController extends FoodtruckBaseController
{
    public function validateEmail(Request $request) {
        $exists = Contact::where('email',$request->email)->first();
        if($exists){
            return response(['message'=>'Email already exists'],422);
        }else{
            return response(['message'=>'Email is unique'],200);
        }
    }
}
