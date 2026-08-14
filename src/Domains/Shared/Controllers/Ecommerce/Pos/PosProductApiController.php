<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Category;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Models\ProductCategory;

class PosProductApiController extends Controller
{
    public function products(Request $request) {
        $contact = auth('contact')->setToken($request->access_token)->user();
        $products = Product::where(["vendor_id"=>$contact->table_id])
        ->with('inventories')
        ->orderBy('name','asc')
        ->paginate(10);
        return response(['data'=>$products],200);
    }

    public function searchInventory(Request $request){
        try {
            $contact = auth('contact')->setToken($request->access_token)->user();
            // return response(['data'=>$contact],200);
            $inventories = Inventory::where(function($query) use($request) {
                $query->where('name', 'LIKE', '%'.$request->search.'%')
                    ->orWhere('sku','LIKE','%'.$request->search.'%');
            })
            // ->orWhere('sku','LIKE','%'.$request->search.'%')
            ->where('vendor_id', $contact->table_id)
            ->with('thumbnail')
            ->groupBy('id')
            ->get();

            return response(["data"=>$inventories],200);
        } catch (\Throwable $th) {
            //throw $th;
        }
    }

    public function inventoryDetail($id) {
        $data = Inventory::find($id);
        return response(["data"=>$data],200);
    }
}
