<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Profile;

use Systha\Jwellery\Domains\Shared\Models\ReportLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Illuminate\Support\Facades\Mail;
use Systha\FoodTruck\Mail\SendReportMail;
use Systha\Jwellery\Domains\Shared\Models\EmailTemplate;
use Systha\Jwellery\Domains\Shared\Models\CommissionReport;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use App\Http\Controllers\Report\BaseReportController;
use Tymon\JWTAuth\Exceptions\UserNotDefinedException;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Controller;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Truck\ProfileController;

class ProfileApiController extends Controller
{
    //update profile from contact table
    public function updateProfile(Request $request) {
        try {
            $contact = Contact::find($request->id);
            return response(['data'=>$contact],200);
            $data = $request->only(['fname','lname','email','phone_no']);
            $contact->fname = $request->fname??$contact->fname;
            $contact->lname = $request->lname??$contact->lname;
            $contact->email = $request->email??$contact->email;
            $contact->phone_no = $request->phone_no??$contact->phone_no;
            $contact->update();
            // $contact->update($data);
            // Contact::where('id',$request->id)->update($data);
            if($contact->table == "vendors"){
                $vendor = Vendor::find($contact->table_id);
                $data['profile_pic'] = $request->profile_pic ?? $vendor->profile_pic;
                Vendor::where('id',$vendor->id)->update($data);
            }else if($contact->table == "clients") {
                $client = Client::find($contact->table_id);
                $data['profile_pic'] = $request->profile_pic ?? $client->profile_pic;
                Client::where('id',$client->id)->update($data);
            }
            return response(['message'=>'Profile update'],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed to update profile'.$th->getMessage().$th->getLine()],422);
        }
    }

    private function requestUser(Request $request)
    {
        if(app()->environment('development')) {
            return Contact::query()->find(3);
        }
        $user = auth('api')->setToken($request->access_token)->user();
        throw_unless($user, new \Exception('Please login to continue..', 401));
        return $user;
    }
    public function truckProfile($id)
    {
        try {
            $vendor = Vendor::find($id);
            $profile = new ProfileController($vendor);
            return response()->json([
                'general' => $profile->General(),
                'contact' => $profile->Contact(),
                'address' => $profile->Address(),
                'others' => $profile->Others(),
                'working_hours' => $profile->WorkingHours(),
                'menus' => $profile->Menus(),
                'locations' => $profile->Locations(),
                'attachments' => $profile->Attachment()->groupBy('type'),
            ]);
        } catch(\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage() . ':' . $th->getLine()
            ], $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

}
