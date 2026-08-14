<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Client;

use clients;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\Jwellery\Domains\Shared\Models\ChatArchive;
use Systha\Jwellery\Domains\Shared\Models\ServiceProvider;
use Systha\Jwellery\Domains\Shared\Models\ChatConversation;

class ClientApiController extends Controller
{

    public function clientList(Request $request)
    {
        $clients = Client::where([
            'is_deleted'=>0,
            'state'=>'publish',
        ])->get();

        return response(["data"=>$clients],200);
    }
}
