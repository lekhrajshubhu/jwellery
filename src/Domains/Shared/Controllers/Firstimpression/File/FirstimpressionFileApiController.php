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

namespace Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\File;

use http\Env\Response;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Google\Service\Adsense\Cell;
use App\Http\Controllers\Controller;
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
use File;

class FirstimpressionFileApiController extends ApiBaseController
{
    public function __construct()
    {
        parent::__construct();
    }   
    public function fileUploadScreenshoot(Request $request){
        try {
            if($request->file){
                $fileName = $request->file->getClientOriginalName();
                $fileName = time()."-".implode("-",explode(" ", $fileName));
                $path = storage_path().'/group';
                File::isDirectory($path) or File::makeDirectory($path, 0777, true, true);
                move_uploaded_file($request->file,$path."/".$fileName); //copy uploaded file from temporary location to targetPath
                return response(['message'=>'success','file_name'=>$fileName],200);
            }
        } catch (\Throwable $th) {
            return response(["error"=> $th->getMessage()." ".$th->getLine()],422);
            //throw $th;
        }
    }
    
    public function fileUploadFingerprint(Request $request){
        try {
            if($request->file){
                $fileName = $request->file->getClientOriginalName();
                $fileName = time()."-".implode("-",explode(" ", $fileName));
                $path = storage_path().'/fingerprint';
                File::isDirectory($path) or File::makeDirectory($path, 0777, true, true);
                move_uploaded_file($request->file,$path."/".$fileName); //copy uploaded file from temporary location to targetPath
                return response(['file_name'=>$fileName],200);
            }
        } catch (\Throwable $th) {
            return response(["error"=> $th->getMessage()." ".$th->getLine()],422);
            //throw $th;
        }
    }
    public function fileDownloadFingerprint(Request $request){
        $path = storage_path()."/".$request->f."/".$request->fn;
        if (file_exists($path)) {
            return response()->download($path);
        }else{
            abort(404,'File not found');
        }
    }

}
