<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Vendor;

use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\DefaultCompany;
use Systha\Jwellery\Domains\Shared\Models\File;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Company;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\Jwellery\Domains\Shared\Models\Variant;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\FoodMenu;
use Systha\Jwellery\Domains\Shared\Models\TaxMaster;
use Systha\Jwellery\Domains\Shared\Models\VariantItem;
use Systha\Jwellery\Domains\Shared\Models\FoodMenuItem;
use Systha\Jwellery\Domains\Shared\Models\VendorContract;
use Systha\Jwellery\Domains\Shared\Models\VendorLocation;
use Systha\Jwellery\Domains\Shared\Models\VendorSchedule;
use Systha\Jwellery\Domains\Shared\Models\CommissionReport;
use Systha\Jwellery\Domains\Shared\Models\VendorCommission;
use Systha\Jwellery\Domains\Shared\Models\VendorPaymentCredential;
use Systha\Jwellery\Domains\Shared\Resources\VendorCollection;
use Systha\Jwellery\Domains\Shared\Resources\VendorResource;
use Systha\FoodTruck\Http\Controllers\Contract\ContractViewController;
use Systha\FoodTruck\Http\Controllers\Commission\CommissionAddController;

class VendorApiController extends Controller
{
    public function all(Request $request){
        $vendors = Vendor::select('vendors.*')->leftJoin('addresses as addr', function($addr){
            $addr->on('addr.table',  DB::raw('"vendors"'))
                ->on('addr.table_id',  'vendors.id');
        })
        ->where([
            'vendors.is_deleted' => 0,
            'vendors.state' => 'publish',
            'vendors.show_in_website' => 1,
        ])
        ->when($request->zip_code, function($wh,$zip_code) {
            $wh->where('addr.zip',$zip_code);
        })
        ->paginate(6);
        return new VendorCollection($vendors);
    }

    public function withNeighbourhoods(Request $request){
        $vendors = Vendor::leftJoin('companies','companies.id','vendors.company_id')
        ->leftJoin('addresses as addr', function($addr){
            $addr->on('addr.table',  DB::raw('"vendors"'))
                ->on('addr.table_id',  'vendors.id');
        })
        ->select('companies.neighbourhood_name','vendors.*','addr.city')
        ->when($request->zip_code, function($wh,$zip_code) {
            $wh->where('addr.zip',$zip_code);
        })
        ->where([
            'vendors.is_deleted' => 0,
            'vendors.state' => 'publish',
            'vendors.show_in_website' => 1
        ])
        ->get();
        $vendors =  new VendorCollection($vendors);
        $neighbourhoods = [];
        $allvendors = [];
        foreach ($vendors as $key => $vendor) {
                $allvendors[$vendor['city']][] = new VendorResource($vendor);
                $neighbourhoods[] = $vendor['city'];
        }
        return response()->json([
            "data" => $allvendors,
            "neighbourhood_name" => array_filter(array_unique($neighbourhoods)),
        ],200);
    }

    public function find(Vendor $vendor){
        return new VendorResource($vendor);
    }

    public function withLocations(Request $request){
        $vendors = Vendor::select([
            'vl.id as id',
            'vendors.id as vendor_id',
            'vendors.name as vendor',
            'vl.name as name',
            'vendors.profile_pic as image',
            'vendors.menu_speciality as speciality',
            DB::raw('CONCAT(city, " ", vl.state, " ", zip) as location'),
            'vl.lat',
            'vl.lon as lng',
            DB::raw('lower(CONCAT(DATE_FORMAT(vl.start_date, "%h:%i%p"), "-", DATE_FORMAT(vl.end_date, "%h:%i%p"))) as timeRange')
        ])
        ->leftjoin('vendor_locations as vl', 'vl.vendor_id', 'vendors.id')
        ->leftJoin('companies','companies.id','vendors.company_id')
        ->where([
            'vendors.is_deleted' => 0,
            'vendors.state' => 'publish',
            'vendors.show_in_website' => 1,
        ])
        // ->when($request->neighbourhood, function($q, $neighbourHood){
        //     $q->where('vendors.company_id', $neighbourHood);
        // })
        ->when($request->vendor, function($q, $vendor){
            $q->where('vendors.id', $vendor);
        })
        ->when($request->zip_code, function($q, $zip){
            $q->where('vl.zip', $zip);
        })
        ->where(function($wh) use ($request){
            $wh->where('vl.start_date', '>=', $request->date);
            // ->where('vl.end_date', '>=', $request->date);
        })

        ->get()
        ->map(function($x) use($request){
            $x['position'] =[
                "lat" => (float)$x['lat'],
                "lng" => (float)$x['lng'],
            ];
            $img = $x['image'] ?? 'noimage.png';
            $x['image'] = $this->gethost()."/api/v1/vendor/icon/".$img;
            return $x;
        });
        return response()->json([
            "data" => $vendors
        ]);

        return response()->json(["data"=>[
            [
                'id'=> "1",
                'position'=> ['lat'=> 27.7172, 'lng'=> 85.324 ],
                'add1'=> "9930 Southeast Everett Mall Way, Everett, WA, USA",
                'date'=> "October 15th",
                'timeRange'=> "5:00pm-9:00pm",
                'location'=> "1103 NW 52nd st, Seattle",
                'vendor'=> "Scotchman Espresso",
                'speciality'=> "beverage, coffee, ice cream",
                'image'=>
                    "https://s3-us-west-2.amazonaws.com/seattlefoodtruck-uploads-prod/user_uploads/trucks/45944990-b156-11e8-b81c-397df2162526-servingimage.jpg"
            ],
            [
                'id'=> "2",
                'position'=> ['lat'=> 28.4764, 'lng'=> 84.6897 ],
                'add1'=> "Optimism Brewing Company",
                'date'=> "October 15th",
                'timeRange'=> "5=>00pm-9=>00pm",
                'location'=> "1103 NW 52nd st, Seattle",
                'vendor'=> "Nacho Mama's",
                'speciality'=> "Mexican",
                'image'=>
                    "https://s3-us-west-2.amazonaws.com/seattlefoodtruck-uploads-prod/user_uploads/trucks/231efd10-a2c2-11ea-9245-2bcdc3e5adef-97128610_131824861812197_2698565952786136198_n.jpg"
            ],
        ]]);
    }
    public function withZip(Request $request){

        $vendors = Vendor::select([
            'vl.id as id',
            'vendors.id as vendor_id',
            'vendors.name as vendor',
            'vl.name as name',
            'vendors.profile_pic as image',
            'vendors.menu_speciality as speciality',
            DB::raw('CONCAT(city, " ", vl.state, " ", zip) as location'),
            'vl.lat',
            'vl.zip',
            'vl.lon as lng',
            DB::raw('lower(CONCAT(DATE_FORMAT(vl.start_date, "%h:%i%p"), "-", DATE_FORMAT(vl.end_date, "%h:%i%p"))) as timeRange')
        ])
        ->leftjoin('vendor_locations as vl', 'vl.vendor_id', 'vendors.id')
        ->leftJoin('companies','companies.id','vendors.company_id')
        ->where([
            'vendors.is_deleted' => 0,
            'vendors.state' => 'publish',
            // 'vendors.show_in_website' => 1,
        ])
        // ->when($request->neighbourhood, function($q, $neighbourHood){
        //     $q->where('vendors.company_id', $neighbourHood);
        // })
        // ->when($request->vendor, function($q, $vendor){
        //     $q->where('vendors.id', $vendor);
        // })

        // ->when($request->start_date, function($wh, $startDate){
        //     $wh->where('vl.start_date', '>=', $startDate);
        // })
        // ->when($request->end_date, function($wh, $endDate){
        //     $wh->where('vl.end_date', '<=', $endDate);
        // })
        ->when($request->zip_code, function($q, $zip){
            $q->where('vl.zip', $zip);
        })
        // ->when($request->city, function($q, $city){
        //     $q->where('vl.add1',"like", "%$city%");
        //     $q->orWhere('vl.city',"like", "%$city%");
        //     $q->orWhere('vl.state',"like", "%$city%");
        // })
        ->groupBy('vl.vendor_id')
        ->get()
        ->map(function($x) use($request){
            $x['position'] =[
                "lat" => (float)$x['lat'],
                "lng" => (float)$x['lng'],
            ];
            $img = $x['image'] ?? 'noimage.png';
            $x['image'] = $this->gethost()."/api/v1/vendor/icon/".$img;
            return $x;
        });
        return response()->json([
            "data" => $vendors
        ]);

        return response()->json(["data"=>[
            [
                'id'=> "1",
                'position'=> ['lat'=> 27.7172, 'lng'=> 85.324 ],
                'add1'=> "9930 Southeast Everett Mall Way, Everett, WA, USA",
                'date'=> "October 15th",
                'timeRange'=> "5:00pm-9:00pm",
                'location'=> "1103 NW 52nd st, Seattle",
                'vendor'=> "Scotchman Espresso",
                'speciality'=> "beverage, coffee, ice cream",
                'image'=>
                    "https://s3-us-west-2.amazonaws.com/seattlefoodtruck-uploads-prod/user_uploads/trucks/45944990-b156-11e8-b81c-397df2162526-servingimage.jpg"
            ],
            [
                'id'=> "2",
                'position'=> ['lat'=> 28.4764, 'lng'=> 84.6897 ],
                'add1'=> "Optimism Brewing Company",
                'date'=> "October 15th",
                'timeRange'=> "5=>00pm-9=>00pm",
                'location'=> "1103 NW 52nd st, Seattle",
                'vendor'=> "Nacho Mama's",
                'speciality'=> "Mexican",
                'image'=>
                    "https://s3-us-west-2.amazonaws.com/seattlefoodtruck-uploads-prod/user_uploads/trucks/231efd10-a2c2-11ea-9245-2bcdc3e5adef-97128610_131824861812197_2698565952786136198_n.jpg"
            ],
        ]]);
    }

    public function getHost(){
        return config('app.url','http://systha.foodtruck.com');
    }
    public function icon($file_name)
    {
        if(!$file_name){
            return response()->file(public_path("/images/noimage.png"));
        }
        $location = 'venndors/attachments/'.$file_name;
        $location1 = 'files/'.$file_name;
        if (file_exists(storage_path($location))) {
            return response()->file(storage_path($location));
        } else if (file_exists(storage_path($location1))) {
            return response()->file(storage_path($location1));
        }else {
            return response()->file(public_path("/images/noimage.png"));
        }
    }
    public function menuCreate(Request $request) {
        // dd($request->all());
        if(is_null($request->old_menu)){
            $menu = FoodMenu::create([
                'vendor_id' => $request->vendor_id,
                'name' => $request->menu_name,
                'profile_pic' => $request->profile_pic,
                ]);
            }else{
                $menu = FoodMenu::find($request->old_menu);
                $menu->name = $request->menu_name;
                $menu->profile_pic = $request->profile_pic ?? $menu->profile_pic;
                $menu->update();
        }
        return response(['data' => $menu],200);
    }

    public function updateMenus(Request $request){
        $vendor = Vendor::find($request->vendor_id);
        $foodCategory = Lookup::select('id','value as name')->where(['id'=>$request->categories])->first();
        $formattedData = [
            'vendor_id' => $request->vendor_id,
            'category_id' => $foodCategory->id,
            'category_name' => $foodCategory->name,
        ];
        return response(['data' => $formattedData],200);
    }

    public function menuItems(Request $request){
        $items = FoodMenuItem::select('id','name')
        // ->where(['menu_id' => 6, 'category_id' => 42])
            ->where(['menu_id' => $request->menu_id, 'category_id' => $request->category_id,'is_deleted'=>0])
            ->get();
        return response(['data' => $items],200);

    }
    public function menuCreateItems(Request $request){
        $request->validate(['menu_id' => 'required']);
        try {
            DB::beginTransaction();
            $variantIds = [];
            if($request->has('id')){
                $menuItem = FoodMenuItem::find($request->id);
                $menuItem->name = $request->name;
                $menuItem->menu_id = $request->menu_id;
                $menuItem->category_id = $request->category_id;
                $menuItem->unit_type = $request->unit_type;
                $menuItem->unit = $request->unit;
                $menuItem->price = $request->price;
                $menuItem->description = $request->description;
                $menuItem->profile_pic = $request->image ?? $menuItem->profile_pic;
                $menuItem->update();
                foreach (array_filter($request->varients) as $key => $variant) {
                    if(array_key_exists("id",$variant)){
                        $var = Variant::find($variant['id']);
                        $var->name = $variant['name'];
                        $var->update();
                    }else{
                        $var = Variant::create([
                            'name' => $variant['name'],
                        ]);
                    }
                    array_push($variantIds,$var->id);

                    foreach ($variant['items'] as $key => $vitem) {
                        if(array_key_exists("id",$vitem)){
                            $item = VariantItem::find($vitem['id']);
                            $item->name = $vitem['name'];
                            $item->value = $vitem['value'];
                            $item->variant_id = $var->id;
                            $item->update();
                        }else {
                            VariantItem::create([
                                'name' => $vitem['name'],
                                'value' => $vitem['value'],
                                'variant_id' => $var->id
                            ]);
                        }
                    }
                }
            }else{
                $menuItem = FoodMenuItem::create([
                    'name' => $request->name,
                    'menu_id' => $request->menu_id,
                    'category_id' => $request->category_id,
                    'unit_type' => $request->unit_type,
                    'unit' => $request->unit,
                    'profile_pic' => $request->image,
                    'price' => $request->price,
                    'description' => $request->description,
                ]);

                foreach ($request->varients as $key => $variant) {
                    $var = Variant::create([
                        'name' => $variant['name'],
                    ]);
                    array_push($variantIds,$var->id);
                    foreach ($variant['items'] as $key => $vitem) {
                        VariantItem::create([
                            'name' => $vitem['name'],
                            'value' => $vitem['value'],
                            'variant_id' => $var->id
                        ]);
                    }
                }
            }
            $menuItem->varients()->sync($variantIds);
            $foodMenu = FoodMenu::find($menuItem['menu_id']);
            $foodMenu->state = "publish";
            $foodMenu->update();
            DB::commit();
            return response(['message'=>'Success',"data"=>$menuItem],200);
        } catch (\Throwable $th) {
            DB::rollback();
            return response(['message'=>'Failed :- '.$th->getMessage().$th->getLine()],422);
        }

        return response(['data' => $request->all()],200);

    }

    public function vendorSchedules($vendorId){
        $schedules = VendorSchedule::where('vendor_id',$vendorId)->get();
        return response(['data'=>$schedules],200);
    }

    public function scheduleUpdate(Request $request){
        try {
            $schedule = VendorSchedule::find($request->id);
            $schedule->open = $request->open;
            $schedule->close = $request->close;
            $schedule->is_open = $request->is_open;
            $schedule->updated_at = now();
            $schedule->update();
            return response(['message' =>'Schedule Updated'],200);

        } catch (\Throwable $th) {
            return response(['message' =>'Failed to updated'],422);
        }
    }

    public function vendorLocations($vendorId){
        $vendor = Vendor::find($vendorId);
        return response([
            'data' => $vendor->location->groupBy('start_date')
            // 'data' => $vendor->location->groupBy(DB::raw('DATE_FORMAT(vendor_locations.start_date, "%d-%b-%Y") as group_start_date'))
        ],200);
    }
    public function locationBookings(Request $request){

    }
    public function vendorMenus($vendorId){
        $vendor = Vendor::find($vendorId);
        $menus = $vendor->menusAll->map(function($menu){
            $menu['itemTest'] = $menu->items->groupBy('itemCategory');
            return $menu;
        });
        return response(['data' => $menus],200);
    }
    public function vendorMenuPublished($vendorId){
        $vendor = Vendor::find($vendorId);
        $menus = $vendor->menus->map(function($menu){
            $menu['itemTest'] = $menu->items->groupBy('itemCategory');
            return $menu;
        });
        return response(['data' => $menus],200);
    }

    public function locationCreate(Request $request){

        try {
            if($request->has('id')){
                $vl = VendorLocation::find($request->id);
                $vl->vendor_id = $request->vendor_id;
                $vl->company_id = $request->hoa;
                $vl->name = $request->name;
                $vl->add1 = $request->add1;
                $vl->add2 = $request->add2;
                $vl->city = $request->city;
                $vl->state = $request->state;
                $vl->zip = $request->zip;
                $vl->start_date = $request->start_date ? date("Y-m-d H:i:s", strtotime($request->start_date)) : now();
                $vl->end_date = $request->end_date ? date("Y-m-d H:i:s", strtotime($request->end_date)) : now();
                $vl->start_time = $request->start_time ? date("Y-m-d H:i:s", strtotime($request->start_time)) : null;
                $vl->end_time = $request->end_time ? date("Y-m-d H:i:s", strtotime($request->end_time)) : null;
                $vl->lon = $request->lon;
                $vl->lat =  $request->lat;
                $vl->is_active = 1;
                $vl->created_at = now();
                $vl->update();
            }else{
                $vl = VendorLocation::create([
                    'vendor_id' => $request->vendor_id,
                    'company_id' => $request->hoa,
                    'name' => $request->name,
                    'add1' => $request->add1,
                    'add2' => $request->add2,
                    'city' => $request->city,
                    'state' => $request->state,
                    'is_active' => 1,
                    'zip' => $request->zip,
                    'start_date' => $request->start_date ? date("Y-m-d H:i:s", strtotime($request->start_date)) : now(),
                    'end_date' => $request->end_date ? date("Y-m-d H:i:s", strtotime($request->end_date)) : now(),
                    'start_time' => $request->start_time ? date("Y-m-d H:i:s", strtotime($request->start_time)) : null,
                    'end_time' => $request->end_time ? date("Y-m-d H:i:s", strtotime($request->end_time)) : null,
                    'lon' => $request->lon,
                    'lat' => $request->lat,
                    'created_at' => now(),
                ]);
                // fire notification
                $firebaseController = new FirebaseNotificationApiController();
                $firebaseController->newLocationNotification($vl);
            }
            return response(['message' =>'Location created'],200);
        } catch (\Throwable $th) {
            return response(['message' =>'Failed to catete location'.$th->getMessage().$th->getLine()],422);
        }
    }

    public function locationDelete(Request $request) {
        try {
            $vl = VendorLocation::find($request->location_id);
            $vl->is_deleted = 1;
            $vl->deleted_at = now();
            $vl->update();
            return response(['message' => 'Location deleted successfully'],200);
        } catch (\Throwable $th) {
            return response(['message' => 'Failed to deleted location'],422);
            //throw $th;
        }
    }

    public function vendorMenuDelete(Request $request){


        $foodMenu = DB::table('food_menu_items')->where(['menu_id' => $request->menu_id,'category_id' => $request->category_id])
        ->first();

        if($foodMenu){
            DB::table('food_menu_items')
            ->where(['menu_id' => $request->menu_id,'category_id' => $request->category_id])
            ->update(['is_deleted' => 1]);
        }
        return response(['message' =>"Success"],200);
    }

    public function documentCreate(Request $request){
        $vendor = Vendor::find($request->vendor_id);
        try {

            $fileName = time().'.'.$request->file->getClientOriginalExtension();
            $path = storage_path("venndors/attachments");
            if (!file_exists($path)) {
                mkdir($path, 0777, true);
            }
            $request->file->move($path, $fileName);
            $data = [
                'table_name' => 'vendors',
                'table_id' => $vendor->id,
                'type' => 'attachment',
                'title' => $request->title,
                'file_name' => $fileName,
                'image_types' => $request->type,
            ];
            File::create($data);
            return response(['message' =>"success"],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Error'.$th->getMessage().$th->getLine()],422);
        }

    }

    public function getDocuments(Request $request){
        $vendor = Vendor::find($request->vendor_id);

        $images =  $vendor->files()->where(['type'=>'attachment', 'is_deleted'=>0])->get()->groupBy('image_types');
        return response(['data' => $images, 'base_url' => $vendor->getHost()],200);
    }

    public function fileDelete(Request $request){
        try {
            $file = File::find($request->file_id);
            $file->is_deleted = 1;
            $file->deleted_at = now();
            $file->save();
            return response(['message'=>"Deleted"],200);
        } catch (\Throwable $th) {
            return response(['message'=>"Failed to delete"],422);
        }
    }
    public function fileDownload($file_name){
        // dd($request->all());
        try {
            $path = storage_path("venndors/attachments/".$file_name);
            if(file_exists($path)){
                return response()->download($path);
            }
            return response(['message'=>"Deleted"],200);
        } catch (\Throwable $th) {
            return response(['message'=>"Failed to delete"],422);
        }
    }

    public function getContracts(Request $request){
        $contracts =  VendorContract::leftJoin('contracts','contracts.id','vendor_contracts.contract_id')
        ->leftJoin('contract_templates as ct','ct.id','contracts.contract_template_id')
        ->select('contracts.id','ct.title','ct.contract_name as contract_name','ct.desc as description','contracts.validity','contracts.contract_effective_date')
        ->where('vendor_contracts.vendor_id',$request->vendor_id)
        ->where('vendor_contracts.is_deleted',0)
        ->get();
        return response(['data' => $contracts],200);
    }
    public function vendorContract($contractId){
        $contract = VendorContract::find($contractId);
        $cv = new ContractViewController();
        $result =  $cv->viewApplicantContractView(new Request(["vendor_id" => $contract->vendor_id]) ,$contract);
        return response(['data' =>$contract,"view"=>$result->render()],200);
    }
    public function checkTax($vendor) {
       $tax = TaxMaster::where(['tax_code'=>'sales_tax','vendor_id'=>$vendor, 'is_deleted'=>0])->first();
       if(is_null($tax)){
           return response(['message'=>'Tax is not setup.'],422);
       }else{
           return response(['message' =>'Ok'],200);
       }
    }
    public function commissions($vendorId){
        $data = VendorCommission::where(['vendor_id' => $vendorId, 'is_deleted' => 0])->orderByDesc('created_at')->get();
        return response(['data' => $data],200);
    }
    public function commissionReports($vendorId){
        $data = CommissionReport::where([
            'vendor_id' => $vendorId,
            'is_deleted' => 0,
            'is_paid' => 0,
            ])
            ->where('commission_amount','>',0)
            ->orderByDesc('created_at')
            ->get();
        return response(['data' => $data],200);
    }
    public function commissionCreate(Request $request){
        $request->validate([
            'success_amount' => 'required',
            'commission' => 'required',
            'vendor_id' => 'required',
        ]);
        try {
            if($request->has('commission_id')){
                $vc = VendorCommission::find($request->commission_id);
                $vc->success_amount = $request->success_amount;
                $vc->commission = $request->commission;
                $vc->update();
                return response(['message' =>'Commission updated'],200);
            }else{
                $data = $request->only(['success_amount','commission','vendor_id']);
                $data['created_at'] = now();
                VendorCommission::create($data);
                return response(['message' =>'Commission added'],200);
            }
        } catch (\Throwable $th) {
            return response(['message' =>'Failed to add commission'],422);
        }
    }
    public function commissionDelete(Request $request){
        try {
            $vc = VendorCommission::find($request->commission_id);
            $vc->is_deleted = true;
            $vc->deleted_at = now();
            $vc->update();
            return response(['message' =>'Commission deleted'],200);
        } catch (\Throwable $th) {
            return response(['message' =>'Failed to delete commission'],422);
        }
    }

    public function commissionPay(Request $request){
        // dd($request->all());
        $data = $request->only(['amount','check_payment','card','code','expm','expy','name_per_card','zip','commission_id']);

        $vendor = Vendor::find($request->vendor_id);

        $req = new Request($data);

        try {
            $commission = new CommissionAddController();
            $makePay = $commission->makeVendorCommissionPayment($req, $vendor);
            if($makePay->status() === 200){
                return response(['message' =>'Payment Successfull'],200);
            }else{
                return response(['message' =>'Payment Failed'],422);
            }
        } catch (\Throwable $th) {
            return response(['message' =>'Failed '.$th->getMessage()." -".$th->getLine()],422);
        }
    }

    public function location($locId){
        $location = VendorLocation::find($locId);
        return response(['data'=> $location],200);
    }
    public function paymentGatewayList($vendorId) {
        $gateways = VendorPaymentCredential::where([
            'vendor_id'=>$vendorId,
            'status' => 'publish',
            'is_deleted' => 0,
            ])->get();
        return response(['data' => $gateways],200);
    }
    public function paymentGateway(Request $request){
        if($request->name == 'authourize.net'){
            $request->validate([
                'val1' => 'required',
                'val2' => 'required',
            ]);
        }
        else if($request->name == 'square'){
            $request->validate([
                'val1' => 'required',
                'val2' => 'required',
                'val3' => 'required',
            ]);
        }
        else if($request->name == 'stripe'){
            $request->validate([
                'val1' => 'required',
                'val2' => 'required',
            ]);
        }
        else if($request->name == 'paypal'){
            $request->validate([
                'val1' => 'required',
            ]);
        }else{
            return response(['message'=>$request->name. "gateway not supported"],422);
        }
        $credential = $request->only(['name','val1','val2','val3','val4','val5','val6','vendor_id','convenience_fee','transaction_fee']);
        $credential['is_default'] = $request->is_default?1:0;
        $credential['is_button'] = 1;
        $credential['status'] = 'publish';
        if($request->has('id')){
            try {
                DB::beginTransaction();
                $vpc = VendorPaymentCredential::find($request->id);
                $vpc->update($credential);
                $this->updateVendorLoginStatus($request->vendor_id);
                DB::commit();
                return response(['message'=>'Payment gateway updated'],200);
            } catch (\Throwable $th) {
                DB::rollBack();
                return response(['message'=>'Failed to update payment gateway'],422);
            }
        }else{
            try {
                DB::beginTransaction();
                VendorPaymentCredential::create($credential);
                $this->updateVendorLoginStatus($request->vendor_id);
                DB::commit();
                return response(['message'=>'Payment gateway added'],200);
            } catch (\Throwable $th) {
                DB::rollBack();
                return response(['message'=>'Failed to add payment gateway - '.$th->getMessage()],422);
            }
        }
    }
    public function updateVendorLoginStatus($vendorId){
        $vendor = Vendor::find($vendorId);
        $vendor->is_first_login = 0;
        return $vendor->update();
    }
    public function paymentGatewayDelete(Request $request){
        try {
            $gateway = VendorPaymentCredential::find($request->gateway_id);
            $gateway->is_deleted = 1;
            $gateway->deleted_at = now();
            $gateway->save();
            return response(['message' =>"Payment gateway deleted"],200);
        } catch (\Throwable $th) {
            return response(['message' =>"Failed to delete gateway - ".$th->getMessage()],422);
        }
    }

    public function vendorUpdate(Request $request){
       $request->validate([
           'id' => 'required',
           'name' => 'required',
           'description' => 'required',
       ]);
       try {
           $vendor = Vendor::find($request->id);
           $vendor->name = $request->name;
           $vendor->description = $request->description;
           $vendor->update();
           return response(['message' => 'Updated Successfully'],200);
        } catch (\Throwable $th) {
           return response(['message' => 'Failed to updated'],422);
       }
    }

    public function vendorProfile(Request $request){
        $request->validate([
            'vendor_id' => 'required',
            'file' => 'required',
        ]);
        try {
            DB::beginTransaction();
            $fileName = time().'.'.$request->file->getClientOriginalExtension();
            $path = storage_path("files");
            if (!file_exists($path)) {
                mkdir($path, 0777, true);
            }
            $request->file->move($path, $fileName);

            DB::commit();
            $vendor = Vendor::find($request->vendor_id);
            $vendor->profile_pic = $fileName;
            $vendor->save();
            return response(['message'=>'Profile picture updated'],200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response(['message'=>'Failed to change picture'],422);
        }
    }

    public function passwordUpdate(Request $request){
        $request->validate([
            'new_password' =>'required',
            'confirm_password' =>'required',
        ]);
        try {
           $contact =  Contact::find($request->contact_id);
           $contact->password = bcrypt($request->new_password);
           $contact->save();
           return response(['message'=>'Password changed successfully.'],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed to change password - '.$th->getMessage()],422);
        }
    }

    public function updateTax(Request $request){
        $request->validate([
            'value' => 'required',
            'vendor_id' => 'required',
        ]);
        try {
            $data = $request->only(['vendor_id','tax_name','tax_code','type','value']);
            TaxMaster::updateOrCreate(['is_deleted'=>0,'vendor_id'=> $request->vendor_id,'tax_code' => $request->tax_code],$data);
            return response(['message' => 'Success'],200);
        } catch (\Throwable $th) {
            return response(['message' => 'Failed'],422);
        }
    }
    public function deleteTax(Request $request){
        $request->validate([
            'tax_id' => 'required',
        ]);
        try {
            $tm = TaxMaster::find($request->tax_id);
            $tm->is_deleted = 1;
            $tm->deleted_at = now();
            $tm->save();
            return response(['message' => 'Deleted successfully'],200);
        } catch (\Throwable $th) {
            return response(['message' => 'Failed to delete tax'],422);
        }
    }

    public function paymentGatewayFetch(Request $request){

        $data = VendorPaymentCredential::where([
            'vendor_id'=> $request->vendor_id,
            'name'=> $request->name,
            'is_deleted' =>0])
        ->first();
        return response(['data'=> $data],200);
    }

    public function getVendorTaxes($vendor_id){
        $data = TaxMaster::where(['vendor_id' => $vendor_id, 'is_deleted' =>0])
        ->select('id','tax_name','tax_code','type','value')
        ->whereNotNull('tax_code')
        ->groupBy('tax_code')
        ->get();
        return response(['data'=> $data],200);
    }

    public function vendorConfig($vendor) {
        $vendor = Vendor::find($vendor);
        $data = [
            "pick_up_time_interval"=>$vendor->pick_up_time_interval,
            "cash_on_pickup"=> $vendor->cash_on_pickup,
            "vendor_order_email"=> $vendor->vendor_order_email,
            "new_status_sms"=> $vendor->new_status_sms,
            "preparing_status_sms"=> $vendor->preparing_status_sms,
            "completed_status_sms"=> $vendor->completed_status_sms,
            "ready_status_sms"=> $vendor->ready_status_sms,
            "credit_card_charge"=> $vendor->credit_card_charge
        ];
        return response(['data'=> $data],200);
    }



    public function others(Request $request) {

        // $data = $request->only(
        //     'distance', 'area_located', 'food_served',
        //     'credit_card_charge', 'cash_on_pickup', 'vendor_order_email',
        //     'pick_up_time_interval',
        //     'new_status_sms', 'preparing_status_sms','ready_status_sms','completed_status_sms'
        // );
        // $data['show_in_website'] = $request->input('show_in_website', 0);
        // BaseRepo::getInstance($vendor)->saveUpdate($data);

        // return response([
        //     'message' => 'Others added successfully',
        //     'data' => $vendor
        // ]);
    }
     public function findLocation(Request $request) {
        $loc = VendorLocation::find($request->locationId);
        return response(['data'=>$loc],200);
    }

    public function vendorTypes() {
        $lookups = Lookup::select('value as text','id as value')
        ->where('code','truck_type')
        ->where('is_deleted',0)
        ->get();
        return response(['data'=>$lookups],200);
    }
}
