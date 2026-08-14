<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Lookup;

use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\SectionLookup;
use App\Http\Controllers\Controller;

class LookupApiController extends Controller
{
    public function foodTypes(Request $request){
        $foodType = Lookup::select('id','value as answer')->where(['code'=>'cuisine_type','is_deleted'=>0])->get();
        $mealType = Lookup::select('id','value as answer')->where(['code'=>'meal_type','is_deleted'=>0])->get();
        return response()->json([
            "cuision_types" => $foodType,
            "meal_types"    => $mealType,
        ],200);
    }
    public function foodCategory(Request $request) {
        $section = SectionLookup::select('id')->where('section','Food category')->first();
        try {
            $save = Lookup::create([
                'code' => 'food_lookup',
                'section_id' => $section ? $section->id:0,
                'value' => $request->category,
                'created_at' => now(),
            ]);
            return response(['message' =>"Submit"],200);
        } catch (\Throwable $th) {
            return response(['message' =>"Failed"],422);
        }
    }
    public function taxCodes(){
        try {
            $taxCodes = Lookup::select('value as text','value')
                ->where(['code'=> 'tax_codes','is_deleted'=>0])->get();
            return response(['data' => $taxCodes],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed to fetch tax_codes -'.$th->getMessage()],422);
        }
    }

    public function foodMenuItemCategory() {
        $data = Lookup::select('value as text','id as value')->where('code','food_lookup')
        ->where('is_deleted',0)
        ->get();

        $type = Lookup::select('value as text','value as value')->where('code','unit_type')
        ->where('is_deleted',0)
        ->get();
        return response(['food_category'=>$data,'unit_type' =>$type],200);
    }
}
