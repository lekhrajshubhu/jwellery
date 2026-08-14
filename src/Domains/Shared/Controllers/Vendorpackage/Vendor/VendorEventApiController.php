<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Vendor;

use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\DefaultCompany;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;

class VendorEventApiController extends Controller
{
    public function vendorEvents(Request $request,$vendorId){
        $vendor = Vendor::find($vendorId);
        $events = $vendor->events()
        ->when($request->start_date && $request->end_date, function($wh) use($request) {
            $wh->where('events.start_date','>=',$request->start_date)
                ->where('events.end_date','<=',$request->end_date);
        })
        // ->when($request->start_date && !$request->end_date ? $request->start_date : false, function($wh, $start) {
        //     $wh->whereDate('events.start_date',$start);
        // })
        // ->when($request->end_date && !$request->start_date ? $request->end_date : false, function($wh, $end) {
        //     $wh->whereDate('events.end_date',$end);
        // })
        ->get();
        return response(['data'=>$events],200);
    }
}