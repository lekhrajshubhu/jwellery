<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Auth;

use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Systha\Jwellery\Domains\Shared\Services\ContactJwtService;
use Systha\Jwellery\Domains\Shared\Resources\ContactProfileResource;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\UserNotDefinedException;
// use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\AuthBaseController as Controller;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;

class LoginAuthApiController extends Controller
{
    public function __construct(
        protected ContactJwtService $contactJwtService
    ) {
        parent::__construct();
        // $this->middleware('auth:api', ['except' => ['login']]);
    }
    public function login(Request $request){
        try {
            $cred = $request->only(['email']);
            $cred['is_deleted'] = 0;
            $cred['password'] = base64_decode($request->password);
            $token = $this->contactJwtService->attempt($cred);
            if(!$token){
                return response()->json(['message'=>'Incorrect email/password'],422);
            }

            $contact = $this->contactJwtService->current();

            return response()->json([
                'user' => $contact ? new ContactProfileResource($contact) : null,
                'token' => $token,
            ]);
        } catch (\Throwable $th) {
            //throw $th;
            return response(['message'=>$th->getMessage()],422);
        }
    }
    public function self(Request $request){
        try {
            $user = $this->contactJwtService->current();
            if (! $user) {
                return response()->json(['error' => 'Unauthenticated.'], 401);
            }
            return response()->json([
                'data' => new ContactProfileResource($user),
            ], 200);
        }catch (TokenInvalidException $ex){
            return response()->json(['error'=> $ex->getMessage()],422);
        }catch (UserNotDefinedException $exception){
            return response()->json(['error'=>$exception->getMessage()],422);
        }
    }
    public function refresh(){
        try {
            $newToken = $this->contactJwtService->refresh();
        }catch (TokenInvalidException $ex){
            return response()->json(['error'=> $ex->getMessage()],422);
        }
        return response()->json(['token'=>$newToken]);
    }
    public function changePassword(Request $request) {
        $request->validate([
            'new_password'=>'required',
            'confirm_password'=>'required',
        ]);
        try {
            $user = $this->contactJwtService->current();
            if (! $user) {
                return response()->json(['error' => 'Unauthenticated.'], 401);
            }
            // return response(["data"=>$user],200);
            if ($request->new_password == $request->confirm_password) {
                $user->password = bcrypt($request->new_password);
                $user->update();
                return response(['message' =>'Password updated'],200);
            }else{
                return response(['message' =>'Password Not Matched'],422);
            }
        } catch (\Throwable $th) {
            return response(['message' =>'Failed to change password'],422);
        }

    }
    public function logout(Request $request)
    {
        try {
            $this->contactJwtService->current();
            $this->contactJwtService->logout();
            return response()->json(['message' => 'Successfully logged out']);
        }catch (TokenInvalidException $ex){
            return response()->json(['error'=> $ex->getMessage()],422);
        }
    }

    public function addressAdd(Request $request) {
        $user = $this->contactJwtService->current();
        if (! $user) {
            return response()->json(['error' => 'Unauthenticated.'], 401);
        }

        $user->user()->address()->create([
            "add1" => $request->add1 ? $request->add1:'',
            "add2" => $request->add2 ? $request->add2:'',
            "city" => $request->city ? $request->city:'',
            "state" => $request->state ? $request->state:'',
            "zip" => $request->zip_code ? $request->zip_code:'',
            "lon" => $request->lat ? $request->lat:'',
            "lat" => $request->lng ? $request->lng:'',
        ]);
        return response(["data"=>$user],200);
    }

    public function addressList(Request $request) {
        $user = $this->contactJwtService->current();
        if (! $user) {
            return response()->json(['error' => 'Unauthenticated.'], 401);
        }
        $address = Address::where([
            "table" => 'clients',
            "table_id" => $user->table_id,
            "is_deleted" => 0,
        ])->get();
        return response(['data' => $address],200);
    }
    public function addressFind($id) {
        $address = Address::find($id);
        return response(['data' => $address],200);
    }
}
