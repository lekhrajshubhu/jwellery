<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos;

use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Category;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Models\ProductCategory;

class PosCategoryApiController extends Controller
{
    public function posVendorCategories(Request $request) {
        try {
            //code...
            $contact = auth('contact')->setToken($request->access_token)->user();
            if($contact->table == 'vendors'){
                $categories = Category::select('id','category_name as name')->where([
                    'vendor_id'=>$contact->table_id,
                    'category_type'=>"product",
                    'is_deleted'=>0,
                ])
                ->withCount('products')
                ->whereNull('parent_id')
                ->get();
                
                // ->map(function($cat) {
                //     $prCount = Product::leftJoin('product_categories','products.id','product_categories.product_id')
                //     // ->select('products.*')
                //     ->where('product_categories.category_id',$cat->id)
                //     ->count();
                //     $cat["product_count"] = $prCount;

                // });
                $datas = [];
                foreach($categories as $category){
                    if(!is_null($category)){
                        $datas[] = $category;
                    }
                }
                return response(['data'=> $datas],200);
            }else{
                return response(['error'=>"Unautohrozed access"],422);
            }
        } catch (\Throwable $th) {
           return response(["message"=>$th->getMessage()],422);
        }
    }

    public function posCategoryProducts($id) {
        $products = Product::leftJoin('product_categories','products.id','product_categories.product_id')
            ->select('products.*')
            // ->where(function($query) use ($id) {
            //     $query->where('product_categories.category_id',$id);
            //     $query->where('product_categories.vendor_id',$request->vendor_id);
            // })
            ->where('product_categories.category_id',$id)
            ->with('inventories')
            ->get();

            return response(["data"=>$products],200);
    }
 

}
