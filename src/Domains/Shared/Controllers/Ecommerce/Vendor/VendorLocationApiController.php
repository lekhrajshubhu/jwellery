<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Vendor;

use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\DefaultCompany;
use Systha\Jwellery\Domains\Shared\Models\File;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Company;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\Jwellery\Domains\Shared\Models\Variant;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\FoodMenu;
use Systha\Jwellery\Domains\Shared\Models\TaxMaster;
use Systha\Jwellery\Domains\Shared\Models\VariantItem;
use Systha\Jwellery\Domains\Shared\Models\FoodMenuItem;
use Systha\Jwellery\Domains\Shared\Models\LocationSpot;
use Systha\Jwellery\Domains\Shared\Models\VendorContract;
use Systha\Jwellery\Domains\Shared\Models\VendorLocation;
use Systha\Jwellery\Domains\Shared\Models\VendorSchedule;
use Systha\Jwellery\Domains\Shared\Models\LocationBooking;
use Systha\Jwellery\Domains\Shared\Models\CommissionReport;
use Systha\Jwellery\Domains\Shared\Models\VendorCommission;
use Systha\Jwellery\Domains\Shared\Models\VendorPaymentCredential;
use Systha\Jwellery\Domains\Shared\Support\LocationBookingFilter;
use Systha\FoodTruck\Http\Controllers\Contract\ContractViewController;
use Systha\FoodTruck\Http\Controllers\Commission\CommissionAddController;

class VendorLocationApiController extends Controller
{
    public function locationBookings(Request $request){
        $locations = LocationBooking::leftJoin('location_spots','location_spots.location_booking_id','location_bookings.id')
        ->select('location_bookings.*')
        ->whereRaw("location_spots.location_booking_id not in (select distinct location_spots.location_booking_id from location_spots where location_spots.vendor_id = {$request->vendor_id})")
        ->where("location_bookings.is_deleted", 0)
        ->where("location_bookings.save_state", 'publish')
        ->with('company', 'event','booked_space','spots.vendor.contact')
        ->whereDate('location_bookings.start_date','>=', now()->format('Y-m-d'))
        ->whereTime('location_bookings.start_date','>', now()->format('H:i:s'))
        ->groupBy('location_bookings.id');
        $filter = new LocationBookingFilter($request);
        $filter->getQueryNormal($locations);
        return response()->json(["data"=>$locations->get()]);
    }

    public function locationBooked(Request $request){
        $vendor = Vendor::find($request->vendor_id);
        return response(['data' => $vendor->spots],200);
    }

    public function bookSpot(Request $request){
        $this->validate($request, [
            'vendor_id' => 'required',
            'spot_id' => 'required',
        ]);
        $spot = LocationSpot::find($request->get('spot_id'));
        $check = LocationSpot::where('vendor_id', $request->vendor_id)
        ->where('location_booking_id', $spot->location_booking_id)->first();
        if($check){
            return response([
                'message' => 'Vendor has already booked in this location',
            ], 500);
        }
        try {
            DB::beginTransaction();
            $spot->vendor_id = $request->vendor_id;
            $spot->status = 'booked';
            $spot->update();
            DB::commit();
            return response([
                'message' => 'Spot Booked Successfully',
                'data' => $spot,
                // 'user' => Auth::guard('contact')->user(),
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response(['message'=>'Failed to assign spot - '.$th->getMessage()],422);
        }
    }
}
