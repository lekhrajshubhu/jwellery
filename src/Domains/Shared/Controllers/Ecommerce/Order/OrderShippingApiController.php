<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Order;

use DateTime;
use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\ChatConversation;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\InvoiceHead;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\OrderItem;
use Systha\systhaecommerce\Mail\ClientOrderMail;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\ApiShippingController;

class OrderShippingApiController extends Controller
{
    public function archive(Request $request){
        try {
            Order::find($request->order_id);
            $order->status = "archive";
            $order->update();
            return response(['message'=>"Archived successfully"],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed to update'],422);
        }
    }
    public function ship(Request $request)
    {
        // return response(['data'=> request()->getHttpHost()],200);
        $ids = array_filter(explode(",",$request->ids));
        $client = null;
        $vendor = null;
        $order = null;
        $provider="ups";
        $items = [];
        $vendors = [];
        foreach ($ids as $value) {
            $orderItem = OrderItem::find((int) $value);
            if (!$orderItem->is_shipped) {
                array_push($items, $orderItem);
                $order = $orderItem->order;
                $client = $order->client;
                $vendor = $order->vendor;
            }
        }
        $shippingController = new ApiShippingController();
        return $response = $shippingController->createShipping($client, $vendor ,$order, $items, $provider);
    }

    public function shppingOrderItem(Request $request){
        try {
            DB::beginTransaction();
            //1. EMAIL TEMPLATE VIEW
            $email_template = "Ecommerce::mail.order_shipment_mail";
            $order = Order::find($request->order_id);
    
            //2. CHECK SHIPPING
            if($request->shipping_type =='ups'){
                $tracking_url_encoded = "http://wwwapps.ups.com/WebTracking/track?track=yes&trackNums={$request->tracking_no}";
            }else if($request->shipping_type =='usps'){
                $tracking_url_encoded = "https://tools.usps.com/go/TrackConfirmAction?qtc_tLabels1={$request->tracking_no}";
            }else if($request->shipping_type =='fedex'){
                $tracking_url_encoded = "https://www.fedex.com/apps/fedextrack/?action=track&trackingnumber={$request->tracking_no}";
            }
            $invoice = InvoiceHead::where(['table_name'=>'orders','table_id' => $order->id])->first();
    
            //3. SEND EMAIL TO CLIENT 
            Mail::to($order->client->email)
            ->send((new ClientOrderMail(Order::find($order->id), $invoice, $email_template, $tracking_url_encoded))
            ->subject("Thank you for shopping with us."));
            
            //4. SEND MESSAGE TO CLIENT
            $conversation = ChatConversation::where(['table_name'=>'orders','table_id'=>$order->id])->first();
            // return response(["data"=>$conversation],200);
            if($conversation){
                $client = Client::find($order->client_id);
                $client->sendMessage($order->vendor, implode('<br/>', [
                    "Your order has been shipped.",
                    "<a href='$tracking_url_encoded'>Track your order</a>"]),$conversation->id);
            }
            DB::commit();
            return response(["message"=>"Shipped sucess"],200);
        } catch (\Throwable $th) {
            DB::rollback();
            return response(["error"=>$th->getMessage()],422);
            //throw $th;
        }
    }
}
