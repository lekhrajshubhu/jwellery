<?php

/**
 * THIS INTELLECTUAL PROPERTY IS COPYRIGHT Ⓒ 2020
 * SYSTHA TECH LLC. ALL RIGHT RESERVED
 * -----------------------------------------------------------
 * SALES@SYSTHATECH.COM
 * 512 903 2202
 * WWW.SYSTHATECH.COM
 * -----------------------------------------------------------
 */

namespace Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\DefaultData;

use http\Env\Response;
use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Google\Service\Adsense\Cell;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Enq;
use Systha\Jwellery\Domains\Shared\Models\Offer;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\firstimpression\Helpers\CmsHelper;
use Systha\Jwellery\Domains\Shared\Models\FrontendMenu;
use Systha\Jwellery\Domains\Shared\Models\StaticContent;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\Jwellery\Domains\Shared\Models\Firstimpression;
use Systha\Jwellery\Domains\Shared\Models\EmailSubscription;
use Systha\Jwellery\Domains\Shared\Models\VendorComponentPost;
use Systha\Jwellery\Domains\Shared\Models\VendorMenuComponent;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\ApiBaseController;

class FirstimpressionDefaultApiController extends ApiBaseController
{
    public function __construct()
    {
        parent::__construct();
    }   
    public function firstimpressionDefault(Request $request){
        
        // 1. GOOGLE API KEY
        // if(!$google = siteSettingsValue('google_api_key')) {
        //     $google = 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54';
        //     SiteSetting::query()->create([
        //         'code' => 'google_api_key',
        //         'value' => 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54',
        //         'description' => 'google api key'
        //     ]);
        // }
        // $googleApiKey = siteSettingsValue('google_api_key');
        $googleApiKey = 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54';
        // 2. PRODUCTS
        $products = Product::select('id','code','name')->where([
            'vendor_id' => $this->vendor->id, 
            'is_deleted' => 0, 
            'state' => 'publish',
            'is_available' => 1,
        ])->get();
        unset($this->vendor['address']);
        $this->vendor['address'] = $this->vendor->address()->select('add1','add2','city','state','zip','country','id','lat','lon')->get();
        return response([
            "vendor"=> $this->vendor,
            "google_key"=> $googleApiKey,
            // "sliders"=> $products,
            "products"=> $products,
            // "cart" => $this->updateCart($request),
        ],200);
    }

    function getMenuProducts()
    {
        $products = Product::where(['vendor_id' => $this->vendor->id, 'is_deleted' => 0, 'state' => 'publish'])->get()->map(function ($p) {
            $p->load([
                "inventories" => function ($q) {
                    $q->limit(12);
                }
            ]);
            return $p;
        });
        $this->getBailsOrPrints($products);
        return $products;
    }
    
}
