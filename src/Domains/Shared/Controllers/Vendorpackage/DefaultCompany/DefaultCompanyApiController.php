<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\DefaultCompany;

use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\DefaultCompany;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\VendorJob;
use Systha\Jwellery\Domains\Shared\Models\Offer;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\Jwellery\Domains\Shared\Models\ServiceProvider;

class DefaultCompanyApiController extends Controller
{
    // protected $vendor, $template;
    // public function __construct()
    // {
    //     $this->vendor = getTemplateVendor();
    // }
    public function default(Request $request) {
        $stripe_key = DefaultCompany::select('value')->where('property','Stripe_api_key')->first();
        $logo = DefaultCompany::select('value')->where('property','icon_login')->first();
        if(!$google = siteSettingsValue('google_api_key')) {
            $google = 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54';
            SiteSetting::query()->create([
                'code' => 'google_api_key',
                'value' => 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54',
                'description' => 'google api key'
            ]);
        }
        $technicians = ServiceProvider::where('is_deleted',0)->with('address','preferredLocation','contact','files')->get();
        $owners = Vendor::where('is_deleted',0)->with('address','contact','files')->get();
        $jobs = VendorJob::where('is_deleted',0)->with('vendor','skills','address')->get();

        return response([
            "logo" => $logo->value,
            "google_api_key" => $google,
            "stripe_default_key" => $stripe_key->value,
            "providers" => $technicians,
            "owners" => $owners,
            "jobs" => $jobs,
        ]);
    }
    public function info(Request $request){
        $properties =  ['address', 'company_name','phone_number'];
        $defaultValues =  DefaultCompany::select('property','value')->whereIn('property', $properties)->get();
        $data = [];
        foreach($defaultValues as $item){
            $data[$item['property']] =  $item['value'];
        }
        return response($data);
    }
    public function logo(){
        $filename = DefaultCompany::select('value')->where('property','icon_login')->first();
        $name = DefaultCompany::select('value')->where('property','company_name')->first();
        return response([
            'logo'=>$filename->value,
            'name'=>$name->value,
        ],200);
    }
    public function getHost(){
        return config('app.url','http://systha.foodtruck.com');
    }

    public function icon($file_name)
    {
        if(!$file_name){
            return response()->file(public_path("/images/noimage.png"));
        }
        $location = 'default_company/images/'.$file_name;
        if (file_exists(storage_path($location))) {
            return response()->file(storage_path($location));
        } else {
            return response()->file(public_path("/images/noimage.png"));
        }
    }
}
