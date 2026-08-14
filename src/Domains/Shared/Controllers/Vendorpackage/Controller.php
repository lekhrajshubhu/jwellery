<?php
 /**
 * THIS INTELLECTUAL PROPERTY IS COPYRIGHT Ⓒ 2020
 * SYSTHA TECH LLC. ALL RIGHT RESERVED
 * -----------------------------------------------------------
 * sales@systhatech.com
 * 512 903 2202
 * www.systhatech.com
 * -----------------------------------------------------------
*/
namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage;

use Illuminate\Foundation\Bus\DispatchesJobs;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;
    protected $vendor, $template;
    public function __construct()
    {
        // Keep the base controller side-effect free for route discovery.
    }
}
