<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Profile;

use Systha\Jwellery\Domains\Shared\Models\ReportLog;
use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\Jwellery\Domains\Shared\Models\ChatConversation;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use App\Http\Controllers\Report\BaseReportController;
use Tymon\JWTAuth\Exceptions\UserNotDefinedException;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Truck\ProfileController;

class ProfileApiController extends Controller
{
    //update profile from contact table
    public function updateProfile(Request $request) {
        try {
            $contact = Contact::find($request->id);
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
                $data['profile_pic'] = $request->profile_pic ? $vendor->profile_pic :'';
                Vendor::where('id',$vendor->id)->update($data);
            }else if($contact->table == "clients") {
                $client = Client::find($contact->table_id);
                $data['profile_pic'] = $request->profile_pic ? $client->profile_pic:'';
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
        $user = auth('contact')->setToken($request->access_token)->user();
        throw_unless($user, new \Exception('Please login to continue..', 401));
        return $user;
    }
    public function truckProfile(Request $request, $id)
    {
        try {
            $user = null; $chatConversation = null;
            if($request->access_token){
                $user = auth('contact')->setToken($request->access_token)->user();
                $chatConversation = ChatConversation::where([
                    "vendor_id"=>$id,
                    "client_id"=>$user->table_id,
                    "table_name"=>'orders',
                ])->first();
            }
            $vendor = Vendor::find($id);
            // return response(["data"=>$vendor->review],200);
            $profile = new ProfileController($vendor);
            $foodCuisins = VendorLookup::select('id','value as value','value as text')->where(['code'=>'cuisine_type','is_deleted'=>0])->get();

            $addReview = 0;
            //check if client has order on this vendor or not
            if($user){
                $hasOrder = Order::where([
                    "client_id" =>$user->table_id,
                    "vendor_id" =>$id,
                ])->first();
                if($hasOrder){
                    $addReview = 1;
                }
            }
            $openStatusText = "";
            if($openStatus = $profile->isOpen()){
                // $loc->is_open_text = "Open Now";
                if($openStatus == 1){
                    $openStatusText = "Opened Now";
                }else if($openStatus == 2){
                    $openStatusText = "Opens soon!";
                }else if($openStatus = 3){
                    $openStatusText = "Closes soon!";
                }
            }else {
                $openStatusText = "Closed";
            }
            // $loc->is_open = $loc->locate->isOpen();

            return response()->json([
                'general' => $profile->General(),
                'contact' => $profile->Contact(),
                'address' => $profile->Address(),
                'others' => $profile->Others(),
                'working_hours' => $profile->WorkingHours(),
                'menus' => $profile->Menus(),
                'menu_all' => array_reverse($profile->MenusAll()->toArray()),
                'locations' => $profile->Locations(),
                'attachments' => $profile->Attachment()->groupBy('type'),
                // 'review' => (double)number_format($vendor->review->avg('stars'), 1),
                'review_count' => count($vendor->review),
                'review' => (double)number_format($vendor->review->avg('stars'), 1),
                // 'review_count' => 0,
                // 'review' => 0,
                'active_location' => $profile->CurrentLocation(),
                'cuisine_types' => $foodCuisins,
                'conversation_id' => $chatConversation ? $chatConversation->id:null,
                'can_review' => $addReview,
                'is_open' => $profile->isOpen(),
                'is_open_text' => $openStatusText,
            ]);
        } catch(\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage() . ':' . $th->getLine()
            ], $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    public function updateCurrentLocation(Request $request){
        try {
            $user = auth('contact')->setToken($request->access_token)->user()->user();
            $data = $request->only('add1','city','state','lat','country','country_code');
            $data['lon'] = $request->lng;
            $data['zip'] = $request->zip_code;
            $user->address()->update($data);
            return response(["message"=>"Location Updated"],200);
        } catch (\Throwable $th) {
            return response(["error"=>"Failed to update address"],200);
        }

    }

    public function checkProfile(Request $request) {

        try {
            $client = Client::where('email',$request->email)
            ->with('contact','addresses')
            ->first();
            return response(['data'=>$client],200);
            //code...
        } catch (\Throwable $th) {
            return response(["error"=>"Error"]);
            //throw $th;
        }
    
    }

}
