<?php

use Illuminate\Support\Facades\Route;

use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Cart\CartApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Cart\CartCheckoutApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Cart\CartGlobalApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Cart\CartGlobalCheckoutApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Cart\CartPosApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Cart\CartStoreApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\CartTax\CartTaxApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Category\CategoryApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Chat\ChatApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Deals\DealsApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\DefaultCompany\DefaultCompanyApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\File\FileApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Order\GlobalOrderViewApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Order\OrderReturnApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Order\OrderShippingApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Order\OrderViewApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Order\OrdersApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Order\OrdersUpdateApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos\PosCartApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos\PosCartCheckoutApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos\PosCategoryApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos\PosClientApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos\PosContactApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos\PosDenominationApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos\PosOrderApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos\PosPrintEmailApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos\PosProductApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos\PosReturnApprovedApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos\PosReturnRequestApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos\PosVendorApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Product\ProductApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Refund\RefundApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Review\ReviewApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Shipping\ShippingOrderApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Vendor\VendorProductApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Vendor\VendorViewApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\VendorStore\VendorStoreApiController;

Route::group([
        'middleware' => ['api'],
        'prefix' => 'api/v2',
    // 'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Cart'
    ], function(){
        // Route::get('/pos-cart/fetch/{client_id}', [CartApiController::class,'fetch');

        Route::post('/cart-create', [CartApiController::class,'cartCreate']);
        
        Route::post('/carts', [CartApiController::class,'cartList']);

        // Route::post('/cart-list/fetch', [CartApiController::class,'cartLists']);

        Route::post('/cart-item-qty-update', [CartApiController::class,'qtyUpdate']);
        Route::post('/cart-item-delete', [CartApiController::class,'itemDelete']);

        Route::get('/pos-cart/fetch/{cart_id}', [CartApiController::class,'fetch']);
        Route::get('/pos-cart/getcart/{cart_id}', [CartApiController::class,'getCart']);
        Route::get('/pos-cart/payment-gateway/{vendor_id}', [CartApiController::class,'paymentGateway']);

        Route::post('/pos-cart/new', [CartApiController::class,'cartCreate']);
        Route::post('/pos-cart/remove', [CartApiController::class,'removeItem']);
        Route::post('/pos-cart/checkout', [CartApiController::class,'checkout']);
        Route::post('/pos-cart/tips', [CartApiController::class,'tips']);
        Route::post('/pos-cart/checkout-cart', [CartApiController::class,'checkoutCart']);
        // Route::post('/pos-cart/checkout-cart-continue', [CartApiController::class,'checkoutByCardContinue']);
        Route::post('/pos-cart/payment-detail', [CartApiController::class,'checkoutByCardCapture']);
        Route::post('/pos-cart/draft-orders', [CartApiController::class,'draftOrders']);
        
        Route::post('/add-to-cart', [CartStoreApiController::class,'addToCart']);
        // Route::post('/carts', [CartStoreApiController::class,'carts']);
        Route::post('/carts-checkout', [CartCheckoutApiController::class,'storeOrder'])->middleware('cleanMasked');
        Route::post('/carts-item-delete', [CartStoreApiController::class,'cartItemRemove']);

    });



Route::group([
        'middleware' => ['api'],
        'prefix' => 'api/v2/pos',
    ], function(){
        
        Route::post('/add-to-cart', [CartPosApiController::class,'addToCart']);
        Route::post('/carts', [CartPosApiController::class,'getPosCarts']);
        Route::post('/cart-item-delete', [CartPosApiController::class,'posCartItemDelete']);

    });



Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2'
], function () {
    Route::get('/categories', [CategoryApiController::class,'list']);
    Route::get('/categories-all', [CategoryApiController::class,'categorieAll']);
    Route::get('/category/{id}', [CategoryApiController::class,'find']);
    Route::get('/category-products/{id}', [CategoryApiController::class,'categoryProducts']);
    Route::get('/global/category/products/{id}', [CategoryApiController::class,'globalCategoryProducts']);
});


Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2',
    // 'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Chat'
], function () {
    Route::post('/chat-messages', [ChatApiController::class,'messages']);
    Route::post('/chat/archive', [ChatApiController::class,'archive']);

    Route::post('/conversation/archive', [ChatApiController::class,'conversationArchive']);
    // chat-list
    Route::post('/chat/members', [ChatApiController::class,'members']);
      // timezone
    Route::get('timezone/{tzgap}', [ChatApiController::class,'timezone']);
});


Route::group([
        'middleware' => 'api',
        'prefix' => 'api/v2/client',
    ], function(){
        Route::post('update-pos-location', [PosClientApiController::class,'updateDeviceLocation']);
        Route::post('update-pos-reader', [PosClientApiController::class,'updateDeviceReader']);
        Route::post('update-reader', [PosClientApiController::class,'updateDeviceReader']);


        Route::get('pos-delivery/{vendorId}', [PosClientApiController::class,'posDeliveryClient']);
        // Route::post('list', 'ClientShowApiController@clientList');
    });


Route::group([
        'middleware' => ['api'], 
        'prefix' => 'api/v2'
    ], function () {

        Route::post('deals', [DealsApiController::class,'deals']);

});

Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2'], function(){
    Route::get('default-company/icon/{file_name}', [DefaultCompanyApiController::class,'icon']);
    Route::get('default-company', [DefaultCompanyApiController::class,'info']);
    Route::get('default-company/logo', [DefaultCompanyApiController::class,'logo']);


    Route::post('default-data', [DefaultCompanyApiController::class,'default']);
    Route::post('default-test', [DefaultCompanyApiController::class,'defaultTest']);
    Route::post('default-global', [DefaultCompanyApiController::class,'defaultGlobal']);
    Route::get('default-data-vendor', [DefaultCompanyApiController::class,'defaultDataVendor']);
    Route::post('default-data-vendor', [DefaultCompanyApiController::class,'defaultDataVendor']);
    Route::post('everythingnepali-default-vendor', [DefaultCompanyApiController::class,'defaultDataVendor']);
});


Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2/pos',
], function(){
    Route::post('/vendor-categories', [PosCategoryApiController::class,'posVendorCategories']);
    Route::get('/category-products/{category_id}', [PosCategoryApiController::class,'posCategoryProducts']);
    Route::post('vendor-clients', [PosVendorApiController::class,'vendorClientList']);

    Route::post('cart-checkout', [PosCartCheckoutApiController::class,'posCartCheckout']);


    Route::post('order/update-status', [OrdersUpdateApiController::class,'updateStatus']);

    // save pos checkout with card
    // Route::post('/card/payment-detail', 'CartPosApiController@checkoutByCardCapture');
    Route::post('/card-payment-detail', [PosCartCheckoutApiController::class,'posCheckoutByCard']);
    Route::post('/inventory-search', [PosProductApiController::class,'searchInventory']);

    Route::post('/print-email', [PosPrintEmailApiController::class,'posPrintEmail']);

    // Route::get('order/fetch', 'OrdersApiController@orders');
    // Route::get('order/fetch/order-single', 'OrdersApiController@orderSingle');
    // Route::get('order/fetch/all', 'OrdersApiController@ordersAll');
    // Route::get('order/fetch/view/all', 'OrdersApiController@ordersViewAll');
    // Route::post('order/detail', 'OrdersApiController@findOrder');
    // Route::post('order/detail/email-receipt', 'OrdersApiController@orderEmailReceipt');
    // Route::post('order-list', 'OrdersApiController@orderList');
    // // Route::post('order-list-client', 'OrdersApiController@orderListClient');
    // Route::get('order/vendor/{vendor_id}', 'OrdersShowApiController@vendorOrders');

    // Route::post('/orders-with-status','OrdersShowApiController@orders');
    // Route::get('/order/single/{order_id}/{vendor_id}','OrdersShowApiController@findOrder');
    
    // Route::get('order/client/{client_id}', 'OrdersShowApiController@clientOrders');
    

    //for pos
    // Route::post('/order/update-status', 'OrdersPosUpdateApiController@updateStatus');
    // Route::post('/order/assign-delivery-staff', 'OrdersPosUpdateApiController@assignDeliveryStaff');
    Route::post('/orders', [PosOrderApiController::class,'orderList']);
    Route::post('/products', [PosProductApiController::class,'products']);
    Route::get('/product/inventory/{id}', [PosProductApiController::class,'inventoryDetail']);

    Route::post('/staff-cashout', [PosDenominationApiController::class,'posStaffCashout']);
    Route::post('/check/phone', [PosClientApiController::class,'posCheckPhone'])->middleware('cleanMasked');
    Route::post('/check/email', [PosClientApiController::class,'posCheckEmail'])->middleware('cleanMasked');
    // Route::post('/check/email', [PosClientApiController::class,'posCheckEmail'])->middleware('cleanMasked');
    
    Route::post('/daily-denomination', [PosDenominationApiController::class,'posDailyDenomination']);
    Route::post('/denomination-list', [PosDenominationApiController::class,'posDailyDenominationList']);
    Route::post('/denomination-close', [PosDenominationApiController::class,'posDailyDenominationClose']);

    Route::post('/return-request', [PosReturnRequestApiController::class,'posReturnRequest']);
    Route::post('/return-approved', [PosReturnApprovedApiController::class,'posReturnApproved']);
    Route::post('/order/detail', [PosOrderApiController::class,'posOrderDetail']);


    Route::post('/cart-hold', [PosCartApiController::class,'posCartHold']);
    Route::post('/cart-hold-list', [PosCartApiController::class,'posCartHoldList']);
    Route::post('/cart-holding-checkout', [PosCartApiController::class,'posCartHoldingCheckout']);

    Route::post('/vendor-coupon', [PosVendorApiController::class,'vendorCoupons']);
    Route::post('/coupon-apply', [PosVendorApiController::class,'couponApply']);
    Route::post('/coupon-remove', [PosVendorApiController::class,'couponRemove']);

    Route::post('/daily-summary', [PosVendorApiController::class,'dailySummary']);
    // Route::post('/-cashout', [PosDenominationApiController::class,'posStaffCashout']);

});



Route::group([
    'middleware' => ['api'], 
    'prefix' => 'api/v2', 
    // 'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\File'
    ], function(){
    // Route::post('store-image',[FileApiController::class,'upload']);
    Route::get('icon/{iconname}',[FileApiController::class,'imageIcon']);
    Route::get('image-show/{imagename}',[FileApiController::class,'imageShow']);
    Route::post('store/image',[FileApiController::class,'imageUpload']);
    Route::post('file/delete',[FileApiController::class,'delete']);
    Route::get('avatar/{imagename}',[FileApiController::class,'avatar']);
    Route::get('isw',[FileApiController::class,'fetchImage']);
    Route::get('noimage',[FileApiController::class,'noimage']);
});

Route::group(['middleware' => ['api'], 
    'prefix' => 'api/v2', 
    'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\FoodMenuItem'], function(){
    Route::post('menuitem/create', 'FoodItemApiController@createMenuItem');
    Route::post('menuitem/create/only', 'FoodItemApiController@createMenuItemOnly');

    Route::post('menuitem/delete', 'FoodItemApiController@menuItemDelete');

    Route::post('menuitem/groupdelete', 'FoodItemApiController@varientGroupDelete');
    
    Route::post('menuitem/variantitem/create', 'FoodItemApiController@createVariantItem');
    Route::post('menuitem/variantitem/delete', 'FoodItemApiController@variantDelete');
    
    Route::get('menuitem/icon/{file_name}', 'FoodItemApiController@icon');
    Route::get('menuitem/{item_id}', 'FoodItemApiController@find');
    Route::get('food-menu-item/{item_id}', 'FoodItemApiController@findItem');
    Route::post('menuitems', 'FoodItemApiController@getItems');
    Route::get('menuitem/toggle-active/{item_id}', 'FoodItemApiController@toggleActive');
    Route::post('menuitem/update-image', 'FoodItemApiController@updateImage');

    Route::post('menuitem/variant/create', 'FoodItemApiController@createVariant');
});


Route::group(['middleware' => ['api'], 
    'prefix' => 'api/v2', 
    'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\FoodMenu'], function(){
    Route::get('menu/icon/{file_name}', 'FoodMenuApiController@icon');
    Route::get('menu/vendor/{vendor}', 'FoodMenuApiController@vendorMenus');
    Route::get('menu/categories', 'FoodMenuApiController@categories');

    Route::get('menu/items/{menu_id}', 'FoodMenuApiController@menuItems');

    Route::post('menu/create','FoodMenuApiController@createMenu');
    Route::post('menu/delete','FoodMenuApiController@menuDelete');

    Route::post('menu/change_state','FoodMenuApiController@changeState');

    Route::post('menu/image/upload', 'FoodMenuApiController@uploadImage');
    Route::get('menu/categories/{menu_id}', 'FoodMenuApiController@menuCategories');
});

Route::group([
        'middleware' => ['api'],
        'prefix' => 'api/v2/global',
    ], function(){
        Route::post('/add-to-cart', [CartGlobalApiController::class,'addToCart']);
        Route::post('/carts', [CartGlobalApiController::class,'carts']);
        Route::post('/vendor-carts', [CartGlobalApiController::class,'vendorCarts']);
        Route::post('/carts-checkout', [CartGlobalCheckoutApiController::class,'storeOrder']);
        Route::post('/carts-item-delete', [CartGlobalApiController::class,'cartItemRemove']);

    });



Route::group([
        'middleware' => ['api'],
        'prefix' => 'api/v2/global',
    ], function(){
        Route::post('/orders', [GlobalOrderViewApiController::class,'orders']);
    });



Route::group(['middleware' => ['api'], 
    'prefix' => 'api/v2/location-bookings', 
    'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\LocationBooking'], function(){
        Route::get('/all','LocationBookingShowController@all');
        Route::post('/booked','LocationBookingShowController@booked');
        Route::post('/book-spot','LocationBookingShowController@bookSpot');
        Route::post('/booking-spot-find','LocationBookingShowController@findLocationBooking');
});

Route::group(['middleware' => 'api', 'prefix' => 'api/v2', 'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Lookup'], function(){
    Route::get('lookup/food-types', 'LookupApiController@foodTypes');
    Route::post('lookup/food-category', 'LookupApiController@foodCategory');
    Route::get('lookup/tax-codes', 'LookupApiController@taxCodes');

    Route::get('lookup/food-menu-item-category', 'LookupApiController@foodMenuItemCategory');
});

Route::group([
        'middleware' => ['api'],
        'prefix' => 'api/v2',
        'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Message'
    ], function(){
        Route::get('/messages/list/{vendor_id}', 'MessageApiController@messages');
        Route::get('/messages/conversation', 'MessageApiController@conversation');
        Route::post('/messages/create', 'MessageApiController@messageCreate');
        Route::get('/messages/count/{vendor_id}', 'MessageApiController@messageCount');
    });



Route::group([
    'middleware' => 'api', 
    'prefix' => 'api/v2', 
], function(){
    Route::post('order/update-type', [OrdersApiController::class,'updateType']);
    Route::post('order/update-status', [OrdersApiController::class,'updateStatus']);
    Route::get('order/fetch', [OrdersApiController::class,'orders']);
    Route::get('order/fetch/order-single', [OrdersApiController::class,'orderSingle']);
    Route::post('order/fetch/all', [OrdersApiController::class,'ordersAll']);
    Route::post('order/fetch/clients', [OrdersApiController::class,'ordersClients']);
    Route::get('order/fetch/view/all', [OrdersApiController::class,'ordersViewAll']);
    Route::post('order/detail', [OrdersApiController::class,'findOrder']);
    Route::post('order/detail/email-receipt', [OrdersApiController::class,'orderEmailReceipt']);
    Route::get('order/item/{id}', [OrdersApiController::class,'orderItemFind']);

    Route::post('order/item/confirm', [OrdersUpdateApiController::class,'orderItemConfirmed']);
    
    Route::post('order/shipping', [OrderShippingApiController::class,'ship']);
    Route::post('order/shipping/track', [OrderShippingApiController::class,'shppingOrderItem']);

    Route::post('/order-list', [OrderViewApiController::class,'orderList']);
    Route::post('/order-vendor-list', [OrderViewApiController::class,'orderVendorList']);
    Route::get('/orders/{id}', [OrderViewApiController::class,'orderDetail']);

    Route::post('/order/return/request', [OrderReturnApiController::class,'orderReturnRequest']);
    Route::post('/order-search', [OrderViewApiController::class,'orderSearch']);

});

Route::group([
        'middleware' => 'api',
        'prefix' => 'api/v2/contact',
    ], function(){
        Route::post('update-pos-location', [PosContactApiController::class,'updateDeviceLocation']);
        Route::post('update-pos-reader', [PosContactApiController::class,'updateDeviceReader']);
        Route::post('update-reader', [PosContactApiController::class,'updateDeviceReader']);


        Route::get('pos-delivery/{vendorId}', [PosContactApiController::class,'posDeliveryClient']);
        // Route::post('list', 'ClientShowApiController@clientList');
    });


Route::group([
    'middleware' => 'api',
    'prefix' => 'api/v2',
], function(){
    Route::get('product/{product}', [ProductApiController::class,'product']);
    Route::post('product/arrival-list', [ProductApiController::class,'arrivalList']);
    Route::get('product-inventories/{product}', [ProductApiController::class,'productInventories']);
    
    Route::get('products', [ProductApiController::class,'products']);
    Route::post('product-search', [ProductApiController::class,'productSearch']);

    Route::get('product/inventory/{inventoryId}', [ProductApiController::class,'inventory']);
    Route::post('product/inventory/filter',[ProductApiController::class,'filterInventory']);
    Route::post('product/inventory/check', [ProductApiController::class,'inventoryCheck']);

});


Route::group([
        'middleware' => ['api'],
        'prefix' => 'api/v2',
        'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Profile'
    ], function(){

        Route::post('update/profile', 'ProfileApiController@updateProfile');
        Route::get('truck/profile/{profileId}', 'ProfileApiController@truckProfile');
    });



Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2/refund',
], function(){
    Route::post('request', [RefundApiController::class,'request']);
    Route::post('fetch-return-request', [RefundApiController::class,'fetchReturnRequest']);
    Route::post('approve', [RefundApiController::class,'approve']);
});


Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2',
    'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Report'
], function(){
    Route::get('report/{vendor}/{type}', 'ReportApiController@getReport');
    
    Route::post('report/create', 'ReportApiController@reportCreate');
    Route::post('report/resend', 'ReportApiController@resendReport');
});



Route::group([
        'prefix' => '/api/v2',
        'middleware' => ['api'],
        'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Auth'], function () {

        Route::post('/password-reset-link','PasswordResetApiController@sendResetLinkEmail');
        // Route::post('/resetPassword', 'PasswordResetApiController@reset')->name('vendor.resetPassword');  
});
Route::group(['prefix' => '/contact','middleware' => ['web'],'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Contact'], function () {
        // Route::get('/resetPassword/{user}', 'PasswordResetApiController@verify')->name('vendor.verifyReset');
});


Route::group([
        'middleware' => ['api'],
        'prefix' => 'api/v2',
    ], function(){
        Route::post('review/create', [ReviewApiController::class,'create']);
    });



Route::group([
        'middleware' => ['api'],
        'prefix' => 'api/v2',
        'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Setting'
    ], function(){
        Route::post('profile/update', 'SettingApiController@profileUpdate');
    });



Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2',
], function(){
    Route::post('shipping-estimate', [ShippingOrderApiController::class,'shippingEstimate']);
    Route::post('shipping-generate-label', [ShippingOrderApiController::class,'shippingGenerateLabel']);
    Route::post('shipping-detail', [ShippingOrderApiController::class,'shippingDetail']);
});



Route::group(['middleware' => 'api', 'prefix' => 'api/v2', 'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\StaticPage'], function(){
    Route::post('/static-content', 'StaticPageApiController@page');
});

Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2',
], function(){
    Route::post('/carts-tax-update', [CartTaxApiController::class,'cartTaxUpdate']);
});



Route::group(['middleware' => ['api'], 'prefix' => 'api/v2', 'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Validation'], function(){
    Route::post('check/email','ValidationApiController@validateEmail');
});

Route::group([
        'middleware' => ['api'], 
        'prefix' => 'api/v2'
    ], function () {

        Route::post('vendor-products', [VendorProductApiController::class,'products']);
        Route::post('vendor-categories', [VendorProductApiController::class,'categories']);
        Route::post('vendor-categories-all', [VendorProductApiController::class,'categorieAll']);
        Route::post('vendor-category-products', [VendorProductApiController::class,'categoryProducts']);
        Route::post('vendor-product-search', [VendorProductApiController::class,'productSearch']);

});

Route::group(['middleware' => ['api'], 'prefix' => 'api/v2', 'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Vendor'], function(){
    Route::get('vendors', 'VendorApiController@all');
    Route::get('vendors/with-neighbourhood', 'VendorApiController@withNeighbourhoods');
    Route::get('vendors/with-locations', 'VendorApiController@withLocations');
    
    Route::get('vendors/with-zip', 'VendorApiController@withZip');

    Route::get('vendor/icon/{file_name}', 'VendorApiController@icon');
    Route::get('vendor/info', 'VendorApiController@info');
    Route::get('vendor/{vendor}', 'VendorApiController@find');
    
    Route::get('vendor/locations/{vendor}', 'VendorApiController@vendorLocations');
    
    Route::get('vendor/menus/{vendor}', 'VendorApiController@vendorMenus');
    Route::get('vendor/menus-published/{vendor}', 'VendorApiController@vendorMenuPublished');

    Route::post('vendor/menu/delete', 'VendorApiController@vendorMenuDelete');

    
    Route::get('vendor/location-bookings/all', 'VendorLocationApiController@locationBookings');
    Route::post('vendor/location-booked', 'VendorLocationApiController@locationBooked');
    Route::post('vendor/book-spot','VendorLocationApiController@bookSpot');
    
    Route::post('vendor/location-create', 'VendorApiController@locationCreate');
    
    Route::post('vendor/location/find', 'VendorApiController@findLocation');
    Route::post('vendor/location-delete', 'VendorApiController@locationDelete');

    Route::post('vendor/update', 'VendorApiController@vendorUpdate');
    Route::post('vendor/update-profile', 'VendorApiController@vendorProfile');



    Route::get('vendor/schedules/{vendor}', 'VendorApiController@vendorSchedules');
    Route::post('vendor/schedule-update', 'VendorApiController@scheduleUpdate');

    Route::post('vendor/menu/create', 'VendorApiController@menuCreate');
    Route::post('vendor/menu/create-menu-items', 'VendorApiController@menuCreateItems');
    Route::post('vendor/menus', 'VendorApiController@updateMenus');
    Route::post('vendor/menu/items', 'VendorApiController@menuItems');

    Route::post('vendor/document/create', 'VendorApiController@documentCreate');

    //attachments
    Route::post('vendor/getdocuments', 'VendorApiController@getDocuments');
    Route::post('vendor/file/delete', 'VendorApiController@fileDelete');
    Route::get('vendor/file/download/{file_name}', 'VendorApiController@fileDownload');
    Route::post('vendor/contracts', 'VendorApiController@getContracts');
    Route::get('vendor/contract/{contract_id}', 'VendorApiController@vendorContract');
    Route::get('vendor/taxcheck/{vendor_id}', 'VendorApiController@checkTax');

    Route::get('vendor/commissions/{vendor_id}', 'VendorApiController@commissions');
    Route::get('vendor/commission-reports/{vendor_id}', 'VendorApiController@commissionReports');
    Route::post('vendor/commission/create', 'VendorApiController@commissionCreate');
    Route::post('vendor/commission/delete', 'VendorApiController@commissionDelete');

    Route::post('vendor/commission/pay', 'VendorApiController@commissionPay');
    Route::get('vendor/location/{location_id}', 'VendorApiController@location');

    Route::get('vendor/gateways/{vendor_id}', 'VendorApiController@paymentGatewayList');
    Route::post('vendor/payment-gateway', 'VendorApiController@paymentGateway');
    Route::post('vendor/payment-gateway-fetch', 'VendorApiController@paymentGatewayFetch');
    Route::post('vendor/gateway-delete', 'VendorApiController@paymentGatewayDelete');

    Route::post('vendor/update-password', 'VendorApiController@passwordUpdate');
    Route::post('vendor/update-tax', 'VendorApiController@updateTax');
    Route::get('vendor/get-tax/{vendor_id}', 'VendorApiController@getVendorTaxes');
    Route::post('vendor/tax-delete', 'VendorApiController@deleteTax');

    Route::get('vendor/lookup/types', 'VendorApiController@vendorTypes');

    Route::post('vendor-staffs', [VendorViewApiController::class,"vendorStaffs"]);
    // Route::post('vendor/client/list', 'VendorViewApiController@vendorClients');


    // Route::get('vendor/config/{vendor_id}', 'VendorApiController@vendorConfig');

});

Route::group([
    'middleware' => ['api'], 
    'prefix' => 'api/v2', 
    ], function(){

    Route::post('vendor-store-list', [VendorStoreApiController::class,'storeLocations']);

});
