<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Deals;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Systha\Jwellery\Domains\Shared\Models\Offer;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Category;

class DealsApiController extends Controller
{
    public function deals(Request $request){
        try {
            $offers = Offer::where([
                // "vendor_id" => $request->vendor_id,
            ])
            ->has('products')
            // ->where('vendor_id',$this->vendor->id)
            ->with('products.images')
            ->orderBy('seq')
            ->get();
            return response()->json(["data"=>$offers],200);
        } catch (\Throwable $th) {
            return response()->json(["error"=>$th->getMessage()],422);
        }
    }
}
