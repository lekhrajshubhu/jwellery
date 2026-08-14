<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Lookup;

use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class LookupApiController extends Controller
{
    public function educationLevel(Request $request) {
       $education = Lookup::select('id','value as text')
       ->where(['code'=>'education_level',"is_deleted"=>0])->get();
       $skillset = Lookup::select('id','value as text')
       ->where(['code'=>'skill_set',"is_deleted"=>0])->get();
       return response(["skill_sets"=>$skillset,"education"=>$education],200);
    }
}
