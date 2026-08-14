<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\DefaultCompany;

use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\DefaultCompany;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Offer;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Category;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\Jwellery\Domains\Shared\Models\ProductCategory;

class DefaultCompanyApiController extends Controller
{
    protected $vendor, $template;
    public function default(Request $request) {
        $logo = DefaultCompany::select('value')->where('property','logo')->first();
        $h = request()->getHttpHost();
        $host = $h;
        if (strpos($h, 'www.') !== false) {
            $indexof = strpos($h, 'www.') + 4;
            $host = substr($h, $indexof, strlen($h) - 1);
        }
        $host = $request->host ? $request->host: $host;
        if(empty($host)){
            return response(['message'=>'host not set'],500);
        }
        $temp = VendorTemplate::where('host', $host)->where('is_active', 1)->where('is_deleted', 0)->first();
        $this->template = $temp;
        $this->vendor = $temp->vendor;
        $this->vendor['products'] = Product::where(['vendor_id'=>$this->vendor->id,'is_deleted'=>0,'state'=>'publish'])->limit(2)->get()->map(function($p) {
            $p->load(["inventories" => function($q) {
                    $q->limit(4);
                }]);
            return $p;
        });
        // $this->vendor['products'] = Product::where(['vendor_id'=>$this->vendor->id,'is_deleted'=>0,'state'=>'publish'])->with('inventories.thumbnail')->limit(2)->get();
        $this->vendor['product_list'] = Product::select('id','name')->where(['vendor_id'=>$this->vendor->id,'is_deleted'=>0,'state'=>'publish'])->get();
        $offers = Offer::where([
            "vendor_id" => $temp->id,
        ])
        ->has('products')
        ->where('vendor_id',$this->vendor->id)
        ->with('products.images')
        ->orderBy('seq')
        ->get();

		 // categories
        $categoryItems = Category::select('id','category_name','category_type','category_image as img')->where('is_deleted',0)
        ->where('vendor_id',$this->vendor->id)
        ->whereNull('parent_id')
        ->get()
        ->filter(function($item) {
            if(count($item->child)) return $item;
        })->toArray();
        $categoryList = [];
        foreach ($categoryItems as $value) {
            $categoryList[] = $value;
        }

		$products = Product::select('id','name')
        ->where(['vendor_id'=>$this->vendor->id,'is_deleted'=>0,'state'=>'publish'])
        ->get()
        ->filter(function($item) {
            if(count($item->inventories)>0) return $item;
        })
        ->map(function($p) {
            unset($p['inventories']);
            // unset($p['offers']);
            unset($p['images']);
            return $p;
        });
        $this->vendor['products'] = $products;
        $new_arrivals = [];
        $latestProducts = Product::select('*')
            ->where('vendor_id',$this->vendor->id)
            ->orderByDesc('created_at')
            ->with('reviews','inventories')
            ->limit(5)
            ->get();
        // foreach ($latestProducts as $product) {
        //     foreach ($product->inventories as $inv) {
        //         if(sizeof($new_arrivals)<7){
        //             array_push($new_arrivals,$inv);
        //         }
        //     }
        // }
        $bestselling = Product::where(['is_deleted' => 0, 'state' => 'publish', 'vendor_id' => $this->vendor->id])
            ->orderBy('id', 'DESC')->get();
        if(!$google = siteSettingsValue('google_api_key')) {
            $google = 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54';
            SiteSetting::query()->create([
                'code' => 'google_api_key',
                'value' => 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54',
                'description' => 'google api key'
            ]);
        }

        return response([
            "logo" => $logo->value,
            "google_api_key" => $google,
            "default_payment_types" =>[],
            "delivery_staffs" => [],
            "host" => $temp,
            // "products" => $this->vendor->products,
            "offers" => $offers,
            "deals" => $offers,
            'best_sellings'=>$bestselling,
            "new_arrivals" => $latestProducts,
            "categories" => $categoryList,
			"vendor" => $this->vendor,
        ]);
    }
    public function defaultTest(Request $request) {
        $logo = DefaultCompany::select('value')->where('property','logo')->first();
       
      
   
		 // categories
        $categoryItems = Category::select('id','category_name','category_type','category_image as img')->where('is_deleted',0)
        ->whereNull('parent_id')
        ->get()
        ->filter(function($item) {
            if(count($item->child)) return $item;
        })->toArray();
        $categoryList = [];
        foreach ($categoryItems as $value) {
            $categoryList[] = $value;
        }

		
      
        $latestProducts = Product::select('*')
            // ->where('vendor_id',$this->vendor->id)
            ->orderByDesc('created_at')
            ->with('reviews','inventories')
            ->limit(5)
            ->get();

        // $bestselling = Product::where(['is_deleted' => 0, 'state' => 'publish', 'vendor_id' => $this->vendor->id])
        //     ->orderBy('id', 'DESC')->get();
        if(!$google = siteSettingsValue('google_api_key')) {
            $google = 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54';
            SiteSetting::query()->create([
                'code' => 'google_api_key',
                'value' => 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54',
                'description' => 'google api key'
            ]);
        }

        return response([
            "logo" => $logo->value,
            "new_arrivals" => $latestProducts,
            "categories" => $categoryList,

        ]);
    }
    //vendor default
    public function defaultDataVendor(Request $request) {
    
        $vendor = Vendor::find($request->vendor_id);
        // $logo = 
        // $this->vendor['products'] = Product::where(['vendor_id'=>$this->vendor->id,'is_deleted'=>0,'state'=>'publish'])->get();
        // $products = Product::where(['vendor_id'=>$this->vendor->id,'is_deleted'=>0,'state'=>'publish'])->get();
        if(!$google = siteSettingsValue('google_api_key')) {
            $google = 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54';
            SiteSetting::query()->create([
                'code' => 'google_api_key',
                'value' => 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54',
                'description' => 'google api key'
            ]);
        }

        return response([
            "logo" => $vendor->profile_pic ??"noimage.png",
            "vendor" => $vendor,
            "google_api_key" => $google,
            // "default_payment_types" =>[],
            // "delivery_staffs" => [],
            // "products" => $products,
            // "host" => $temp,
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
        $filename = DefaultCompany::select('value')->where('property','logo')->first();
        // $filename = default_company('logo');
        $name = DefaultCompany::select('value')->where('property','company_name')->first();
        if(!$google = siteSettingsValue('google_api_key')) {
            $google = 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54';
            SiteSetting::query()->create([
                'code' => 'google_api_key',
                'value' => 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54',
                'description' => 'google api key'
            ]);
        }

        return response([
            'logo'=>$filename->value,
            'name'=>$name->value,
            'google_api_key'=> $google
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

    public function defaultGlobal(){
        $logo = DefaultCompany::select('value')->where('property','logo')->first();

        if(!$google = siteSettingsValue('google_api_key')) {
            $google = 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54';
            SiteSetting::query()->create([
                'code' => 'google_api_key',
                'value' => 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54',
                'description' => 'google api key'
            ]);
        }

        return response([
            "logo" => $logo->value,
            "google_api_key" => $google,
        ]);
    }
}
