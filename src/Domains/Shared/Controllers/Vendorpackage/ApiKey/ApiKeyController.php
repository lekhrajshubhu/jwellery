<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\ApiKey;

use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\DefaultCompany;
use Illuminate\Routing\Controller;
// use Systha\Jwellery\Domains\Shared\Models\PaymentCredential;
// use Systha\vendorpackage\Controllers\FoodtruckBaseController;

// class ApiKeyController extends FoodtruckBaseController {
class ApiKeyController extends Controller {
    public function getapikeys(Request $request)
    {
        // $crd = PaymentCredential::query()->where(['is_default' => '1', 'is_deleted' => 0, 'name' => 'stripe'])->first();
        // if(!$google = siteSettingsValue('api_key_stripe')) {
        //     $google = 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54';
        //     SiteSetting::query()->create([
        //         'code' => 'api_key_stripe',
        //         'value' => 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54',
        //         'description' => 'google api key'
        //     ]);
        // }
        $dc = DefaultCompany::where('property','google_api_key')->first();
        return response()->json([
            // 'stripe' => $crd->val1 ?? 'pk_test_HWXJvemu3UMjLToQMuQXdVHf00hbtPgsPF',
            'google' => $dc->value,
        ]);
    }
}
