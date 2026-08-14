<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Job;

use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\VendorJob;
use Systha\Jwellery\Domains\Shared\Models\ChatMessage;
use Systha\Jwellery\Domains\Shared\Models\LocationLog;
use Systha\Jwellery\Domains\Shared\Models\JobApplication;
use Systha\Jwellery\Domains\Shared\Models\ServiceProvider;
use Systha\Jwellery\Domains\Shared\Models\ChatConversation;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;

class JobApiController extends Controller
{
    public function jobListOwner(){
        $user = auth()->setToken($request->access_token)->user();
        $jobs = VendorJob::where([
                'is_deleted'=>0,
                'is_active'=>1,
                'vendor_id'=>$user->table_id
            ])
            ->with('vendor','skills','address')->get();
        $technicians = ServiceProvider::where('is_deleted',0)->with('address','preferredLocation','contact','files')->get();
        return response(["user"=>$user, "jobs"=>$jobs,"technicians"=> $technicians],200);
    }

    public function jobListProvider(){
        $jobs = VendorJob::where([
            'is_deleted'=>0,
            'is_active'=>1
        ])
        ->with('vendor','skills','address')->get();

        $user = auth()->setToken($request->access_token)->user();
        $activeLocation = LocationLog::where([
            "table_name" => $user->table,
            "table_id" => $user->table_id,
        ])->orderByDesc('created_at')->first();

        return response(["data"=>$jobs,"location"=>$activeLocation],200);
    }

    public function jobCreate(Request $request) {
        $user = auth()->setToken($request->access_token)->user();
        $request->validate([
            'job_title' => 'required',
            'job_authorization' => 'required',
            'job_required_experience' => 'required',
            'job_description' => 'required',
            'location_id'=>'required'
        ]);
        try {
            DB::beginTransaction();
            $data = $request->only(['job_title','job_authorization','job_required_experience','job_description','vendor_id','location_id']);
            $data['vendor_id'] = $user->table_id;
            $data['is_active'] = 1;
            
            $jobSkills = explode(",",$request->selected_services);
    
            if($request->has('id')){
                $job = VendorJob::find($request->id);
                $job->update($data);
                $job->skills()->sync($jobSkills);
            }else{
                $job = VendorJob::create($data);
    
                foreach ($jobSkills as $key => $skill) {
                    DB::table('job_skills')->insert([
                        "job_id"=>$job->id,
                        "skill_id"=>$skill
                    ]);
                }
            }


            DB::commit();
            return response(["message"=>'success'],200);
        } catch (\Throwable $th) {
            DB::rollback();
            return response(['message'=>"Error",$th->getMessage()." line".$th->getLine()],422);
        }
    }

    public function jobDetail($id) {
        try {
            $job = VendorJob::where('id',$id)->with('address','vendor','skills','jobApplications.technician.education')->first();
            return response(["data"=>$job],200);
        } catch (\Throwable $th) {
            return response(["message"=>'Error accor'.$th->getMessage()],200);
        }
    }
    public function jobArchive($id) {
        try {
            $job = VendorJob::find($id);
            $job->is_deleted = 1;
            $job->update();
            return response(["message"=>"Job Archived"],200);
        } catch (\Throwable $th) {
            return response(["message"=>'Error accor'],200);
        }
    }
    public function jobApply(Request $request) {
        $user = auth()->setToken($request->access_token)->user();
        $request->validate([
            "technician_id" =>'required',
            "job_id" =>'required',
        ]);
        try {
            DB::beginTransaction();
            $check = JobApplication::where([
                "technician_id" => $request->technician_id,
                "job_id" => $request->job_id,
            ])->first();
            if($check){
                return response(["message"=>"Job already Applied"],200);
            }else{
                $data= $request->only(["technician_id","job_id"]);
                $data['created_at'] = now();
                JobApplication::create($data);
                $this->beginConversation($user, $request->job_id, $request->vendor_id);
                DB::commit();
                return response(["message"=>"Job Applied"],200);
            }
        } catch (\Throwable $th) {
            DB::rollback();
            return response(["message"=>'Error accor'.$th->getMessage()],422);
        }
    }
    public function applicantAccepted(Request $request) {
        return response(["data"=>"job accepted"],200);
    }

    public function beginConversation($user, $jobId, $vendorId) {
        // $conversation = ChatConversation::where([
        //     "table_name" => $user->table,
        //     "table_id" => $user->table_id,
        // ])->first();
        // if($conversation){
        //     ChatMessage::create([
        //         "conversation_id" => $conversation->id,
        //         "table_from" => $user->table,
        //         "table_from_id" => $user->table_id,
        //         "message" => "New job application",
        //     ]);
        //     return;
        // }

        $conversation = ChatConversation::create([
            "title"=>"Job Applied",
            "vendor_job_id"=>$jobId,
            "table_name"=> $user->table,
            "table_id"=> $user->table_id,
        ]);
        $conversation->members()->create([
            "table_name"=> $user->table,
            "table_id"=> $user->table_id,
        ]);
        $conversation->members()->create([
            "table_name"=> 'vendors',
            "table_id"=> $vendorId,
        ]);
        ChatMessage::create([
            "conversation_id" => $conversation->id,
            "table_from" => $user->table,
            "table_from_id" => $user->table_id,
            "message" => "New job application",
        ]);
        
    }

    public function jobApplied(Request $request) {
        try {
            $user = auth()->setToken($request->access_token)->user();
            return response(["data"=>$user->owner->jobApplied],200);
        } catch (\Throwable $th) {
            return response(["error"=>"Failed".$th->getMessage()],200);
        }
    }
    public function applicationAccepted(Request $request) {
        $validate = $request->validate([
            "technician_id" =>'required',
            "job_id" =>'required',
        ]);
        try {
            DB::beginTransaction();
            $user = auth()->setToken($request->access_token)->user();
            $application = JobApplication::where([
                "technician_id" => $request->technician_id,
                "job_id" => $request->job_id,
            ])->first();

            $application->is_accepted = 1;

            //application updated
            $application->update();

            //chat update
            $conversation = ChatConversation::where([
                "table_name" => 'service_providers',
                "vendor_job_id" => $request->job_id,
                "table_id" => $request->technician_id,
            ])->first();
            // return response(["data"=>$conversation],200);
            ChatMessage::create([
                "conversation_id" => $conversation->id,
                "table_from" => $user->table,
                "table_from_id" => $user->table_id,
                "message" => "Your application has been accepted.",
            ]);
            DB::commit();
            return response(["data"=>"Application Accepted"],200);
        } catch (\Throwable $th) {
            DB::rollback();
            return response(["error"=>$th->getMessage()." line: ".$th->getLine()],422);
        }
    }
    public function applicationRejected(Request $request) {
        $validate = $request->validate([
            "technician_id" =>'required',
            "job_id" =>'required',
        ]);
        try {
            DB::beginTransaction();
            $user = auth()->setToken($request->access_token)->user();
            $application = JobApplication::where([
                "technician_id" => $request->technician_id,
                "job_id" => $request->job_id,
            ])->first();

            $application->is_rejected = 1;

            //application updated
            $application->update();

            //chat update
            $conversation = ChatConversation::where([
                "table_name" => 'service_providers',
                "vendor_job_id" => $request->job_id,
                "table_id" => $request->technician_id,
            ])->first();
            // return response(["data"=>$conversation],200);
            ChatMessage::create([
                "conversation_id" => $conversation->id,
                "table_from" => $user->table,
                "table_from_id" => $user->table_id,
                "message" => "Your application has been rejected.",
            ]);
            DB::commit();
            return response(["data"=>"Application rejected"],200);
        } catch (\Throwable $th) {
            DB::rollback();
            return response(["error"=>$th->getMessage()." line: ".$th->getLine()],422);
        }
    }
    public function applicationHired(Request $request) {
        $validate = $request->validate([
            "technician_id" =>'required',
            "job_id" =>'required',
        ]);
        try {
            DB::beginTransaction();
            $user = auth()->setToken($request->access_token)->user();
            $application = JobApplication::where([
                "technician_id" => $request->technician_id,
                "job_id" => $request->job_id,
            ])->first();

            $application->is_hired = 1;

            //application updated
            $application->update();
            $job = VendorJob::find($request->job_id);
            $job->is_active = 0;
            $job->update();

            //chat update
            $conversation = ChatConversation::where([
                "table_name" => 'service_providers',
                "vendor_job_id" => $request->job_id,
                "table_id" => $request->technician_id,
            ])->first();
            // return response(["data"=>$conversation],200);
            ChatMessage::create([
                "conversation_id" => $conversation->id,
                "table_from" => $user->table,
                "table_from_id" => $user->table_id,
                "message" => "Congratulations! you have been hired.",
            ]);
            DB::commit();
            return response(["data"=>"Application rejected"],200);
        } catch (\Throwable $th) {
            DB::rollback();
            return response(["error"=>"Error"],422);
        }
    }

    public function jobArchived(Request $request) {
        $user = auth()->setToken($request->access_token)->user();
        $jobs = VendorJob::where('vendor_id', $user->table_id)
        ->where('is_deleted',1)
        ->with('vendor','skills','address')->get();
        return response(["data"=>$jobs],200);
    }
    public function jobHired(Request $request) {
        $user = auth()->setToken($request->access_token)->user();
        $jobs = VendorJob::leftJoin('job_applications as ja','ja.job_id','vendor_jobs.id')
        ->where([
            'vendor_id' =>$user->table_id,
            'ja.is_hired' =>1
        ])
        ->where('vendor_jobs.is_deleted',1)
        ->with('vendor','skills','address')->get();
        return response(["data"=>$jobs],200);
    }
}
