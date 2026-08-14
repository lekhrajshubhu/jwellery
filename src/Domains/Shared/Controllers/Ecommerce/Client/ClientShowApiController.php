<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Client;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\UserNotDefinedException;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\ClientDefaultController as Controller;

class ClientShowApiController extends Controller
{
    public function posDeliveryClient($vendorId){
        $clients = Client::select(DB::raw("concat(fname,' ', lname) as text"), 'id')
        ->where(['is_delivered'=>1,'is_deleted'=>0])
        ->get();
        return response(['data' => $clients],200);
    }
}
