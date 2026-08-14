<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\MessageSystem;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;

class ApiMessageController extends Controller
{
    /**
     * Current Active Template
     *
     * @var VendorTemplate $template
     */
    protected $template;

    /**
     * Owner vendor of current active template3
     *
     * @var Vendor $vendor
     */
    protected $vendor;



    public function __construct()
    {
        $h = request()->getHttpHost();
        $host = $h;
        if(strpos($h, 'www.') !== false){
            $indexof = strpos($h, 'www.')+4;
            $host = substr($h, $indexof, strlen($h)-1);
        }
        $temp = VendorTemplate::where('host', $host)->where('is_active', 1)->where('is_deleted', 0)->first();
        // $temp = VendorTemplate::where('host', request()->getHttpHost())->where('is_active', 1)->first();
        $this->template = $temp;
        $this->vendor = $temp->vendor;
    }

    public function vendorId()
    {
        if (isset($this->vendor)) {
            return $this->vendor->id;
        }
        return NULL;
    }

    public function fetchOrderMessages(Request $request, Order $order)
    {
        $messages = $order->messages()->orderBy('created_at', 'DESC')->get();
        if(strtolower($request->return_type) == 'json'){
            return response()->json($messages);
        }
        if($request->view_location){
            return view($this->template->template_location."::".$request->view_location, ['messages' => $messages]);
        }
        return view($this->template->template_location."::partials.message.message-list", ['messages' => $messages]);
    }


    public function postOrderMessage(Request $request, Order $order)
    {
        $request->validate([
            'message' => 'required'
        ], [
            'message.required' => "Message is empty!!"
        ]);
        // $message = MessageSystem::create([
        //     'table_name' => 'orders',
        //     'table_id' => $order->id,
        //     'client_id' => $request->client_id,
        //     'vendor_id' => $this->vendorId(),
        //     'message' => $request->message,
        //     'sender_name' => 'clients',
        //     'sender_id' => $request->client_id,
        //     'created_at' => date('Y-m-d H:i:s')
        // ]);
        if(!$order->conversation){
            $order->conversation()->create([
                'title'=>$order->order_no,
                'useru_id' => Auth::id() ?: NULL,
                'updated_at'=>date('Y-m-d H:i:s'),
            ]);
        }
        $message=$order->conversation->messages()->create([
            'title'=>'Order Enquiry',
            'message'=>$request->message,
            'is_sent'=>1,
            'table_to'=>'vendors',
            'table_to_id'=>$this->vendor->id,
            'table_from'=>'orders',
            'table_from_id'=>$order->id,
            'created_at'=>date('Y-m-d H:i:s'),
        ]);
        return response(['msesage' => 'Message sent.', 'data' => $message], 200);
    }
}
