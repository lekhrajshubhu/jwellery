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

namespace Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Order;

use http\Env\Response;
use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Google\Service\Adsense\Cell;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Enq;
use Systha\Jwellery\Domains\Shared\Models\Offer;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Models\OrderItem;
use Systha\firstimpression\Helpers\CmsHelper;
use Systha\Jwellery\Domains\Shared\Models\FrontendMenu;
use Systha\Jwellery\Domains\Shared\Models\StaticContent;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\Jwellery\Domains\Shared\Models\Firstimpression;
use Systha\Jwellery\Domains\Shared\Models\EmailSubscription;
use Systha\Jwellery\Domains\Shared\Models\VendorComponentPost;
use Systha\Jwellery\Domains\Shared\Models\VendorMenuComponent;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\ApiBaseController;
use Systha\vendorstore\Controllers\Stores\Order\OrderReturnsController;

class FirstimpressionOrderReturnApiController extends ApiBaseController
{
    public function __construct()
    {
        parent::__construct();
    }  

    public function orderReturnRequest(Request $request) {

        $group_id = explode(",",$request->group);
        $req = new Request();
        $req['group_id'] = $group_id;
        $req['return_reason'] = $request->reason;
        $req['status'] = 'return-request';
        $orderReturn = new OrderReturnsController();
        return $orderReturn->returnRequest($req);
    }

}
