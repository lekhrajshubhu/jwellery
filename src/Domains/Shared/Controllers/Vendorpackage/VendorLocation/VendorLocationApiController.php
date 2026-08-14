<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\VendorLocation;

use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\VendorJob;
use Systha\Jwellery\Domains\Shared\Models\VendorLocation;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;

class VendorLocationApiController extends Controller
{
    public function locationCreate(Request $request) {
        $user = auth()->setToken($request->access_token)->user();
        try {
            DB::beginTransaction();
            $skills =  explode(',',$request->selected_skll_set);

            $addressData = $request->only(["add1",'add2',"city","state","zip","lat","lon"]);
            if($request->has('id')){
                $vl  = VendorLocation::find($request->id);
                $vl->update($addressData);
            }else{
                $location = $user->owner->vendorLocations()->create($addressData);
                if(sizeof($skills)>0){         
                    foreach ($skills as $key => $skill) {
                        DB::table('vendor_location_skills')->insert([
                            "location_id"=>$location->id,
                            "skill_id"=>$skill
                        ]);
                    }
                }
            }
            // return response(["message"=>$hobSkills],200);
            DB::commit();
            return response(["message"=>'success'],200);
        } catch (\Throwable $th) {
            DB::rollback();
            return response(['message'=>"Error",$th->getMessage()." line".$th->getLine()],422);
        }
    }

    public function locationList($vendorId){
        try {        
            $education = Lookup::select('id','value as text')->where(['code'=>'education_level',"is_deleted"=>0])->get();

            $skillset = Lookup::select('id','value as text')->where(['code'=>'skill_set',"is_deleted"=>0])->get();
        
            $vendorLocation = VendorLocation::where(['vendor_id'=>$vendorId,"is_deleted"=>0])->with(['skills'])->get();
            return response([
                "locations"=>$vendorLocation,
                "skill_sets"=>$skillset,
                "education"=>$education
            ],200);
        } catch (\Throwable $th) {
            return response(["error"=>"Error occur".$th->getMessage()],422);
        }
    }
    public function locationDelete($locationId) {
        try {
            //code...
            $vendorLocation = VendorLocation::find($locationId);
            $vendorLocation->is_deleted = 1;
            $vendorLocation->update();
            return response(["message"=>"Location deleted"],200);
        } catch (\Throwable $th) {
            return response(["error"=>"Failed"],200);
            //throw $th;
        }
    }
}
