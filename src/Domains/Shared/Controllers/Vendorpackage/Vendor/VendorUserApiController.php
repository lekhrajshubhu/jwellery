<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Vendor;

use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\DefaultCompany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\vendorpackage\Mail\EmailWelcome;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller; 


class VendorUserApiController extends Controller
{
    public function vendorUser(Request $request){
        try {
            DB::beginTransaction();
            $user = auth('contact')->setToken($request->access_token)->userOrFail();
            if($request->has('id')){
                $user = Contact::find($request->id);
                $user->fname = $request->fname;
                $user->lname = $request->lname;
                $user->email = $request->email;
                $user->profile_pic = $request->profile_pic?$request->profile_pic: $user->profile_pic;
                $user->phone_no = preg_replace('/[^0-9]/','', $request->phone_no);
                $user->mobile_no = preg_replace('/[^0-9]/','', $request->phone_no);
                $user->password = isset($request->password) ? base64_decode($request->password): $user->password;
                $user->contact_type = $request->contact_type??$user->contact_type;
                // $user->is_delivery = $request->is_delivery == true?1:0;
                $user->update();   
                // $logo = config('app.url')."/api/v2/default-company/logo";
                // $template = new PasswordResetEmail($user,$logo,$password);
                // Mail::to($newContact->email)->send($template);
                DB::commit();
                return response(["message"=>"Update success","user"=>$user],200);
            }else{
                $password = base64_decode($request->password);
                $newContact = Contact::create([
                    "table" =>"vendors",
                    "table_id" =>$user->table_id,
                    "fname"=>$request->fname,
                    "lname"=>$request->lname,
                    "email"=>$request->email,
                    "profile_pic"=>$request->profile_pic,
                    "phone_no"=>preg_replace('/[^0-9]/','', $request->phone_no),
                    "mobile_no"=>preg_replace('/[^0-9]/','', $request->phone_no),
                    "contact_type"=>"staffs",
                    // // "is_delivery"=> $request->is_delivery == true?1:0,
                    "password"=> bcrypt($password),
                ]);
                
                // $logo = config('app.url')."/api/v2/default-company/logo";
                // $template = new PasswordResetEmail($user,$logo,$password);
                // Mail::to($newContact->email)->send($template);
                // $this->sendWelcomeEmail($request,$password);
                DB::commit();
                return response(["data"=>"User Added"],200);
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
}