<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Profile;

use Exception;
use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Company;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\Jwellery\Domains\Shared\Models\ServiceProvider;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;
use Systha\Jwellery\Domains\Shared\Models\ServiceProviderExperience;

class ProfileSetupApiController extends Controller
{
    public function updateProfile(Request $request){
        $user = auth()->setToken($request->access_token)->user();
        switch($request->section){
            case "upload_logo":
                return $this->updateLogo($request);
            case "profile_image":
                return $this->updateProfileImage($request);
            case "document":
                return $this->updateValidDocument($request);
            case "other_document":
                return $this->updateOtherDocument($request);
            case "education":
                return $this->updateEducationLevel($request);
            case "interest":
                return $this->updateInterest($request);
            case "tags":
                return $this->updateTags($request);
            case "company":
                return $this->updateCompany($request);
            case "vendor_location":
                if($user->table =='vendors'){
                    return $this->updateVendorLocation($request);
                }else{
                    return response(["message"=>"Invalid data"],422);
                }
            case "services":
                if($user->table =='vendors'){
                    return $this->updateLocationServices($request);
                }else{
                    return response(["message"=>"Invalid data"],422);
                }
            case "preferred_location":
                if($user->table =='service_providers'){
                    return $this->updatePreferredLocation($request);
                }else{
                    return response(["message"=>"Invalid data"],422);
                }
            case "description":
                if($user->table =='vendors'){
                    return $this->updateVendorDescription($request);
                }else{
                    return $this->updateProviderDescription($request);
                }
            case "work_experience":
                if($user->table =='service_providers'){
                    return $this->updateWorkExperience($request);
                }else{
                    return response(["message"=>"Invalid data"],422);
                }
            default:
                return response(["vendors"=>"Nothing"],200);
        }
    }
    public function updateVendorDescription(Request $request){
        $user = auth()->setToken($request->access_token)->user();
        $user->profile_step = $request->step;
        $user->profile_completed = 1;
        $user->update();
        $vendor = Vendor::find($user->table_id);
        $vendor->description = $request->description??'';
        $vendor->update();
        return response(["message"=>"Description updated"],200);
    }
    public function updateWorkExperience(Request $request) {
        $user = auth()->setToken($request->access_token)->user();
        $user->profile_step = $request->step+1;
        $user->update();
        $request->validate([
            'company_name' =>'required',
            'owner_name' =>'required',
            'owner_phone' =>'required',
            'start_date' =>'required',
            'add1' =>'required',
            'city' =>'required',
            'state' =>'required',
            'zip' =>'required',
        ]);

        try {
            DB::beginTransaction();
            if($request->has('id')){

                $exp = ServiceProviderExperience::find($request->id);
                $company = Company::find($request->company_id);
                // $company->c_name = $request->company_name;
                // return response(["data"=>$company],200);
                $company->update();
                $data = $request->only([
                    'owner_name',
                    'owner_phone',
                    'start_date',
                    'end_date',
                    'add1','city','state','zip',
                    'wages'
                ]);
                $exp->owner_name = $request->owner_name;
                $exp->owner_phone = $request->owner_phone;
                $exp->start_date = $request->start_date;
                $exp->end_date = $request->end_date;
                $exp->add1 = $request->add1;
                $exp->city = $request->city;
                $exp->state = $request->state;
                $exp->zip = $request->zip;
                $exp->wages = $request->wages;
                $exp->update();
                DB::commit();
            }else{
                // return response(["message"=>"test"],200);
                $company = Company::create([
                    'c_name' => $request->company_name,
                    'neighbourhood_name' => $request->company_name,
                ]);

                $data = $request->only(['owner_name','owner_phone',
                    'start_date','end_date',
                    'add1','city','state','zip',
                    'wages']);
                $data['is_currently_working'] = $request->is_currently_working =='true' ? 1 : 0;
                $data['company_id'] = $company->id;
                $data['provider_id'] = $user->table_id;
                ServiceProviderExperience::create($data);
                DB::commit();
            }
            return response(["message"=>'Success'],200);
        } catch (\Throwable $th) {
            DB::rollback();
            return response(["error"=>'Error occur'.$th->getMessage()],422);
        }
    }
    
    public function updateProviderDescription(Request $request) {
        $user = auth()->setToken($request->access_token)->user();
        $user->profile_step = $request->step;
        $user->profile_completed = 1;
        $user->update();
        $vendor = ServiceProvider::find($user->table_id);
        $vendor->description = $request->description??'';
        $vendor->update();
        return response(["message"=>"Description updated"],200);
    }

    public function updateLogo(Request $request){
        $user = auth()->setToken($request->access_token)->user();
        $user->profile_step = $request->step+1;
        $user->update();
        $vendor = Vendor::find($user->table_id);
        $vendor->files()->create([
            "title"=> "Logo",
            "type"=>"logo",
            "file_name"=>$request->logo
        ]);
        return response(["message"=>"Logo Uploaded"],200);
    }

    public function updateProfileImage(Request $request){
        $user = auth()->setToken($request->access_token)->user();
        $user->profile_step = $request->step+1;
        $user->update();
        // return response(["data"=>$user],200);
        switch($user->table){
            case "service_providers":
                $provider = ServiceProvider::find($user->table_id);
                $provider->profile_pic = $request->profile_pic;
                $provider->update();
                $contact = Contact::find($user->table_id);
                $contact->profile_pic = $request->profile_pic;
                $contact->update();
                return response(["message"=>"Profile Image Updated"],200);
                break;
            case "vendors":
                $vendor = Vendor::find($user->table_id);
                $vendor->profile_pic = $request->profile_pic;
                $vendor->update();
                $contact = Contact::find($user->id);
                $contact->profile_pic = $request->profile_pic;
                $contact->update();
                return response(["message"=>"Profile Image Updated"],200);
                break;
            default:
                return response(["vendors"=>"Nothing"],200);
                break;
        }
    }
    public function updateOtherDocument(Request $request){
        $user = auth()->setToken($request->access_token)->user();
        $user->profile_step = $request->step+1;
        $user->update();
        $provider = ServiceProvider::find($user->table_id);
        
        $provider->files()->create([
            "title"=> $request->document_title ? $request->document_title :'Supporting Document',
            "type"=>"other_document",
            "file_name"=>$request->other_document ? $request->other_document : $request->file_name,
        ]);
        return response(["message"=>"Document uploaded"],200);
    }
    public function updateValidDocument(Request $request){
        $user = auth()->setToken($request->access_token)->user();
        $user->profile_step = $request->step+1;
        $user->update();
        switch($user->table){
            case "service_providers":
                $provider = ServiceProvider::find($user->table_id);
                $provider->files()->create([
                    "title"=>"Government Valid Doucment",
                    "type"=>"valid_document",
                    // "image_type"=>"valid_document",
                    "file_name"=>$request->document,
                ]);
                return response(["message"=>"Document uploaded"],200);
            case "vendors":
                $vendor = Vendor::find($user->table_id);
                $vendor->files()->create([
                    "title"=>"Government Valid Doucment",
                    "type"=>"valid_document",
                    "image_type"=>"valid_document",
                    "file_name"=>$request->document,
                ]);
                return response(["message"=>"Document uploaded"],200);
            default:
                return response(["vendors"=>"Nothing". $request->all()],200);
        }
    }
    public function updateEducationLevel(Request $request) {
        try {
            //code...
            $user = auth()->setToken($request->access_token)->user();
            $user->profile_step = $request->step+1;
            $user->update();
            $provider = ServiceProvider::find($user->table_id);
            $provider->education_level = $request->education_level;
            $provider->update();
            return response(["message"=>"Success"],200);
        } catch (\Throwable $th) {
            return response(["message"=>"Failed"],422);
        }
    }
    public function updateTags(Request $request) {
        try {
            //code...
            $user = auth()->setToken($request->access_token)->user();
            $user->profile_step = $request->step+1;
            $user->update();
            $provider = ServiceProvider::find($user->table_id);
            $provider->tags = $request->tags;
            $provider->update();
            return response(["message"=>"Success"],200);
        } catch (\Throwable $th) {
            return response(["message"=>"Failed"],422);
        }
    }
    public function updateCompany(Request $request) {
        try {
            //code...
            $user = auth()->setToken($request->access_token)->user();
            $user->profile_step = $request->step+1;
            $user->update();
            $provider = ServiceProvider::find($user->table_id);
            $provider->work_other_company = $request->worked_before;
            $provider->update();
            return response(["message"=>"Success"],200);
        } catch (\Throwable $th) {
            return response(["message"=>"Failed"],422);
        }
    }
    public function updateInterest(Request $request) {
        try {
            //code...
            $user = auth()->setToken($request->access_token)->user();
            $user->profile_step = $request->step+1;
            $user->update();
            $provider = ServiceProvider::find($user->table_id);
            $interests = explode(",",$request->interests);
            foreach($interests as $interest) {
                $lookup = Lookup::find((int)$interest);
                $check = DB::table('service_provider_interests')->where([
                    "service_provider_id"=>$user->table_id,
                    "service_id"=>(int)$interest])
                    ->first();
                if(!$check) {
                    DB::table('service_provider_interests')->insert(["service_provider_id"=>$user->table_id,"service_id"=>(int)$interest]);
                }
            }
            return response(["message"=>"success"],200);
        } catch (\Throwable $th) {
            return response(["message"=>"Failed to update services"],422);
            //throw $th;
        }
    }
    public function updatePreferredLocation(Request $request) {
        try {
            $user = auth()->setToken($request->access_token)->user();
            $user->profile_step = $request->step+1;
            $user->update();
            $provider = ServiceProvider::find($user->table_id);
            $data = $request->only('add1','add2','city','state','zip','country');
            if(isset($request->add1)){
                $provider->preferredLocation()->create($data);
            }
            return response(["message"=>"Success"],200);
        } catch (\Throwable $th) {
            return response(["message"=>"Failed".$th->getMessage()],200);
        }
    }
    public function updateLocationServices(Request $request) {
        try {
            //code...
            $user = auth()->setToken($request->access_token)->user();
            $user->profile_step = $request->step+1;
            $user->update();
            $vendor = Vendor::find($user->table_id);
            $services = explode(",",$request->services);
            foreach($services as $service) {
                $lookup = Lookup::find((int)$service);
                DB::table('vendor_services')->insert(["vendor_id"=>$user->table_id,"service_id"=>(int)$service]);
            }
            return response(["message"=>"success"],200);
        } catch (\Throwable $th) {
            return response(["message"=>"Failed to update services"],422);
            //throw $th;
        }
    }

    public function updateVendorLocation(Request $request) {
        return response(["education"=>$request->all()],200);
    }

    public function updateOwnerLocation(Request $request) {
        $request->validate([
            "add1"=>'required',
            "city"=>'required',
            "state"=>'required',
            "zip"=>'required',
        ]);
        
        $user = auth()->setToken($request->access_token)->user();
        $vendor = Vendor::find($user->table_id);
        $location = $vendor->vendorLocations()->create([
            "add1"=>$request->add1,
            "city"=>$request->city,
            "state"=>$request->state,
            "zip"=>$request->zip,
        ]);
        return response(["data"=>$location],200);
    }

    public function checkEmail(Request $request) {
        $check = Client::where([
            "email" => $request->email,
        ])
        ->first();
        if($check){
            if($request->is_edit){
                return response([
                    "data"=>0,
                    "deleted"=>0,
                    "message"=>0,
                ],200);
            }else{
                return response([
                    "data"=> $check ? 1:0,
                    "deleted"=>$check ? $check->is_deleted : 0,
                    "message"=> $check && $check->is_deleted ?'Oops! Account linked with '. $check->email .' is DEACTIVATED, please proceed with another email or contact support. Thank you!' :'Email already exists',
                ],422);
            }
        }else{
            return response([
                "data"=>0,
                "deleted"=>0,
                "message"=>0,
            ],200);
        }
    }

}
