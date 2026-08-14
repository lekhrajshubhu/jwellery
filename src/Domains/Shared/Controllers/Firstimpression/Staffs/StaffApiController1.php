<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Staffs;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Auth\Models\Client;

class StaffApiController extends Controller
{
    public function checkEmail(Request $request) {
        $check = Client::where([
            "email" => $request->email,
        ])
        ->first();
        if($check){
            return response([
                "data"=> $check ? 1:0,
                "deleted"=>$check ? $check->is_deleted : 0,
                "message"=> $check && $check->is_deleted ?'Oops! Account linked with '. $check->email .' is DEACTIVATED, please proceed with another email or contact support. Thank you!' :'',
            ],200);
        }else{
            return response([
                "data"=>0,
                "deleted"=>0,
                "message"=>0,
            ],200);
        }
    }

    public function staffCreateUpdate(Request $request) {
        return response(["data"=>$request->all()],200);
    }
}
