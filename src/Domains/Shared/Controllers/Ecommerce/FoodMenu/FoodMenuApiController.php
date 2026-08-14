<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\FoodMenu;

use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\FoodMenu;

class FoodMenuApiController extends Controller
{
    public function createMenu(Request $request) {
        $request->validate([
            'name' => 'required',
            'vendor_id' => 'required',
            // 'profile_pic' => 'required',
        ]);
        // dd($request->all());
        try {
            $data = $request->only(['name','vendor_id','profile_pic','description']);
            if($request->id){
                $menu = FoodMenu::find($request->id);
                $menu['name'] = $request->name;
                $menu['description'] = $request->description;
                $menu['profile_pic'] = $request->profile_pic ? $menu->profile_pic : $menu->profile_pic;
                $menu->update();
                return response(['message' =>'Menu Updated'],200);
            }else{
                $create = FoodMenu::create($data);
                return response(['message' =>'New Menu Created'],200);
            }
        } catch (\Throwable $th) {
            return response(['message' =>'Failed to create menu '.$th->getMessage()],422);
        }
    }
    public function icon($file_name)
    {
        if(!$file_name){
            return response()->file(public_path("/images/noimage.png"));
        }
        $location = 'files/'.$file_name;
        $location1 = 'menu/attachments/'.$file_name;
        if (file_exists(storage_path($location))) {
            return response()->file(storage_path($location));
        } else if(file_exists(storage_path($location1))){
            return response()->file(storage_path($location1));
        }else {
            return response()->file(public_path("/images/noimage.png"));
        }
    }

    public function vendorMenus(Vendor $vendor) {

        $menuData = $vendor->menus->map(function($menu){
            $items = $menu->items()->where(['is_active'=>1])->get();
            $menu['item_with_category'] = $items->groupBy('itemCategory');
            return $menu;
        });

        $menuData = $menuData->filter(function($item){
            return count($item->item_with_category) >0;
        });
        return response()->json(['data' => $menuData],200);
    }

    public function menuItems($menuId){
        $menu = FoodMenu::find($menuId);
        $items = $menu->items;
        return $items;
    }

    public function categories(Request $request){
        $categories = Lookup::where('code','food_lookup')
            ->select('id','value as text')
            ->where('is_deleted',0)
            ->get();
        return response(['data' => $categories],200);
    }

    public function menuCategories(Request $request) {
        $menuCategories = FoodMenu::leftJoin('food_menu_items as fmi','fmi.menu_id','food_menus.id')
        ->leftJoin('lookups','lookups.id','fmi.category_id')
        ->select('food_menus.vendor_id','lookups.value as category_name','lookups.id as category_id')
        ->where('fmi.is_deleted',0)
        ->where('food_menus.id',$request->menu_id)
        ->groupBy('lookups.id')
        ->get();
        // $menuCategories = DB::table('food_menu_items as fmi')
        // ->leftJoin('food_menus as fm','fm.id','fm.id')
        // ->leftJoin('lookups','lookups.id','fmi.category_id')
        // ->select('fm.vendor_id','lookups.value as category_name','lookups.id as category_id')
        // // ->where('food_menus.id',$request->menu_id)
        // ->where('fmi.is_deleted',0)
        // ->where('fm.id', $request->menu_id)
        // ->get();
        return response(['data'=>$menuCategories],200);
    }
    public function changeState(Request $request){
        try {
            $variantItem = FoodMenu::find($request->id);
            $variantItem->state = $request->state;
            $variantItem->updated_at = now();
            $variantItem->update();
            return response(['message' =>'State updated'],200);
        } catch (\Throwable $th) {
            return response(['message' =>'Failed'],422);
        }
    }

    public function menuDelete(Request $request){
        try {
            $variantItem = FoodMenu::find($request->id);
            $variantItem->is_deleted = 1;
            $variantItem->deleted_at = now();
            $variantItem->update();
            return response(['message' =>'Deleted successfully'],200);
        } catch (\Throwable $th) {
            return response(['message' =>'Failed to delete'],422);
        }
    }
}
