<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Chat;

use clients;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\Jwellery\Domains\Shared\Models\ChatArchive;
use Systha\Jwellery\Domains\Shared\Models\ChatMessage;
use Systha\Jwellery\Domains\Shared\Models\ChatConversation;
use Systha\Jwellery\Domains\Shared\Models\ChatConversationMember;

class ChatApiController extends Controller
{
    public function messages(Request $request)
    {
        $contact = auth('contact')->setToken($request->access_token)->user();
        switch ($contact->table) {
            case 'clients':
                ChatMessage::where('conversation_id',$request->conversation_id)->update(["seen_client"=>1]);
                break;
            case 'service_providers':
                ChatMessage::where('conversation_id',$request->conversation_id)->update(["seen_provider"=>1]);
                break;
            case 'vendors':
                ChatMessage::where('conversation_id',$request->conversation_id)->update(["seen_vendor"=>1]);
                break;
            
            default:
                # code...
                break;
        }
        $conv = ChatConversation::find($request->conversation_id);
        $conv->messages;
        
        return response(["data"=>$conv],200);
    }
    
    public function requestUser(Request $request)
    {
        if (app()->environment('development')) {
            return Contact::query()->find(2);
        }
        $usr = auth('contact')->setToken($request->access_token)->user();
        throw_unless($usr, new Exception('Please login to continue..', 401));
        return $usr;
    }

    public function conversationArchive(Request $request){
        try {
            //code...
            $conv = ChatConversation::find($request->id);
            $conv->is_deleted = 1;
            $conv->update();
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
            return response()->json(['status' => 'ok', 'message' => 'Archived successfully']);
        } catch (\Illuminate\Validation\ValidationException $validation) {
            return response()->json($validation->errors(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage(),
            ], ($code = $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR) < 500 ? $code : 500);
        }
    }

    public function members(Request $request)
    {
        try {

            $contact = $this->requestUser($request);
            $data = ChatConversationMember::where([
                "table_name" => $contact->table,
                "table_id" => $contact->table_id,
            ])
            ->get()
            ->pluck('conversation_id');

            $contaConversation = ChatConversation::whereIn('id',$data)
            ->when($request->chat_type, function($query,$type){
                $query->where("is_active",$type);
            })
            ->with('members','lastMessage')
            ->paginate(10);

            return response()->json(["data"=>$contaConversation],200);
            
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage(),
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
