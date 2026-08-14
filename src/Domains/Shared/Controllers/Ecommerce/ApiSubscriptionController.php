<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\Jwellery\Domains\Shared\Models\MessageSystem;
use Systha\Jwellery\Domains\Shared\Models\EmailSubscription;

class ApiSubscriptionController extends Controller
{
    /**
     * Current Active Template
     *
     * @var VendorTemplate $template
     */
    protected $template;

    /**
     * Owner vendor of current active template3
     *
     * @var Vendor $vendor
     */
    protected $vendor;



    public function __construct()
    {
        $h = request()->getHttpHost();
        $host = $h;
        if(strpos($h, 'www.') !== false){
            $indexof = strpos($h, 'www.')+4;
            $host = substr($h, $indexof, strlen($h)-1);
        }
        $temp = VendorTemplate::where('host', $host)->where('is_active', 1)->where('is_deleted', 0)->first();
        // $temp = VendorTemplate::where('host', request()->getHttpHost())->where('is_active', 1)->first();
        $this->template = $temp;
        $this->vendor = $temp->vendor;
    }

    public function vendorId()
    {
        if (isset($this->vendor)) {
            return $this->vendor->id;
        }
        return NULL;
    }


    public function emailSubscription(Request $request)
    {
        $request->validate([
            'email' => 'required'
        ], ['email.required' => 'Email is required for subscription.']);
        $existing = EmailSubscription::where('email_id', $request->email)->first();
        if ($existing) {
            $existing->update([
                'email_id' => $request->email ?: $existing->email_id,
                'is_subscribed' => 1,
                'is_deleted' => 0,
                'updated_at' => date('Y-m-d H:i:s'),
                'useru_id' => Auth::id() ?: NULL
            ]);
        } else {
            EmailSubscription::create([
                'email_id' => $request->email,
                'is_subscribed' => 1,
                'vendor_id' => $request->vendor_id ?: NULL,
                'created_at' => date('Y-m-d H:i:s'),
                'userc_id' => Auth::id() ?: NULL
            ]);
        }
        return response(['message' => 'Subscription Added'], 200);
    }

}
