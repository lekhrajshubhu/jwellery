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

use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Inventory;

use Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\ApiBaseController;

class FirstimpressionCollectionApiController extends ApiBaseController
{
    public function __construct()
    {
        parent::__construct();
    }   


    public function getProductsFromCode($code)
    {
        return Product::with(['images' => function ($query) {
            $query->where('title', 'banner'); // this is temporary
        }])->where('code', $code)->get();
    }

    public function getStoreType($client){
        if($client && $client->store_type){
            if($client->store_type=='FIR' || "FI"){
                return "FI";
            }else if($client->store_type=='FHR' || "FH"){
                return "FH";
            }
        }else{
            return "RI";
        }
    }
    public function getApplicablePrice($storeType, $invItem){
        if($storeType == 'FHR' || $storeType=='FIR'){
            return $invItem['retail_price'];
        }else if($storeType == 'FH' || $storeType=='FI'){
            return $invItem['amount'];
        }else{
            return $invItem['retail_price'];
        }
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
        $ctype = $client ? $client->store_type:'RI';
        $request = $req->all();
        $request['variants'] = (array)json_decode($request['variants']);
        $product = Product::where('code',$req['pcode'])->first();
        if(sizeof($request['variants'])<2 && array_key_exists('all',$request['variants'])){
            $inventories = $product->inventories()
            ->groupBy('title_code')
            ->select('id','selling_price','retail_price','amount',
                'code','engraving_character','engraving_line','lines_with_fingerprint','name',
                'product_id',
                'store_type','title_code','variants','weight')
            ->where('is_deleted',0)
            ->where('store_type',$this->getStoreType($client))
            ->with('thumbnail','product')
            ->paginate(6);
        }
        else{
            $inventories = $product->inventories
                ->filter(function($inv) use($request, $client){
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
                ->where('store_type',$this->getStoreType($client))
                ->with('thumbnail','product')
                ->paginate(6);
        }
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
                    $p['selling_price'] = $invPrint['selling_price'];
                    $p['retail_price'] = $invPrint['retail_price'];
                    // $d['applicable_price'] = $store_type=='RI' ? $invPrint['retail_price'] : $invPrint['amount'];
                
                    if($store_type == 'FHR' || $store_type=='FIR'){
                        $d['applicable_price'] = $invPrint['retail_price'];
                    }else if($store_type == 'FH' || $store_type=='FI'){
                        $d['applicable_price'] = $invPrint['amount'];
                    }else{
                        $d['applicable_price'] = $invPrint['retail_price'];
                    }
                    $p['code'] = $invPrint['code'];
                    $p['title_code'] = $invPrint['title_code'];
                    $p['variants'] = $invPrint['variants'];
                    $p['thumbnail'] = $invPrint['thumbnail'];
                    $ac['inv_print'] = $p;
                    $ac['applicable_price'] = $store_type=='RI' ? $ac["retail_price"]: $ac['amount'];
                }else{
                    $ac['applicable_price'] = $store_type=='RI' ? $ac["retail_price"]: $ac['amount'];
                }
            }
        } elseif (strtolower($req['pcode']) == 'pe1') {
            $pendant1 = Product::find($req->id);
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
                  
                    // if($store_type == 'FHR' || $store_type=='FIR'){
                    //     $d['applicable_price'] = $invBail['retail_price'];
                    // }else if($store_type == 'FH' || $store_type=='FI'){
                    //     $d['applicable_price'] = $invBail['amount'];
                    // }else{
                    //     $d['applicable_price'] = $invBail['retail_price'];
                    // }
                    // $d['applicable_price'] = $store_type=='RI' ? $invBail['retail_price'] : $invBail['amount'];
                    $d['applicable_price'] = $this->getApplicablePrice($store_type, $invBail);

                    $d['code'] = $invBail['code'];
                    $d['title_code'] = $invBail['title_code'];
                    $d['variants'] = $invBail['variants'];
                    $d['thumbnail'] = $invBail['thumbnail'];
                    $pe['inv_bail'] = $d;
                    // $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
                    $pe['applicable_price'] = $this->getApplicablePrice($store_type, $pe);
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

                    $d['applicable_price'] =  $this->getApplicablePrice($store_type, $invPrint);

                    $p['code'] = $invPrint['code'];
                    $p['title_code'] = $invPrint['title_code'];
                    $p['variants'] = $invPrint['variants'];
                    $p['thumbnail'] = $invPrint['thumbnail'];
                    $pe['inv_print'] = $p;
                    // $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
                    $pe['applicable_price'] =$d['applicable_price'] =  $this->getApplicablePrice($store_type, $pe);
                }else{
                    // $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
                    $pe['applicable_price'] =$d['applicable_price'] =  $this->getApplicablePrice($store_type, $pe);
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
                    if($store_type == 'FHR' || $store_type=='FIR'){
                        $d['applicable_price'] = $invBail['retail_price'];
                    }else if($store_type == 'FH' || $store_type=='FI'){
                        $d['applicable_price'] = $invBail['amount'];
                    }else{
                        $d['applicable_price'] = $invBail['retail_price'];
                    }
                    $d['code'] = $invBail['code'];
                    $d['title_code'] = $invBail['title_code'];
                    $d['variants'] = $invBail['variants'];
                    $d['thumbnail'] = $invBail['thumbnail'];
                    $pe['inv_bail'] = $d;
                    $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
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
                    if($store_type == 'FHR' || $store_type=='FIR'){
                        $d['applicable_price'] = $invPrint['retail_price'];
                    }else if($store_type == 'FH' || $store_type=='FI'){
                        $d['applicable_price'] = $invPrint['amount'];
                    }else{
                        $d['applicable_price'] = $invPrint['retail_price'];
                    }
                    $p['code'] = $invPrint['code'];
                    $p['title_code'] = $invPrint['title_code'];
                    $p['variants'] = $invPrint['variants'];
                    $p['thumbnail'] = $invPrint['thumbnail'];
                    $pe['inv_print'] = $p;
                    $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
                }else{
                    $pe['applicable_price'] = $store_type=='RI' ? $pe["retail_price"]: $pe['amount'];
                }
            }
        }else if(strtolower($req['pcode']) =='ri'){
            foreach ($inventories as $ri) {
                $ri['applicable_price'] = $store_type=='RI' ? $ri["retail_price"]: $ri['amount'];
            }
        }
        // dd($inventories);
        return response(["data"=>$inventories, "client_type"=> $client_type,"store_type"=>$store_type,"type"=>$req->type],200);

    }
}