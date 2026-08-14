<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Offer;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Systha\Jwellery\Domains\Shared\Models\StaticContent;
use Systha\Jwellery\Domains\Shared\Models\FrontendMenu;
use Systha\Jwellery\Domains\Shared\Models\VendorLocation;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\systhaecommerce\Lib\Filter\ProductFilter;
use Systha\Jwellery\Domains\Shared\Models\VendorMenuComponent;

class ApiStullerFrontendController extends Controller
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
        if(strpos($h, 'www.') !== false){
            $indexof = strpos($h, 'www.')+4;
            $host = substr($h, $indexof, strlen($h)-1);
        }
        $temp = VendorTemplate::where('host', $host)->where('is_active', 1)->where('is_deleted', 0)->first();
        // $temp = VendorTemplate::where('host', request()->getHttpHost())->where('is_active', 1)->first();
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
        // dd($menu);
        $menu = FrontendMenu::find($request->menu_id);
        $vendorTemplate = $this->template;
        $offers = $vendorTemplate->offers;
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->get();
        return view($vendorTemplate->template_location . '::pages.category', compact('menus', 'vendorTemplate', 'offers', 'menu'));
    }


    public function subCategory(Request $request)
    {
        $menu = FrontendMenu::find($request->menu_id);
        if (!$menu) {
            abort(404);
        }
        $vendorTemplate = $this->template;
        $offers = $vendorTemplate->offers;
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->get();
        return view($vendorTemplate->template_location . '::pages.sub-category', compact('menus', 'vendorTemplate', 'offers', 'menu'));
    }

    public function diamonds(Request $request)
    {
        $menu = FrontendMenu::find($request->menu_id);
        if (!$menu) {
            abort(404);
        }
        $vendorTemplate = $this->template;
        $offers = $vendorTemplate->offers;
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->get();
        return view($vendorTemplate->template_location . '::pages.diamonds', compact('menus', 'vendorTemplate', 'offers', 'menu'));
    }


    public function gemStones(Request $request)
    {
        $menu = FrontendMenu::find($request->menu_id);
        if (!$menu) {
            abort(404);
        }
        $vendorTemplate = $this->template;
        $offers = $vendorTemplate->offers;
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->get();
        return view($vendorTemplate->template_location . '::pages.gemstones', compact('menus', 'vendorTemplate', 'offers', 'menu'));
    }


    public function gemStoneTypeView(Request $request)
    {
         $menu = FrontendMenu::find($request->menu_id);
        if (!$menu) {
            abort(404);
        }
        $gemtype = $request->gem_type;
        $vendorTemplate = $this->template;
        $offers = $vendorTemplate->offers;
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->get();
        return view($vendorTemplate->template_location . '::pages.gem-view', compact('menus', 'vendorTemplate', 'offers', 'menu', 'gemtype'));
    }

    public function productView(Request $request)
    {
        // needs product
        $productId = $request->product_id;
        $menu = FrontendMenu::find($request->menu_id);
        if (!$menu) {
            abort(404);
        }
        $vendorTemplate = $this->template;
        $offers = $vendorTemplate->offers;
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->get();
        return view($vendorTemplate->template_location . '::pages.product-view', compact('menus', 'vendorTemplate', 'offers', 'menu','productId'));
    }

    public function gemDetailView(Request $request)
    {
        $menu = FrontendMenu::find($request->menu_id);
        if (!$menu) {
            abort(404);
        }
        $vendorTemplate = $this->template;
        $offers = $vendorTemplate->offers;
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->get();
        $serialNo = $request->serial_no;
        $gemtype = $request->gemtype;
        return view($vendorTemplate->template_location . '::pages.gemstone-details', compact('menus', 'vendorTemplate', 'offers', 'menu', 'serialNo', 'gemtype'));
    }


     public function productDetail(Request $request)
    {
        $products = json_decode($request->response, true);
        $menu = FrontendMenu::find($request->menu_id);
        return view($this->template->template_location . '::modules.product-detail-page', compact('menu', 'products'));
    }

     public function registerPage(Request $request)
    {
        $register = 'Stuller Client Account Registration';
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $this->template->id)->where('is_active', 1)->get();
        return view($this->template->template_location."::pages.register", compact('register', 'menus'));
    }


    public function gemCategoryDetailView(Request $request)
    {
        dd($request->all());
        // return view($this->template->template_location."::pages.gemstone-detail", 'menus');
    }



    public function exploreDiamonds(Request $request)
    {
        $size = $request->dia;
        $type = $request->type;
        $menu = FrontendMenu::find($request->menu_id);
        if (!$menu) {
            abort(404);
        }
        $vendorTemplate = $this->template;
        $offers = $vendorTemplate->offers;
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->get();
        return view($vendorTemplate->template_location . '::pages.explore-diamond', compact('menus', 'vendorTemplate', 'offers', 'menu','size', 'type'));
    }


    public function diamondDetail(Request $request)
    {
        $menu = FrontendMenu::find($request->menu_id);
        if (!$menu) {
            abort(404);
        }
        $vendorTemplate = $this->template;
        $offers = $vendorTemplate->offers;
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->get();
        $serialNo = $request->serial_no;
        $gemtype = $request->gemtype;
        return view($vendorTemplate->template_location . '::pages.diamond-detail', compact('menus', 'vendorTemplate', 'offers', 'menu', 'serialNo', 'gemtype'));
    }


    public function jewelryCategoryPage(Request $request)
    {
        $menu = FrontendMenu::find($request->menu_id);
        $vendorTemplate = $this->template;
        $offers = $vendorTemplate->offers;
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->get();
        return view($vendorTemplate->template_location . '::pages.jewelry-category', compact('menus', 'vendorTemplate', 'offers', 'menu'));
    }


    public function jewelryProductsPage(Request $request)
    {
        $menu = FrontendMenu::find($request->menu_id);
        if (!$menu) {
            abort(404);
        }
        $vendorTemplate = $this->template;
        $offers = $vendorTemplate->offers;
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->get();
        return view($vendorTemplate->template_location . '::pages.jewelry-page', compact('menus', 'vendorTemplate', 'offers', 'menu'));
    }


    public function jewelrySubCategoryPage(Request $request)
    {
        $menu = FrontendMenu::find($request->menu_id);
        if (!$menu) {
            abort(404);
        }
        $vendorTemplate = $this->template;
        $offers = $vendorTemplate->offers;
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->get();
        return view($vendorTemplate->template_location . '::pages.jewelry-sub-category', compact('menus', 'vendorTemplate', 'offers', 'menu'));
    }

    public function allProductsPage(Request $request)
    {
        $menu = FrontendMenu::where(['vendor_template_id' => $this->template->id, 'is_deleted' => 0, 'menu_code' => 'products'])->first();
        // $menu = FrontendMenu::find($request->menu_id);
        if (!$menu) {
            abort(404);
        }
        $vendorTemplate = $this->template;
        $offers = $vendorTemplate->offers;
        $menus = FrontendMenu::where('parent_id', NULL)->where('is_deleted', 0)->where('vendor_template_id', $vendorTemplate->id)->where('is_active', 1)->get();
        return view($vendorTemplate->template_location . '::pages.all-products', compact('menus', 'vendorTemplate', 'offers', 'menu'));
    }


}
