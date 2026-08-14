<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\StaticPage;

use DateTime;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\FrontendMenu;
use Systha\Jwellery\Domains\Shared\Models\StaticContent;

class FirstimpressionStaticPageApiController extends Controller
{
    public function page(Request $request){
        $request->validate([
            "page"=>'required'
        ]);
        try {
            $menu = FrontendMenu::where('menu_code',$request->page)->first();
            if($menu){
                $menu->posts;
            }
            return response(["data"=>$menu],200);

        } catch (\Throwable $th) {
            return response(["error" => $th->getMessage()],422);
        }
        // $page = StaticContent::select('*')
        // ->where('page_code',$request->page)
        // ->first();
        return response(['data' => $page],200);
    }
}