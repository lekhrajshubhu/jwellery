<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\FoodMenuItem;

use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Variant;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\FoodMenu;
use Systha\Jwellery\Domains\Shared\Models\VariantItem;
use Systha\Jwellery\Domains\Shared\Models\FoodMenuItem;

class FoodItemApiController extends Controller
{
    public function createMenuItem(Request $request) {
        $request->validate([
            'category_id' => 'required',
            'menu_id' => 'required',
            'name' => 'required',
            'unit' => 'required',
            'price' => 'required',
        ]);
        try {
            $data = $request->only([
                'name','category_id','menu_id','unit','price','profile_pic','description'
            ]);
            if($request->has('id')){
                $menu = FoodMenuItem::find($request->id);
                $menu['name'] = $request->name;
                $menu['price'] = $request->price;
                $menu['unit'] = $request->unit;
                $menu['unit_typ'] = $request->unit_typ;
                $menu['menu_id'] = $request->menu_id;
                $menu['category_id'] = $request->category_id;
                $menu['profile_pic'] = $request->profile_pic ?? $menu->profile_pic;
                $menu->update();
                return response(['message' =>'Item Updated'],200);
            }else{
                $create = FoodMenuItem::create($data);
                return response(['message' =>'New Item Added'],200);
            }
        } catch (\Throwable $th) {
            return response(['message' =>'Failed to create menu'],422);
        }
    }
    public function createMenuItemOnly(Request $request) {
        $request->validate([
            'category_id' => 'required',
            'vendor_id' =>'required',
            'name' => 'required',
            'unit' => 'required',
            'unit_type' => 'required',
            'price' => 'required',
        ]);
        try {
            $data = $request->only([
                'name','category_id','unit','price','unit_type','profile_pic','description'
            ]);
            $foodMenu = FoodMenu::where([
                'is_deleted'=>0,
                'state'=>'publish',
                'vendor_id' => $request->vendor_id,
                ])->first();
            if(!$foodMenu){
                $foodMenu = FoodMenu::create([
                    "name"=>'Menu',
                    "description"=>'Menu',
                    "state"=>"publish",
                    "is_active"=>1,
                    "vendor_id"=>$request->vendor_id,
                    // "is_default"=>1,
                ]);
            }
            // return response(['data'=>$data],200);
            if($request->has('id')){
                $menu = FoodMenuItem::find($request->id);
                $menu['name'] = $request->name;
                $menu['price'] = $request->price;
                $menu['unit'] = $request->unit;
                $menu['unit_type'] = $request->unit_type;
                $menu['menu_id'] = $foodMenu->id;
                $menu['category_id'] = $request->category_id;
                $menu['profile_pic'] = $request->profile_pic ?? $menu->profile_pic;
                $menu->update();
                return response(['message' =>'Item Updated'],200);
            }else{
                $data['menu_id'] = $foodMenu->id;
                $create = FoodMenuItem::create($data);
                return response(['message' =>'New Item Added'],200);
            }
        } catch (\Throwable $th) {
            return response(['message' =>'Failed to create menu'.$th->getMessage()],422);
        }
    }
    public function getHost(){
        return config('app.url','http://systha.foodtruck.com');
    }

    public function icon($file_name)
    {
        if(!$file_name){
            return response()->file(public_path("/images/noimage.png"));
        }
        $location = 'menu/attachments/'.$file_name;
        $location1 = 'files/'.$file_name;
        if (file_exists(storage_path($location))) {
            return response()->file(storage_path($location));
        }else if(file_exists(storage_path($location1))){
            return response()->file(storage_path($location1));
        } else {
            return response()->file(public_path("/images/noimage.png"));
        }
    }

    public function find($foodItemId){
        $foodItem = FoodMenuItem::find($foodItemId);
        return response(['data' => $foodItem],200);
    }
    public function findItem($foodItemId){
        $foodItem = FoodMenuItem::find($foodItemId);
        $formattedvariant = [];
        if(sizeof($variants = $foodItem['variants']) >0){
            foreach($variants as $key => $variant) {
                $formattedvariant[] = $variant['variant'];
            }
        }
        $foodItem['varients'] = $formattedvariant;

        return response(['data' => $foodItem],200);
    }

    public function getItems(Request $request){
        // dd($request->ids);
    //    $items =  FoodMenuItem::whereIn('id',$request->ids)->get();
    //    return response(["data"=>$items],200);
    }
    public function toggleActive($itemId){
        try {
            $item = FoodMenuItem::find($itemId);
            $item->is_active = ($item->is_active ==1) ? 0 :1;
            $item->update();
            $item->menu['itemTest'] = $item->menu->items->groupBy('itemCategory');
            return response(['message'=>'Active status updated','data'=>$item->menu],200);
        }catch (\Throwable $exception){
            return response(['message'=>'Failed to update active status'],422);
        }
    }
    public function updateImage(Request $request){
        try {
            $fileName = time().'.'.$request->file->getClientOriginalExtension();
            $path = storage_path("menu/attachments");
            if (!file_exists($path)) {
                mkdir($path, 0777, true);
            }
            $request->file->move($path, $fileName);
            $item = FoodMenuItem::find($request->id);
            $item->profile_pic = $fileName;
            $item->update();
            return response(['message'=>'Picture changed'],200);
        }catch (\Throwable $exception){
            return response(['message'=>'Failed to update picture'],422);
        }
    }
    public function createVariant(Request $request){
        $menuItem = FoodMenuItem::find($request->menu_id);
        try {
            if($request->id){
                $var = Variant::find($request->id);
                $var->name = $request->name;
                $var->update();
                return response(['message' =>'Update success'],200);
            }else{
                $var = Variant::create([
                        'name' => $request->name,
                    ]);
                }
                $menuItem->varients()->attach($var->id);
                return response(['message' =>'New variant group added'],200);
        }catch (\Throwable $th) {
            return response(['message' =>'Failed to add '.$th->getMessage()],200);
        }
    }

    public function createVariantItem(Request $request) {
        try {
            if($request->id){
                $item = VariantItem::find($request->id);
                $item->name =  $request->name;
                $item->value = $request->value;
                $item->update();
                return response(['message'=>'Item updated'],200);
            }else {
                VariantItem::create([
                    'name' => $request->name,
                    'value' => $request->value,
                    'variant_id' => $request->variant_id,
                ]);
                return response(['message'=>'Item added'],200);
            }
        } catch (\Throwable $th) {
            return response(['message'=>'Failed'.$th->getMessage().$th->getLine()],422);
        }
    }
    public function varientGroupDelete(Request $request){
        try {
            $variantItem = Variant::find($request->id);
            $variantItem->is_deleted = 1;
            $variantItem->deleted_at = now();
            $variantItem->update();
            return response(['message' =>'Deleted successfully'],200);
        } catch (\Throwable $th) {
            return response(['message' =>'Failed to delete'],422);
        }
    }
    public function variantDelete(Request $request){
        try {
            $variantItem = VariantItem::find($request->id);
            $variantItem->is_deleted = 1;
            $variantItem->deleted_at = now();
            $variantItem->update();
            return response(['message' =>'Deleted successfully'],200);
        } catch (\Throwable $th) {
            return response(['message' =>'Failed to delete'],422);
        }
    }
    public function menuItemDelete(Request $request){
        try {
            $variantItem = FoodMenuItem::find($request->id);
            $variantItem->is_deleted = 1;
            $variantItem->deleted_at = now();
            $variantItem->update();
            return response(['message' =>'Deleted successfully'],200);
        } catch (\Throwable $th) {
            return response(['message' =>'Failed to delete'],422);
        }
    }
}
