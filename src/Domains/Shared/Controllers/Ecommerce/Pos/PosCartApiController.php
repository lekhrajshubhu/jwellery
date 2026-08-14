<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos;

use Gloudemans\Shoppingcart\ShoppingcartServiceProvider;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Category;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Models\ProductCategory;

class PosCartApiController extends Controller
{
    public function posCartHold(Request $request) {
        $request->validate([
            "name" =>"required",
        ]);
        try {
            $name = implode("_", explode(" ",$request->get("name")));
    
            DB::table('shoppingcart')->where('instance', $request->guest_token)
            ->where('identifier', $request->guest_token)
            ->update([
                "identifier" => $name,
                "created_at" => now(),
                "updated_at" => now(),
            ]);
            \Cart::instance($request->guest_token)->erase($request->guest_token);
            return response()->json(["message"=>"Hold successfully"]);

        } catch (\Throwable $th) {
           return response(["message"=>$th->getMessage()],422);
        }
    }
    public function posCartHoldList(Request $request) {
        try {
            DB::beginTransaction();
            $contact = auth('contact')->setToken($request->access_token)->user();

            $carts = DB::table('shoppingcart')->where('instance', $request->guest_token)
            ->where("identifier","!=",$request->guest_token)
            ->get();
            
            $cartDatas = [];
            foreach ($carts as $dbCart) {
                \Cart::instance($request->guest_token)->restore($dbCart->identifier);
                $dbCart->name = implode(" ",explode("_", $dbCart->identifier));
                $cartDatas[] = $dbCart;
            }
            DB::rollBack();
            return response()->json(["data"=>$cartDatas]);

        } catch (\Throwable $th) {
           return response(["message"=>$th->getMessage()],422);
        }
    }

    public function posCartHoldingCheckout(Request $request) {
        try {
            DB::beginTransaction();
            $check = DB::table('shoppingcart')->where('instance', $request->guest_token)
            ->where('identifier', $request->guest_token)->first();

            // \Cart::instance($request->guest_token)->restore($dbCart->identifier);
            // $dbCart->content = \Cart::instance($request->guest_token)->content()->toArray();
            if($check) {
                \Cart::instance($request->guest_token)->restore($request->guest_token);
                $content = \Cart::instance($request->guest_token)->content()->toArray();
                DB::rollBack();
                if(sizeof($content) > 0) {
                    return response()->json(['error'=>"There is active cart"],422);
                }else{
                    \Cart::instance($request->guest_token)->erase($request->guest_token);
                    DB::table('shoppingcart')->where('instance', $request->guest_token)
                    ->where('identifier', $request->identifier)
                    ->update([
                        "identifier" => $request->guest_token,
                        "created_at" => now(),
                        "updated_at" => now(),
                    ]);
                    return response()->json(['message'=>"Success"],200);
                }
            }else{
                \Cart::instance($request->guest_token)->erase($request->guest_token);
                DB::table('shoppingcart')->where('instance', $request->guest_token)
                ->where('identifier', $request->identifier)
                ->update([
                    "identifier" => $request->guest_token,
                    "created_at" => now(),
                    "updated_at" => now(),
                ]);
                DB::commit();
                return response()->json(['message'=>"Success"],200);
            }

        } catch (\Throwable $th) {
            return response(['error'=>$th->getMessage()],422);
        }
    }

}
