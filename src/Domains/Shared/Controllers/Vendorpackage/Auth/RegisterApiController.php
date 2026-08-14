<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Auth;

use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\Jwellery\Domains\Shared\Models\ServiceProvider;
use Systha\Jwellery\Domains\Shared\Services\ContactJwtService;
use Systha\vendorpackage\Mail\PasswordResetEmail;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\UserNotDefinedException;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;

class RegisterApiController extends Controller
{
    public function __construct(
        protected ContactJwtService $contactJwtService
    ) {
        parent::__construct();
        // $this->middleware('auth:api', ['except' => ['login']]);
    }
    public function registerClient(Request $request){
        $request->validate([
            "name" =>"required",
            "email" =>"required",
            "phone_no" =>"required",
            "password" =>"required",
        ]);
        try {
            DB::beginTransaction();
            // return response(["data"=>$data],200);
            $data = $request->only(['email','phone_no','sex']);
            $data['phone_no'] =  preg_replace('/[^0-9]/','', $request->phone_no);
            $name = explode(' ',$request->name);
            if(sizeof($name) == 1){
                $data['fname'] = $name[0];
            }else if(sizeof($name) == 2) {
                $data['fname'] = $name[0];
                $data['lname'] = $name[1];
            }else if(sizeof($name) == 3) {
                $data['fname'] = $name[0];
                $data['mname'] = $name[1];
                $data['lname'] = $name[2];
            }else{
                $data['fname'] = $request->name;
            }
            $data['state'] = "publish";
            $data['password'] = bcrypt($request->password);
            $client = Client::create($data);
            unset($data['sex']);
            unset($data['state']);
            $data['mobile_no'] = $request->phone_no;
            $client->contact()->create($data);
            $cred['email'] = $request->email;
            $cred['password'] = $request->password;
            $token = $this->contactJwtService->attempt($cred);
            
            DB::commit();
            return response()->json(['user'=>$this->contactJwtService->current(),'token'=>$token]);
            // return response(['message'=>'Registered successfully'],200);
        } catch (\Throwable $th) {
            DB::rollback();
            return response(['message'=>'Registration Failed'],422);
        }
    }
    public function registerVendor(Request $request){
        $request->validate([
            "contact_name" =>"required",
            "email" =>"required",
            "phone_no" =>"required",
            "password" =>"required",
            "name" =>"required",
            "vechicle_no" =>"required",
            "model_no" =>"required",
        ]);
        try {
            DB::beginTransaction();
            $vendorData = $request->only(['name','vechicle_no','model_no','truck_type_id']);
            $vendorData['state'] = "publish";

            $vendor = Vendor::create($vendorData);
            
            $contactName = explode(' ',$request->contact_name);

            $contactData = $request->only(['email']);
            $contactData['phone_no'] =  preg_replace('/[^0-9]/','', $request->phone_no);
            if(sizeof($contactName) == 1){
                $contactData['fname'] = $contactName[0];
            }else if(sizeof($contactName) == 2) {
                $contactData['fname'] = $contactName[0];
                $contactData['lname'] = $contactName[1];
            }else if(sizeof($contactName) == 3) {
                $contactData['fname'] = $contactName[0];
                $contactData['mname'] = $contactName[1];
                $contactData['lname'] = $contactName[2];
            }else{
                $contactData['fname'] = $request->name;
            }
            $contactData['mobile_no'] =  preg_replace('/[^0-9]/','', $request->phone_no);;
            $contactData['password'] = bcrypt($request->password);
            $vendor->contact()->create($contactData);
            $cred['email'] = $request->email;
            $cred['password'] = $request->password;
            $token = $this->contactJwtService->attempt($cred);
            DB::commit();
            return response()->json(['user'=>$this->contactJwtService->current(),'token'=>$token]);
            // DB::commit();
            // return response(['message'=>'Registered successfully'],200);
        } catch (\Throwable $th) {
            DB::rollback();
            return response(['message'=>'Failed to register'.$th->getMessage()],422);
        }
    }
    public function registerProvider(Request $request){
        $request->validate([
            "fname" =>"required",
            "lname" =>"required",
            "email" =>"required",
            "phone_no" =>"required",
            "password" =>"required",
            "add1" =>"required",
            "city" =>"required",
            "state" =>"required",
            "zip" =>"required",
        ]);
        try {
            $oldEmail = Contact::where(['email'=>$request->email])->first();
            if($oldEmail){
                return response(["message"=>"Email already exists"],422);
            }
            DB::beginTransaction();
            //create service provider
            $providerData = $request->only(['fname','lname','email','phone_no']);
            $providerData['password'] = bcrypt($request->password);
            $providerData['state'] = "publish";
            $provider = ServiceProvider::create($providerData);
            
            //create contact
            $contactData = $request->only(['fname','lname','email']);
            $contactData['fname'] =  $request->fname;
            $contactData['lname'] =  $request->lname;
            $contactData['phone_no'] =  preg_replace('/[^0-9]/','', $request->phone_no);
            $contactData['mobile_no'] =  preg_replace('/[^0-9]/','', $request->phone_no);;
            $contactData['password'] = bcrypt($request->password);
            $provider->contact()->create($contactData);
            
            //create address
            $contactData['password'] = bcrypt($request->password);
            $addressData = $request->only(['add1','add2','city','state','zip','country']);
            $provider->address()->create($addressData);
            DB::commit();
            $cred['email'] = $request->email;
            $cred['password'] = $request->password;
            $cred['table'] = 'service_providers';
            $token = $this->contactJwtService->attempt($cred);
            return response()->json(['user'=>$this->contactJwtService->current(),'token'=>$token]);
        } catch (\Throwable $th) {
            DB::rollback();
            return response(['message'=>'Registration Failed'],422);
        }
    }

    public function registerOwner(Request $request){
        $request->validate([
            "fname" =>"required",
            "lname" =>"required",
            "email" =>"required",
            "phone_no" =>"required",
            "password" =>"required",
            "add1" =>"required",
            "city" =>"required",
            "state" =>"required",
            "zip" =>"required",
        ]);
        try {
            $checkOldEmail = Contact::where(['email'=>$request->email])->first();
            if($checkOldEmail){
                return response(["message"=>"Email already exists"],422);
            }
            DB::beginTransaction();
            $owner['name'] = $request->fname." ".$request->lname;
            $owner['state'] = "publish";
            $newOwner = Vendor::create($owner);
            
            //create contact
            $contactData = $request->only(['fname','lname','email']);
            $contactData['fname'] =  $request->fname;
            $contactData['lname'] =  $request->lname;
            $contactData['phone_no'] =  preg_replace('/[^0-9]/','', $request->phone_no);
            $contactData['mobile_no'] =  preg_replace('/[^0-9]/','', $request->phone_no);;
            $contactData['password'] = bcrypt($request->password);
            $newOwner->contact()->create($contactData);
            
            //create address
            $addressData = $request->only(['add1','add2','city','state','zip','country']);
            $newOwner->address()->create($addressData);

            DB::commit();
            $cred['email'] = $request->email;
            $cred['password'] = $request->password;
            $cred['table'] = 'vendors';
            $token = $this->contactJwtService->attempt($cred);
            return response()->json(['user'=>$this->contactJwtService->current(),"token"=>$token],200);
        } catch (\Throwable $th) {
            DB::rollback();
            return response(['message'=>'Registration Failed For Owner'],422);
        }
    }

    public function passwordReset(Request $request) {
        $vendor  = $this->vendor;
        $checkIfDeleted = Contact::where([
            "email" => $request->email,
            "is_deleted" => 1,
        ])
        ->first();
        // return response(["Data"=> $request->all()],200);
        if($checkIfDeleted){
            return response(["message"=>"Account has been deactivated, please contact to support"],422);
        }else{
            $user = Contact::where('email',$request->email)->first();
            if($user){
                $logo = request()->root()."/api/v2/isw?f=venndors&fn=".$vendor->profile_pic;
                $password = md5(time());
                $newpassword = substr($password,0,10);
                $user->password = Hash::make($newpassword);
                $user->update();
                $template = new PasswordResetEmail($user,$logo,$newpassword);
                Mail::to($user->email)->send($template);
                return response(['message' => 'Reset link sent to mail.'], 200);
            }else{
                return response(['message'=>'Email not found'],422);
            }
        }
    }

}
