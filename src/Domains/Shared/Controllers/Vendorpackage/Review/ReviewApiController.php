<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Review;

use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\Jwellery\Domains\Shared\Models\QuickReview;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Illuminate\Routing\Controller;

class ReviewApiController extends Controller {

    public function requestUser(Request $request): Contact
    {
        try {
            return auth('api')->setToken($request->access_token)->user();
        } catch (TokenInvalidException $exception) {
            return null;
        }
    }
    
    public function allTruckReviews(Request $request) {
        $validator = Validator::make($request->all(), [
            'truck_id' => 'required|exists:vendors,id',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $truck = Vendor::query()->with('reviews.writer.owner')->withCount('reviews')->find($request->truck_id);

        return response()->json([
            'status' => 'success',
            'data' => $truck->reviews,
            'rating' => (double)number_format($truck->reviews->avg('star'), 1)
        ], 200);
    }

    public function createTruckReview(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'truck_id' => 'required|exists:vendors,id',
            'star' => 'required|integer|between:1,5',
            'title' => 'nullable|string|max:255',
            'feedback' => 'required|string|max:999',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $client = $this->requestUser($request);

        $truck = Vendor::query()->find($request->truck_id);
        $review = $truck->reviews()->create([
            'contact_id' => $client->id,
            'star' => $request->star,
            'title' => $request->title,
            'feedback' => $request->feedback,
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $review,
            'rating' => number_format($truck->reviews()->avg('star'), 1)
        ], 201);
    }
    public function checkReview(Request $request) {
        $client = $this->requestUser($request);
        $vendors = Order::select('vendor_id')->where('client_id',$client->id)->groupBy('vendor_id')->get();
        $check = $vendors->filter(function($vendor) use($request) {
            return $vendor->vendor_id == $request->truck_id;
        });
        return response()->json([
            "data"=> sizeof($check)>0 ? 1:0,
        ]);

    }
}