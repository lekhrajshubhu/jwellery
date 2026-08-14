<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Review;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Systha\Jwellery\Domains\Shared\Models\Review;

class ReviewApiController extends Controller
{
    public function create(Request $request){
        try {
            $user = auth('contact')->setToken($request->access_token)->userOrFail();
            $data = $request->only(['title','review','stars']);
            $data['table_name'] = "products";
            $data['table_id'] = $request->product_id;
            $data['reviewer_id'] =$user->user()->id;
            // return response(['data'=>$data],200);
            $review = Review::create($data);
            return response(['message' =>'Review submitted successfully'],200);
        } catch (\Throwable $th) {
            return response()->json(['error'=> $th->getMessage()],422);
        }
    }
}
