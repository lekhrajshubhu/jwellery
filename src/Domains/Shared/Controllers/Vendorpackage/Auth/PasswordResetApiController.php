<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Auth;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\File;
use Systha\Jwellery\Domains\Shared\Models\Note;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Systha\Jwellery\Domains\Shared\Models\Company;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Shared\Models\CompanyClient;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Foundation\Auth\RedirectsUsers;
use Illuminate\Foundation\Auth\ThrottlesLogins;
use Systha\FoodTruck\Mail\SendVendorPasswordResetMail;
use Illuminate\Support\Facades\URL;

class PasswordResetApiController extends Controller
{

    public function sendResetLinkEmail(Request $request)
    {
        $user = $this->validateEmail($request);
        try {
            $logo = config('app.url')."/admin/companylogo";
            $template = new SendVendorPasswordResetMail($user,$logo);
            Mail::to($user->email)->send($template);
            return response(['message' => 'Reset link sent to mail.'], 200);
        } catch (\Throwable $th) {
            //throw $th;
            return response(['message' => 'Failed to send email - '.$th->getMessage()],422);
        }
    }


    protected function validateEmail(Request $request){
        $request->validate(['email' => 'required|email']);
        $user = Contact::where('email', $request->email)->first();
        if(!$user){
            \Response::json(['errors' => ['email' => 'User doesn\'t exist']], 422)->send();
            exit();
        }
        return $user;
    }

    public function verify(Request $request, $user){

        if (!$request->hasValidSignature()) {
            abort(401, 'This link is not valid.');
        }
    
            $url = URL::temporarySignedRoute(
                'vendor.resetPassword', now()->addMinutes(10), ['user' => $user]
            );
        
            $q= ltrim($url,URL::to('/').'admin/contact/resetPassword');
        
            return redirect()->to('/password-reset-form'.$q);

        return redirect()->to('/');
    }

    public function reset(Request $request){
        if (!$request->hasValidSignature()) {
            // abort(401, 'This link is not valid.');
            return response(['message' =>'Link is expired'],422);
        }
        try {
            $request->merge(['password' => isset($request->password)?base64_decode($request->password):null]);
            $request->merge(['password_confirm' => isset($request->password_confirm)?base64_decode($request->password_confirm):null]);
            $request->validate([
                'user'=>'required',
                'password' => [
                    'required',
                    'min:8',
                    'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*(_|[^\w])).+$/',
                    'required_with:password_confirm',
                    'same:password_confirm'
                ],
                'password_confirm' => 'min:8'
            ]);
            $user= Contact::where('id', $request->user)->first();
            $updated= $user->update([
                'password'=> bcrypt($request->password) ,
            ]);
            return response(['message' =>'Password reset successfully'],200);
        } catch (\Throwable $th) {
            return response(['message' =>'Failed to update password'],422);
        }
        
    }
}
