<?php

use Illuminate\Support\Facades\Route;

use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\ApiKey\ApiKeyController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Auth\LoginApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Auth\LoginAuthApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Auth\ProfileUpdateApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Auth\ProfileVendorUpdateApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Auth\RegisterApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Chat\ChatApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Dashboard\DashboardApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\DefaultCompany\DefaultCompanyApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\File\FileApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Firebase\FirebaseNotificationApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Job\JobApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\LocationLog\LocationLogApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Lookup\LookupApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Notification\NotificationApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\PaymentCredential\PaymentCredentialApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Profile\ProfileSetupApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Provider\ProviderApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Review\ReviewApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Review\ReviewVendorApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Sales\SalesApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Truck\TruckApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Vendor\VendorLocationApiController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Vendor\VendorApiController;


Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2',
    // 'namespace' => 'Systha\FoodTruck\Http\Controllers\Api\V2\ApiKey'
], function(){
    Route::get('getapikeys', [ApiKeyController::class,'getapikeys']);
});


Route::group([
        'middleware' => ['api'],
        'prefix' => 'api/v2',
        // 'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage'
    ], function(){
        Route::post('login', [LoginApiController::class,'login']);
        Route::get('profile', [LoginApiController::class,'self']);
        Route::get('address-list', [LoginApiController::class,'addressList']);
        Route::get('address/{id}', [LoginApiController::class,'addressFind']);
        Route::get('refresh', [LoginApiController::class,'refresh']);
        Route::post('change_password', [LoginApiController::class,'changePassword']);
        Route::post('logout', [LoginApiController::class,'logout']);
    });
    Route::group([
        'prefix' => 'api/v2',
        // 'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage'
    ], function(){
        Route::post('register/client', [RegisterApiController::class,'registerClient']);
        Route::post('register/vendor', [RegisterApiController::class,'registerVendor']);
        Route::post('register/owner', [RegisterApiController::class,'registerOwner']);
        Route::post('register/provider', [RegisterApiController::class,'registerProvider']);
        Route::post('password/reset', [RegisterApiController::class,'passwordReset']);
    });

Route::group([
        'middleware' => ['api'],
        'prefix' => 'api/v2/client',
        // 'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage'
    ], function(){
        Route::post('login', [LoginAuthApiController::class,'login']);
        Route::post('profile', [LoginAuthApiController::class,'self']);
        Route::post('address-list', [LoginAuthApiController::class,'addressList']);
        Route::get('address/{id}', [LoginAuthApiController::class,'addressFind']);
        Route::post('refresh', [LoginAuthApiController::class,'refresh']);
        Route::post('change_password', [LoginAuthApiController::class,'changePassword']);
        Route::post('logout', [LoginAuthApiController::class,'logout']);

        Route::post('update-profile', [ProfileUpdateApiController::class,'updateProfile']);
        Route::post('update-address', [ProfileUpdateApiController::class,'updateAddress']);
    });
    Route::group([
        'middleware' => ['api'],
        'prefix' => 'api/v2/vendor',
        // 'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage'
    ], function(){
        Route::post('update-profile', [ProfileVendorUpdateApiController::class,'updateProfile']);
        Route::post('update-address', [ProfileVendorUpdateApiController::class,'updateAddress']);
    });
    Route::group([
        'prefix' => 'api/v2',
        // 'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage'
    ], function(){
        Route::post('register/client', [RegisterApiController::class,'registerClient']);
        Route::post('register/vendor', [RegisterApiController::class,'registerVendor']);
        Route::post('register/owner', [RegisterApiController::class,'registerOwner']);
        Route::post('register/provider', [RegisterApiController::class,'registerProvider']);
        Route::post('password/reset', [RegisterApiController::class,'passwordReset']);
    });

Route::group([
  'middleware' => ['api'],
  'prefix' => 'api/v2',
], function () {
  Route::post('/chat-messages', [ChatApiController::class,'messages']);
  Route::post('/chat/archive', [ChatApiController::class,'archive']);
  Route::post('/conversation/archive', [ChatApiController::class,'conversationArchive']);

  // chat-list
  Route::post('/chat/members', [ChatApiController::class,'members']);
  Route::post('/chat/members-vendor', [ChatApiController::class,'membersVendors']);

  // timezone
  Route::get('timezone/{tzgap}', [ChatApiController::class,'timezone']);
});


Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2/dashboard'], function(){

    Route::post('/provider', [DashboardApiController::class,'dashboardProvider']);
    Route::post('/owner', [DashboardApiController::class,'dashboardOwner']);
});

Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2'], function(){
    Route::get('default-logo/{file_name}', [DefaultCompanyApiController::class,'icon']);
    Route::get('default-company', [DefaultCompanyApiController::class,'info']);
    Route::get('default-company/logo', [DefaultCompanyApiController::class,'logo']);
    Route::get('default', [DefaultCompanyApiController::class,'default']);
});

Route::group([
    'middleware' => ['api'], 
    'prefix' => 'api/v2', 
    // 'namespace' => 'Systha\FoodTruck\Http\Controllers\Api\V2\File'
    ], function(){
    Route::post('store-image',[FileApiController::class,'upload']);
    Route::get('icon/{iconname}',[FileApiController::class,'imageIcon']);
    Route::get('image-show/{imagename}',[FileApiController::class,'imageShow']);
    Route::post('store/image',[FileApiController::class,'imageUpload']);
    Route::post('store/images',[FileApiController::class,'imageUploads']);
    Route::post('file/delete',[FileApiController::class,'delete']);
    Route::get('avatar/{imagename}',[FileApiController::class,'avatar']);
    Route::get('readimg',[FileApiController::class,'fetchImage']);
    Route::post('fetch-images',[FileApiController::class,'fetchImages']);
});

// use App\Http\Controllers\Api\V2\FirebaseNotification\FirebaseNotificationApiController;

Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2/firebase',
], function(){

    //save device token
    Route::post('deviceToken/save', [FirebaseNotificationApiController::class, 'saveDeviceToken']);
    // subscription topics
    Route::get('topics', [FirebaseNotificationApiController::class, 'topics']);

    // device push notification
    Route::post('notify/{deviceToken}', [FirebaseNotificationApiController::class, 'notifyDevice']);

    // device push notification
    Route::post('offline/notification', [FirebaseNotificationApiController::class, 'notifyOffline']);

    // blast notification to nearby clients
    Route::post('blast/nearby', [FirebaseNotificationApiController::class, 'blastNearby']);
});


Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2/job'], function(){
    Route::post('create', [JobApiController::class,'jobCreate']);
    Route::get('/{job_id}', [JobApiController::class,'jobDetail']);
    Route::get('/{job_id}/archive', [JobApiController::class,'jobArchive']);
    Route::post('/apply', [JobApiController::class,'jobApply']);
    Route::post('/applied', [JobApiController::class,'jobApplied']);

    Route::post('/archived', [JobApiController::class,'jobArchived']);
    Route::post('/hired', [JobApiController::class,'jobHired']);

    Route::post('/applicantion/accepted', [JobApiController::class,'applicationAccepted']);
    Route::post('/applicantion/rejected', [JobApiController::class,'applicationRejected']);
    Route::post('/applicantion/hired', [JobApiController::class,'applicationHired']);

    Route::post('/list/provider', [JobApiController::class,'jobListProvider']);
    Route::post('/list/owner', [JobApiController::class,'jobListOwner']);
});

Route::group([
    'middleware' => 'api',
    'prefix' => 'api/v2/location',
], function(){
    Route::post('save-current', [LocationLogApiController::class,'saveCurrentLocation']);
    Route::post('all', [LocationLogApiController::class,'getAll']);
    Route::post('current', [LocationLogApiController::class,'getCurrentLocation']);
    Route::post('search/{radius}', [LocationLogApiController::class,'searchRadius']);
});


Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2/lookup',
    // 'namespace' => 'Systha\FoodTruck\Http\Controllers\Api\V2\ApiKey'
], function(){
    Route::get('education-level', [LookupApiController::class,'educationLevel']);
});


Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2',
], function(){
    Route::post('notifications', [NotificationApiController::class,'notifications']);
});


Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2'], function(){
    Route::post('/setup-profile', [ProfileSetupApiController::class,'updateProfile']);
    Route::post('/profile/email', [ProfileSetupApiController::class,'checkEmail']);
    Route::post('/setup-profile-locations', [ProfileSetupApiController::class,'updateOwnerLocation']);
});

Route::group([
        'middleware' => ['api'],
        'prefix' => 'api/v2/vendor',
        // 'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage'
    ], function(){
        Route::post('update-profile', [ProfileVendorUpdateApiController::class,'updateProfile']);
        Route::post('update-address', [ProfileVendorUpdateApiController::class,'updateAddress']);
    });


Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2/provider'], function(){
    Route::get('/{provider_id}', [ProviderApiController::class,'providerDetail']);
    Route::post('/documents', [ProviderApiController::class,'providerDocuments']);
    Route::post('/preferred-locations', [ProviderApiController::class,'providerLocations']);
    Route::post('/work-experiences', [ProviderApiController::class,'providerWorkExperiences']);
    Route::post('/skills', [ProviderApiController::class,'providerSkills']);

    Route::get('/skill/{id}/delete', [ProviderApiController::class,'providerSkillDelete']);
});

Route::group([
    'middleware' => 'api',
    'prefix' => 'api/v2/reviews',
], function(){
    Route::get('/truck', [ReviewApiController::class, 'allTruckReviews']);
    Route::post('/truck', [ReviewApiController::class, 'createTruckReview']);
    Route::post('/truck/check', [ReviewApiController::class, 'checkReview']);
});

Route::group([
    'middleware' => 'api',
    'prefix' => 'api/v2/review',
], function(){
    Route::post('/list', [ReviewVendorApiController::class, 'vendorReviewList']);
    Route::post('/vendor', [ReviewVendorApiController::class, 'vendorReview']);
    Route::post('/publish', [ReviewVendorApiController::class, 'vendorReviewPublish']);
    // Route::post('/truck/check', [ReviewApiController::class, 'checkReview']);
});


Route::group([
    'middleware' => 'api', 
    'prefix' => 'api/v2', 
], function(){

    Route::post('sales-summary', [SalesApiController::class,'salesSummary']);

});


Route::group([
    'middleware' => 'api',
    'prefix' => 'api/v2/self',
    // 'namespace' => 'Systha\FoodTruck\Http\Controllers\Api\V2\Truck'
], function(){

    Route::post('profile', [TruckApiController::class,'profile']);

    Route::post('profile/{section}', [TruckApiController::class,'updateProfile']);
    Route::post('profile/images/fetch', [TruckApiController::class,'profileImages']);
    Route::post('profile/images/fetchs', [TruckApiController::class,'profileImage']);

    /* 
    Available / Unavailable
    */
    Route::post('availability', [TruckApiController::class,'availability']);
});


Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2/vendor-location'], function(){
    Route::post('create', [VendorLocationApiController::class,'locationCreate']);
    Route::get('/{vendor_id}/list', [VendorLocationApiController::class,'locationList']);
    Route::get('/{location_id}/delete', [VendorLocationApiController::class,'locationDelete']);
});

Route::group([
    'middleware' => ['api'],
    'prefix' => 'api/v2'
    ], 
    function(){
        Route::post('vendor/payment/crediential', [PaymentCredentialApiController::class,'paymentCredential']);
});

Route::group(['middleware' => ['api'], 
    'prefix' => 'api/v2', 
    'namespace' => 'Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Vendor'
], 
    function(){
        Route::post('vendor/list', 'VendorViewApiController@vendorList');

        Route::get('vendors', 'VendorApiController@all');
        Route::get('vendors/with-neighbourhood', 'VendorApiController@withNeighbourhoods');
        Route::get('vendors/with-locations', 'VendorApiController@withLocations');
        
        Route::get('vendors/with-zip', 'VendorApiController@withZip');

        Route::get('vendors/nearme', 'VendorApiController@withZip');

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

        Route::post('vendor//setting', 'VendorApiController@vendor/setting');
        Route::post('vendor//setting-profile', 'VendorApiController@vendorProfile');

        Route::get('vendor/schedules/{vendor}', 'VendorApiController@vendorSchedules');
        Route::post('vendor/schedule-/setting', 'VendorApiController@schedule/setting');

        Route::post('vendor/menu/create', 'VendorApiController@menuCreate');
        Route::post('vendor/menu/create-menu-items', 'VendorApiController@menuCreateItems');
        Route::post('vendor/menus', 'VendorApiController@/settingMenus');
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

        Route::get('vendor/gallery/{vendorId}', 'VendorApiController@vendorGallery');

        Route::get('vendor/config/{vendor_id}', 'VendorApiController@vendorConfig');
        Route::get('vendor/events/{vendorId}', 'VendorEventApiController@vendorEvents');

        //update vendor profile setting
        Route::post('vendor/update/setting', 'VendorUpdateApiController@updateSetting');

        // vendor users
        Route::post('vendor/users', 'VendorViewApiController@vendorUsers');
        Route::post('vendor/user', 'VendorUserApiController@vendorUser');
        Route::post('vendor/user/delete', 'VendorUserApiController@vendorUserDelete');

        Route::post('vendor/working-hours', 'VendorUpdateApiController@vendorWorkingHours');
        Route::post('vendor/working-hours/update', 'VendorUpdateApiController@vendorWorkingHourUpdate');

});
