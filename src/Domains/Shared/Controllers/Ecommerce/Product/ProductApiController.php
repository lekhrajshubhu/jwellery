<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Product;

use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Category;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\APIBaseController;

class ProductApiController extends APIBaseController
{
    //update profile from contact table
    public function __construct(Request $request)
    {
        parent::__construct($request);
    }

    public function products(Request $request) {
        $products = Product::select('id','name')
        ->where(['is_deleted'=>0,'state'=>'publish'])
        ->paginate(10);
        return response(["data"=>$products],200);
    }
    public function productSearch(Request $request) {
        try {
            //code...
            $products = Product::select('id','name')->where("name","like","%".$request->name."%")
            ->where(['is_deleted'=>0])
            ->get();
            return response(["data"=>$products],200);
        } catch (\Throwable $th) {
            return response(["error"=>$th->getMessage()],422);
            //throw $th;
        }
    }

    public function product($id) {
        $product = Product::find($id);
        $product->brand;
        $product->company;
        $product->category;
        $product['variants'] = $product->variants()->select('type','name')->get()->groupBy('type');
        $product->inventories;
        $product->thumbnail;
        $product->images;
        $product->gallery;
        $product->features;
        $product->reviews;
        $product->ratings;
        $product->faqs;
        $product->vendor;
        return response(['data'=>$product],200);
    }
    public function productInventories($productId){
        $product = Product::select('id','name','short_desc')->where("id",$productId)->first();
        unset($product['offers']);
        $inventories = Inventory::select('id','name','product_id','available','variants','amount','is_unq')
        ->where([
            "product_id"=> $productId,
            "is_deleted"=>0,
            // "is_unq"=>1
        ])
        ->paginate(12);
        $filters = $this->product_filter($productId);
        // return response(["data"=>$product->category],200);
        // $productCategory = ProductCategory::select('category_id')->where('product_id',$productId)->first();
        // $breadcrum = $this->findHierarchy($product);

        return response([
            'product'=>$product,
            'inventories'=>$inventories,
            'filters'=>$filters,
            'breadcrum'=>[],
        ],200);

    }
    public function findHierarchy($product){

        if(!$product->category) return;

        $categoryId = $product->category->category_id;

        $category = Category::find($categoryId);

        $text =[];
        
        $text[] = [
            "text" => $product->name,
            "disabled" => true,
            "href" => '#'
        ];
        
        if($category->parent_id){
            while($category->parent_id){
                $text[] = [
                        "text" => $category->category_name,
                        "disabled" => true,
                        "href" => '#'
                    ];
                $category = Category::find($category->parent_id);
            }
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
    public function inventory($id) {
        $inventory = Inventory::find($id);
        return response(['data'=>$inventory],200);
    }

    // public function inventoryCheck(Request $request) {
    //     $varients = json_decode($request->variants);
    //     return response(["data"=>$varients],200);
    // }
    public function filterInventory(Request $req)
    {
        // return response(['request'=>$req->all()],200);
        $inventories=[];
        $product = Product::find($req->pid);
        $variants = Arr::except($req->all(),['access_token','guest_token','pid','price','host']);
        $values = array_values($variants);
        $filtered_variants=array_filter($values,function($val){
            return $val !== null;
        });

// return response(['variants'=>str_replace('$','',$req->all()['price'])],200);
    $inventories['data'] = $product->inventories()->where(function($q) use($req,$variants,$filtered_variants){
        if($req->price){
            if($req->price !== 'all'){
                $price = explode('-',str_replace('$','',$req->price));
                $q->WhereBetween('amount',$price);
            }

        }

        if(sizeof($variants)>0 && sizeof($filtered_variants)>0){
            // dd(array_values($variants));




            foreach ($variants as $key => $variant) {
                $variant = strtolower($variant);

                if($variant){
                    $variant = explode(',',$variant);
                    // if(in_array('all',$variant)){
                    //     return $q;
                    // }
                    // else{

                    //     $q->whereIn("variants->$key",$variant);
                    // }
                    if(!in_array('all',$variant)){
                        $q->whereIn("variants->$key",$variant);
                    }

                }


            }

        }
        else{
            return $q->where('is_unq',1);
        }



    })
    ->get();
    $filters=$this->product_filter($req->pid);
    // return response(['messge'=>$filters],200);
        // $inventories = $product->inventories()->where('variants->color',explode(',',$req->styles)[0])->get();
        return response(['inventories'=>$inventories,'filters'=>$filters],200);
    }

    public function inventoryCheck(Request $request)
    {
        $product = Product::find($request->product_id)->with('items.images');
        $inventory = $product->inventories()->select('id','name','variants','amount','weight','selling_price','retail_price','available')->whereJsonContains('variants', json_decode($request->variants))->first();
        return response()->json($inventory);
    }

    public function product_filter($product_id = false, $category = false){
        if($product_id){
            $products = Product::where(['id' => $product_id])->with('variants','category','inventories')->get();
        } else {
            if($category){
                     $products = Product::where(['is_available'=>1,'state'=>'publish','is_deleted'=>0])->with('variants','inventories')
                    ->whereHas('category', function($q) use($category){
                $q->where(function($q) use($category){
                    $q->orWhere('sub_category', '=', $category);
                    $q->orWhere('child_category', '=', $category);
                    $q->orWhere('grand_child_category', '=', $category);
                    $q->orWhere('category_id', '=', $category);
                });
            })->get();
            } else {
                 $products = Product::where(['is_available'=>1,'state'=>'publish','is_deleted'=>0])->with('variants','inventories','category')->get();
            }

        }
         $filters = [];
         $product_id = []; // this is to hold unique products

        foreach ($products as $product) {
            $product_id[]=$product->id;
            $vars = $product->variants;
            foreach ($vars as $k => $v) {
                if (!isset($filters[$v->type])) {

                    $filters[$v->type][] = ltrim(ucWords($v->name));
                } else {
                    if (!in_array($v->name, $filters[$v->type])) {
                        array_push($filters[$v->type],ltrim(ucWords($v->name)));
                    }
                }
            }
        };
        // return response(['filters'=>$filters],200);

        $price_filter_array = [];
        $allprices = [];
        $limiter = 100;
        $count = 1;
        $ai=0;

     //   dd($products);
        foreach ($products as $key => $product) {
            foreach($product->inventories as $k=>$v) {
            array_push($allprices, $v->selling_price);
            $ai= $ai+$v->selling_price;
                 }
        }


        if (count($allprices) != 0) {
            $count = count($allprices);
        }


        $aib= $ai / $count;
       // dd($count);

        if ($aib < $limiter && !empty($allprices)) {
            $limiter = ceil(max($allprices));
        }
       // dd($limiter);
        $range = range(0, count($allprices) == 0 ? $limiter : ceil(max($allprices)), $limiter);
        for ($i = 0; $i < count($range) - 1; $i++) {
            $price_filter_array[$i] = ("$".$range[$i]) . "-" . ("$".$range[$i + 1]);
        }


        $filter['price_filter']= $price_filter_array;
        $filter['filter'] = $filters;
        $filter['product'] = array_unique($product_id);

        return $filter;
    }

    function arrivalList(Request $request)
    {
        $allLatestProducts = Product::select('*')
        ->where('vendor_id',$this->vendor->id)
        ->orderByDesc('created_at')
        ->with('reviews','inventories')
        ->paginate(6);
        return response(["data"=>$allLatestProducts],200);
    }

}
