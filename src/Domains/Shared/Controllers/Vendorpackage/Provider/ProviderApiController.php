<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Provider;

use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\VendorJob;
use Systha\Jwellery\Domains\Shared\Models\EcommFile;
use Systha\Jwellery\Domains\Shared\Models\ServiceProvider;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;

class ProviderApiController extends Controller
{
    public function providerDetail($id) {
        try {
            $job = ServiceProvider::where('id',$id)->with('contact','skills','preferredLocation','workExperience','address','files')->first();
            return response(["data"=>$job],200);
        } catch (\Throwable $th) {
            return response(["message"=>'Error accor '.$th->getMessage() ],200);
        }
    }

    public function providerDocuments(Request $request) {
        try {
            $user = auth('contact')->setToken($request->access_token)->user();
            $file = EcommFile::where([
                "table_name"=>"service_providers",
                "table_id"=>$user->table_id,
            ])->orderBy('created_at','asc')->get();
            return response(["data"=>$file],200);
        } catch (\Throwable $th) {
            return response(["error"=>"Error".$th->getMessage()],422);
            //throw $th;
        }
    }
    public function providerLocations(Request $request) {
        try {
            $user = auth('contact')->setToken($request->access_token)->user();
            return response(["data"=>$user->owner->preferredLocation],200);
        } catch (\Throwable $th) {
            return response(["error"=>"Error".$th->getMessage()],422);
            //throw $th;
        }
    }
    public function providerWorkExperiences(Request $request) {
        try {
            $user = auth('contact')->setToken($request->access_token)->user();
            return response(["data"=>$user->owner->workExperience],200);
        } catch (\Throwable $th) {
            return response(["error"=>"Error".$th->getMessage()],422);
            //throw $th;
        }
    }
    public function providerSkills(Request $request) {
        try {
            $user = auth('contact')->setToken($request->access_token)->user();
            return response(["data"=>$user->owner->skills ??[]],200);
        } catch (\Throwable $th) {
            return response(["error"=>"Error".$th->getMessage()],422);
            //throw $th;
        }
    }
    public function providerSkillDelete($id) {
        try {
            DB::table('service_provider_interests')->where('id',$id)->delete();
            return response(["message"=>"success"],200);
        } catch (\Throwable $th) {
            return response(["error"=>"Error".$th->getMessage()],422);
        }
    }

}
