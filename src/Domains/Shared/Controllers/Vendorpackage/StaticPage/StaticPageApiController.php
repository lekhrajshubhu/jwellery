<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\StaticPage;

use DateTime;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\StaticContent;

class StaticPageApiController extends Controller
{
    public function page(Request $request){
        try {
            $page = StaticContent::select('*')
            ->where('page_code',$request->page)
            ->first();
            return response(['data' => $page],200);
        } catch (\Throwable $th) {
            return response(['message' => $th->getMessage()],422);
            //throw $th;
        }
    }
}