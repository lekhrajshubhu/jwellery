<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Staffs;

use Exception;
use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\DefaultCompany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\vendorpackage\Mail\EmailWelcome;
use Systha\firstimpression\Mail\StaffAddedEmail;
use Systha\vendorpackage\Mail\PasswordResetEmail;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller; 


class StaffApiController extends Controller
{
    public function __construct()
    {
        parent::__construct();
        // $this->middleware('auth:api', ['except' => ['login']]);
    }
    public function requestUser(Request $request)
    {
        // $usr = auth('api_auth_client')->setToken($request->access_token)->user();
        $usr = auth('contact')->setToken($request->access_token)->user();
        throw_unless($usr, new Exception('Please login to continue..', 401));
        return $usr;
    }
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
    public function staffCreateUpdate(Request $request){
        try {
            DB::beginTransaction();

            $user = $this->requestUser($request);
            $vendor  = $this->vendor;
            // return response(["data"=>$user],200);
            if($request->has('id')){
                $user = Contact::find($request->id);
                $user->fname = $request->fname;
                $user->lname = $request->lname;
                $user->email = $request->email;
                $user->is_active = $request->is_active?1:0;
                $user->profile_pic = $request->profile_pic?$request->profile_pic: $user->profile_pic;
                $user->phone_no = preg_replace('/[^0-9]/','', $request->phone_no);
                $user->mobile_no = preg_replace('/[^0-9]/','', $request->phone_no);
                // $user->password = isset($request->password) ? base64_decode($request->password): $user->password;
                $user->contact_type = $request->contact_type??$user->contact_type;
                // $user->is_delivery = $request->is_delivery == true?1:0;
                $user->update();   
                // $logo = config('app.url')."/api/v2/default-company/logo";
                // $template = new PasswordResetEmail($user,$logo,$password);
                // Mail::to($newContact->email)->send($template);
                DB::commit();
                return response(["message"=>"Update success","user"=>$user],200);
            }else{
                $checkContact = Contact::where("email",$request->email)->first();
                if($checkContact){
                    return response(["status"=>"NOT_OK","message"=>"User associate with email already exists"],422);
                }else{
                    $password = md5(time());
                    $newpassword = substr($password,0,10);
                    // $user->password = Hash::make($newpassword);

                    $pass = "password";
                    $password = base64_decode($pass);
                    $newContact = Contact::create([
                        "table" =>"clients",
                        "table_id" =>$user->owner->id,
                        "fname"=>$request->fname,
                        "lname"=>$request->lname,
                        "email"=>$request->email,
                        "is_active"=>$request->is_active?1:0,
                        "profile_pic"=>$request->profile_pic,
                        "phone_no"=>preg_replace('/[^0-9]/','', $request->phone_no),
                        "mobile_no"=>preg_replace('/[^0-9]/','', $request->phone_no),
                        "contact_type"=>$request->contact_type,
                        // // "is_delivery"=> $request->is_delivery == true?1:0,
                        "password"=>  Hash::make($newpassword),
                    ]);
                }
                
                $logo = request()->root()."/api/v2/isw?f=venndors&fn=".$vendor->profile_pic;
                $template = new StaffAddedEmail($newContact,$logo,$newpassword);
                Mail::to($newContact->email)->send($template);
                // $this->sendWelcomeEmail($request,$newpassword);
                DB::commit();
                return response(["status"=>"OK","message"=>"Staff Added"],200);
            }

        } catch (\Throwable $th) {
            DB::rollback();
            return response(["error"=>$th->getMessage()." line".$th->getLine()],200);
            //throw $th;
        }
    }

    public function sendWelcomeEmail(Request $request,$password) {
        $user = Contact::where('email',$request->email)->first();
        if($user){
            $logo = config('app.url')."/api/v2/default-company/logo";
            $template = new EmailWelcome($user,$logo,$password);
            Mail::to($user->email)->send($template);
            return response(['message' => 'Reset link sent to mail.'], 200);
        }else{
            return response(['message'=>'Email not found'],422);
        }
    }
    public function vendorUserDelete(Request $request) {
        $user = Contact::find($request->id);
        if($user){
            $user->is_deleted = 1;
            $user->deleted_at = now();
            $user->update();
            return response(['message' => "User deleted successfully"], 200);
        }else{
            return response(['message'=>'Email not found'],422);
        }
    }

    public function staffsList(Request $request) {
        $user = $this->requestUser($request);
        $list = Contact::where([
            "table" => $user->table,
            "table_id" => $user->table_id,
            "is_deleted"=>0,
        ])
        ->with('owner')
        ->get()
        ->groupBy('contact_type');
        return response(["data"=>$list],200);
    }

    public function staffDetail($id){
        $contact = Contact::find($id);
        return response(["data"=>$contact,"status"=>"OK"],200);
    }
}