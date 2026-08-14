<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Message;

use DateTime;
use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\ChatMessage;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Controller;

class MessageApiController extends Controller
{
    public function messages($vendorId){
        $messages = ChatMessage::where([
            'table_from' => 'clients',
            'table_to' => 'vendors',
            'table_to_id' => $vendorId,
        ])
        ->where('is_deleted',0)
        ->with('client')
        ->groupBy('table_from_id')
        ->get()
        ->map(function($message) {
            $client = Client::class;
            $message->customer = $message->$client;
            unset($message->$client);
            $message->customer->lastMessage;
            return $message;
        });

        return response(['data' => $messages],200);
    }

    public function conversation(Request $request) {
        $messages = ChatMessage::where(function($wh) use($request){
            $wh->where([
                'table_from_id' =>$request->vendor,
                'table_to_id' =>$request->client,
            ])
            ->orWhere(function($wh) use($request){
                $wh->where([
                    'table_from_id' => $request->client,
                    'table_to_id' => $request->vendor
                ]);
            });
        })
        ->where('is_deleted',0);
        $messages->update(['seen_vendor'=>true]);
        // $message->get();
        $refreshTime = SiteSetting::where('code','message_refresh_time')->first();
        if($refreshTime){
            $refreshTime = $refreshTime->value;
        }else{
            $refreshTime = 10000;
        }
        return response(['data'=>$messages->get(), 'refresh_time' => $refreshTime],200);
    }

    public function messageCreate(Request $request){
        $request->validate([
            'table_from_id' => 'required',
            'table_from' => 'required',
            'table_to' => 'required',
            'table_to_id' => 'required',
            'message' => 'required',
        ]);
        try {
            $data = $request->only(['table_from_id','table_from','table_to','table_to_id','message']);
            $save = ChatMessage::create($data);
            return response(['message'=>'Message sent'],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed to send message'.$th->getMessage()],422);
        }
    }

    public function messageCount($vendorId) {
        try {
            $messageCount = ChatMessage::where([
                'table_to' => 'vendors',
                'table_to_id' => $vendorId,
                'seen_vendor' => 0,
            ])
            ->count();
            return response(['message'=>'Success','total' => $messageCount],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Error'],422);
            //throw $th;
        }
    }

}
