<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Truck;

use Exception;
use Systha\Jwellery\Domains\Shared\Models\File;
use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
// use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Company;
use Systha\Jwellery\Domains\Shared\Models\Contact;
// use Systha\Jwellery\Domains\Shared\Models\Subscription;
// use Systha\Jwellery\Domains\Shared\Models\VendorSchedule;
// use Systha\Jwellery\Domains\Shared\Controllers\Payment\PaymentController;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\VendorSchedule;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Truck\ProfileController;

class TruckApiController extends Controller
{
    private function requestUser(Request $request)
    {
        if(app()->environment('development')) {
            return Contact::query()->find(3);
        }
        $user = auth('contact')->setToken($request->access_token)->user();
        throw_unless($user, new Exception('Please login to continue..', 401));
        return $user;
    }

    public function profile(Request $request)
    {
        try {
            $self = $this->requestUser($request);
            $user = $self->user();
            throw_unless($user, new Exception("Please login to continue"));
            $profile = new ProfileController($user);
            return response()->json([
                'general' => $profile->General(),
                'contact' => $profile->Contact(),
                'address' => $profile->Address(),
                'others' => $profile->Others(),
                // 'working_hours' => $profile->WorkingHours(),
                'attachments' => $profile->Attachment(),
                'menus' => $profile->Menus(),
            ]);
        } catch(\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage() . ':' . $th->getLine()."file:".$th->getFile(),
            ], $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function updateProfile(Request $request, $section)
    {
        try {
            $self = $this->requestUser($request);
            $method = 'update' . ucwords(str_replace('_', '', $section));
            // return response(["data"=>$self->user()->getTable()],200);
            $profileController = new ProfileController($self->user());
            
            throw_unless(method_exists($profileController, $method), new Exception("Method doesn't exists [$method] on " . class_basename($profileController)));

            $profileController->$method($request);
            
            return response()->json(['status' => 'ok']);
        } catch (\Illuminate\Validation\ValidationException $validation) {
            return response()->json($validation->errors(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage()
            ], $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function updateAttachments(Request $request, Vendor $truck)
    {
        $data = $this->validate($request, [
            '*.title' => 'required',
            '*.file_name' => 'required'
        ], ['required' => 'required']);

        foreach($data as $d) {
            $d['type'] = 'attachment';
            if($file = $truck->files()->where('file_name', $d['file_name'])->first()) {
                $file->update($d);
                continue;
            }
            $truck->files()->save(new File($d));
        }
    }

    public function profileImages(Request $request) {
        $user = auth('api')->setToken($request->access_token)->user();
        $imageTypes = Lookup::where('code','image_types')->select('value as text','value')->get();
        $files = $user->user()->files->groupBy('type');
        return response(['data'=>$files,'image_types'=>$imageTypes],200);
    }
    public function profileImage(Request $request) {
        $user = auth('contact')->setToken($request->access_token)->user();
        $files = $user->user()->files->groupBy('type');
        return response(['data'=>$user],200);
    }

    private function mySubscription($user)
    {
        return Subscription::query()
            ->where('table_name', $user->table)
            ->where('table_id', $user->table_id)
            ->where('is_active', 1)
            ->with('cart')
            ->first();
    }
    
    public function availability(Request $request)
    {
        try {
            $user = $this->requestUser($request);
            throw_unless($this->mySubscription($user), new Exception('Please upgrade your subscription.', 401));
            $data = $this->validate($request, [
                'is_active' => 'required|boolean'
            ]);
            $self = $user->user();

            save_update($self, $data);
        } catch (\Illuminate\Validation\ValidationException $validation) {
            return response()->json($validation->errors(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch(\Throwable $th) {
            return response()->json([
                'message' => error_message($th)
            ], ($code = $th->getCode()) && $code < 500 ? $code : Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
