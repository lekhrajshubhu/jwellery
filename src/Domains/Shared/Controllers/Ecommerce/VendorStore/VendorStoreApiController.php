<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\VendorStore;

use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\DefaultCompany;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;

class VendorStoreApiController extends Controller
{
    protected $vendor;
    public function __construct() {
        $h = request()->getHttpHost();
        $host = $h;
        if (strpos($h, 'www.') !== false) {
            $indexof = strpos($h, 'www.') + 4;
            $host = substr($h, $indexof, strlen($h) - 1);
        }
        $host = request()->host ? request()->host : $host;
        if(empty($host)){

        return response(['message'=>'host not set'],500);
        }
        $temp = VendorTemplate::where('host', $host)->where('is_active', 1)->where('is_deleted', 0)->first();
        $this->vendor = $temp->vendor;
    }

    public function storeLocations() {
        $locations = Client::where(["vendor_id"=>$this->vendor->id,'client_type'=>1])->with('address')->get();
        return response(["data"=>$locations],200);
    }
}
