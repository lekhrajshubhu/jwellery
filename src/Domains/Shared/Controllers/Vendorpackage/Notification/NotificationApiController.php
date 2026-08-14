<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Notification;

use Systha\Jwellery\Domains\Shared\Models\File;
use Systha\Jwellery\Domains\Shared\Models\Notification;
use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;

class NotificationApiController {
   public function notifications(Request $request){
        $user = auth('contact')->setToken($request->access_token)->userOrFail();

        $notifications = Notification::where([
            "table" => $user->table,
            "table_id" => $user->table_id,
        ])
        ->where('is_seen',0)
        ->get();
        return response(['data'=>$notifications],200);
   }
}