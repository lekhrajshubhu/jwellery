<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Review;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Illuminate\Support\Facades\Validator;
use Systha\Jwellery\Domains\Shared\Models\ChatConversation;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Controller;

class ReviewVendorApiController extends Controller {

    public function requestUser(Request $request): Contact
    {
        try {
            return auth('contact')->setToken($request->access_token)->user();
        } catch (TokenInvalidException $exception) {
            return null;
        }
    }
    public function vendorReview(Request $request){
        
        try {
            DB::beginTransaction();
            Review::create([
                "content" => $request->content,
                "vendor_id" => $request->vendor_id,
                "client_id" => $request->client_id,
                "stars" => $request->stars,
                "image" => $request->image,
                "review_id" => $request->review_id??null,
            ]);

            $conversation = ChatConversation::where([
                "table_name" => 'orders',
                "vendor_id" => $request->vendor_id,
                "client_id" => $request->client_id,
            ])->first();
            if($conversation){
                $vendor = Vendor::find($request->vendor_id);
                $client = Client::find($request->client_id);
                $user = $this->requestUser($request);
                if($user->table == 'vendors'){
                    $vendor->sendMessage($client, implode('<br/>', [
                        "Reply Added!",
                        "$request->content",
                    ]), $conversation->id);
                }else if($user->table == 'clients'){
                    $client->sendMessage($vendor, implode('<br/>', [
                        "Review Added!",
                        "$request->content",
                    ]), $conversation->id);
                }
            }
            DB::commit();
            return response(["message"=>"success"],200);
        } catch (\Throwable $th) {
            DB::rollback();
            return response(["error"=>$th->getMessage()],200);
        }
    }
    public function vendorReviewList(Request $request){
        try {
            $list = Review::where([
                "vendor_id" => $request->vendor_id,
                "is_deleted" => 0,
                "review_id"=> null,
            ])
            ->with('client','vendor','reply.vendor')
            ->orderByDesc('created_at')
            ->get();
            return response(["data"=>$list],200);
        } catch (\Throwable $th) {
            return response(["error"=>$th->getMessage()],200);
        }
    }

    public function vendorReviewPublish(Request $request) {
        try {
           $review =  Review::find($request->id);
           $review->published = $request->published;
           $review->update();
           return response(["message"=>"Successfully updated","status"=>"success"],200);
        } catch (\Throwable $th) {
            return response(["message"=>"Failed - ".$th->getMessage(),"status"=>"error"],422);
            //throw $th;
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
