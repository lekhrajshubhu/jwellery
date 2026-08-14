<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Vendor;

use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\DefaultCompany;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;

class VendorViewApiController extends Controller
{
    public function vendorList(Request $request){
        $vendors = Vendor::where('is_deleted',0)
            ->with('contact','address')
            ->when($request->name, function($q, $name){
                $q->where('name',"like", "%$name%");
                // $q->orWhere('address.add1',"like", "%$name%");
                // $q->orWhere('address.city',"like", "%$name%");
                // $q->orWhere('address.state',"like", "%$name%");
                // $q->orWhere('address.country',"like", "%$name%");
            })
            ->with('schedules')
            ->paginate(10);
        return response()->json($vendors);


    }
    public function vendorUsers(Request $request){
        try {
            $user = auth('contact')->setToken($request->access_token)->userOrFail();
            $users = Contact::where([
                "table" =>"vendors",
                "table_id" =>$user->table_id,
                "is_deleted"=>0
            ])
            ->get()
            ->groupBy('contact_type');
            return response(["data"=>$users],200);
        } catch (\Throwable $th) {
            return response(["error"=>$th->getMessage()." line".$th->getLine()],200);
            //throw $th;
        }
    }
}