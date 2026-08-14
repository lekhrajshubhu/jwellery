<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Vendor;

use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\DefaultCompany;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Contact;


class VendorViewApiController extends Controller
{
   

    public function vendorClients() {
        $order = Order::select('client_id')->where(["vendor_id"=>$contact->table_id])->get()->pluck('client_id');

        return response(['data'=>$order],200);
    }

    public function vendorStaffs(Request $request) {
        $contact = auth('contact')->setToken($request->access_token)->user();
        $staffs = Contact::where([
            "table" =>"vendors",
            "table_id" => $contact->table_id,
            "contact_type" =>"staff"
        ])->get();
        return response(["data"=>$staffs],200);
    }
}
