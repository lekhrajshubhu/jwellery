<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;

class APIBaseController extends Controller
{
    protected $template, $vendor;
    public function __construct(Request $request)
    {
        // Keep the base controller side-effect free for route discovery.
    }
}
