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

use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\ApiBaseController;

class FirstimpressionInventoryApiController extends ApiBaseController
{
    public function __construct()
    {
        parent::__construct();
    }   

    protected function normalizeVariantsPayload($variants): array
    {
        if (is_array($variants)) {
            return $variants;
        }

        if (is_string($variants) && $variants !== '') {
            $decoded = json_decode($variants, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    public function inventoryFindPost(Request $req, $id){
        $store_type = 'RI';
        $client = null;
        if($req->access_token){
            $auth = auth('contact')->setToken($req->access_token)->userOrFail();
            $auth = $auth->user();
            $client = $auth;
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

        
        $invMain =[
            "id" => $inventory['id'],
            "type"=>"bail",
            "name" => $inventory["variants"]["title"]." ".$inventory['name'],
            "img" => $inventory["thumbnail"]["file_nane"],
            "amount" => $inventory["amount"],
            // "applicable_price" => $store_type=='RI' ? $inventory['retail_price'] : $inventory["amount"],
            "applicable_price" => $this->getApplicablePrice($client, $inventory),
        ];
        $inventory['applicable_price'] = $this->getApplicablePrice($client, $inventory);
        $inventory["format_data"] = $invMain;
        if ($req->pr) {
            $invPrint = Inventory::select('id','retail_price','cost_price','selling_price','amount','name','variants')->find($req->pr);
            $inventory['inv_print'] = $invPrint;
            // $inventory['inv_print']["applicable_price"] = $store_type=='RI' ? $invPrint['retail_price'] : $invPrint["amount"];
            $inventory['inv_print']["applicable_price"] =$this->getApplicablePrice($client, $invPrint);
            $print =[
                "id" => $inventory['inv_print']['id'],
                "type"=>"print",
                "name" => $inventory["inv_print"]["variants"]["title"],
                "img" => $inventory["inv_print"]["thumbnail"]["file_nane"],
                "amount" => $inventory["inv_print"]["amount"],
                // "applicable_price" =>  $store_type=='RI' ? $inventory['inv_print']['retail_price'] : $inventory["inv_print"]["amount"],
                "applicable_price" =>  in_array($store_type,["RI","FIR","FHR"]) ? $inventory['inv_print']['retail_price'] : $inventory["inv_print"]["amount"],
                // "applicable_price" => !$client || $client->store_type && in_array(strtolower($client->store_type), ["ri","fir","fhr"]) ? $inventory['inv_print']['retail_price'] : $inventory["inv_print"]["amount"],
                // "applicable_price" => $this->getApplicablePrice($client, $inventory)
            ];
            $inventory['inv_print']["format_data"] = $print;
        }else{
            $inventory['inv_print'] = null;
        }
        if ($req->ba) {
            $bailInv = Inventory::select('id','retail_price','cost_price','selling_price','amount','name','variants')->find($req->ba);
            $inventory['inv_bail'] = $bailInv;
            // $inventory['inv_bail']["applicable_price"] = $store_type=='RI' ? $bailInv['retail_price'] : $bailInv["amount"];
            $inventory['inv_bail']["applicable_price"] =  $this->getApplicablePrice($client, $bailInv);
           
            $bail =[
                "id" => $inventory['inv_bail']['id'],
                "type"=>"bail",
                "name" => $inventory["inv_bail"]["variants"]["title"]. " " .$inventory['inv_bail']['name'],
                "img" => $inventory["inv_bail"]["thumbnail"]["file_nane"],
                "amount" => $inventory["inv_bail"]["amount"],
                // "applicable_price" => $store_type=='RI' ? $inventory['inv_bail']['retail_price'] : $inventory["inv_bail"]["amount"],
                "applicable_price" => in_array($store_type,["RI","FIR","FHR"]) ? $inventory['inv_bail']['retail_price'] : $inventory["inv_bail"]["amount"],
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

    public function getStoreType($client){
        if($client && $client->store_type){
            return $client->store_type;
        }else{
            return "RI";
        }
    } 

    public function getStoreCode($code){
        return 'ri';
        // $code = strtolower($code);
        // if($code){
        //     if($code == 'fir' || $code== "fi"){
        //         return "fi";
        //     }else if($code == 'fhr' || $code== "fh"){
        //         return "fh";
        //     }else{
        //         return "ri";
        //     }
        // }else{
        //     return "ri";
        // }
    }
    public function getApplicablePrice($client, $inventory){
        $storeType = $this->getStoreType($client);
        if($storeType == 'FHR' || $storeType=='FIR'){
            return $inventory['retail_price'];
        }else if($storeType == 'FH' || $storeType=='FI'){
            return $inventory['amount'];
        }else{
            return $inventory['retail_price'];
        }
    }
    public function inventory(Request $request)
    {

        try {
            if (!$request->pid)
                return response(["data" => null], 200);
            // dd("test");

            $product = Product::find($request->pid);


            $store_type = 'RI';
            $client = null;
            if($request->access_token){
                $auth = auth('contact')->setToken($request->access_token)->userOrFail();
                $auth = $auth->user();
                $client = $auth;
                // if($auth){
                //     $store_type = $auth->store_type ??'RI';
                // }
            }
            $storeCode = $this->getStoreCode($request->st);
        
            switch ($product->code) {
                case 'PE1':

                    $inventoryModel = $product->inventories->filter(function ($inv) use ($request) {
                        $reqVar = $this->normalizeVariantsPayload(json_decode($request->v, true));
                        $invVar = $inv->variants ?? [];
                        
                        $compareKeys = array_values(array_intersect(array_keys($reqVar), array_keys($invVar)));
                        $compare = array_diff_assoc(
                            Arr::only($reqVar, $compareKeys),
                            Arr::only($invVar, $compareKeys)
                        );

                        if (!sizeof($compare) && $inv->thumbnail) {
                            return $inv;
                        }
                    })
                    ->filter(function($inv) use($storeCode){
                        if(strtolower($inv->store_type) == strtolower($storeCode)){
                            return $inv;

                        }
                    })->first();

                    if (! $inventoryModel) {
                        return response(["data" => null], 200);
                    }

                    $inventory = $inventoryModel->toArray();
      

                    $printProduct = Product::where('code', 'PR')->first();

    
                    $peVar = $this->normalizeVariantsPayload(json_decode($request->v, true));
             
                    $invPrintModel = $printProduct->inventories->filter(function ($pr) use ($peVar) {
                        $prVariants = $this->normalizeVariantsPayload($pr['variants'] ?? []);
                        $accompare = array_diff(Arr::except($prVariants, ['title']), Arr::except($peVar, ['title']));
                        if (!sizeof($accompare)) return $pr;
                    })->first();

                    $invPrint = $invPrintModel ? $invPrintModel->toArray() : null;
   
                    $noPrint = ['BP', 'BP2','DH','DP','DH2','DP2'];
                    if(!in_array($inventory['title_code'], $noPrint)){
                        $inventory['inv_print'] = $invPrint;
                    }

                    // $inventory['applicable_price'] = $inventory['retail_price'];
                    // dd("here");
                    $inventory['applicable_price'] = $this->getApplicablePrice($client, $inventory);
                    // dd($inventory);
                    // if($store_type!='RI'){
                    //     $inventory['applicable_price'] = $inventory['amount'];
                    // }
                    // if($this->getStoreType($client) == 'fh')
                    // if(in_array($this->getStoreType($client), ["RI","FHR","FIR"])){
                    //     $inventory['applicable_price'] = $inventory['retail_price'];
                    // }else {
                    //     $inventory['applicable_price'] = $inventory['amount'];
                    // }
                    return response(["data" => $inventory], 200);
                    break;
                case 'PE2':

                    $inventoryModel = $product->inventories->filter(function ($inv) use ($request) {

                  
                        $reqVar = $this->normalizeVariantsPayload(json_decode($request->v, true));

                        $compare = array_diff($reqVar, $this->normalizeVariantsPayload($inv->variants ?? []));
                        if (!sizeof($compare) && $inv->thumbnail) return $inv;
                    })
                    ->filter(function($inv) use($request, $storeCode){
                        // if(strtolower($inv->store_type) == strtolower($request->st)){
                        if(strtolower($inv->store_type) == strtolower($storeCode)){
                            return $inv;
                        }
                    })->first();

                    if (! $inventoryModel) {
                        return response(["data" => null], 200);
                    }

                    $inventory = $inventoryModel->toArray();
                    $printProduct = Product::where('code', 'PR')->first();
                    $peVar = $this->normalizeVariantsPayload(json_decode($request->v, true));

                    $peVar['title'] = 'B2';
                    $titleStr = $peVar['size'] . '' . $peVar['title'] . '' . $peVar['metal'];
                    $peVar['title'] = $titleStr;

                    $checkCode = ['c2', 't2', 's2'];

                    if (in_array(strtolower($inventory['title_code']), $checkCode)) {

                        $invPrintModel = $printProduct->inventories->filter(function ($pr) use ($peVar) {
                            $prVariants = $this->normalizeVariantsPayload($pr['variants'] ?? []);
                            $accompare = array_diff(Arr::except($prVariants, ['size', 'metal', 'prints']), Arr::except($peVar, ['size', 'metal', 'prints']));
                            if (!sizeof($accompare)) return $pr;
                        })->first();
                        $invPrint = $invPrintModel ? $invPrintModel->toArray() : null;
                        $inventory['inv_print'] = $invPrint;
                    } else {
                        $inventory['inv_print'] = null;
                    }
                    // $inventory['applicable_price'] = $inventory['retail_price'];
             
                    // if($store_type!='RI'){
                    //     $inventory['applicable_price'] = $inventory['amount'];
                    // }
                    $inventory['applicable_price'] = $this->getApplicablePrice($client, $inventory);
                    return response(["data" => $inventory], 200);
                    break;
                case 'RI':
                    $inventoryModel = $product->inventories->filter(function ($inv) use ($request) {
                        $reqVar = $this->normalizeVariantsPayload(json_decode($request->v, true));
                        $compare = array_diff($reqVar, $this->normalizeVariantsPayload($inv->variants ?? []));
                        if (!sizeof($compare) && $inv->thumbnail) return $inv;
                    })
                    ->filter(function($inv) use($request, $storeCode){
                        // if(strtolower($inv->store_type) == strtolower($request->st)){
                        if(strtolower($inv->store_type) == strtolower($storeCode)){
                            return $inv;
                        }
                    })->first();

                    if (! $inventoryModel) {
                        return response(["data" => null], 200);
                    }

                    $inventory = $inventoryModel->toArray();
                    $inventory['inv_print'] = null;
                    // $inventory['applicable_price'] = $inventory['retail_price'];
             
                    // if($store_type!='RI'){
                    //     $inventory['applicable_price'] = $inventory['amount'];
                    // }
                    $inventory['applicable_price'] = $this->getApplicablePrice($client, $inventory);
                    return response(["data" => $inventory], 200);
                    break;
                case 'BA':
                    if(json_decode($request->v, true)['title'] =='Basic'){
                        $inventoryModel = $product->inventories->filter(function ($inv) use ($request) {
                            $reqVar = $this->normalizeVariantsPayload(json_decode($request->v, true));
                            $compare = array_diff($reqVar, $this->normalizeVariantsPayload($inv->variants ?? []));
                            if (!sizeof($compare) && $inv->thumbnail) return $inv;
                        })->first();
                    }else{
                        $inventoryModel = $product->inventories->filter(function ($inv) use ($request) {
                            $reqVar = $this->normalizeVariantsPayload(json_decode($request->v, true));
                            $compare = array_diff($reqVar, $this->normalizeVariantsPayload($inv->variants ?? []));
                            if (!sizeof($compare) && $inv->thumbnail) return $inv;
                        })
                        ->filter(function($inv) use($request, $storeCode){
                            // if(strtolower($inv->store_type) == strtolower($request->st)){
                            if(strtolower($inv->store_type) == strtolower($storeCode)){
                                return $inv;
                            }
                        })->first();
                    }

                    if (! $inventoryModel) {
                        return response(["data" => null], 200);
                    }

                    $inventory = $inventoryModel->toArray();
                    $inventory['inv_print'] = null;
                    // $inventory['applicable_price'] = $inventory['retail_price'];
             
                    // if($store_type!='RI'){
                    //     $inventory['applicable_price'] = $inventory['amount'];
                    // }
                    $inventory['applicable_price'] = $this->getApplicablePrice($client, $inventory);
                    return response(["data" => $inventory], 200);
                    break;
                case 'CH':
                case 'BR':
                // header('Access-Control-Allow-Origin:*');
                    $inventoryModel = $product->inventories->filter(function ($inv) use ($request) {
                        $reqVar = $this->normalizeVariantsPayload(json_decode($request->v, true));

                        $compare = array_diff($reqVar, $this->normalizeVariantsPayload($inv->variants ?? []));

                        if (!sizeof($compare) && $inv->thumbnail) return $inv;
                    })->first();

                    if (! $inventoryModel) {
                        return response(["data" => null], 200);
                    }

                    $inventory = $inventoryModel->toArray();
                    $inventory['inv_print'] = null;
                    // $inventory['applicable_price'] = $inventory['retail_price'];
             
                    // if($store_type!='RI'){
                    //     $inventory['applicable_price'] = $inventory['amount'];
                    // }
                    $inventory['applicable_price'] = $this->getApplicablePrice($client, $inventory);
                    return response(["data" => $inventory], 200);
                    break;

                case 'AC':
                    $reqVar = $this->normalizeVariantsPayload(json_decode($request->v, true));
                    if(isset($reqVar['title']) && $reqVar['title'] =='KR'){
							$store_type = "RI";
						}
                    $inventoryModel = $product->inventories->filter(function ($inv) use ($reqVar) {
                        $invVariants = $this->normalizeVariantsPayload($inv->variants ?? []);
                        $compare = array_diff(Arr::except($reqVar, ['type']), Arr::except($invVariants, ['prints', 'size']));
                        if (!sizeof($compare) && $inv->thumbnail) return $inv;
                    })
                    ->filter(function($inv)  use($store_type){
                        return strtolower($inv->store_type) == strtolower($store_type);
                    })
                    ->first();

                    if (! $inventoryModel) {
                        return response(["data" => null], 200);
                    }

                    $inventory = $inventoryModel->toArray();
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
                        $prinventoryModel = $pd->inventories->filter(function ($prinv) use ($inventory) {
                            $inventoryVariants = $this->normalizeVariantsPayload($inventory['variants'] ?? []);
                            $prinvVariants = $this->normalizeVariantsPayload($prinv->variants ?? []);
                            $prcompare = array_diff(Arr::except($inventoryVariants, ['title']), Arr::except($prinvVariants, ['title']));
                            if (!sizeof($prcompare) && $prinv->thumbnail) return $prinv;
                        })->first();
                        $prinventory = $prinventoryModel ? $prinventoryModel->toArray() : null;
                        $inventory['inv_print'] = $prinventory;
                        $inventory['variants']['prints'] = $prevInventoryPrints;
                    }
                    // $inventory['applicable_price'] = $inventory['retail_price'];
             
                    // if($store_type!='RI'){
                    //     $inventory['applicable_price'] = $inventory['amount'];
                    // }
                    $inventory['applicable_price'] = $this->getApplicablePrice($client, $inventory);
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

    // public function collections(Request $req){
    //          header('Access-Control-Allow-Origin:*');
    //     $client_type = 0;
    //     $store_type = 'RI';
    //     $client = null;
    //     if($req->access_token){
    //         $contact = auth('contact')->setToken($req->access_token)->userOrFail();
    //         $client = $contact->user();
    //         $client_type = $client->client_type;
    //         $store_type = $client->store_type;
    //     }

    //     $request = $req->all();
    //     $request['variants'] = (array)json_decode($request['variants']);
    //     $product = Product::where('code',$req['pcode'])->first();
    //     if(sizeof($request['variants'])<2 && array_key_exists('all',$request['variants'])){
    //         $inventories = $product->inventories()
    //         ->groupBy('title_code')
    //         ->select('id','selling_price','retail_price','amount',
    //             'code','engraving_character','engraving_line','lines_with_fingerprint','name',
    //             'product_id',
    //             'store_type','title_code','variants','weight')
    //         ->where('is_deleted',0)
    //         ->where('store_type',$store_type)
    //         ->with('thumbnail','product')
    //         ->paginate(6);
    //     }
    //     else{
    //         $inventories = $product->inventories
    //             ->filter(function($inv) use($request){
    //             $variants  =$request['variants'];
    //             $invVar = Arr::only($inv->variants,array_keys($variants));
    //             $compare = array_diff($invVar,$variants);
    //             if (!sizeof($compare)) return $inv;
    //         })
    //         ->toQuery()
    //         ->select('id','selling_price','retail_price','amount',
    //             'code','engraving_character','engraving_line','lines_with_fingerprint','name',
    //             'product_id',
    //             'store_type','title_code','variants','weight')
    //             ->where('is_deleted',0)
    //             ->where('store_type',$store_type)
    //             ->with('thumbnail','product')
    //             ->paginate(6);
    //     }
    //     // return response(["data"=>$inventories],200);
    //     $checkPendantTypeForPrint = ['check' => ['CP', 'SP', 'TP', 'CPD', 'C2', 'S2', 'T2']];
    //     $checkPendantTypeForBails = ['dontcheck' => ['DP', 'DH', 'DP2', 'DH2']];

    //     if (strtolower($req['pcode']) == 'ac') {

    //         $prints = Product::where('code', 'PR')->get();
    //         $check = ['check' => ['CL2', 'CL3', 'CL4', 'TT2', 'TT3', 'TT4'], 'prints2' => ['CL2', 'CL3', 'CL4'], 'prints' => ['TT2', 'TT3', 'TT4']];
    //         foreach ($inventories as $ac) {
    //             if (in_array($ac['variants']['title'], $check['check'])) {
    //                 if (in_array($ac['variants']['title'], $check['prints2'])) {
    //                     $print = 2;
    //                 } else {
    //                     $print = 1;
    //                 }
    //                 $invPrint = $prints[0]->inventories->filter(function ($pr) use ($ac, $print) {
    //                     $acVar = $ac->variants;
    //                     $acVar['prints'] = $print;
    //                     $accompare = array_diff(Arr::except($pr['variants'], ['title']), Arr::except($acVar, ['title']));
    //                     if (!sizeof($accompare)) return $pr;
    //                 })->first()->toArray();
    //                 $p['id'] = $invPrint['id'];
    //                 $p['selling_price'] = $invPrint['selling_price'];
    //                 $p['retail_price'] = $invPrint['retail_price'];
    //                 // $d['applicable_price'] = $store_type=='RI' ? $invPrint['retail_price'] : $invPrint['amount'];
    //                 if($store_type == 'FHR' || $store_type=='FIR'){
    //                     $d['applicable_price'] = $invPrint['retail_price'];
    //                 }else if($store_type == 'FH' || $store_type=='FI'){
    //                     $d['applicable_price'] = $invPrint['amount'];
    //                 }else{
    //                     $d['applicable_price'] = $invPrint['retail_price'];
    //                 }
    //                 $p['code'] = $invPrint['code'];
    //                 $p['title_code'] = $invPrint['title_code'];
    //                 $p['variants'] = $invPrint['variants'];
    //                 $p['thumbnail'] = $invPrint['thumbnail'];
    //                 $ac['inv_print'] = $p;
    //                 $ac['applicable_price'] = $store_type=='RI' ? $ac["retail_price"]: $ac['amount'];
    //             }else{
    //                 $ac['applicable_price'] = $store_type=='RI' ? $ac["retail_price"]: $ac['amount'];
    //             }
    //         }
    //     } elseif (strtolower($req['pcode']) == 'pe1') {
    //         $pendant1 = Product::find($req->id);
    //         $printsProduct = $this->getProductsFromCode('PR');
    //         $bailsProduct = $this->getProductsFromCode('BA');

    //         foreach ($inventories as $pe) {
    //             if (!in_array($pe['variants']['title'], $checkPendantTypeForBails['dontcheck'])) {
    //                 $invBail = $bailsProduct[0]->inventories->filter(function ($ba) use ($pe) {
    //                     $accompare = array_diff(Arr::except($ba['variants'], ['title']), Arr::except($pe['variants'], ['title', 'size', 'prints']));
    //                     if (!sizeof($accompare)) return $ba;
    //                 })->first()->toArray();
    //                 $d['id'] = $invBail['id'];
    //                 $d['selling_price'] = $invBail['selling_price'];
    //                 $d['retail_price'] = $invBail['retail_price'];
    //                 if($store_type == 'FHR' || $store_type=='FIR'){
    //                     $d['applicable_price'] = $invBail['retail_price'];
    //                 }else if($store_type == 'FH' || $store_type=='FI'){
    //                     $d['applicable_price'] = $invBail['amount'];
    //                 }else{
    //                     $d['applicable_price'] = $invBail['retail_price'];
    //                 }
    //                 // $d['applicable_price'] = $store_type=='RI' ? $invBail['retail_price'] : $invBail['amount'];
    //                 $d['code'] = $invBail['code'];
    //                 $d['title_code'] = $invBail['title_code'];
    //                 $d['variants'] = $invBail['variants'];
    //                 $d['thumbnail'] = $invBail['thumbnail'];
    //                 $pe['inv_bail'] = $d;
    //                 $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
    //             }
    //             if (in_array($pe['variants']['title'], $checkPendantTypeForPrint['check'])) {
    //                 $peVar = $pe['variants'];
    //                 $peVar['prints'] = 1; //only search for prints Product having prints 1
    //                 $invPrint = $printsProduct[0]->inventories->filter(function ($pr) use ($peVar) {
    //                     $accompare = array_diff(Arr::except($pr['variants'], ['title']), Arr::except($peVar, ['title']));
    //                     if (!sizeof($accompare)) return $pr;
    //                 })->first()->toArray();

    //                 $p['id'] = $invPrint['id'];
    //                 $p['selling_price'] = $invPrint['selling_price'];
    //                 $p['retail_price'] = $invPrint['retail_price'];
    //                 if($store_type == 'FHR' || $store_type=='FIR'){
    //                     $d['applicable_price'] = $invPrint['retail_price'];
    //                 }else if($store_type == 'FH' || $store_type=='FI'){
    //                     $d['applicable_price'] = $invPrint['amount'];
    //                 }else{
    //                     $d['applicable_price'] = $invPrint['retail_price'];
    //                 }
    //                 // $d['applicable_price'] = $store_type=='RI' ? $invPrint['retail_price'] : $invPrint['amount'];
    //                 $p['code'] = $invPrint['code'];
    //                 $p['title_code'] = $invPrint['title_code'];
    //                 $p['variants'] = $invPrint['variants'];
    //                 $p['thumbnail'] = $invPrint['thumbnail'];
    //                 $pe['inv_print'] = $p;
    //                 $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
    //             }else{
    //                 $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
    //             }
    //         }
    //     } else if(strtolower($req['pcode']) == 'pe2'){
    //         $printsProduct = $this->getProductsFromCode('PR');
    //         $bailsProduct = $this->getProductsFromCode('BA');
    //         foreach ($inventories as $pe) {
    //             if (!in_array($pe['variants']['title'], $checkPendantTypeForBails['dontcheck'])) {
    //                 $invBail = $bailsProduct[0]->inventories->filter(function ($ba) use ($pe) {
    //                     $accompare = array_diff(Arr::except($ba['variants'], ['title']), Arr::except($pe['variants'], ['title', 'size', 'prints']));
    //                     if (!sizeof($accompare)) return $ba;
    //                 })->first()->toArray();
    //                 $d['id'] = $invBail['id'];
    //                 $d['selling_price'] = $invBail['selling_price'];
    //                 $d['retail_price'] = $invBail['retail_price'];
    //                 // $d['applicable_price'] = $store_type=='RI' ? $invBail["retail_price"]: $invBail['amount'];
    //                 if($store_type == 'FHR' || $store_type=='FIR'){
    //                     $d['applicable_price'] = $invBail['retail_price'];
    //                 }else if($store_type == 'FH' || $store_type=='FI'){
    //                     $d['applicable_price'] = $invBail['amount'];
    //                 }else{
    //                     $d['applicable_price'] = $invBail['retail_price'];
    //                 }
    //                 $d['code'] = $invBail['code'];
    //                 $d['title_code'] = $invBail['title_code'];
    //                 $d['variants'] = $invBail['variants'];
    //                 $d['thumbnail'] = $invBail['thumbnail'];
    //                 $pe['inv_bail'] = $d;
    //                 $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
    //             }
    //             if (in_array($pe['variants']['title'], $checkPendantTypeForPrint['check'])) {
    //                 $peVar = $pe['variants'];
    //                 $peVar['title'] = 'B2'; // prints has only b2 at its variants title
    //                 $strTitle=$peVar['size'].''.$peVar['title'].''.$peVar['metal']; //  11B2S
    //                 $peVar['title']=$strTitle;
    //                 $invPrint = $printsProduct[0]->inventories->filter(function ($pr) use ($peVar) {
    //                     $accompare = array_diff(Arr::except($pr['variants'],['prints','size','metal']),Arr::except($peVar,['prints','size','metal'])) ;
    //                     if (!sizeof($accompare)) return $pr;
    //                 })->first()->toArray();
    //                 $p['id'] = $invPrint['id'];
    //                 $p['selling_price'] = $invPrint['selling_price'];
    //                 $p['retail_price'] = $invPrint['retail_price'];
    //                 // $p['applicable_price'] = $store_type=='RI' ? $invPrint["retail_price"]: $invPrint['amount'];
    //                 if($store_type == 'FHR' || $store_type=='FIR'){
    //                     $d['applicable_price'] = $invPrint['retail_price'];
    //                 }else if($store_type == 'FH' || $store_type=='FI'){
    //                     $d['applicable_price'] = $invPrint['amount'];
    //                 }else{
    //                     $d['applicable_price'] = $invPrint['retail_price'];
    //                 }
    //                 $p['code'] = $invPrint['code'];
    //                 $p['title_code'] = $invPrint['title_code'];
    //                 $p['variants'] = $invPrint['variants'];
    //                 $p['thumbnail'] = $invPrint['thumbnail'];
    //                 $pe['inv_print'] = $p;
    //                 $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
    //             }else{
    //                 $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
    //             }
    //         }
    //     }else if(strtolower($req['pcode']) =='ri'){
    //         foreach ($inventories as $ri) {
    //             $ri['applicable_price'] = $store_type=='RI' ? $ri["retail_price"]: $ri['amount'];
    //         }
    //     }
    //     // dd($inventories);
    //     return response(["data"=>$inventories, "client_type"=> $client_type,"store_type"=>$store_type,"type"=>$req->type],200);

    // }
}
