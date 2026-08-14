<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Dashboard;

use GuzzleHttp\Client;
use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\VendorJob;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\LocationLog;
use Systha\Jwellery\Domains\Shared\Models\JobApplication;
use Systha\Jwellery\Domains\Shared\Models\ServiceProvider;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;

class DashboardApiController extends Controller
{
    public function dashboardOwner(Request $request){
        $user = auth()->setToken($request->access_token)->user();
        $jobs = VendorJob::where([
            'is_deleted'=>0,
            'is_active'=>1,
            'vendor_id'=>$user->table_id
        ])->with('vendor','skills','address')->get();
        $technicians = ServiceProvider::where('is_deleted',0)
        ->with('address','preferredLocation','contact','files')->get();
        return response(["user"=>$user, "jobs"=>$jobs,"technicians"=> $technicians],200);
    }

    public function dashboardProvider(Request $request){
        
        $user = auth()->setToken($request->access_token)->user();
        $activeLocation = LocationLog::where([
            "table_name" => $user->table,
            "table_id" => $user->table_id,
        ])
        ->orderByDesc('created_at')
        ->orderByDesc('is_active')
        ->first();
        // return response(["activeLocation"=>$activeLocation],200);
        $activeLocationZipCode = $activeLocation->zip_code;
        // $activeLocationZipCode = "78645";
        $allZips = $this->getAllZips($activeLocationZipCode);
        // return response(["data"=>$allZips],200);
        $jobs = VendorJob::select('vendor_jobs.*')->where(['vendor_jobs.is_deleted'=>0])->with('vendor','skills','location')
        
        ->leftJoin('vendor_locations as vl','vl.id','vendor_jobs.location_id')
        ->when($request->input('search'), function($query, $str) {
            $query->where(function($query) use($str) {
                $query->orWhere("add1","like","%$str%");
                $query->orWhere("city","like","%$str%");
                $query->orWhere("state","like","%$str%");
                $query->orWhere("zip","like","%$str%");
                $query->orWhere("vendor_jobs.job_title","like","%$str%");
            });
        })
        // ->whereHas('location', function($query) use($allZips,$request){
        //     if(!empty($allZips)){
        //         $query->whereIn("zip", array_keys($allZips));
        //     }
        // })
        ->whereDoesntHave('jobApplications', function($q) use ($user){
            $q->where('technician_id',$user->table_id);
        })
        ->get();
        // return response(["jobs"=>$jobs->toSql()],200);
        foreach ($jobs as $key => $job) {
            $dist = $job->location->zip ?? "";
            $job["position"] = [
                "lat" => $job->location->lat??0,
                "lng" => $job->location->lon ??0,
            ];
            $job["distance"] =  isset($allZips[$dist]) ? number_format($allZips[$dist],2)." KM" : "15 KM";
        }
        return response(["data"=>$jobs->sortBy('distance')->values(),"zips"=>$allZips],200);
    }

    public function getAllZips($activeZip){
        try {
            $client = new Client();
            $response = $client->get("https://zip.systha.com/api/zipcodeapi/zip_code",[
                "query" => [
                    // "zip" => "78645",
                    "zip" => $activeZip,
                    "distance" => 10,
                ]
                ]);
            return array_column(json_decode($response->getBody()), "distance","zip");
        } catch (\Throwable $th) {
            return [];
        }

    }

   
}
