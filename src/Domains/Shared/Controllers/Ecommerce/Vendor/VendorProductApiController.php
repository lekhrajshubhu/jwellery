<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Vendor;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Category;

class VendorProductApiController extends Controller
{
    public function products(Request $request){
        try {
            $products = Product::where([
                "vendor_id" => $request->vendor_id
            ])
            ->paginate(10);
            return response()->json(["data"=>$products],200);
        } catch (\Throwable $th) {
            return response()->json(["error"=>$th->getMessage()],422);
        }
    }
    public function categories(Request $request){
        try {
            $categories = Category::where([
                'vendor_id'=>$request->vendor_id,
                'category_type'=>"product",
            ])
            ->whereNull('parent_id')
            ->limit(6)
            ->get();
            return response(["data"=>$categories]);
        } catch (\Throwable $th) {
            return response()->json(["error"=>$th->getMessage()],422);
            //throw $th;
        }
    }
    public function categorieAll(Request $request){
        try {
            $categories = Category::where([
                'vendor_id'=>$request->vendor_id,
                'category_type'=>"product",
            ])
            ->whereNull('parent_id')
            ->paginate(10);
            return response(["data"=>$categories]);
        } catch (\Throwable $th) {
            return response()->json(["error"=>$th->getMessage()],422);
            //throw $th;
        }
    }
    public function categoryProducts(Request $request) {
        $products = Product::leftJoin('product_categories','products.id','product_categories.product_id')
            ->select('products.*')
            ->where(function($query) use ($request) {
                $query->where('product_categories.category_id',$request->category_id);
                $query->where('product_categories.vendor_id',$request->vendor_id);
            })
            ->with('inventories')
            ->paginate(10);
            $category = Category::find($request->category_id);
            // $category["product_list"] = $products;
            return response(["data"=>$products,"category" => $category],200);
    }

    public function productSearch(Request $request) {
        try {
            //code...
            $products = Product::where("name","like","%".$request->name."%")
            ->where([
                'is_deleted'=>0,
                "vendor_id"=>$request->vendor_id])
            ->get();
            
            return response(["data"=>$products],200);
        } catch (\Throwable $th) {
            return response(["error"=>$th->getMessage()],422);
            //throw $th;
        }
    }
}
