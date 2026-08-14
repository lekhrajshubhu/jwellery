<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\File;

use DateTime;
use ImageOptimizer;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Systha\Jwellery\Domains\Shared\Models\File;
use Systha\Jwellery\Domains\Shared\Models\Event;
use App\Http\Requests\FileRequest;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Company;
use App\Http\Controllers\Controller;
use Intervention\Image\Facades\Image;
use Systha\FoodTruck\Http\Resources\Event\EventResource;
use Systha\FoodTruck\Http\Resources\Event\EventResourceCollection;
use Systha\systhaecommerce\Lib\File\FileCompressor;

class FileApiController extends Controller
{
    public function store(Request $request){
        $fileName = time().'.'.$request->file->getClientOriginalExtension();
        $path = storage_path("files");
        if (!file_exists($path)) {
            mkdir($path, 0777, true);
        }
        $request->file->move($path, $fileName);
    	return response()->json(['image_name'=>$fileName],200);
    }
    public function avatar($iconname)
    {
        return $iconname;
        if(!$iconname){
            return response()->file(public_path("/images/default.jpg"));
        }
        $location = 'files/'.$iconname;
        $location1 = 'images/'.$iconname;
        $location2 = 'venndors/attachments/'.$iconname;
        return response(["test"=>$location2],200);
        // $image = base64_encode(file_get_contents($request->file('image')->pat‌​h()));
        if (file_exists(storage_path($location))) {
            return response()->file(convertToBase64(storage_path($location)));
        }else if(file_exists(public_path($location1))) {
            return response()->file(convertToBase64(public_path($location1)));
        }else if (file_exists(storage_path($location1))) {
            return response()->file(convertToBase64(storage_path($location1)));
        }else if (file_exists(public_path($location2))) {
            return response()->file(convertToBase64(public_path($location2)));
        }else {
            return response()->file(convertToBase64(public_path("/images/default.jpg")));
        }
    }

    public function upload(Request $request){
        // $fileSizeMB = $request->file->getSize() / (1024 * 1024);
        // if($fileSizeMB >1) {
        //     return response(["error" => "File size must be less than 1mb"],422);
        // }

        // $fileName = Str::uuid().'.'.$request->file->getClientOriginalExtension();
        // $path = storage_path("files");

        // if (!is_dir($path)) {
        //     mkdir($path, 0777, true);
        // }

        // try {
        //     $request->file->move($path, $fileName);

        //     $fileFullPath = $path."/".$fileName;
        //     FileCompressor::compress($fileFullPath);

        //     return response()->json(['src'=>$fileName,'file_name'=>$fileName],200);
        // } catch (\Throwable $th) {
        //     return response(['message' =>$th->getMessage()],422);
        // }
    }

    public function imageIcon($iconname)
    {
        if(!$iconname){
            return response()->file(public_path("/images/noimage.png"));
        }
        $location = 'icon/'.$iconname;
        if (file_exists(public_path($location))) {
            return response()->file(public_path($location));
        }else {
            return response()->file(public_path("/icon/client-male.png"));
        }
    }
    public function imageShow($iconname)
    {
        if(!$iconname){
            return response()->file(public_path("/images/noimage.png"));
        }
        $location = 'files/'.$iconname;
        $location1 = 'menu/attachments/'.$iconname;
        $location2 = 'categories/images/'.$iconname;
        $location3 = 'product/attachments/'.$iconname;
        $location4 = 'product/inventory/attachments/'.$iconname;
        $location5 = 'product/inventory/thumbnail/'.$iconname;
        if (file_exists(storage_path($location))) {
            return response()->file(storage_path($location));
        }else if (file_exists(storage_path($location1))) {
            return response()->file(storage_path($location1));
        }else if (file_exists(storage_path($location2))) {
            return response()->file(storage_path($location2));
        }else if (file_exists(storage_path($location3))) {
            return response()->file(storage_path($location3));
        }else if (file_exists(storage_path($location4))) {
            return response()->file(storage_path($location4));
        }
        else if(file_exists(storage_path($location5))){
            return response()->file(storage_path($location5));
        }
        else {
            return response()->file(public_path("/images/no-image.png"));
        }
    }
    public function noimage()
    {
        return response()->file(public_path("/images/no-image.png"));
    }

    public function delete(Request $request){
        try {
            $file = File::find($request->id);
            $file->is_deleted = 1;
            $file->updated_at = now();
            $file->update();
            return response(['message'=>'Success'],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed to delete'],422);
        }
    }

    public function imageUpload(Request $request) {
        $data = $request->validate([
            "file_name" => 'required',
            "type" => "required",
        ]);
        try {
            $user = auth('api')->setToken($request->access_token)->user();
            $data["table_name"] = $user->table;
            $data["table_id"] = $user->table_id;
            $data["created_at"] = now();
            $data["updated_at"] = now();
            File::create($data);
            return response(['message'=>'Image uploaded'],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed to upload image'],422);
        }
    }
    public function fetchImage(Request $request) {

        $path4 = $request->f."/".$request->fn;
        $path = $request->f."/attachments/".$request->fn;
        $path1 = $request->f."/thumbnail/".$request->fn;
        $path2 = $request->f."/images/".$request->fn;
        $path3 = $request->f."/inventory/thumbnail/".$request->fn;

        if (file_exists(storage_path($path4))) {
            return response()->file(storage_path($path4));
        }else if (file_exists(storage_path($path))) {
            return response()->file(storage_path($path));
        }else if (file_exists(storage_path($path1))) {
            return response()->file(storage_path($path1));
        }else if (file_exists(storage_path($path2))) {
            return response()->file(storage_path($path2));
        }else if (file_exists(storage_path($path3))) {
            return response()->file(storage_path($path3));
        }else {
            return response()->file(public_path("/images/no-image.png"));
        }
        // if (file_exists(storage_path($path))) {
        //     return response('data:image/png;base64,'.base64_encode(file_get_contents(storage_path($path))));
        // }else if (file_exists(storage_path($path1))) {
        //     return response('data:image/png;base64,'.base64_encode(file_get_contents(storage_path($path1))));
        // }else if (file_exists(storage_path($path2))) {
        //     return response('data:image/png;base64,'.base64_encode(file_get_contents(storage_path($path2))));
        // }else if (file_exists(storage_path($path3))) {
        //     return response('data:image/png;base64,'.base64_encode(file_get_contents(storage_path($path3))));
        // }else if (file_exists(storage_path($path4))) {
        //     return response('data:image/png;base64,'.base64_encode(file_get_contents(storage_path($path4))));
        // }else {
        //     return response('data:image/png;base64,'.base64_encode(file_get_contents(public_path("/images/no-image.png"))));
        // }
    }
    public function convertToBase64($path){
        return response(base64_encode(file_get_contents($path)));
    }
}
