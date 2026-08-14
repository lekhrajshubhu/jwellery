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
use Systha\Jwellery\Domains\Shared\Models\Variant;
use Systha\Jwellery\Domains\Shared\Models\Enq;
use Systha\Jwellery\Domains\Shared\Models\Offer;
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

class FirstimpressionProductApiController extends ApiBaseController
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

    public function firstimpressionProduct($id)
    {
        // header('Access-Control-Allow-Origin:*');
        $product = Product::find($id);
        // return response(["data"=>$product],200);
        $variants = $product->variants()->select('value1 as code', 'name')->where(['type' => 'title', 'is_deleted' => 0])->get();

        // foreach($variants as $title){
        //     dd($title);
        // }

        $variantList = $product->variants()->select('type', 'name', 'value1 as code')->get()->groupBy('type');

        if (strtolower($product->code) == 'ri') {
            $variantList['size'] = $this->sortSizes($variantList['size']);
        }
        //1. BAIL
        $bail = Product::where(['code' => 'BA', 'is_deleted' => 0])->first();
        $bailList = [];
        if ($bail) {
            $bailList = $bail->variants()->select('type', 'value1 as name', 'value1 as code', 'product_id')->where('type', 'title')->get();
        } else {
            $bailList = null;
        }

        //2. CHAIN
        $chain = Product::where(['code' => 'CH', 'is_deleted' => 0])->first();
        $chainOrBracelet = [];
        if ($chain) {
            $chains = $chain->variants()
                ->select('name', 'value1', 'product_id', 'type')
                ->where('type', 'title')
                ->get()
                ->map(function ($item) use ($chain) {
                    return ["name" => $item->name, "pid" => $chain->id, 'type' => 'chain', 'code' => $item->value1];
                })->toArray();
        }

        //3. BRACELET
        $bracelet = Product::where(['code' => 'BR', 'is_deleted' => 0])->first();
        if ($bracelet) {
            $bracelets = $bracelet->variants()
                ->select('name', 'value1')
                ->where('type', 'title')
                ->get()
                ->map(function ($item) use ($bracelet) {
                    return ["name" => $item->name, "pid" => $bracelet->id, 'type' => 'bracelet', 'code' => $item->value1];
                })->toArray();
        }
        // dd($chains);
        // MERGE CHAIN AND BRACELET
        $chain_or_bracelet = array_merge($chains, $bracelets);

        $print_number = 1;
        switch($product->code){
            case 'PE2':
                $print_number = 2;
                break;
            case 'PE1':
                $print_number = 1;
                break;
            default :
                $print_number = 1;
                break;
        }
        return response([
            "product" => [
                "code" => $product->code,
                "name" => $product->name,
                "id" => $product->id,
            ],
            "print" =>$print_number,
            // "print" => $product->code == ('PE1' || 'PE2' || 'AC') ? 1 : 2,
            "title" => $variants,
            "variant_list" => $variantList,
            "bail_list" => $bailList,
            "chain_list" => $chain_or_bracelet,
        ], 200);
    }

    public function firstimpressionInventories(Request $req, $title_code)
    {
        $store_type = strtoupper($req->st);
        // return response(["data"=>$store_type],200);
        $inventories = Inventory::select(
            'id',
            'selling_price',
            'retail_price',
            'amount',
            'code',
            'engraving_character',
            'engraving_line',
            'lines_with_fingerprint',
            'name',
            'product_id',
            'store_type',
            'title_code',
            'variants',
            'weight'
        )
            ->where([
                'title_code' => $title_code,
                'is_deleted' => 0,
            ])
            ->where('store_type', $store_type)
            ->with('thumbnail')
            ->get();
        // ->paginate(2);

        $checkPendantTypeForPrint = ['check' => ['CP', 'SP', 'TP', 'CPD', 'C2', 'S2', 'T2']];
        $checkPendantTypeForBails = ['dontcheck' => ['DP', 'DH', 'DP2', 'DH2']];

        if (strtolower($req->code) == 'ac') {

            $prints = Product::where('code', 'PR')->get();
            $check = ['check' => ['CL2', 'CL3', 'CL4', 'TT2', 'TT3', 'TT4'], 'prints2' => ['CL2', 'CL3', 'CL4'], 'prints' => ['TT2', 'TT3', 'TT4']];
            foreach ($inventories as $ac) {
                $acVariants = $this->normalizeVariantsPayload($ac->variants ?? []);

                if (in_array($acVariants['title'] ?? null, $check['check'])) {
                    if (in_array($acVariants['title'] ?? null, $check['prints2'])) {
                        $print = 2;
                    } else {
                        $print = 1;
                    }
                    $invPrint = $prints[0]->inventories->filter(function ($pr) use ($ac, $print) {
                        $acVar = $this->normalizeVariantsPayload($ac->variants ?? []);
                        $acVar['prints'] = $print;
                        $prVariants = $this->normalizeVariantsPayload($pr['variants'] ?? []);
                        $accompare = array_diff(Arr::except($prVariants, ['title']), Arr::except($acVar, ['title']));
                        if (!sizeof($accompare))
                            return $pr;
                    })->first()->toArray();
                    $p['id'] = $invPrint['id'];
                    $p['selling_price'] = $invPrint['selling_price'];
                    $p['retail_price'] = $invPrint['retail_price'];
                    
                    $p['code'] = $invPrint['code'];
                    $p['title_code'] = $invPrint['title_code'];
                    $p['variants'] = $invPrint['variants'];
                    $p['thumbnail'] = $invPrint['thumbnail'];
                    $ac['inv_print'] = $p;
                }
            }
        } elseif (strtolower($req->code) == 'pe1') {

            $printsProduct = $this->getProductsFromCode('PR');
            $bailsProduct = $this->getProductsFromCode('BA');

            foreach ($inventories as $pe) {
                $peVariants = $this->normalizeVariantsPayload($pe->variants ?? []);

                if (!in_array($peVariants['title'] ?? null, $checkPendantTypeForBails['dontcheck'])) {
                    $invBail = $bailsProduct[0]->inventories->filter(function ($ba) use ($pe) {
                        $baVariants = $this->normalizeVariantsPayload($ba['variants'] ?? []);
                        $peVariants = $this->normalizeVariantsPayload($pe->variants ?? []);
                        $accompare = array_diff(Arr::except($baVariants, ['title']), Arr::except($peVariants, ['title', 'size', 'prints']));
                        if (!sizeof($accompare))
                            return $ba;
                    })->first()->toArray();
                    $d['id'] = $invBail['id'];
                    $d['selling_price'] = $invBail['selling_price'];
                    $d['retail_price'] = $invBail['retail_price'];
                    $d['code'] = $invBail['code'];
                    $d['title_code'] = $invBail['title_code'];
                    $d['variants'] = $invBail['variants'];
                    $d['thumbnail'] = $invBail['thumbnail'];
                    $pe['inv_bail'] = $d;
                }
                if (in_array($peVariants['title'] ?? null, $checkPendantTypeForPrint['check'])) {
                    $peVar = $peVariants;
                    $peVar['prints'] = 1; //only search for prints Product having prints 1
                    $invPrint = $printsProduct[0]->inventories->filter(function ($pr) use ($peVar) {
                        $prVariants = $this->normalizeVariantsPayload($pr['variants'] ?? []);
                        $accompare = array_diff(Arr::except($prVariants, ['title']), Arr::except($peVar, ['title']));
                        if (!sizeof($accompare))
                            return $pr;
                    })->first()->toArray();

                    $p['id'] = $invPrint['id'];
                    $p['selling_price'] = $invPrint['selling_price'];
                    $p['retail_price'] = $invPrint['retail_price'];
                    $p['code'] = $invPrint['code'];
                    $p['title_code'] = $invPrint['title_code'];
                    $p['variants'] = $invPrint['variants'];
                    $p['thumbnail'] = $invPrint['thumbnail'];
                    $pe['inv_print'] = $p;
                }
            }
        } else if (strtolower($req->code) == 'pe2') {
            $printsProduct = $this->getProductsFromCode('PR');
            $bailsProduct = $this->getProductsFromCode('BA');
            foreach ($inventories as $pe) {
                $peVariants = $this->normalizeVariantsPayload($pe->variants ?? []);

                if (!in_array($peVariants['title'] ?? null, $checkPendantTypeForBails['dontcheck'])) {
                    $invBail = $bailsProduct[0]->inventories->filter(function ($ba) use ($pe) {
                        $baVariants = $this->normalizeVariantsPayload($ba['variants'] ?? []);
                        $peVariants = $this->normalizeVariantsPayload($pe->variants ?? []);
                        $accompare = array_diff(Arr::except($baVariants, ['title']), Arr::except($peVariants, ['title', 'size', 'prints']));
                        if (!sizeof($accompare))
                            return $ba;
                    })->first()->toArray();
                    $d['id'] = $invBail['id'];
                    $d['selling_price'] = $invBail['selling_price'];
                    $d['retail_price'] = $invBail['retail_price'];
                    $d['code'] = $invBail['code'];
                    $d['title_code'] = $invBail['title_code'];
                    $d['variants'] = $invBail['variants'];
                    $d['thumbnail'] = $invBail['thumbnail'];
                    $pe['inv_bail'] = $d;
                }
                if (in_array($peVariants['title'] ?? null, $checkPendantTypeForPrint['check'])) {
                    $peVar = $peVariants;
                    $peVar['title'] = 'B2'; // prints has only b2 at its variants title
                    $strTitle = $peVar['size'] . '' . $peVar['title'] . '' . $peVar['metal']; //  11B2S
                    $peVar['title'] = $strTitle;
                    $invPrint = $printsProduct[0]->inventories->filter(function ($pr) use ($peVar) {
                        $prVariants = $this->normalizeVariantsPayload($pr['variants'] ?? []);
                        $accompare = array_diff(Arr::except($prVariants, ['prints', 'size', 'metal']), Arr::except($peVar, ['prints', 'size', 'metal']));
                        if (!sizeof($accompare))
                            return $pr;
                    })->first()->toArray();
                    $p['id'] = $invPrint['id'];
                    $p['selling_price'] = $invPrint['selling_price'];
                    $p['retail_price'] = $invPrint['retail_price'];
                    $p['code'] = $invPrint['code'];
                    $p['title_code'] = $invPrint['title_code'];
                    $p['variants'] = $invPrint['variants'];
                    $p['thumbnail'] = $invPrint['thumbnail'];
                    $pe['inv_print'] = $p;
                }
            }
        }

        return response([
            "data" => $inventories,
        ], 200);
    }

    public function getBailsOrPrints($inventories, $code)
    {
        // return response(['d'=>$code],200);
        // foreach($products as $product){
        if (strtolower($code) == 'pe1' || strtolower($code) == 'pe2') {
            $bailsProduct = $this->getProductsFromCode('BA');
            foreach ($inventories as $inv) {
                $invVariants = $this->normalizeVariantsPayload($inv->variants ?? []);
                $invBail = $bailsProduct[0]->inventories->filter(function ($ba) use ($invVariants) {
                    $baVariants = $this->normalizeVariantsPayload($ba['variants'] ?? []);
                    $accompare = array_diff(Arr::except($baVariants, ['title']), Arr::except($invVariants, ['title', 'size', 'prints']));
                    if (!sizeof($accompare))
                        return $ba;
                })->first()->toArray();
                $inv['inv_bail'] = $invBail;
            }
        } elseif (strtolower($code) == 'ac') {
            $check = ['check' => ['CL2', 'CL3', 'CL4', 'TT2', 'TT3', 'TT4'], 'prints2' => ['CL2', 'CL3', 'CL4'], 'prints' => ['TT2', 'TT3', 'TT4']];
            $prints = $this->getProductsFromCode('PR');
            foreach ($inventories as $inv) {
                $invVariants = $this->normalizeVariantsPayload($inv->variants ?? []);

                if (in_array($invVariants['title'] ?? null, $check['check'])) {
                    if (in_array($invVariants['title'] ?? null, $check['prints2'])) {
                        $print = 2;
                    } else {
                        $print = 1;
                    }
                    $invPrint = $prints[0]->inventories->filter(function ($pr) use ($inv, $print) {
                        $acVar = $this->normalizeVariantsPayload($inv->variants ?? []);
                        $acVar['prints'] = $print;
                        $prVariants = $this->normalizeVariantsPayload($pr['variants'] ?? []);
                        $accompare = array_diff(Arr::except($prVariants, ['title']), Arr::except($acVar, ['title']));
                        if (!sizeof($accompare))
                            return $pr;
                    })->first()->toArray();
                    $inv['inv_print'] = $invPrint;
                }
            }
        }
        return $inventories;
    }

    public function getProductsFromCode($code)
    {
        return Product::select('code', 'id', 'name', 'is_active')->where('code', $code)->get();
    }

    public function filterVariants($product, $type)
    {
        return $product->variants->filter(function ($prVar) use ($type) {
            return $prVar->type == $type;
        });
    }

    function getMenuProducts()
    {
        $products = Product::where(['vendor_id' => $this->vendor->id, 'is_deleted' => 0, 'state' => 'publish'])->get()->map(function ($p) {
            $p->load([
                "inventories" => function ($q) {
                    $q->limit(12);
                }
            ]);
            return $p;
        });
        $this->getBailsOrPrints($products);
        return $products;
    }
    public function sortSizes($arr)
    {
        $arr = $arr->toArray();
        usort($arr, function ($a, $b) {
            return (double) $a['code'] > (double) $b['code'];
        });
        return $arr;
    }
    public function sortSizeList($arr)
    {
        usort($arr, function ($a, $b) {
            return (double) $a['code'] > (double) $b['code'];
        });
        return $arr;
    }
    public function getStoreType($request){
        $store_type = 'RI';
        if($request->access_token){
            $auth = auth('contact')->setToken($request->access_token)->userOrFail();
            $auth = $auth->user();
            if($auth){
                if($auth->store_type == 'FIR' || $auth->store_type == 'FI'){
                    $store_type="FI";
                }else if($auth->store_type == 'FHR' || $auth->store_type == 'FH'){
                    $store_type="FH";
                }else{
                    $store_type="RI";
                }
            }
        }
        return $store_type;
    }

    function arrayGroupByKey($array, $key)
    {
        $return = array();
        foreach ($array as $val) {
            $return[$val[$key]][] = $val;
        }
        return $return;
    }
    public function selectedTitle(Request $request)
    {
        $product = Product::find($request->product_id);
        $inventories = [];
        $store_type = $this->getStoreType($request);
        switch ($product->code) {
            case 'PE1':
            case 'PE2':
                $inventories = Inventory::where([
                    'title_code' => $request->title,
                    'print_number' => $request->prints,
                    "store_type" => $store_type,
                ])
                ->get()
                ->map(function ($item) {
                    if (is_array($item->variants)) {
                        return $item->variants;
                    }

                    if (is_string($item->variants) && $item->variants !== '') {
                        $decoded = json_decode($item->variants, true);

                        return is_array($decoded) ? $decoded : [];
                    }

                    return [];
                })->toArray();

                //variant group by size
                $removedDuplicate = [];
                $inventoryFilter = [];
                foreach ($inventories as $inv) {
                    if (!in_array($inv, $removedDuplicate)) {
                        $removedDuplicate[] = $inv;
                    }
                    $formattedItem = [
                        "type" => "size",
                        "name" => $inv['size'] . "mm",
                        "code" => $inv['size']
                    ];
                    if (!in_array($formattedItem, $inventoryFilter)) {
                        $inventoryFilter[] = $formattedItem;
                    }
                }
                // header('Access-Control-Allow-Origin:*');
                $finalData = [];
                foreach ($inventoryFilter as $item) {
                    $metals = [];
                    foreach ($removedDuplicate as $invItem) {
                        if ($item['code'] == $invItem['size']) {
                            $name = Variant::select('name')->where("value1", $invItem['metal'])->first();

                            $chbr = Inventory::whereIn("product_id",[4,5])
                            ->get()
                            ->map(function ($aa) use($invItem){
                                return $this->normalizeVariantsPayload($aa->variants ?? []);
                            })
                            ->filter(function($chbr) use($invItem){
                                if($chbr['metal'] == $invItem['metal']){
                                    return $invItem['metal'];
                                }
                            })->map(function($chbrItem) {
  
                                $item = Variant::select('product_id as pid','value1 as code','name')
                                ->where([
                                    "value1" => $chbrItem['title'],
                                ])->first();
   
                                return $item->toArray();
                            })->toArray();

                            $metals[] = [
                                "code" => $invItem['metal'],
                                "name" => $name->name,
                                "type" => "metal",
                                "chain_or_bracelets" => array_merge($chbr),
                            ];
                        }
                    }
                    $item["metals"] = $metals;
                    $finalData[] = $item;
                }


                $bailChainNotShow = ['DP','DH','DP2','DH2'];
                return response(["data" => $finalData,'not_show_bail_chain'=>$bailChainNotShow], 200);
                break;
            case 'AC':
              
                $inventories = Inventory::where([
                    'title_code' => $request->title,
                    'product_id' => $request->product_id,
                    "store_type" => $request->title=='KR'?'RI': $store_type,
                ])
                ->get()
                ->map(function ($item) {
                    return $this->normalizeVariantsPayload($item->variants ?? []);
                })->toArray();

                //variant group by size
                $removedDuplicate = [];
                $inventoryFilter = [];
                foreach ($inventories as $inv) {
                    if (!in_array($inv, $removedDuplicate)) {
                        $removedDuplicate[] = $inv;
                    }
                    $metal = Variant::select('name')->where("value1", $inv['metal'])->first();
                    $formattedItem = [
                        "type" => "metal",
                        "name" => $metal->name,
                        "code" => $inv['metal']
                    ];
                    if (!in_array($formattedItem, $inventoryFilter)) {
                        $inventoryFilter[] = $formattedItem;
                    }
                }

                return response(["data" => $inventoryFilter], 200);

                break;
            case 'RI':
                $inventories = Inventory::where([
                    'title_code' => $request->title,
                    "store_type" => $store_type,
                ])
                ->get()
                ->map(function ($item) {
                    return $this->normalizeVariantsPayload($item->variants ?? []);
                })->toArray();

                //variant group by size
                $removedDuplicate = [];
                $ringSizes = [];
                $ringPrints = [];
                foreach ($inventories as $inv) {
                    if (!in_array($inv, $removedDuplicate)) {
                        $removedDuplicate[] = $inv;
                    }
                    $formattedItem = [
                        "type" => "size",
                        "name" => $inv['size'],
                        "code" => $inv['size']
                    ];

                    // filter sizes
                    if (!in_array($formattedItem, $ringSizes)) {
                        $ringSizes[] = $formattedItem;
                    }

                    $formattedPrints = [
                        "type" => "prints",
                        "name" => $inv['prints'],
                        "code" => $inv['prints']
                    ];
                    // filter prints
                    if (!in_array($formattedPrints, $ringPrints)) {
                        $ringPrints[] = $formattedPrints;
                    }
                }
                $ringSizes = $this->sortSizeList($ringSizes);

                $ringPrints = collect($ringPrints)->sort()->values()->all();

                // header('Access-Control-Allow-Origin:*');
                // return response(["data"=>$ringPrints],200);
                $finalPrintData = [];
                foreach ($ringPrints as $print) {
                    // dd($print);
                    $metals = [];
                    foreach ($removedDuplicate as $invItem) {
                        if ($print['code'] == $invItem['prints']) {
                      
                            $name = Variant::select('name')->where("value1", $invItem['metal'])->first();
                            $metalsFormat = [
                                "code" => $invItem['metal'],
                                "name" => $name->name,
                                "type" => "metal",
                            ];
                            if(!in_array($metalsFormat, $metals)){
                                $metals[] = $metalsFormat;
                            }
                        }
                    }
                    $metalWithSize = [];
                    foreach ($metals as $metal) {
                        $rSizes = Inventory::where("product_id",7)
                        ->get()
                        ->map(function ($aa){
                            return $this->normalizeVariantsPayload($aa->variants ?? []);
                        })
                        ->filter(function($inv) use($print, $metal, $request){

                            if(($inv['metal'] == $metal['code']) && ($print['code'] == $inv['prints']) && ($request->title == $inv['title'])){
                                return $inv;
                            }

                        })->unique()
                        ->map(function($sizeItem) {
                            return [
                                "type" =>"sizes",
                                "name" => $sizeItem['size'],
                                "code" => $sizeItem['size'],
                            ];
                        })
                        ->toArray();
                        $metal["sizes"] = $this->sortSizeList(array_merge($rSizes));
                        $metalWithSize[] = $metal;
                    }


                    $print["metals"] = $metalWithSize;
                    $finalPrintData[] = $print;
                }
                $resp = [
                    "prints" => $finalPrintData,
                    "sizes" => $ringSizes,
                ];
                return response(["data" => $resp], 200);
                break;
        }
    
    }
}
