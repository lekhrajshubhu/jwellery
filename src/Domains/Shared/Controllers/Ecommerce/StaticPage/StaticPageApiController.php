<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\StaticPage;

use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Systha\Jwellery\Domains\Shared\Models\Event;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Company;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\StaticContent;
use Systha\FoodTruck\Http\Resources\Event\EventResource;
use Systha\FoodTruck\Http\Resources\Event\EventResourceCollection;

class StaticPageApiController extends Controller
{
    public function page(Request $request){
        $page = StaticContent::select('*')
        ->where('page_code',$request->page)
        ->first();
        return response(['data' => $page],200);
    }
}
