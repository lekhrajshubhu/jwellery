<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Offer;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Systha\Jwellery\Domains\Shared\Models\Coupon;
use Systha\Jwellery\Domains\Shared\Models\GiftCard;
use Systha\Jwellery\Domains\Shared\Models\Review;
use Systha\Jwellery\Domains\Shared\Models\Helpful;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Systha\Jwellery\Domains\Shared\Models\FrontendMenu;
use Systha\Jwellery\Domains\Shared\Models\StaticContent;
use Systha\Jwellery\Domains\Shared\Models\VendorLocation;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\systhaecommerce\Lib\Filter\ProductFilter;
use Systha\Jwellery\Domains\Shared\Models\Brand;
use Systha\Jwellery\Domains\Shared\Models\FrontendMenu as ModelsFrontendMenu;
use Systha\Jwellery\Domains\Shared\Models\VendorMenuComponent;
use Systha\Jwellery\Domains\Shared\Models\Blog;

class ApiFrontendController extends Controller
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
        if (strpos($h, 'www.') !== false) {
            $indexof = strpos($h, 'www.') + 4;
            $host = substr($h, $indexof, strlen($h) - 1);
        }
        $temp = VendorTemplate::where('host', $host)->where('is_active', 1)->where('is_deleted', 0)->first();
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
    /**
     * Returns index page for current active vendor template
     *
     * @param Request $request
     * @return void
     */
    public function index(Request $request)
    {
        $vendorTemplate = $this->template;
        $offers = $vendorTemplate->offers;
        $homeMenu = FrontendMenu::where(['is_deleted' => 0, 'vendor_template_id' => $this->template->id, 'is_active' => 1, 'menu_location' => 'header', 'menu_code' => 'home'])->first();
        if ($homeMenu) {
            $homeComponents = VendorMenuComponent::where('page_id', $homeMenu->id)->orderBy('seq_no', 'asc')->get();
        }else {
            $homeComponents = null;
        }

        $previousBlogs = Blog::where(['is_deleted' =>  0, 'state' => 'publish'])->orderBy('created_at', "DESC")->get();
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->where('menu_location', 'header')->orderBy('seq_no', "ASC")->get();
        $footerMenus = FrontendMenu::where(['parent_id' => NULL, 'is_deleted' => 0, 'vendor_template_id' => $this->template->id, 'menu_location' => 'footer'])->get();
        $brands = Brand::where('is_deleted', 0)->get();
        return view($vendorTemplate->template_location . '::index', compact('menus', 'vendorTemplate', 'offers', 'footerMenus', 'previousBlogs', 'homeMenu', 'homeComponents', 'brands'));
    }


    /**
     * Returns Components according to clicked menus
     *
     * @param Request $request
     * @return void
     */
    public function pageFunction(Request $request, string $page)
    {
        $components = VendorMenuComponent::where('page_id', $request->page_id)->orderBy('seq_no', 'asc')->get();
        $content = StaticContent::where('is_active', 1)->where('is_deleted', 0)->where('frontend_menu_id', $request->page_id)->first();
        $menu = FrontendMenu::where('id', $request->page_id)->first();
        $offers = $this->template->offers;
        $template_name = $request->template_name;
        $file_component = [];
        $previousBlogs = Blog::where(['is_deleted'=> 0, 'state' => 'publish'])->orderBy('created_at', "DESC")->get();
        $footerMenus = FrontendMenu::where(['parent_id' => NULL, 'is_deleted' => 0, 'vendor_template_id' => $this->template->id, 'menu_location' => 'footer'])->get();
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $this->template->id)->where('is_active', 1)->where('menu_location', 'header')->orderBy('seq_no', "ASC")->get();
        $brands = Brand::where('is_deleted', 0)->get();
        $vendorTemplate = $this->template;
        if ($request->view_location) {
            $offers = $vendorTemplate->offers;
            return view($this->template->template_location . "::" . $request->view_location, compact('content', 'components', 'menu', 'template_name', 'file_component', 'menus', 'vendorTemplate', 'offers', 'footerMenus', 'previousBlogs', 'brands'));

        }
        return view($this->template->template_location . '::ajax_page', compact('content', 'components', 'menu', 'menus', 'template_name', 'file_component', 'offers', 'footerMenus', 'previousBlogs', 'brands', 'vendorTemplate'));
    }


    public function servicesSubMenu(Request $request)
    {
        $menu = FrontendMenu::where('id', $request->menu)->first();
        $submenus = $menu->subMenus;
        return response()->json($submenus);
    }

    public function locationDetail(Request $request)
    {
        $template_name = $request->template_name;
        $location = VendorLocation::where('name', $request->menu)->first();
        return view($this->template->template_location . '::pages.location.info', compact('location', 'template_name'));
    }

    public function productQuery()
    {
        $q =  Product::where(['is_deleted' => 0, 'state' => 'publish'])->when(!is_null($this->vendorId()), function ($query) {
            return $query->where('vendor_id', $this->vendorId());
        });
        return $q;
    }
    public function productQueryN()
    {
        $q =  Product::where('products.is_deleted', 0)->wehre('products.state', 'publish')->when(!is_null($this->vendorId()), function ($query) {
            return $query->where('products.vendor_id', $this->vendorId());
        });
        return $q;
    }

    public function shopLists(Request $request)
    {
        $template = $this->template;
        $products = $this->productQuery()->get();
        if ($request->view_location) {
            return view($template->template_location . '::' . $request->view_location, compact('products', 'template'));
        }
        return view($template->template_location . '::pages.shop.shopList', compact('products', 'template'));
    }


    public function productDetail(Request $request, Product $product)
    {
        $template = $this->template;
        if ($request->view_location) {
            return view($template->template_location . '::' . $request->view_location, compact('products', 'template'));
        }
        return view($template->template_location . '::pages.shop.product', compact('product', 'template'));
    }


    public function cartDetail(Request $request)
    {
        $template = $this->template;
        $controller = new ApiCartController();
        $item = $controller->cartDetails($request);
        if ($request->view_location) {
            if ($request->compact) {
                return view($template->template_location . "::" . $request->view_location, ['item' => $item['inventories'], 'vendor' => $this->vendor]);
            }
            return view($template->template_location . '::' . $request->view_location, ['item' => $item['inventories'], 'vendor' => $this->vendor]);
        }
        return view($template->template_location . '::pages.cart.cart', ['item' => $item['inventories'], 'vendor' => $this->vendor]);
    }


    public function checkoutDetail(Request $request)
    {
        $template = $this->template;
        if ($request->view_location) {
            return view($template->template_location . '::' . $request->view_location);
        }
        return view($template->template_location . '::pages.cart.checkout');
    }

    /**
     * Returns all products list with filter and/or sort features. Returns either JSON or view with compacted products according to request parameter 'return_type'. If view additional parameter for 'view_location' returns the view in the view location provider in the package of current active template. If 'view_location' is not provided returns default view file from the same package.
     *
     * @param Request $request
     * @return void
     */
    public function getProducts(Request $request)
    {
        $page = $request->pagination['page'] ?: 1;
        $perPage = $request->pagination['perpage'] ?: 50;
        $offset = ($page - 1) * $perPage;
        if ($request->sort) {
            $sort = $request->sort['sort'];
            $field = $request->sort['field'];
        } else {
            $sort = '';
            $field = '';
        }
        $query =  $this->productQueryN()->select('products.*');
        $query->when($request->sort, function ($q, $sort) use ($request) {
            if ($sort['field'] === "brand.name") {
                return $q->join('brands as b', 'b.id', 'products.brand_id')->orderBy('b.name', $sort['sort']);
            } elseif ($sort['field'] === "row.categories[0].category") {
                return $q->join('product_categories as pc', 'pc.product_id', 'products.id')
                    ->join('categories as c', 'c.id', 'pc.category_id')->orderBy('c.category', $sort['sort']);
            }
            return $q->orderBy($sort['field'], $sort['sort']);
        });
        $queryFilter = new ProductFilter($request);
        $queryBuilder = $queryFilter->getQuery($query);
        $total = $queryBuilder->count();
        $paginatedBuilder =  $queryBuilder->limit($perPage)
            ->offset($offset);
        $data['meta'] = [
            "page" => $request->pagination["page"],
            "pages" => ceil($total / $perPage),
            "perpage" => $perPage,
            "total" => $total,
            "sort" => $sort,
            "field" => $field,
        ];
        $data['data'] = $paginatedBuilder->orderBy('products.created_at', 'desc')->get();

        if (strtolower($request->return_type) == "json") {
            return response()->json($data);
        } else {
            if ($request->view_location) {
                return view($this->template->template_location . "::" . $request->view_location, compact('data'));
            }
            return view($this->template->template_location . "::modules.productList", compact('data'));
        }
    }


    /**
     * Returns all products list with filter and/or sort features. Returns either JSON or view with compacted products according to request parameter 'return_type'. If view additional parameter for 'view_location' returns the view in the view location provider in the package of current active template. If 'view_location' is not provided returns default view file from the same package.
     *
     * @param Request $request
     * @return void
     */
    public function getAllProducts(Request $request)
    {

        $model = $this->productQuery()->orderBy('created_at', 'DESC');
        $sort = '';
        $field = '';
        $find = [];

        if ($request->input('query')) {
            $search = $request->input('query');
            foreach ($search as $key => $value) {
                $find['row'] = $key;
                $find['value'] = $value;
            }
        }
        if ($request->sort) {
            $sort = $request->sort['sort'];
            $field = $request->sort['field'];
        }
        $products = $model
            ->when($request->sort, function ($q, $sort) {
                return $q->orderBy($sort['field'], $sort['sort']);
            })
            ->when($request->query, function ($s_query) use ($find) {
                if (count($find) > 0)
                    return $s_query->where($find['row'], 'like', '%' . $find['value'] . '%');
            })
            ->when($request->productname, function ($s_query) use ($request) {
                return $s_query->where('name', 'like', '%' . $request->productname . "%");
            })
            ->get();
        if (strtolower($request->return_type) == "json") {
            return response()->json($products);
        } else {
            if ($request->view_location) {
                return view($this->template->template_location . "::" . $request->view_location, compact('products'));
            }
            return view($this->template->template_location . "::modules.productList", compact('products'));
        }
    }


    /**
     * Returns all Products listed in offer
     *
     * @param Request $request
     * @param Offer $offer
     * @return void
     */
    public function offerProducts(Request $request, Offer $offer)
    {
        $products = $offer->products()->with('inventories')->paginate(40);
        $reviews = $this->template->productReviews()->orderBy('stars', 'DESC')->get();
        foreach ($reviews as $key => $review) {
            $review->product = Product::find($review->table_id);
        }
        if ($this->template->template_location == 'stuller_temp') {
            $sizeFilters = $this->generateProductFilters($products, 'ringsizeoptions');

            $shapeFilters = $this->generateProductFilters($products, 'centerstoneshape');
            $qualityFilters = $this->generateProductFilters($products, 'quality');
            if (strtolower($request->return_type) == "json") {
                return response()->json([
                    'products' => $products,
                    'offer' => $offer,
                    'vendor' => $this->vendor,
                    'sizeFilters' => $sizeFilters,
                    'shapeFilters' => $shapeFilters,
                    'qualityFilters' => $qualityFilters,
                ]);
            } else {
                if ($request->view_location) {
                    return view($this->template->template_location . "::" . $request->view_location, ['vendor' => $this->vendor, 'offer' => $offer, 'products' => $products, 'reviews' => $reviews, 'sizeFilters' => $sizeFilters, 'shapeFilters' => $shapeFilters, 'qualityFilters' => $qualityFilters]);
                }
                return view($this->template->template_location . "::modules.offerProduct", ['vendor' => $this->vendor, 'offer' => $offer, 'products' => $products, 'reviews' => $reviews, 'sizeFilters' => $sizeFilters, 'shapeFilters' => $shapeFilters, 'qualityFilters' => $qualityFilters]);
            }
        } else {

            $filters = $this->generateProductFilters($products, 'size');
            $pricefilters = $this->generateProductFilters($products, 'color');
            if (strtolower($request->return_type) == "json") {
                return response()->json([
                    'products' => $products,
                    'offer' => $offer,
                    'vendor' => $this->vendor,
                    'filters' => $filters,
                    'priceFilters' => $pricefilters
                ]);
            } else {
                if ($request->view_location) {
                    return view($this->template->template_location . "::" . $request->view_location, ['vendor' => $this->vendor, 'offer' => $offer, 'products' => $products, 'reviews' => $reviews, 'filters' => $filters, 'priceFilters' => $pricefilters]);
                }
                return view($this->template->template_location . "::modules.offerProduct", ['vendor' => $this->vendor, 'offer' => $offer, 'products' => $products, 'reviews' => $reviews, 'filters' => $filters, 'priceFilters' => $pricefilters]);
            }
        }
    }


    public function getRecentProducts(Request $request)
    {
        $products = Product::orderByDesc('created_at')->where(['is_deleted' => 0, 'state' => 'publish'])->when(!is_null($this->vendorId()), function ($query) {
            return $query->where('vendor_id', $this->vendorId());
        })->limit(8)->get();
        if (strtolower($request->return_type) == "json") {
            return response()->json([
                'products' => $products,
                'vendor' => $this->vendor
            ]);
        } else {
            if ($request->view_location) {
                return view($this->template->template_location . "::" . $request->view_location, ['vendor' => $this->vendor, 'products' => $products]);
            }
            return view($this->template->template_location . "::modules.recent-products", ['vendor' => $this->vendor, 'products' => $products]);
        }
    }

    protected function generateFilters(string $type, $products)
    {
        $inventories = [];
        foreach($products as $p) {
            foreach ($p->inventories as $inv) {
                array_push($inventories, $inv);
            }
        }
        $filters = [];
        foreach ($inventories as $key => $inventory) {
            if (!in_array($inventory->variants[$type], $filters)) {
                array_push($filters, $inventory->variants[$type]);
            }
        }
        return $filters;
    }


    public function generateProductFilters($products, $type)
    {
        if (method_exists($products, 'items')) {
            $products = $products->items();
        }
        $filters = [];
        foreach ($products as $key => $product) {
            foreach ($product->variants as $key => $variant) {
                if ($variant->type == $type) {
                    if (!in_array($variant->name, $filters)) {
                        array_push($filters, $variant->name);
                    }
                }
            }
        }
        return $filters;
    }


    public function getPopularProducts(Request $request)
    {
        $products = Product::join('inventories as i', 'products.id', '=', 'i.product_id')
            ->orderBy('i.inv_sold')
            ->where('products.is_deleted', 0)
            ->where('products.state', 'publish')
            ->when(!is_null($this->vendorId()), function ($q) {
                return $q->where('products.vendor_id', $this->vendorId());
            })
            ->limit(8)
            ->get();

        if (strtolower($request->return_type) == "json") {
            return response()->json([
                'products' => $products,
                'vendor' => $this->vendor
            ]);
        } else {
            if ($request->view_location) {
                return view($this->template->template_location . "::" . $request->view_location, ['vendor' => $this->vendor, 'products' => $products]);
            }
            return view($this->template->template_location . "::modules.popular-products", ['vendor' => $this->vendor, 'products' => $products]);
        }
    }


    public function seeAllProduct(Request $request)
    {
        if ($request->type == "recent") {
            $items = Product::orderByDesc('created_at')->where('is_deleted', 0)->where('state', 'publish')->when(!is_null($this->vendorId()), function ($q) {
                return $q->where('vendor_id', $this->vendorId());
            })->paginate(20);
        } else {

            $items = Product::join('inventories as i', 'products.id', '=', 'i.product_id')
                ->orderBy('i.inv_sold')
                ->where('products.is_deleted', 0)
                ->where('products.state', 'publish')
                ->when(!is_null($this->vendorId()), function ($q) {
                    return $q->where('products.vendor_id', $this->vendorId());
                })
                ->get();
        }
        $vendorTemplate = $this->template;
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->orderBy('seq_no', "ASC")->get();
        if (strtolower($request->return_type) == "json") {
            return response()->json([
                'products' => $items,
                'vendor' => $this->vendor,
                'menus' => $menus,
                'type' => $request->type
            ]);
        } else {
            if ($request->view_location) {
                return view($this->template->template_location . "::" . $request->view_location, ['vendor' => $this->vendor, 'items' => $items, 'menus' => $menus, 'type' => $request->type]);
            }
            return view($this->template->template_location . "::modules.all-products", ['vendor' => $this->vendor, 'items' => $items, 'menus' => $menus, 'type' => $request->type]);
        }
    }



    public function menuCategoryProducts(Request $request, FrontendMenu $menu)
    {
        $name = $request->productname ?: '';
        $id = '';
        $products = new Collection();
        if ($menu->category_id) {
            $category = Category::find($menu->category_id);
            $products = $products->merge($category->products->filter(function ($prod) use ($name) {
                if (!is_null($this->vendorId())) {
                    if ($prod->vendor_id == $this->vendorId()) {
                        if ($name && $name != '') {
                            if (Str::contains(strtolower($prod->name), strtolower($name))) {
                                return $prod;
                            } else {
                                return;
                            };
                        } else {
                            return $prod;
                        }
                    }
                } else {
                    if ($name && $name != '') {
                        if (Str::contains(strtolower($prod->name), strtolower($name))) {
                            return $prod;
                        } else {
                            return;
                        };
                    } else {
                        return $prod;
                    }
                }
            }));
        } else {
            if (!$menu->subMenus()->count()) {
                $products = Product::where(['state' => 'publish', 'is_deleted' => 0])->when(!is_null($this->vendorId()), function ($q) use ($name) {
                    return $q->where('vendor_id', $this->vendorId());
                })->whereHas('category', function ($query) use ($menu) {
                    return $query->whereHas('grandChildCategory', function ($q) use ($menu) {
                        return $q->where('category_name', "like", "%$menu->menu_name%");
                    })->orWhereHas('childCategory', function ($q) use ($menu) {
                        return $q->where('category_name', "like", "%$menu->menu_name%");
                    })->orWhereHas('subCategory', function ($q) use ($menu) {
                        return $q->where('category_name', "like", "%$menu->menu_name%");
                    })->orWhereHas('category', function ($q) use ($menu) {
                        return $q->where('category_name', "like", "%$menu->menu_name%");
                    });
                })->get();
                // $products = Product::where(['state' => 'publish', 'is_deleted' => 0])->when(!is_null($this->vendorId()), function($q) use($name){
                //     return $q->where('vendor_id', $this->vendorId());
                // })->where('name' , 'like', "%$name%")->with(['category.category', 'category.subCategory', 'category.childCategory', 'category.grandChildCategory'])->get();
            } else {
                foreach ($menu->subMenus as $key => $cmenu) {
                    if ($cmenu->category_id) :
                        $ccategory = Category::find($cmenu->category_id);
                        $products = $products->merge($ccategory->products->filter(function ($prod) use ($name) {
                            if (!is_null($this->vendorId())) {
                                if ($prod->vendor_id == $this->vendorId()) {
                                    if ($name && $name != '') {
                                        if (Str::contains(strtolower($prod->name), strtolower($name))) {
                                            return $prod;
                                        } else {
                                            return;
                                        };
                                    } else {
                                        return $prod;
                                    }
                                }
                            } else {
                                if ($name && $name != '') {
                                    if (Str::contains(strtolower($prod->name), strtolower($name))) {
                                        return $prod;
                                    } else {
                                        return;
                                    };
                                } else {
                                    return $prod;
                                }
                            }
                        }));
                    endif;
                }
            }
            if ($name && $name != '') {
                $porducts = $products->filter(function ($prod) use ($name) {
                    if (Str::contains(strtolower($prod->name), strtolower($name))) return $prod;
                });
            }
        }
        // $reviews = $this->template->productReviews()->orderBy('stars', 'DESC')->get();
        // foreach ($reviews as $key => $review) {
        //     $review->product = Product::find($review->table_id);
        // }
        $reviews = [];
        // return view($this->template->template_location."::modules.search-by-category", ['items' => $products, 'menu' => $menu, 'reviews' => $reviews]);
        if (strtolower($request->return_type) == "json") {
            return response()->json(['items' => $products, 'menu' => $menu, 'reviews' => $reviews]);
        } else {
            if ($request->view_location) {
                return view($this->template->template_location . "::" . $request->view_location, ['products' => $products, 'menu' => $menu, 'reviews' => $reviews]);
            }
            return view($this->template->template_location . "::modules.search-by-category", ['products' => $products, 'menu' => $menu, 'reviews' => $reviews]);
        }
    }



    public function autofillProductNames(Request $request, $name = null)
    {
        $query = $this->productQuery()->where(function ($q) use ($request) {
            $q->where('name', 'like', "%$request->siteSearch%");
            $q->orWhere('short_desc', 'like', "%$request->siteSearch%");
            $q->orWhere('code', 'like', "%$request->siteSearch%");
        });
        // if($name !== "''"){
        //     $query = $query->join('product_categories', 'product_categories.product_id', 'products.id')
        //         ->where('product_categories.category_id', $name);

        // }
        $products = $query->select('products.id as id', 'products.name as name')->distinct('products.id')->get()->filter(function ($product) {
            return $product->inventories()->count() ? true : false;
        })->map(function ($product) {
            return [

                'id' => $product->id,
                'siteSearch' => $product->name

            ];
        });
        return json_encode($products);
    }

    public function hgsProductView(Request $request, Product $product)
    {
        $vendorTemplate = $this->template;
        $variants = [];
        $vars = $product->variants;
        foreach ($vars as $k => $v) {
            if (count($product->inventories()->whereJsonContains('variants->' . $v->type, $v->name)->get()) > 0) {
                $inv = $product->inventories()->where('is_deleted', 0)->whereJsonContains('variants->' . $v->type, $v->name)->whereHas('thumbnail')->first();
                if (!isset($variants[$v->type])) {
                    $variants[$v->type][] = ['name' => $v->name, 'image' => $inv ? $inv->thumbnail->file_name : ''];
                } else {
                    if (!in_array(['name' => $v->name], $variants[$v->type])) {
                        array_push($variants[$v->type], ['name' => $v->name, 'image' => $inv ? $inv->thumbnail->file_name : '']);
                    }
                }
            }
        }
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->orderBy('seq_no', "ASC")->get();
        $footerMenus = FrontendMenu::where(['parent_id' => NULL, 'is_deleted' => 0, 'vendor_template_id' => $this->template->id, 'menu_location' => 'footer'])->get();
        if ($request->view_location) {
            return view($vendorTemplate->template_location . "::" . $request->view_location, compact('menus', 'vendorTemplate', 'product', 'variants', 'footerMenus'));
        }
        return view($vendorTemplate->template_location . '::modules.product-view', compact('menus', 'vendorTemplate', 'product', 'variants', 'footerMenus'));
    }



    public function getSelectedInventory(Request $request, Product $product)
    {
        $inventory = $product->inventories()->whereJsonContains('variants', $request->all())->first();
        return response()->json($inventory);
    }



    public function hgsCartCheckout(Request $request)
    {
        $template = $this->template;
        $coupon = null;
        $giftcard = null;
        $gc_amt = 0;
        if (isset($_COOKIE['coupon'])) {
            $cookieController = new ApiCookieController();
            $x = $cookieController->getCookie(request(), 'coupon');
            $cdata = json_decode($x);
            $coupon = Coupon::where('code', $cdata->coupon_code)->where('is_deleted', 0)->first();
        }
        if (isset($_COOKIE['giftcard'])) {
            $cookieController = new ApiCookieController();
            $gx = $cookieController->getCookie(request(), 'giftcard');
            $gcdata = json_decode($gx);
            $giftcard = GiftCard::find($gcdata->id);
            $gc_amt = $gcdata->amount;
        }
        $controller = new ApiCartController();
        $item = $controller->cartDetails($request);
        if ($request->view_location) {
            if ($request->compact) {
                return view($template->template_location . "::" . $request->view_location, ['item' => $item['inventories'], 'vendor' => $this->vendor, 'coupon' => $coupon, 'giftCard' => $giftcard, 'giftCardAmount' => $gc_amt]);
            }
            return view($template->template_location . '::' . $request->view_location, ['item' => $item['inventories'], 'vendor' => $this->vendor, 'coupon' => $coupon, 'giftCard' => $giftcard, 'giftCardAmount' => $gc_amt]);
        }
    }


    public function hgsCheckoutOptionModal(Request $request)
    {
        return view("hgs::modals.checkout-option");
    }


    public function hgsRemoveFromCartModal(Request $request)
    {
        $id = $request->id;
        return view("hgs::modals.remove-from-cart", compact('id'));
    }

    public function hgsGuestCheckout(Request $request)
    {
        return $request->all();
    }


    public function fetchFile(Request $request)
    {
        if (!$request->file) {
            return response()->file(public_path("/images/noimage.png"));
        }
        $location = $request->path . '/' . $request->file;
        if (file_exists(storage_path($location))) {
            return response()->file(storage_path($location));
        } else {
            return response()->file(public_path("/images/noimage.png"));
        }
    }


    public function checkOrderStatusPage(Request $request)
    {
        $code = base64_decode($request->track);
        $vendorTemplate = $this->template;
        $params = explode('|', $code);
        $order = Order::where([
            'orders.order_no' => '#' . $params[1],
            'orders.is_deleted' => 0
        ])->select('orders.*')->join('clients', 'orders.client_id', 'clients.id')->where('clients.email', $params[0])
            ->addSelect('clients.email as email')
            ->join('addresses', 'clients.id', 'addresses.table_id')->where('addresses.table', 'clients')->where('addresses.is_deleted', 0)->where('addresses.zip', $params[2])
            ->addSelect('addresses.zip as zip')
            ->first();
        if (!$order) {
            abort(400);
        }

        return view($this->template->template_location . "::pages.order-status-check", ['order' => $order, 'buyer_client' => $order->client, 'response' => ['subTotal' => $order->amount, 'total' => $order->amount, 'tax' => $order->tax ? $order->tax->tax_value : '0', 'shipping' => '0.00', 'shippingAddress' => $order->shippingAddr, 'vendorTemplate' => $vendorTemplate]]);
    }

    public function askProductQuestionPage(Request $request, Product $product)
    {
        if ($request->view_location) {
            return view($this->template->template_location . '::' . $request->view_location, compact('product'));
        }
        return view($this->template->template_location . "::pages.ask-question", ['product' => $product]);
    }

    public function askProductQuestion(Request $request, Product $product)
    {
        $request->validate([
            'question' => 'required'
        ], [
            'question.required' => 'Question is required!'
        ]);
        $product->enquiries()->create([
            'question' => $request->question,
            'is_answered' => 0,
            'question_by_table_name' => 'clients',
            'question_by_table_id' => auth('client')->user()->id,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        // return response();
    }



    /**
     * Frontend dashboard main
     *
     * @param Request $request
     * @return json | view
     */
    public function clientDashboard(Request $request)
    {
        $client = auth('client')->user();
        $allOrders = $client->orders()->orderBy('created_at', 'DESC')->get();
        $orders = $allOrders;
        $openOrders = $client->orders()
            ->where('order_status', 'confirmed')
            ->orWhere('order_status', 'converted')
            ->orWhere('order_status', 'pending')
            ->orderBy('created_at', 'DESC')
            ->get();
        $cancelledOrders = $client->orders()->where('order_status', 'cancelled')->orderBy('created_at', "DESC")->get();

        if (strtolower($request->return_type) == 'json') {
            return response()->json([
                'client' => $client,
                'allOrders' => $allOrders,
                'openOrders' => $openOrders,
                'CancelledOrders' => $cancelledOrders,
            ]);
        }
        if ($request->view_location) {
            return view($this->template->template_location . '::' . $request->view_location, compact('client', 'allOrders', 'openOrders', 'cancelledOrders', 'orders'));
        }
        return view($this->template->template_location . '::modules.dashboard.dashboard', compact('client', 'allOrders', 'openOrders', 'cancelledOrders', 'orders'));
    }


    public function allOrders(Request $request)
    {
        $client = auth('client')->user();
        $orders = $client->orders()->orderBy('created_at', 'DESC')->get();
        if (strtolower($request->return_type) == 'json') {
            return response()->json([
                'client' => $client,
                'orders' => $orders
            ]);
        }
        if ($request->view_location) {
            return view($this->template->template_location . '::' . $request->view_location, compact('client', 'orders'));
        }
        return view($this->template->template_location . '::modules.dashboard.order', compact('client', 'orders'));
    }

    public function openOrders(Request $request)
    {
        $client = auth('client')->user();
        $orders = $client->orders()
            ->where('order_status', 'confirmed')
            ->orWhere('order_status', 'converted')
            ->orWhere('order_status', 'pending')
            ->orderBy('created_at', 'DESC')
            ->get();
        if (strtolower($request->return_type) == 'json') {
            return response()->json([
                'client' => $client,
                'orders' => $orders
            ]);
        }
        if ($request->view_location) {
            return view($this->template->template_location . '::' . $request->view_location, compact('client', 'orders'));
        }
        return view($this->template->template_location . '::modules.dashboard.order', compact('client', 'orders'));
    }

    public function cancelledOrders(Request $request)
    {
        $client = auth('client')->user();
        $orders = $client->orders()->where('order_status', 'cancelled')->orderBy('created_at', "DESC")->get();
        if (strtolower($request->return_type) == 'json') {
            return response()->json([
                'client' => $client,
                'orders' => $orders
            ]);
        }
        if ($request->view_location) {
            return view($this->template->template_location . '::' . $request->view_location, compact('client', 'orders'));
        }
        return view($this->template->template_location . '::modules.dashboard.order', compact('client', 'orders'));
    }


    public function generalSetting(Request $request)
    {
        if ($request->view_location) {
            return view($this->template->template_location . '::' . $request->view_location);
        }
        return view($this->template->template_location . '::modules.dashboard.sinc.general');
    }

    public function userLoginSetting(Request $request)
    {
        if ($request->view_location) {
            return view($this->template->template_location . '::' . $request->view_location);
        }
        return view($this->template->template_location . '::modules.dashboard.sinc.login_security');
    }

    public function userAddrSetting(Request $request)
    {
        $client = auth('client')->user();
        $address = $client->addresses;
        if ($request->view_location) {
            return view($this->template->template_location . '::' . $request->view_location, compact('address', 'client'));
        }
        return view($this->template->template_location . '::modules.dashboard.sinc.addr', compact('address', 'client'));
    }


    /**
     * Orders which are pending can only be cancelled
     * @param Order $order->id
     */
    public function orderCancelModal(Order $order)
    {
        return view($this->template->template_location . "::modules.dashboard.modal.cancelModal", compact('order'));
    }

    /**
     * Orders which are cancelled can only be sent to state pending
     * @param Order $order->id
     */
    public function orderAgainModal(Order $order)
    {
        return view($this->template->template_location . "::modules.dashboard.modal.order_again_modal", compact('order'));
    }

    public function returnOrderModal(Order $order)
    {
        return view($this->template->template_location . "::modules.dashboard.modal.return_order_modal", compact('order'));
    }


    public function addAddrModal()
    {
        return view($this->template->template_location . "::modules.dashboard.sinc.modal.addAddr");
    }

    public function updateAddrModal(Address $address)
    {

        return view($this->template->template_location . "::modules.dashboard.sinc.modal.editAddr", compact('address'));
    }


    public function updateClientInfo(Request $request)
    {
        $client  = auth('client')->user();
        $request->validate([
            'name' => 'required',
            'email' => [
                'required',
                'email',
                Rule::unique('clients')->ignore($client->id)
            ],
        ], [
            'name.required' => "Name is required.",
            'email.required' => 'Email is required',
            'email.email' => 'Email is not in valid format',
            'email.unique' => 'Email is already taken',
        ]);
        $names = explode(' ', $request->name);
        $fname = $names[0];
        $mname = null;
        $lname = null;
        if (count($names) == 2) {
            $lname = $names[1];
        }
        if (count($names) == 3) {
            $mname = $names[1];
            $lname = $names[2];
        }
        $client->update([
            'fname' => $fname,
            'mname' => $mname,
            'lname' => $lname,
            'email' => $request->email
        ]);
        return $this->generalSetting($request);
    }


    public function updateClientPassword(Request $request)
    {
        if ((!Hash::check($request->current_pw, auth('client')->user()->password))) {
            return response(['errors' => ['current_pw' => ' Current Password doesn\'t match!']], 422);
        }
        $request->validate([
            'current_pw' => 'required',
            'password' => 'required|min:6',
            're_pw' => 'required|same:password'
        ], [
            'current_pw.required' => "Current Password is required",
            'password.required' => "Password is required",
            'password.min' => 'Password must at least be 6 digits',
            're_pw.required' => 'Password confirmation is required',
            're_pw.same' => 'Password confirmation does not match'
        ]);

        $client = auth('client')->user();
        if (Hash::check($request->current_pw, $client->password)) {
            $client->update([
                'password' => Hash::make($request->password),
            ]);
        } else {
            return response(['errors' => ['current_pw' => 'Current password incorrect']], 422);
        }
    }


    public function storeClientAddress(Request $request)
    {
        $request->validate([
            'add1' => 'required'
        ], [
            'add1.required' => 'Basic address is reuqired'
        ]);
        auth('client')->user()->addresses()->create([
            'first_name' => $request->fname,
            'last_name' => $request->lname,
            'add1' => $request->add1,
            'add2' => $request->add2,
            'city' => $request->city,
            'state' => $request->state,
            'zip' => $request->zip,
            'country' => $request->country,
        ]);
        return $this->userAddrSetting($request);
    }

    public function updateClientAddress(Request $request, Address $address)
    {
        $request->validate([
            'add1' => 'required'
        ], [
            'add1.required' => 'Basic address is reuqired'
        ]);
        $address->update([
            'first_name' => $request->fname,
            'last_name' => $request->lname,
            'add1' => $request->add1,
            'add2' => $request->add2,
            'city' => $request->city,
            'state' => $request->state,
            'zip' => $request->zip,
            'country' => $request->country,
        ]);
        return $this->userAddrSetting($request);
    }


    public function makeAddressDefault(Request $request, Address $address)
    {
        $defaultaddress = auth('client')->user()->addresses()->where('is_default', 1)->first();
        if ($defaultaddress) {
            $defaultaddress->update(['is_default' => 0]);
        }
        $address->update([
            'is_default' => 1
        ]);
        return $this->userAddrSetting($request);
        // return response(['message' => 'address set as defualt', 'address' => $address], 200);
    }

    public function deleteClientAddress(Request $request, Address $address)
    {
        $address->update(['is_deleted' => 1]);
        return $this->userAddrSetting($request);
        // return response(['message' => 'address deleted', 'address' => $address], 200);
    }


    public function sendMessageModal(Request $request, Order $order)
    {
        $client = auth('client')->user();
        $messages = $order->messages()->orderBy('created_at', 'DESC')->get();
        return view($this->template->template_location . "::modules.dashboard.modal.addMessageModal", compact('messages', 'order', 'client'));
    }


    public function writeProductReviewPage(Request $request, Product $product)
    {
        if ($request->view_location) {
            return view($this->template->template_location . '::' . $request->view_location, compact('product'));
        }
        return view($this->template->template_location . "::pages.write-product-review", ['product' => $product]);
    }

    public function writeProductReviewPageSingle(Request $request, Product $product)
    {
        $vendorTemplate = VendorTemplate::where(['id' => getTemplateId(), 'is_deleted' => 0])->first();
        $menus = FrontendMenu::where('parent_id', NULL)
            ->where('is_deleted', 0)
            ->where('vendor_template_id', $vendorTemplate->id)
            ->where('is_active', 1)->orderBy('seq_no', 'ASC')
            ->where('menu_location', 'header')->get();
        $footerMenus = FrontendMenu::where(['parent_id' => NULL, 'is_deleted' => 0, 'vendor_template_id' => $vendorTemplate->id, 'menu_location' => 'footer'])->orderBy('seq_no', 'ASC')->get();

        return view($vendorTemplate->template_location . '::pages.review.single_page_review', compact('product', 'menus', 'vendorTemplate', 'footerMenus'));
    }

    public function postProductReview(Request $request, Product $product)
    {
        $request->validate([
            'comment' => 'required'
        ], [
            'comment.required' => 'Cannot Post empty review!'
        ]);
        if ($request->review_stars) {
            $rating = $product->ratings()->where(['rater_table_name' => 'clients', 'rater_table_id' => auth('client')->user()->id])->first();
            if ($rating) {
                $rating->update([
                    'stars' => $request->review_stars
                ]);
            } else {

                $product->ratings()->create([
                    'rater_table_name' => 'clients',
                    'rater_table_id' => auth('client')->user()->id,
                    'stars' => $request->review_stars
                ]);
            }
        }
        $review = $product->reviews()->where(['reviewer_table_name' => 'clients', 'reviewer_table_id' => auth('client')->user()->id, 'is_deleted' => 0])->first();
        if ($review) {
            $review->update([
                'review' => $request->comment,
                'headline' => $request->headline ? : $review->headline,
            ]);
        } else {
            $product->reviews()->create([
                'reviewer_table_name' => 'clients',
                'reviewer_table_id' => auth('client')->user()->id,
                'review' => $request->comment,
                'headline' => $request->headline ? : '',
            ]);
        }
    }


    public function markReviewHelpful(Request $request, Review $review)
    {
        $helpful = Helpful::where('review_id', $review->id)->where('client_id', $request->client_id)->first();
        if (!$helpful) {
            Helpful::create([
                'review_id' => $review->id,
                'client_id' => $request->client_id,
            ]);
        }
        return response(['message' => 'Marked as helpful'], 200);
    }


    public function getLatestProduct(Request $request)
    {
        $products = $this->productQuery()->orderBy('created_at', 'DESC')->limit(6)->get();
        return response()->json(['latest_products' => $products]);
    }

    public function getProductsClient(Request $request)
    {
        $products = Product::where(['is_deleted' => 0, 'state' => 'publish', 'vendor_id' => $this->vendor->id])->with("inventories")->orderBy('created_at', 'DESC');

        if($request->product_name){
            $products = $products->where('name', 'like', '%' . $request->product_name . "%");
        }

        $products = $products->get();

        return response()->json(['bestselling' => $products]);
    }
}
