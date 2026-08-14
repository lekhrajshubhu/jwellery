<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Chat;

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

class ChatApiController extends Controller
{

    public function messages(Request $request)
    {
        // return response(["data"=>$request->all()],200);
        $conv = ChatConversation::find($request->conversation_id);
        $conv->messages;
        $sender = null;
        // $contact = Contact::find($request->table_from_id);

        if ($request->table_from == "clients") {
            $sender = Client::find($request->table_from_id);
        } else if ($request->table_from == "vendors") {
            $sender = Vendor::find($request->table_from_id);
        } else if ($request->table_from == "service_providers") {
            $sender = ServiceProvider::find($request->table_from_id);
        }
        foreach ($conv->messages as $key => $message) {
            if($sender && $sender->getTable() == 'clients'){
                $message->seen_client = 1;
                $message->update();
            }else if($sender && $sender->getTable() == 'vendors'){
                $message->seen_vendor = 1;
                $message->update();
            }
        }
        $receiver = $conv->members->reject(function($member) use($sender) {
            return ($sender->id == $member->table_id) && $sender->getTable() == $member->table_name;
        })->values();
        $receiver = $receiver[0];
        // return response(["data"=>$receiver, "sener"=>$sender],200);
        if($sender->getTable() =='clients'){
            $receiver = Vendor::find($receiver->table_id);
        }else if($sender->getTable() == 'vendors'){
            $receiver = Client::find($receiver->table_id);
        }
        // return response(["data"=>$receiver],200);
        return [
            'meta' => [
                'name' => $receiver->getTable() == 'clients' ? $receiver->fullName: $receiver->name,
                'profile_pic' => $receiver->getTable() =='clients' ? $receiver->contact->profile_pic: $receiver->profile_pic,
                // 'archived' => $chatUser->isArchivedBy($sender),
            ],
            'data' => $conv->messages,
        ];
    }

    public function requestUser(Request $request)
    {
        // $usr = auth('api_auth_client')->setToken($request->access_token)->user();
        $usr = auth('contact')->setToken($request->access_token)->user()->user();
        throw_unless($usr, new Exception('Please login to continue..', 401));
        return $usr;
    }
    public function requestUserClient(Request $request)
    {
        $usr = auth('contact')->setToken($request->access_token)->user()->user();
        throw_unless($usr, new Exception('Please login to continue..', 401));
        return $usr->user();
    }

    public function conversationArchive(Request $request){
        try {
            if($request->user_type == 'vendors'){
                $user = auth('contact')->setToken($request->access_token)->userOrFail();
            }else if($request->user_type == 'clients'){
                // $user = auth()->guard('api_auth_client')->setToken($request->access_token)->user()->user();
                $user = auth()->guard('contact')->setToken($request->access_token)->user()->user();
                $user = $user->contact;
            }
            $data = $this->validate($request, [
                'table_id' => 'required',
                'table_name' => 'required',
            ], ['required' => 'required']);
            ChatArchive::query()->create(array_merge($data, [
                'from_table' => $user->table,
                'from_table_id' => $user->table_id,
            ]));
            return response(["message"=>"Chat Archived"],200);
        } catch (\Throwable $th) {
            return response(["message"=>"Failed to archive ".$th->getMessage()],422);
            //throw $th;
        }
    }

    public function archive(Request $request)
    {
        try {
            $data = $this->validate($request, [
                'table_id' => 'required',
                'table_name' => 'required',
            ], ['required' => 'required']);
            $user = $this->requestUser($request);
            ChatArchive::query()->create(array_merge($data, [
                'from_table' => $user->table,
                'from_table_id' => $user->table_id,
            ]));
            return response()->json(['status' => 'ok', 'message' => 'Archived successfully'],200);
        } catch (\Illuminate\Validation\ValidationException $validation) {
            return response()->json($validation->errors(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage(),
            ], ($code = $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR) < 500 ? $code : 500);
        }
    }

    // public function members(Request $request)
    // {
    //     try {
    //         $client = $this->requestUser($request);
    //         $archives = ChatArchive::where([
    //             "from_table_id" => $client->id,
    //             "from_table" => 'clients',
    //         ])->pluck('table_id')->toArray();
    //         return response()->json($client->conversations()->reject(function($conv) use($archives) {
    //             return in_array($conv->id, $archives);
    //         }));
    //         return response()->json(["data"=>$client->chatUsers()]);
    //     } catch (\Throwable $th) {
    //         return response()->json([
    //             'message' => $th->getMessage()." line".$th->getLine(),
    //         ], ($code = $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR) < 500 ? $code : 500);
    //     }
    // }
    public function members(Request $request)
    {
        try {
            $client = $this->requestUser($request);
            $archives = ChatArchive::where([
                "from_table_id" => $client->id,
                "from_table" => 'clients',
            ])->pluck('table_id')->toArray();
                // return response(["Data"=>$archives],200);
            if($request->status =='archive'){
                $filtered = $client->conversations()->filter(function ($conv) use($archives) {
                    return in_array($conv->table_id,$archives);
                });
                return response()->json($filtered);
            }else{
                return response()->json($client->conversations()->reject(function($conv) use($archives) {
                    return in_array($conv->table_id, $archives);
                }));
            }
            return response()->json(["data"=>$client->chatUsers()]);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage()." line".$th->getLine(),
            ], ($code = $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR) < 500 ? $code : 500);
        }
    }
    public function membersVendors(Request $request){
        try {
            $vendor = $this->requestUserClient($request);
            $archives = ChatArchive::where([
                "from_table" => 'vendors',
                "from_table_id" => $vendor->id,
            ])->pluck('table_id')->toArray();
            if($request->status =='archive'){
                $filtered = $vendor->conversations()->filter(function ($conv) use($archives) {
                    return in_array($conv->table_id,$archives);
                });
                return response()->json($filtered);
            }else{
                return response()->json($vendor->conversations()->reject(function($conv) use($archives) {
                    return in_array($conv->table_id, $archives);
                }));
            }
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage()." line".$th->getLine(),
            ], ($code = $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR) < 500 ? $code : 500);
        }
    }
    public function timezone(Request $request, $tzgap)
    {
        try {
            return response()->json([
		'tz' => timezone_name_from_abbr('', $tzgap * 60, 0)
	    ]);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage(),
            ], ($code = $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR) < 500 ? $code : 500);
        }
    }
}
