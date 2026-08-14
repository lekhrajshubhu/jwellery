<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Client;

use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\UserNotDefinedException;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\ClientDefaultController as Controller;

class ClientUpdateApiController extends Controller
{
    public function updateDeviceLocation(Request $request){
        try {
            $client = Client::find($request->client_id);
            $client->pos_location_id = $request->id;
            $client->update();
            return response(['message'=>'Success','location_id'=>$client->pos_location_id],200);
            //code...
        } catch (\Throwable $th) {
            return response(['message' => 'Failed to update'],422);
            //throw $th;
        }
    }

    public function updateDeviceReader(Request $request){
        try {
            $client = Client::find($request->client_id);
            $client->pos_reader_id = $request->id;
            $client->update();
            return response([
                'message'=>'Success',
                'reader_id'=>$client->pos_reader_id
            ],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed'],422);
        }
    }
}
