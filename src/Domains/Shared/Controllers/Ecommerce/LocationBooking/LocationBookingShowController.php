<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\LocationBooking;

use DateTime;
use Carbon\Carbon;
use Systha\Jwellery\Domains\Shared\Models\File;
use Systha\Jwellery\Domains\Shared\Models\Menu;
use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use PhpParser\Node\Stmt\Static_;
use Systha\Jwellery\Domains\Shared\Models\Event;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\SectionLookup;
use Systha\Jwellery\Domains\Shared\Models\Company;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Systha\Jwellery\Domains\Shared\Models\FoodMenu;
use Systha\Jwellery\Domains\Shared\Models\FoodPackage;
use Systha\Jwellery\Domains\Shared\Models\FoodMenuItem;
use Systha\Jwellery\Domains\Shared\Models\LocationSpot;
use Systha\Jwellery\Domains\Shared\Models\VendorContract;
use Systha\Jwellery\Domains\Shared\Models\VendorLocation;
use Systha\Jwellery\Domains\Shared\Models\LocationBooking;
use Systha\Jwellery\Domains\Shared\Models\VendorCommission;
use Systha\Jwellery\Domains\Shared\Support\VendorFilter;
use Systha\Jwellery\Domains\Shared\Support\CsvImporter;
use Systha\Jwellery\Domains\Shared\Support\LocationBookingFilter;
use Systha\Jwellery\Domains\Shared\Models\FoodPackage as ModelFoodPackage;
use Systha\Jwellery\Domains\Shared\Controllers\Payment\PaymentController;
use Systha\Jwellery\Domains\Shared\Support\VendorSorter;

class LocationBookingShowController extends Controller
{
    private const PATH = 'foodTruck::location_booking.';

    public $table;

    public function all(Request $request){
        $locations = LocationBooking::leftJoin('location_spots','location_spots.location_booking_id','location_bookings.id')
        ->select('location_bookings.*')
        ->whereRaw("location_spots.location_booking_id not in (select distinct location_spots.location_booking_id from location_spots where location_spots.vendor_id = {$request->vendor_id})")
        ->where("location_bookings.is_deleted", 0)
        ->where("location_bookings.save_state", 'publish')
        ->with('company', 'event','booked_space','spots.vendor.contact')
        ->groupBy('location_bookings.id');

        $filter = new LocationBookingFilter($request);
        $filter->getQueryNormal($locations);
        return response()->json(["data"=>$locations->get()]);

    }
    public function findLocationBooking(Request $request){
        $locations = LocationBooking::leftJoin('location_spots','location_spots.location_booking_id','location_bookings.id')
        ->select('location_bookings.*')
        ->whereRaw("location_spots.location_booking_id not in (select distinct location_spots.location_booking_id from location_spots where location_spots.vendor_id = {$request->vendorId})")
        ->where('location_bookings.id',$request->id)
        ->with('company', 'event','booked_space','spots.vendor.contact')
        ->first();
        return response()->json(["data"=>$locations]);
    }
    public function booked(Request $request){
        $vendor = Vendor::find($request->vendor_id);
        return response(['data' => $vendor->spots],200);
    }
    public function bookSpot(Request $request){
        $this->validate($request, [
            'vendor_id' => 'required',
            'spot_id' => 'required',
            'stripeToken' =>'required',
            'amount'=>'required',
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
            $payment  = new PaymentController();
            $data = $this->mapPaymentData($request);
            $resp = $payment->stripePaymentOnly($data);
            $this->savePaymentData($resp,$request);
            $spot->vendor_id = $request->vendor_id;
            $spot->status = 'booked';
            $spot->update();
            DB::commit();
            return response([
                'message' => 'Spot Booked Successfully',
                'data' => $spot,
                'user' => Auth::guard('contact')->user(),
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response(['message'=>'Failed to assign spot - '.$th->getMessage()],422);
        }
    }
    public function savePaymentData($paymentData,$request) {
        $data = [
            "location_spot_id" => $request->spot_id,
            // "payment_method" => "card",
            // "gateway" => 'stripe',
            "cr_last_4" => $paymentData['payment_method_details']['card']['last4'],
            "cr_exp_month" => $paymentData['payment_method_details']['card']['exp_month'],
            "cr_exp_year" => $paymentData['payment_method_details']['card']['exp_year'],
            "newtwork" => $paymentData['payment_method_details']['card']['newtwork'],
            "cr_cardholder_name" => $paymentData['source']['name'],
            "cr_billing_zip" => $paymentData['source']['address_zip'],
            "gateway_type" => $paymentData['payment_method_details']['type'],
            "fingerprint" => $paymentData['payment_method_details']['fingerprint'],
            "amount" => $paymentData['amount'] / 100,
            "payment_id" => $paymentData['id'],
            "ref_no" => $paymentData['balance_transaction'],
        ];
        $save = DB::table('location_spot_payments')->insert($data);
        return $save;
    }

    public function mapPaymentData(Request $request) {
        $vendor = Vendor::find($request->vendor_id);
        return array_merge([
            "first_name" => $vendor->contact->fname,
            "last_name" => $vendor->lname,
            "city" => '',
            "gateway" => 'Stripe',
            "stripeToken" => $request->stripeToken,
            "country" => "USA",
            "state" => '',
            "amount" => $request->amount,
        ]);
    }

}
