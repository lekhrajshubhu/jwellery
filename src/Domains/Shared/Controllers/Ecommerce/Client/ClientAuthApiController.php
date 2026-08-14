<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Client;

use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\UserNotDefinedException;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\ClientDefaultController as DefaultController;

class ClientAuthApiController extends DefaultController
{
    public function __construct()
    {
        // $this->middleware('auth:api', ['except' => ['login']]);
    }
    public function login(Request $request){
        $cred = $request->only(['email','password']);
        $cred['is_deleted'] =0;
        // return response(['password'=>bcrypt('password')],200);
        $token = auth()->attempt($cred);

        if(!$token){
            return response()->json(['message'=>'Incorrect email/password'],422);
        }
        return response()->json(['user'=>auth()->user(),'type'=>'client','token'=>$token]);
        // $credentials = $request->only(['email', 'password']);

        // if (! $token = auth()->attempt($credentials)) {

        //     return response()->json(['error' => 'Unauthorized'], 401);
        // }

        // return $this->respondWithToken($token);
    }

    public function getPosId($posId) {
        $pos = Client::where(['pos_id'=>(int)$posId])->first();
        if($pos){
            return $pos->id;
        }else{
            $pos = Client::create([
                'fname' => 'pos',
                'mname' => 'pos',
                'lname' => 'pos',
                'email' => strtotime("now").'pos@pos.com',
                'pos_id' => $posId,
            ]);
            return $pos->id;
        }
        // return $posId;
        // $client = Client::findOrCreate($posId);
        // return $client->id;

    }
    public function self(Request $request){
        try {
            $user = auth()->setToken($request->access_token)->userOrFail();
            return response()->json(["data"=>$user],200);
        }catch (TokenInvalidException $ex){
            return response()->json(['error'=> $ex->getMessage()],422);
        }catch (UserNotDefinedException $exception){
            return response()->json(['error'=>$exception->getMessage()],422);
        }
    }
    public function refresh(){
        try {
            $newToken = auth()->refresh();
        }catch (TokenInvalidException $ex){
            return response()->json(['error'=> $ex->getMessage()],422);
        }
        return response()->json(['token'=>$newToken]);
    }

    public function logout(Request $request)
    {
        try {
            auth()->setToken($request->access_token)->userOrFail();
            auth()->logout();
            return response()->json(['message' => 'Successfully logged out']);
        }catch (TokenInvalidException $ex){
            return response()->json(['error'=> $ex->getMessage()],422);
        }
    }
}
