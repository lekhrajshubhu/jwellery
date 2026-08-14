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

namespace Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Product;

use http\Env\Response;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Google\Service\Adsense\Cell;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Enq;
use Systha\Jwellery\Domains\Shared\Models\Offer;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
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

class FirstimpressionInventoryApiController extends ApiBaseController
{
    public function __construct()
    {
        parent::__construct();
    }   
    public function inventoryFindPost(Request $req, $id){
        $store_type = 'RI';
        if($req->access_token){
            $auth = auth('contact')->setToken($req->access_token)->userOrFail();
            $auth = $auth->user();
            if($auth){
                $store_type = $auth->store_type ??'RI';
            }
        }
        $inventory = Inventory::select(
            'id',
            'cost_price',
            'retail_price',
            'selling_price','amount',
            'name','variants',
            'lines_with_fingerprint',
            'engraving_line','engraving_character',
            'product_id'
        )
        ->find($id);
        $inventory["applicable_price"] = $store_type=='RI' ? $inventory['retail_price'] : $inventory["amount"];
        $invMain =[
            "id" => $inventory['id'],
            "type"=>"bail",
            "name" => $inventory["variants"]["title"]." ".$inventory['name'],
            "img" => $inventory["thumbnail"]["file_nane"],
            "amount" => $inventory["amount"],
            "applicable_price" => $store_type=='RI' ? $inventory['retail_price'] : $inventory["amount"],
        ];
        $inventory["format_data"] = $invMain;
        if ($req->pr) {
            $invPrint = Inventory::select('id','retail_price','cost_price','selling_price','amount','name','variants')->find($req->pr);
            $inventory['inv_print'] = $invPrint;
            $inventory['inv_print']["applicable_price"] = $store_type=='RI' ? $invPrint['retail_price'] : $invPrint["amount"];
            $print =[
                "id" => $inventory['inv_print']['id'],
                "type"=>"print",
                "name" => $inventory["inv_print"]["variants"]["title"],
                "img" => $inventory["inv_print"]["thumbnail"]["file_nane"],
                "amount" => $inventory["inv_print"]["amount"],
                "applicable_price" => $store_type=='RI' ? $inventory['inv_print']['retail_price'] : $inventory["inv_print"]["amount"],
            ];
            $inventory['inv_print']["format_data"] = $print;
        }else{
            $inventory['inv_print'] = null;
        }
        if ($req->ba) {
            $bailInv = Inventory::select('id','retail_price','cost_price','selling_price','amount','name','variants')->find($req->ba);
            $inventory['inv_bail'] = $bailInv;
            $inventory['inv_bail']["applicable_price"] = $store_type=='RI' ? $bailInv['retail_price'] : $bailInv["amount"];
           
            $bail =[
                "id" => $inventory['inv_bail']['id'],
                "type"=>"bail",
                "name" => $inventory["inv_bail"]["variants"]["title"]. " " .$inventory['inv_bail']['name'],
                "img" => $inventory["inv_bail"]["thumbnail"]["file_nane"],
                "amount" => $inventory["inv_bail"]["amount"],
                "applicable_price" => $store_type=='RI' ? $inventory['inv_bail']['retail_price'] : $inventory["inv_bail"]["amount"],
            ];
            $inventory['inv_bail']["format_data"] = $bail;
        }else{
            $inventory['inv_prinv_bail'] = null;
        }
        $product = $inventory->product()->select('id','code','name')->first();
        // header('Access-Control-Allow-Origin:*');
        unset($product['thumbnail']);
        $abc = $inventory->product->variants()->select('type','name','value1')->get()->groupBy('type')->toArray(); 
        $formattedVariants = [];
        foreach ($abc as $key => $value) {
            $formattedVariants[] = [
                "value1" => $key,
            ];
        }
        $product['variants'] =  $formattedVariants;
        return response(["data"=>$inventory,'product'=>$product],200);
    }
    public function inventoryFindGet(Request $req, $id){
        $store_type = 'RI';
        if($req->access_token){
            $auth = auth('contact')->setToken($req->access_token)->userOrFail();
            $auth = $auth->user();
            if($auth){
                $store_type = $auth->store_type ??'RI';
            }
        }
        $inventory = Inventory::select(
            'id',
            'cost_price',
            'retail_price',
            'selling_price','amount',
            'name','variants',
            'lines_with_fingerprint',
            'engraving_line','engraving_character',
            'product_id'
        )
        ->find($id);
        $inventory["applicable_price"] = $store_type=='RI' ? $inventory['retail_price'] : $inventory["amount"];
        $invMain =[
            "id" => $inventory['id'],
            "type"=>"bail",
            "name" => $inventory["variants"]["title"]." ".$inventory['name'],
            "img" => $inventory["thumbnail"]["file_nane"],
            "amount" => $inventory["amount"],
            "applicable_price" => $store_type=='RI' ? $inventory['retail_price'] : $inventory["amount"],
        ];
        $inventory["format_data"] = $invMain;
        if ($req->pr) {
            $invPrint = Inventory::select('id','retail_price','cost_price','selling_price','amount','name','variants')->find($req->pr);
            $inventory['inv_print'] = $invPrint;
            $inventory['inv_print']["applicable_price"] = $store_type=='RI' ? $invPrint['retail_price'] : $invPrint["amount"];
            $print =[
                "id" => $inventory['inv_print']['id'],
                "type"=>"print",
                "name" => $inventory["inv_print"]["variants"]["title"],
                "img" => $inventory["inv_print"]["thumbnail"]["file_nane"],
                "amount" => $inventory["inv_print"]["amount"],
                "applicable_price" => $store_type=='RI' ? $inventory['inv_print']['retail_price'] : $inventory["inv_print"]["amount"],
            ];
            $inventory['inv_print']["format_data"] = $print;
        }else{
            $inventory['inv_print'] = null;
        }
        if ($req->ba) {
            $bailInv = Inventory::select('id','retail_price','cost_price','selling_price','amount','name','variants')->find($req->ba);
            $inventory['inv_bail'] = $bailInv;
            $inventory['inv_bail']["applicable_price"] = $store_type=='RI' ? $bailInv['retail_price'] : $bailInv["amount"];
           
            $bail =[
                "id" => $inventory['inv_bail']['id'],
                "type"=>"bail",
                "name" => $inventory["inv_bail"]["variants"]["title"]. " " .$inventory['inv_bail']['name'],
                "img" => $inventory["inv_bail"]["thumbnail"]["file_nane"],
                "amount" => $inventory["inv_bail"]["amount"],
                "applicable_price" => $store_type=='RI' ? $inventory['inv_bail']['retail_price'] : $inventory["inv_bail"]["amount"],
            ];
            $inventory['inv_bail']["format_data"] = $bail;
        }else{
            $inventory['inv_prinv_bail'] = null;
        }
        $product = $inventory->product()->select('id','code','name')->first();
        // header('Access-Control-Allow-Origin:*');
        unset($product['thumbnail']);
        $abc = $inventory->product->variants()->select('type','name','value1')->get()->groupBy('type')->toArray(); 
        $formattedVariants = [];
        foreach ($abc as $key => $value) {
            $formattedVariants[] = [
                "value1" => $key,
            ];
        }
        $product['variants'] =  $formattedVariants;
        return response(["data"=>$inventory,'product'=>$product],200);
    }
    public function inventoryFind(Request $req){
        $store_type = 'RI';
        if($req->access_token){
            $auth = auth('contact')->setToken($req->access_token)->userOrFail();
            $auth = $auth->user();
            if($auth){
                $store_type = $auth->store_type ??'RI';
            }
        }
        // return response(["data"=> $store_type],200);
        $inventory = Inventory::select(
            'id',
            'cost_price',
            'retail_price',
            'selling_price','amount',
            'name','variants',
            'lines_with_fingerprint',
            'engraving_line','engraving_character',
            'product_id'
        )
        ->find($req->id);

        $invMain =[
            "id" => $inventory['id'],
            "type"=>"bail",
            "name" => $inventory["variants"]["title"]." ".$inventory['name'],
            "img" => $inventory["thumbnail"]["file_nane"],
            "amount" => $inventory["amount"],
            "applicable_price" =>  $store_type=='RI' ? $inventory['retail_price'] : $inventory["amount"],
        ];
        $inventory["format_data"] = $invMain;
        if ($req->pr) {
            $inventory['inv_print'] = Inventory::select('id','retail_price','cost_price','selling_price','amount','name','variants')->find($req->pr);
            $print =[
                "id" => $inventory['inv_print']['id'],
                "type"=>"print",
                "name" => $inventory["inv_print"]["variants"]["title"],
                "img" => $inventory["inv_print"]["thumbnail"]["file_nane"],
                "amount" => $inventory["inv_print"]["amount"],
                "applicable_price" =>  $store_type=='RI' ? $inventory["inv_print"]["retail_price"]: $inventory["inv_print"]["amount"],
            ];
            $inventory['inv_print']["format_data"] = $print;
        }else{
            $inventory['inv_print'] = null;
        }
        if ($req->ba) {
            $inventory['inv_bail'] = Inventory::select('id','retail_price','cost_price','selling_price','amount','name','variants')->find($req->ba);
            $bail =[
                "id" => $inventory['inv_bail']['id'],
                "type"=>"bail",
                "name" => $inventory["inv_bail"]["variants"]["title"]. " " .$inventory['inv_bail']['name'],
                "img" => $inventory["inv_bail"]["thumbnail"]["file_nane"],
                "amount" => $inventory["inv_bail"]["amount"],
                "applicable_price" =>  $store_type=='RI' ? $inventory["inv_bail"]["retail_price"]: $inventory["inv_bail"]["amount"],
            ];
            $inventory['inv_bail']["format_data"] = $bail;
        }else{
            $inventory['inv_prinv_bail'] = null;
        }
        $product = $inventory->product()->select('id','code','name')->first();
        unset($product['thumbnail']);
        $product['variants'] = $inventory->product->variants()->select('type','name','value1 as code')->get()->groupBy('type'); 
        return response(["data"=>$inventory,'product'=>$product],200);
    }


    public function inventory(Request $request)
    {

        try {
            if (!$request->pid)
            return response(["data" => null], 200);

            $product = Product::find($request->pid);
            // return response(["data"=>$product],200);
            $store_type = 'RI';
            if($request->access_token){
                $auth = auth('contact')->setToken($request->access_token)->userOrFail();
                $auth = $auth->user();
                // $auth = auth('api_auth_client')->setToken($request->access_token)->userOrFail();
                if($auth){
                    $store_type = $auth->store_type ??'RI';
                }
            }
            // return response(["data"=>$product->inventories],200);
            switch ($product->code) {
                case 'PE1':
                    $inventory = $product->inventories->filter(function ($inv) use ($request) {
                        $reqVar = json_decode($request->v, true);
                        $compare = array_diff($reqVar, $inv->variants);
                        if (!sizeof($compare) && $inv->thumbnail) return $inv;
                    })
                    ->filter(function($inv) use($request){
                        if(strtolower($inv->store_type) == strtolower($request->st)){
                            return $inv;
                        }
                    })->first()->toArray();
      
                    $printProduct = Product::where('code', 'PR')->first();
                    $peVar = json_decode($request->v, true);
                    $invPrint = $printProduct->inventories->filter(function ($pr) use ($peVar) {
                        $accompare = array_diff(Arr::except($pr['variants'], ['title']), Arr::except($peVar, ['title']));
                        if (!sizeof($accompare)) return $pr;
                    })->first()->toArray();
   
                    $noPrint = ['BP', 'BP2','DH','DP','DH2','DP2'];
                    if(!in_array($inventory['title_code'], $noPrint)){
                        $inventory['inv_print'] = $invPrint;
                    }

                    $inventory['applicable_price'] = $inventory['retail_price'];
             
                    if($store_type!='RI'){
                        $inventory['applicable_price'] = $inventory['amount'];
                    }

                    return response(["data" => $inventory], 200);
                    break;
                case 'PE2':

                    $inventory = $product->inventories->filter(function ($inv) use ($request) {
                        $reqVar = json_decode($request->v, true);

                        $compare = array_diff($reqVar, $inv->variants);
                        if (!sizeof($compare) && $inv->thumbnail) return $inv;
                    })
                    ->filter(function($inv) use($request){
                        if(strtolower($inv->store_type) == strtolower($request->st)){
                            return $inv;
                        }
                    })->first()->toArray();
                    $printProduct = Product::where('code', 'PR')->first();
                    $peVar = json_decode($request->v, true);

                    $peVar['title'] = 'B2';
                    $titleStr = $peVar['size'] . '' . $peVar['title'] . '' . $peVar['metal'];
                    $peVar['title'] = $titleStr;

                    $checkCode = ['c2', 't2', 's2'];

                    if (in_array(strtolower($inventory['title_code']), $checkCode)) {

                        $invPrint = $printProduct->inventories->filter(function ($pr) use ($peVar) {
                            $accompare = array_diff(Arr::except($pr['variants'], ['size', 'metal', 'prints']), Arr::except($peVar, ['size', 'metal', 'prints']));
                            if (!sizeof($accompare)) return $pr;
                        })->first()->toArray();
                        $inventory['inv_print'] = $invPrint;
                    } else {
                        $inventory['inv_print'] = null;
                    }
                    $inventory['applicable_price'] = $inventory['retail_price'];
             
                    if($store_type!='RI'){
                        $inventory['applicable_price'] = $inventory['amount'];
                    }
                    return response(["data" => $inventory], 200);
                    break;
                case 'RI':
                    $inventory = $product->inventories->filter(function ($inv) use ($request) {
                        $reqVar = json_decode($request->v, true);
                        $compare = array_diff($reqVar, $inv->variants);
                        if (!sizeof($compare) && $inv->thumbnail) return $inv;
                    })
                    ->filter(function($inv) use($request){
                        if(strtolower($inv->store_type) == strtolower($request->st)){
                            return $inv;
                        }
                    })->first()->toArray();
                    $inventory['inv_print'] = null;
                    $inventory['applicable_price'] = $inventory['retail_price'];
             
                    if($store_type!='RI'){
                        $inventory['applicable_price'] = $inventory['amount'];
                    }
                    return response(["data" => $inventory], 200);
                    break;
                case 'BA':
                    if(json_decode($request->v, true)['title'] =='Basic'){
                        $inventory = $product->inventories->filter(function ($inv) use ($request) {
                            $reqVar = json_decode($request->v, true);
                            $compare = array_diff($reqVar, $inv->variants);
                            if (!sizeof($compare) && $inv->thumbnail) return $inv;
                        })->first()->toArray();
                    }else{
                        $inventory = $product->inventories->filter(function ($inv) use ($request) {
                            $reqVar = json_decode($request->v, true);
                            $compare = array_diff($reqVar, $inv->variants);
                            if (!sizeof($compare) && $inv->thumbnail) return $inv;
                        })
                        ->filter(function($inv) use($request){
                            if(strtolower($inv->store_type) == strtolower($request->st)){
                                return $inv;
                            }
                        })->first()->toArray();
                    }
                    $inventory['inv_print'] = null;
                    $inventory['applicable_price'] = $inventory['retail_price'];
             
                    if($store_type!='RI'){
                        $inventory['applicable_price'] = $inventory['amount'];
                    }
                    return response(["data" => $inventory], 200);
                    break;
                case 'CH':
                case 'BR':
                // header('Access-Control-Allow-Origin:*');
                    $inventory = $product->inventories->filter(function ($inv) use ($request) {
                        $reqVar = json_decode($request->v, true);

                        $compare = array_diff($reqVar, $inv->variants);

                        if (!sizeof($compare) && $inv->thumbnail) return $inv;
                    })->first()->toArray();
                    $inventory['inv_print'] = null;
                    $inventory['applicable_price'] = $inventory['retail_price'];
             
                    if($store_type!='RI'){
                        $inventory['applicable_price'] = $inventory['amount'];
                    }
                    return response(["data" => $inventory], 200);
                    break;

                case 'AC':
                    $reqVar = json_decode($request->v, true);
                    if(isset($reqVar['title']) && $reqVar['title'] =='KR'){
						$store_type = "RI";
					}
                    $inventory = $product->inventories->filter(function ($inv) use ($reqVar) {
                        $compare = array_diff(Arr::except($reqVar, ['type']), Arr::except($inv->variants, ['prints', 'size']));
                        if (!sizeof($compare) && $inv->thumbnail) return $inv;
                    })
                    ->filter(function($inv)  use($store_type){
                        return strtolower($inv->store_type) == strtolower($store_type);
                    })
                    ->first()->toArray();
                    // dd($inventory);
                    $prevInventoryPrints = $inventory['variants']['prints'];
                    $prinventory = null;
                    $check = ['check' => ['CL2', 'CL3', 'CL4', 'TT2', 'TT3', 'TT4'], 'prints2' => ['CL2', 'CL3', 'CL4'], 'prints' => ['TT2', 'TT3', 'TT4']];
                    if (in_array($reqVar['title'], $check['check'])) {
                        if (in_array($reqVar['title'], $check['prints2'])) {
                            $prints = 2;
                        } else {
                            $prints = 1;
                        }
                        $prevInventoryPrints = $inventory['variants']['prints'];
                        $inventory['variants']['prints'] = $prints;
                        $p_code = 'PR';
                        $pd = Product::select('id','code')->where('code', $p_code)->with(['inventories.thumbnail'])->first();
                        // return response(["data"=>$pd],200);
                        $prinventory = $pd->inventories->filter(function ($prinv) use ($inventory) {
                            $prcompare = array_diff(Arr::except($inventory['variants'], ['title']), Arr::except($prinv->variants, ['title']));
                            if (!sizeof($prcompare) && $prinv->thumbnail) return $prinv;
                        })->first()->toArray();
                        $inventory['inv_print'] = $prinventory;
                        $inventory['variants']['prints'] = $prevInventoryPrints;
                    }
                    $inventory['applicable_price'] = $inventory['retail_price'];
             
                    if($store_type!='RI'){
                        $inventory['applicable_price'] = $inventory['amount'];
                    }
                    return response(["data" => $inventory, 'type' => $reqVar['title'],'store_type'=>$store_type], 200);

                break;
            }
        } catch (\Throwable $th) {
            return response(["error" => $th->getMessage() . " " . $th->getLine()], 422);
        }
    }

    public function getProductsFromCode($code)
    {
        return Product::with(['images' => function ($query) {
            $query->where('title', 'banner'); // this is temporary
        }])->where('code', $code)->get();
    }

    public function collections(Request $req){
        // header('Access-Control-Allow-Origin:*');
        $client_type = 0;
        $store_type = 'RI';
        $client = null;
        if($req->access_token){
            $contact = auth('contact')->setToken($req->access_token)->userOrFail();
            $client = $contact->user();
            $client_type = $client->client_type;
            $store_type = $client->store_type;
        }
        $request = $req->all();
        $request['variants'] = (array)json_decode($request['variants']);
        $product = Product::where('code',$req['pcode'])->first();
        // dd($request['variants']);
        $showRetailPrice = $client ? $client->show_retail_price : 0;
        // dd($showRetailPrice);
        if(sizeof($request['variants'])<2 && array_key_exists('all',$request['variants'])){
            $inventories = $product->inventories()
            ->groupBy('title_code')
            ->select('id','selling_price','retail_price','amount',
                'code','engraving_character','engraving_line','lines_with_fingerprint','name',
                'product_id',
                'store_type','title_code','variants','weight')
            ->where('is_deleted',0)
            ->where('store_type',$store_type)
            ->with('thumbnail','product')
            ->paginate(6);
            // dd($inventories);
        }
        else{
            // dd("here");
            $inventories = $product->inventories
                ->filter(function($inv) use($request){
                $variants  =$request['variants'];
                $invVar = Arr::only($inv->variants,array_keys($variants));
                $compare = array_diff($invVar,$variants);
                if (!sizeof($compare)) return $inv;
            })
            ->toQuery()
            ->select('id','selling_price','retail_price','amount',
                'code','engraving_character','engraving_line','lines_with_fingerprint','name',
                'product_id',
                'store_type','title_code','variants','weight')
                ->where('is_deleted',0)
                ->where('store_type',$store_type)
                ->with('thumbnail','product')
                ->paginate(6);
        }
        // dd("test",$inventories);
        // return response(["data"=>$inventories],200);
        $checkPendantTypeForPrint = ['check' => ['CP', 'SP', 'TP', 'CPD', 'C2', 'S2', 'T2']];
        $checkPendantTypeForBails = ['dontcheck' => ['DP', 'DH', 'DP2', 'DH2']];

        if (strtolower($req['pcode']) == 'ac') {

            $prints = Product::where('code', 'PR')->get();
            $check = ['check' => ['CL2', 'CL3', 'CL4', 'TT2', 'TT3', 'TT4'], 'prints2' => ['CL2', 'CL3', 'CL4'], 'prints' => ['TT2', 'TT3', 'TT4']];
            foreach ($inventories as $ac) {
                if (in_array($ac['variants']['title'], $check['check'])) {
                    if (in_array($ac['variants']['title'], $check['prints2'])) {
                        $print = 2;
                    } else {
                        $print = 1;
                    }
                    $invPrint = $prints[0]->inventories->filter(function ($pr) use ($ac, $print) {
                        $acVar = $ac->variants;
                        $acVar['prints'] = $print;
                        $accompare = array_diff(Arr::except($pr['variants'], ['title']), Arr::except($acVar, ['title']));
                        if (!sizeof($accompare)) return $pr;
                    })->first()->toArray();
                    $p['id'] = $invPrint['id'];
                    $p['selling_price'] = $invPrint['amount'];
                    $p['retail_price'] = $invPrint['retail_price'];
                    // $d['applicable_price'] = $store_type=='RI' ? $invPrint['retail_price'] : $invPrint['amount'];
                    // if($store_type == 'FHR' || $store_type=='FIR'){
                    //     $d['applicable_price'] = $invPrint['retail_price'];
                    // }else if($store_type == 'FH' || $store_type=='FI'){
                    //     $d['applicable_price'] = $invPrint['amount'];
                    // }else{
                    //     $d['applicable_price'] = $invPrint['retail_price'];
                    // }

                    if($store_type == 'FH' || $store_type=='FI'){
                        $d['applicable_price'] = $showRetailPrice ? $invPrint['retail_price'] : $invPrint['amount'];
                    }else{
                        $d['applicable_price'] = $invPrint['retail_price'];
                    }

                    $p['code'] = $invPrint['code'];
                    $p['title_code'] = $invPrint['title_code'];
                    $p['variants'] = $invPrint['variants'];
                    $p['thumbnail'] = $invPrint['thumbnail'];
                    $ac['inv_print'] = $p;

                    if($store_type == 'RI'){
                        $ac['applicable_price'] = $invPrint['retail_price'];
                    }else{
                        $ac['applicable_price'] = $showRetailPrice ? $ac['retail_price'] : $ac['amount'];
                    }
                    // $ac['applicable_price'] = $store_type=='RI' ? $ac["retail_price"]: $ac['amount'];
                }else{
                    // $ac['applicable_price'] = $store_type=='RI' ? $ac["retail_price"]: $ac['amount'];
                    if($store_type == 'RI'){
                        $ac['applicable_price'] = $invPrint['retail_price'];
                    }else{
                        $ac['applicable_price'] = $showRetailPrice ? $ac['retail_price'] : $ac['amount'];
                    }
                }
            }
        } elseif (strtolower($req['pcode']) == 'pe1') {
            $pendant1 = Product::find($req->id);
            $printsProduct = $this->getProductsFromCode('PR');
            $bailsProduct = $this->getProductsFromCode('BA');

            // dd($inventories);
            foreach ($inventories as $pe) {
                if (!in_array($pe['variants']['title'], $checkPendantTypeForBails['dontcheck'])) {
                    $invBail = $bailsProduct[0]->inventories->filter(function ($ba) use ($pe) {
                        $accompare = array_diff(Arr::except($ba['variants'], ['title']), Arr::except($pe['variants'], ['title', 'size', 'prints']));
                        if (!sizeof($accompare)) return $ba;
                    })->first()->toArray();
                    $d['id'] = $invBail['id'];
                    $d['selling_price'] = $invBail['selling_price'];
                    $d['retail_price'] = $invBail['retail_price'];
                    // if($store_type == 'FHR' || $store_type=='FIR'){
                    //     $d['applicable_price'] = $invBail['retail_price'];
                    // }else if($store_type == 'FH' || $store_type=='FI'){
                    //     $d['applicable_price'] = $invBail['amount'];
                    // }else{
                    //     $d['applicable_price'] = $invBail['retail_price'];
                    // }

                    // $d['applicable_price'] = $store_type=='RI' ? $invBail['retail_price'] : $invBail['amount'];
     
                    if($store_type == 'RI'){
                        $d['applicable_price'] = $invBail['retail_price'];
                    }else{
                        $d['applicable_price'] = $showRetailPrice ? $invBail['retail_price'] : $invBail['amount'];
                    }

                    $d['code'] = $invBail['code'];
                    $d['title_code'] = $invBail['title_code'];
                    $d['variants'] = $invBail['variants'];
                    $d['thumbnail'] = $invBail['thumbnail'];
                    $pe['inv_bail'] = $d;
                    // $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
                    if($store_type == 'RI'){
                        $pe['applicable_price'] = $pe['retail_price'];
                    }else{
                        $pe['applicable_price'] = $showRetailPrice ? $pe['retail_price'] : $pe['amount'];
                    }
                }
                if (in_array($pe['variants']['title'], $checkPendantTypeForPrint['check'])) {
                    $peVar = $pe['variants'];
                    $peVar['prints'] = 1; //only search for prints Product having prints 1
                    $invPrint = $printsProduct[0]->inventories->filter(function ($pr) use ($peVar) {
                        $accompare = array_diff(Arr::except($pr['variants'], ['title']), Arr::except($peVar, ['title']));
                        if (!sizeof($accompare)) return $pr;
                    })->first()->toArray();

                    $p['id'] = $invPrint['id'];
                    $p['selling_price'] = $invPrint['selling_price'];
                    $p['retail_price'] = $invPrint['retail_price'];

                    // if($store_type == 'FHR' || $store_type=='FIR'){
                    //     $d['applicable_price'] = $invPrint['retail_price'];
                    // }else if($store_type == 'FH' || $store_type=='FI'){
                    //     $d['applicable_price'] = $invPrint['amount'];
                    // }else{
                    //     $d['applicable_price'] = $invPrint['retail_price'];
                    // }

                    // $d['applicable_price'] = $store_type=='RI' ? $invPrint['retail_price'] : $invPrint['amount'];

                    if($store_type == 'RI'){
                        $p['applicable_price'] = $invPrint['retail_price'];
                    }else{
                        $p['applicable_price'] = $showRetailPrice ? $invPrint['retail_price'] : $invPrint['amount'];
                    }

                    $p['code'] = $invPrint['code'];
                    $p['title_code'] = $invPrint['title_code'];
                    $p['variants'] = $invPrint['variants'];
                    $p['thumbnail'] = $invPrint['thumbnail'];
                    $pe['inv_print'] = $p;
                    // $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
                    if($store_type == 'RI'){
                        $pe['applicable_price'] = $pe['retail_price'];
                    }else{
                        $pe['applicable_price'] = $showRetailPrice ? $pe['retail_price'] : $pe['amount'];
                    }
                }else{
                    // $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
                    if($store_type == 'RI'){
                        $pe['applicable_price'] = $pe['retail_price'];
                    }else{
                        $pe['applicable_price'] = $showRetailPrice ? $pe['retail_price'] : $pe['amount'];
                    }
                }
            }
        } else if(strtolower($req['pcode']) == 'pe2'){
            $printsProduct = $this->getProductsFromCode('PR');
            $bailsProduct = $this->getProductsFromCode('BA');
            foreach ($inventories as $pe) {
                if (!in_array($pe['variants']['title'], $checkPendantTypeForBails['dontcheck'])) {
                    $invBail = $bailsProduct[0]->inventories->filter(function ($ba) use ($pe) {
                        $accompare = array_diff(Arr::except($ba['variants'], ['title']), Arr::except($pe['variants'], ['title', 'size', 'prints']));
                        if (!sizeof($accompare)) return $ba;
                    })->first()->toArray();
                    $d['id'] = $invBail['id'];
                    $d['selling_price'] = $invBail['selling_price'];
                    $d['retail_price'] = $invBail['retail_price'];
                    // $d['applicable_price'] = $store_type=='RI' ? $invBail["retail_price"]: $invBail['amount'];
                    // if($store_type == 'FHR' || $store_type=='FIR'){
                    //     $d['applicable_price'] = $invBail['retail_price'];
                    // }else if($store_type == 'FH' || $store_type=='FI'){
                    //     $d['applicable_price'] = $invBail['amount'];
                    // }else{
                    //     $d['applicable_price'] = $invBail['retail_price'];
                    // }
                    if($store_type == 'RI'){
                        $d['applicable_price'] = $invBail['retail_price'];
                    }else{
                        $d['applicable_price'] = $showRetailPrice ? $invBail['retail_price'] : $invBail['amount'];
                    }

                    $d['code'] = $invBail['code'];
                    $d['title_code'] = $invBail['title_code'];
                    $d['variants'] = $invBail['variants'];
                    $d['thumbnail'] = $invBail['thumbnail'];
                    $pe['inv_bail'] = $d;
                    // $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];

                    if($store_type == 'RI'){
                        $pe['applicable_price'] = $pe['retail_price'];
                    }else{
                        $pe['applicable_price'] = $showRetailPrice ? $pe['retail_price'] : $pe['amount'];
                    }
                }
                if (in_array($pe['variants']['title'], $checkPendantTypeForPrint['check'])) {
                    $peVar = $pe['variants'];
                    $peVar['title'] = 'B2'; // prints has only b2 at its variants title
                    $strTitle=$peVar['size'].''.$peVar['title'].''.$peVar['metal']; //  11B2S
                    $peVar['title']=$strTitle;
                    $invPrint = $printsProduct[0]->inventories->filter(function ($pr) use ($peVar) {
                        $accompare = array_diff(Arr::except($pr['variants'],['prints','size','metal']),Arr::except($peVar,['prints','size','metal'])) ;
                        if (!sizeof($accompare)) return $pr;
                    })->first()->toArray();
                    $p['id'] = $invPrint['id'];
                    $p['selling_price'] = $invPrint['selling_price'];
                    $p['retail_price'] = $invPrint['retail_price'];
                    // $p['applicable_price'] = $store_type=='RI' ? $invPrint["retail_price"]: $invPrint['amount'];
                    // if($store_type == 'FHR' || $store_type=='FIR'){
                    //     $d['applicable_price'] = $invPrint['retail_price'];
                    // }else if($store_type == 'FH' || $store_type=='FI'){
                    //     $d['applicable_price'] = $invPrint['amount'];
                    // }else{
                    //     $d['applicable_price'] = $invPrint['retail_price'];
                    // }

                    if($store_type == 'RI'){
                        $p['applicable_price'] = $invPrint['retail_price'];
                    }else{
                        $p['applicable_price'] = $showRetailPrice ? $invPrint['retail_price'] : $invPrint['amount'];
                    }

                    $p['code'] = $invPrint['code'];
                    $p['title_code'] = $invPrint['title_code'];
                    $p['variants'] = $invPrint['variants'];
                    $p['thumbnail'] = $invPrint['thumbnail'];
                    $pe['inv_print'] = $p;
                    // $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];

                    if($store_type == 'RI'){
                        $pe['applicable_price'] = $pe['retail_price'];
                    }else{
                        $pe['applicable_price'] = $showRetailPrice ? $pe['retail_price'] : $pe['amount'];
                    }


                }else{
                    // $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
                    if($store_type == 'RI'){
                        $pe['applicable_price'] = $pe['retail_price'];
                    }else{
                        $pe['applicable_price'] = $showRetailPrice ? $pe['retail_price'] : $pe['amount'];
                    }
                }
            }
        }else if(strtolower($req['pcode']) =='ri'){
            foreach ($inventories as $ri) {
                // $ri['applicable_price'] = $store_type=='RI' ? $ri["retail_price"]: $ri['amount'];
                if($store_type == 'RI'){
                    $ri['applicable_price'] = $ri['retail_price'];
                }else{
                    $ri['applicable_price'] = $showRetailPrice ? $ri['retail_price'] : $ri['amount'];
                }
            }
        }
        // dd($inventories);

        return response(["data"=>$inventories, "client_type"=> $client_type,"store_type"=>$store_type,"type"=>$req->type],200);

    }
}
