<?php

namespace Systha\Jwellery\Domains\Catalog\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Systha\Jwellery\Domains\Catalog\Resources\CatalogProductDetailsResource;
use Systha\Jwellery\Domains\Catalog\Resources\CatalogProductResource;
use Systha\Jwellery\Domains\Shared\Models\Product;

class CatalogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $products = $this->catalogQuery()
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'message' => null,
            'data' => CatalogProductResource::collection($products)->resolve($request),
        ]);
    }

    public function details(Request $request, string $id): JsonResponse
    {
        $product = $this->catalogQuery()->findOrFail((int) $id);

        $variants = $product->variants()->select('value1 as code', 'name')->where(['type' => 'title', 'is_deleted' => 0])->get();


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
        // MERGE CHAIN AND BRACELET
        $chain_or_bracelet = array_merge($chains ?? [], $bracelets ?? []);

        $print_number = 1;
        switch ($product->code) {
            case 'PE2':
                $print_number = 2;
                break;
            case 'PE1':
                $print_number = 1;
                break;
            default:
                $print_number = 1;
                break;
        }

        $data = CatalogProductDetailsResource::make($product)->resolve($request);
        $data['filters'] = array_merge([
            'bail_list' => $bailList,
            'chain_list' => $chain_or_bracelet,
        ], $variantList->toArray());

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    private function catalogQuery()
    {
        return Product::query()
            ->where('is_deleted', 0)
            ->where('state', 'publish')
            ->with(['thumbnail', 'images', 'category.category', 'variants', 'inventories', 'vendor']);
    }
}
