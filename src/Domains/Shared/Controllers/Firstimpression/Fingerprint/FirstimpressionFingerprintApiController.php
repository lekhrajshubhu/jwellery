<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Fingerprint;

use DateTime;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Shared\Models\FrontendMenu;
use Systha\Jwellery\Domains\Shared\Models\StaticContent;
use Systha\firstimpression\Mail\MailFingerprint;
use Systha\Jwellery\Domains\Shared\Models\EmailedFingerprint;

class FirstimpressionFingerprintApiController extends Controller
{
    public function emailFingerprint(Request $request){
        $request->validate([
            "email"=>'required',
            "fingerprint_image"=>'required'
        ]);
        try {
            // header('Access-Control-Allow-Origin:*');
    
            $cartItem = json_decode($request->cart_item,true);
            $prints = $cartItem[0]['options'][4]['prints'];
            $subject = $request->title?$request->title:'Fingerprint Image';
            $fileName = $cartItem[0]['options'][1]['group_image'];
            $loc = "group/".$fileName;
            $productImage = base64_encode(file_get_contents(storage_path($loc)));
            $template = new MailFingerprint(
                $request->fingerprint_image, 
                $subject, $request->title ? $request->title:'Fingerprint Image', 
                $cartItem,
                $productImage,
                $prints,
            );
            Mail::to($request->email)->send($template);

            EmailedFingerprint::create([
                "title" => $request->title,
                "email" => $request->email,
                "fingerprint_image" => $request->fingerprint_image,
            ]);

            return response(["message"=>"Fingerprint Sent to email"],200);
        } catch (\Throwable $th) {
            return response(["error" => $th->getMessage()],422);
        }
        // $page = StaticContent::select('*')
        // ->where('page_code',$request->page)
        // ->first();
        // return response(['data' => $page],200);
    }
}