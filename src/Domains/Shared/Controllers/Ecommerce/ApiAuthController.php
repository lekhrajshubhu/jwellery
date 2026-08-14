<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce;

use Systha\Jwellery\Domains\Shared\Models\OnlineMail;
use Systha\Jwellery\Domains\Shared\Models\EmailTemplate;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\systhaecommerce\Mail\ClientRegistrationMail;

class ApiAuthController extends Controller
{

    use AuthenticatesUsers;


    /**
     * Location to redirect after logging in
     *
     * @var string
     */
    protected $redirectTo = '/';

    /**
     * Current Logged in vendor
     *
     * @var Vendor $vendor
     */
    protected $vendor;

    /**
     * Current active Template
     *
     * @var VendorTemplate $template
     */
    protected $template;


    public function __contsruct(Request $request)
    {

        $this->middleware('guest')->except('logout');
        $h = request()->getHttpHost();
        $host = $h;
        if (strpos($h, 'www.') !== false) {
            $indexof = strpos($h, 'www.') + 4;
            $host = substr($h, $indexof, strlen($h) - 1);
        }
        $this->template = VendorTemplate::where('host', $host)->where('is_active', 1)->where('is_deleted', 0)->first();
        $this->vendor = $this->template->vendor;
    }


    public function getTemplate()
    {

        return VendorTemplate::where('host', request()->getHttpHost())->where('is_active', 1)->first();
    }

    public function getVendor()
    {
        return $this->vendor;
    }

    public function vendorId()
    {
        if (isset($this->vendor)) {
            return $this->vendor->id;
        }
        return NULL;
    }


    /**
     * Data sanitization for client registration
     *
     * @param Request $request
     * @return array
     */
    protected function validateRegisterRequest(Request $request)
    {
        // TODO:: SANITIZE DATA FROM REQUEST TO A GLOBAL FORMAT
        $messages = [
            'email.required' => 'Email is required.',
            'email.eamil' => 'Eamil should be in valid format',
            'email.unique' => 'Email is already taken',
            'password.required' => 'Password is required',
            'password.min' => 'Password must at lest be 6 characters',
            'password.confirmed' => "Password confirmation does not matchs"
        ];
        if (isset($request->full_name)) {
            $vdata = [
                'full_name' => 'required',
                'email' => 'required|email|unique:clients,email',
                'password' => 'required|min:6|confirmed'
            ];
            $messages['full_name.required'] = 'Name is required.';
            // $return
        }
        if (isset($request->name)) {
            # code...
        }
    }


    /**
     * Register from frontend template
     *
     * @param Request $request
     * @return void
     */
    public function registerClient(Request $request)
    {

        // for global form data
        // $sanitized_data = $this->validateRegisterRequest($request);


        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:clients,email',
            'password' => 'required|min:6|confirmed',
        ], [
            'name.required' => 'Frist Name is required.',
            'email.required' => 'Email is required.',
            'email.eamil' => 'Eamil should be in valid format',
            'email.unique' => 'Email is already taken',
            'password.required' => 'Password is required',
            'password.min' => 'Password must at lest be 6 characters',
            'password.confirmed' => "Password confirmation does not matchs"
        ]);
        $clientdata = [
            'fname' => $request->name,
            'lname' => $request->lname,
            'email' => $request->email,
            'phone_no' => $request->phone ? ( strpos($request->phone, '-') ? str_replace('-', '',$request->phone) : $request->phone) : null,
            'password' => Hash::make($request->password),
            'state' => 'publish',
            'vendor_id' => $this->vendorId()? $this->vendorId():null
        ];
        $client = save_update(new Client(), $clientdata);
        $mail = Mail::to($client->email)->send(new ClientRegistrationMail($client));
        Auth::guard('client')->attempt($request->only(['email', 'password']));
        return response([
            'message' => 'Email sent successfully',
            'client' => $client
        ]);
    }



    public function login(Request $request)
    {
        $this->validateLogin($request);

        // If the class is using the ThrottlesLogins trait, we can automatically throttle
        // the login attempts for this application. We'll key this by the username and
        // the IP address of the client making these requests into this application.
        if (
            method_exists($this, 'hasTooManyLoginAttempts') &&
            $this->hasTooManyLoginAttempts($request)
        ) {
            $this->fireLockoutEvent($request);

            return $this->sendLockoutResponse($request);
        }

        if ($this->attemptLogin($request)) {
            return $this->sendLoginResponse($request);
        }

        // If the login attempt was unsuccessful we will increment the number of attempts
        // to login and redirect the user back to the login form. Of course, when this
        // user surpasses their maximum number of attempts they will get locked out.
        $this->incrementLoginAttempts($request);

        return $this->sendFailedLoginResponse($request);
    }



    /**
     * Attempt the login process
     *
     * @return user guard
     */
    public function attemptLogin(Request $request)
    {
        if ($request->redirect) {
            if ($request->redirect) {
                $this->redirectTo = $request->redirect;
            }
        }
        $this->validateLoginReq($request);

        $user = new Client();

        if (!$user->where('email', $request->email)->where('is_deleted', 0)->first()) {
            response()->json(['errors' => ['user' => 'User doesn\'t exist']], 422)->send();
            exit();
        } else {
            $user = $user->where('email', $request->email)->where('is_deleted', 0)->first();
        }
        if (!Hash::check($request->password, $user->password)) {
            response()->json(['errors' => ['password' => 'Password incorrect!']], 422)->send();
            exit();
        }

        return Auth::guard('client')->attempt(
            $this->credentials($request),
            $request->filled('remember')
        );
    }

    public function validateLoginReq(Request $request)
    {
        $this->validate($request, [
            'email' => 'required|email'
        ]);
    }

    /**
     * Send the response after the user was authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    protected function sendLoginResponse(Request $request)
    {
        $request->session()->regenerate();

        $this->clearLoginAttempts($request);

        if ($request->redirect == 'false') {
            return auth('client')->user();
        }
        return $this->authenticated($request, Auth::guard('client')->user())
            ?: redirect()->intended($this->redirectPath());
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        Auth::guard('client')->logout();

        $request->session()->invalidate();

        return response()->json('logged Out');
    }
}
