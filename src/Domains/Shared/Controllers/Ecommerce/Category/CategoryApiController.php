<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Category;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Category;

class CategoryApiController extends Controller
{
    public function list(){
        $list = Category::where('is_deleted',0)
        ->whereNull('parent_id')
        ->get()
        ->filter(function($item) {
            if(count($item->child)) return $item;
        })->toArray();
        $items = [];
        foreach ($list as $value) {
            $items[] = $value;
        }
        return response(['data'=>$items],200);
    }

    public function find(Request $req, $id) {
        $category = Category::find($id);
        $category->catProducts;
        // if($category && $req->vendor && $category->vendor_id == $req->vendor){
        //     $category = $category;
        // }else{
        //     return response(['message'=>'category not found'],500);
        // }
        $breadcrum = $this->findHierarchy($id);

        return response(['data'=>$category,"breadcrum"=>$breadcrum],200);
    }
    public function getBreadcrum($category){
        $breadcrum  = [];
        if($category->parent){
            $breadcrum[] = [
                "text"=> 'HOME',
                "disabled"=> true,
                "href"=> '/',
            ];
        }
    }

    public function categoryProducts1($id) {
        $category = Category::find($id);
        if($category->parent){
            $products = Product::leftJoin('product_categories as pc','pc.product_id','products.id')
            ->leftJoin('categories','categories.id','pc.sub_category')
            ->select('products.*','products.id as product_id')
            ->where('pc.sub_category',$id)
            ->with('reviews')
            ->get();

            $breadcrum = [
                [
                    "text"=> 'HOME',
                    "disabled"=> true,
                    "href"=> '/',
                ],
                [
                    "text"=> strtoupper($category->parent->category_name),
                    "disabled"=> true,
                    "href"=> '/',
                ],
                [
                    "text"=> strtoupper($category->category_name),
                    "disabled"=> true,
                    "href"=> '/',
                ],
            ];
        }else{
            $products = Product::leftJoin('product_categories as pc','pc.product_id','products.id')
            ->leftJoin('categories','categories.id','pc.category_id')
            ->select('products.*')
            ->where('pc.category_id',$id)
            ->with('reviews')
            ->get();
            $breadcrum = [
                [
                    "text"=> 'HOME',
                    "disabled"=> true,
                    "href"=> '/',
                ],
                [
                    "text"=> strtoupper($category->category_name),
                    "disabled"=> true,
                    "href"=> '/',
                ],
            ];
        }
        // $cat = DB::table('product_categories')->select('products.*','categories.id as cid')
        // ->leftJoin('products','products.id','product_categories.product_id')
        // ->leftJoin('categories','product_categories.category_id','categories.id')
        // ->where('categories.id',$id)
        // ->get();
        // $cat->products;
        // $products = $cat->catProducts;

        return response(['data'=>$products,'bredcrum'=>$breadcrum],200);
    }

    public function categoryProducts($id) {
        $category = Category::find($id);
        // return response(["data"=>$category->subCatProducts],200);
        $products = $category->subCatProducts()->select('products.id','products.name')->get()->map(function($item){
            unset($item['laravel_through_key']);
            unset($item['offers']);
            return $item;
        });

        if($category->parent){
            // $products = Product::leftJoin('product_categories as pc','pc.product_id','products.id')
            // ->leftJoin('categories','categories.id','pc.sub_category')
            // ->select('products.*','products.id as product_id')
            // ->where('pc.sub_category',$id)
            // ->with('reviews')
            // ->get();
            // $products = $category->subCatProducts;
            $breadcrum = [
                [
                    "text"=> 'HOME',
                    "disabled"=> true,
                    "href"=> '/',
                ],
                [
                    "text"=> strtoupper($category->parent->category_name),
                    "disabled"=> true,
                    "href"=> '/',
                ],
                [
                    "text"=> strtoupper($category->category_name),
                    "disabled"=> true,
                    "href"=> '/',
                ],
            ];
        }else{
            // $products = $category->subCatProducts()->select('id','name')->get();
            // $products = Product::leftJoin('product_categories as pc','pc.product_id','products.id')
            // ->leftJoin('categories','categories.id','pc.category_id')
            // ->select('products.*')
            // ->where('pc.category_id',$id)
            // ->with('reviews')
            // ->get();
            $breadcrum = [
                [
                    "text"=> 'HOME',
                    "disabled"=> true,
                    "href"=> '/',
                ],
                [
                    "text"=> strtoupper($category->category_name),
                    "disabled"=> true,
                    "href"=> '/',
                ],
            ];
        }
        // $cat = DB::table('product_categories')->select('products.*','categories.id as cid')
        // ->leftJoin('products','products.id','product_categories.product_id')
        // ->leftJoin('categories','product_categories.category_id','categories.id')
        // ->where('categories.id',$id)
        // ->get();
        // $cat->products;
        // $products = $cat->catProducts;

        return response(['data'=>$products,'bredcrum'=>$breadcrum],200);
    }

    public function globalCategoryProducts($id){
        
        $products = Category::where('id',$id)->with('catProducts')->first();
        $breadcrum = $this->findHierarchy($id);
        return response(["data"=>$products, "breadcrum"=>$breadcrum],200);
    }

    public function findHierarchy($id){
        $category = Category::find($id);
        $text =[];
        while($category->parent_id){
            $text[] = [
                    "text" => $category->category_name,
                    "disabled" => true,
                    "href" => '#'
                ];
            $category = Category::find($category->parent_id);
        }
        if($category->parent_id == null){
            $text[] = [
                "text" => $category->category_name,
                "disabled" => true,
                "href" => '#'
            ];
        }
        $text[] = [
            "text" => 'Home',
            "disabled" => true,
            "href" => '#'
        ];
        return array_reverse($text);
    }
    public function categorieAll(Request $request){
        try {
            $categories = Category::where([
                // 'vendor_id'=>$request->vendor_id,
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
}
