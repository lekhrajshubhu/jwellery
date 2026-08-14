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

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Shipping;
use File;
use Exception;
use http\Env\Response;
use Systha\Jwellery\Domains\Shared\Models\OnlineMail;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Systha\Jwellery\Domains\Shared\Models\OrderItem;
use Systha\Jwellery\Domains\Shared\Models\VendorDefault;
use Systha\Jwellery\Domains\Shared\Models\VendorLocation;
use Systha\Jwellery\Domains\Shared\Models\EcommerceShipping;
use Systha\Jwellery\Domains\Shared\Models\EcommerceShippingItem;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\APIBaseController;
use Systha\systhaecommerce\Http\Controllers\VendorSupport\Order\shippingMail;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Shipping\ShippingApiController;

class ShippingOrderApiController extends Controller
{
    protected $shippingApi, $user;
    public function __construct()
    {
        $this->shippingApi = new ShippingApiController();
    }
    public function shippingEstimate(Request $req){
        try {
            $packages = array();
            $order = Order::find($req->order_id);
            // return response(['order'=>$order->shippingAddr],200);
            $client = $order->client;
            $vendorId = $order->vendor_id;
            // $location = VendorLocation::find($req->location_id);
            $location = VendorLocation::find($req->location_id);
            // $external_package_id = implode(':',explode(",",$req->itemIds));
            $data = [
                "company_name"=> $location->company->c_name??'',
                "name"=>  $order->vendor->name,// mendatory field
                "phone"=> $order->vendor->contact->phone_no,// mendatory field
                "address_line1"=> $location->add1??'',
                "address_line2"=> $location->add2??'',
                "city_locality"=> $location->city??'',
                "state_province"=> $location->state??'',
                "postal_code"=> $location->zip,
                "country_code"=> $location->country_code?:'US',
                "address_residential_indicator"=>  "yes"
            ];
            $test = VendorDefault::where('property','shipping_api')->where('vendor_id',$vendorId)->first()['value'];
            // return response()->json(["data"=>$test],200);
            $carriers =  $this->shippingApi->getcarriers($vendorId)['carriers'];
            // return response()->json(["data"=>$carriers],200);
            
            $external_package_id = implode(':',explode(",",$req->itemIds));


            array_push($packages,  [
                    "package_code"=>  "package",
                    "external_package_id"=>$external_package_id,
                    "weight"=>  [
                    "value"=>  $req->weight,
                    "unit"=>  "pound"
                ],
                "dimensions"=>[
                    "length"=> $req->length,
                    "width"=> $req->width,
                    "height"=> $req->height,
                    "unit"=> "inch",
                ]
            ]);
            $shippingTo=[
                [

                "address_line1"=> $order->shippingAddr->add1,
                "city_locality"=> $order->shippingAddr->city,
                "state_province"=> $order->shippingAddr->state,
                "postal_code"=>$order->shippingAddr->zip,
                "country_code"=>$order->shippingAddr->country_code?:'US',

            ]];
            $shippingFrom=[
            [
                "address_line1"=> $location->add1,
                "city_locality"=> $location->city,
                "state_province"=> $client->address->state,
                "postal_code"=>$location->zip,
                "country_code"=>$location->country_code?:'US',

            ]

            ];

            $validateShippingTo = $this->shippingApi->validateAddress($order,$shippingTo);
            $validateShippingFrom = $this->shippingApi->validateAddress($order,$shippingTo);

            if(strtolower($validateShippingTo[0]['status'])=='verified' && strtolower($validateShippingFrom[0]['status'])=='verified'){
            $data=[
                "rate_options"=> [
                    "carrier_ids"=> array_column($carriers,'carrier_id')
                    ],

                  "shipment"=> [
                    "validate_address"=> "no_validation",
                      "ship_to"=> [
                        "name"=> $client->fullName,
                        "phone"=> $client->contact->phone_no ?$client->contact->phone_no:$client->contact->mobile_no,
                        "address_line1"=> $order->shippingAddr->add1,
                        "city_locality"=> $order->shippingAddr->city,
                        "state_province"=> $order->shippingAddr->state,
                        "postal_code"=>$order->shippingAddr->zip,
                        "country_code"=>$order->shippingAddr->country_code?:'US',
                        "address_residential_indicator"=>"yes"
                      ],
                    // "ship_to"=> [
                    //     "name"=> $client->fullName,
                    //     "phone"=> $client->contact->phone_no,
                    //     "address_line1"=> '525 S Winchester Blvd',
                    //     "city_locality"=> 'San Jose',
                    //     "state_province"=> 'CA',
                    //     "postal_code"=>'95128',
                    //      "country_code"=>$order->shippingAddr->country_code?:'US',
                    //     "address_residential_indicator"=>"yes"
                    //   ],
                      "ship_from"=> [
                        "company_name"=> $location->company->c_name??'',
                        "name"=>  $order->vendor->name,// mendatory field
                        "phone"=> $order->vendor->contact->phone_no ? $order->vendor->contact->phone_no:$order->vendor->contact->mobile_no,// mendatory field
                        "address_line1"=> $location->add1??'',
                        "address_line2"=> $location->add2??'',
                        "city_locality"=> $location->city??'',
                        "state_province"=> $location->state??'',
                        "postal_code"=> $location->zip,
                        "country_code"=> $location->country_code?:'US',
                        "address_residential_indicator"=>  "yes"
                      ],
                      "confirmation"=> "none",
                      "packages"=> $packages
                  ]
                  ];
                }else{
                    return response(['message'=>'Please enter valid addresses'],500);
                }
                //   dd($data);
                //   return response()->json($data);
                //    dd(json_decode(json_encode($data)));
                // return response(["Data"=>$data],200);
            if (method_exists($this->shippingApi, 'estimate')) {
                $shippingRates=$this->shippingApi->estimate($data)['rate_response']['rates'];
                usort($shippingRates,function($a,$b){
                    return $a['shipping_amount']['amount'] > $b['shipping_amount']['amount'];
                });
                $rates = array();
                foreach($shippingRates as $rate){
                    $rate['total_amount']=array_sum(Arr::pluck(array_values($rate),'amount'));
                    array_push($rates,$rate);
                }

            }else{
                return(['error'=>'estimate method not found']);
            }
            return response([
                "data"=> $rates,
            ],200);
        } catch (\Throwable $th) {
            return response(["error"=> $th->getMessage()." line: ".$th->getLine()],422);
            //throw $th;
        }
    }

    public function shippingGenerateLabel(Request $req)
    {
        $this->requestUser($req);
        $order = Order::find($req->order_id);

        if(method_exists($this->shippingApi,'generateLabel')){
            $labelData=$this->shippingApi->generatelabel($order,$req->rate_id);
            $tracking_url = $this->getTrackingLink($labelData['carrier_id'],$labelData['tracking_number']);
            DB::beginTransaction();
            try{
                $labelImg=$this->saveFile($labelData['label_download']['png'],'image');

                foreach($labelData['packages'] as $package){

                    $order_items_ids = explode(':',$package['external_package_id']);
                    $items = OrderItem::whereIn('id',$order_items_ids)->get();

                    $order_shipping=$order->shipping()->create([
                        'shipment_provider'=>$labelData['service_code'],
                        'shipment_identification_number'=>$labelData['shipment_id'],
                        'client_id'=>$order->client->id,
                        'tracking_number'=>$package['tracking_number'],
                        'total_weight'=>$package['weight']['value'],
                        'weight_unit_code'=>$package['weight']['unit'],
                        'dimensions'=>strtoupper(implode(' x ',(array_reverse($package['dimensions'])))),
                        'base64_label'=>$labelImg['base64Img'],
                        'storage_file_name'=>$labelImg['fileName'],
                        'is_deleted'=>0,
                        'total_charge'=>array_sum(Arr::pluck(array_values($labelData),'amount')),
                        'currency_code'=>$labelData['shipment_cost']['currency'],
                    ]);

                    foreach($items as $item){
                        $item->update([
                            'status'=>'shipped',
                            'is_shipped'=>1,
                            'tracking_no'=>$package['tracking_number'],
                            'updated_at'=> date('Y-m-d H:i:s'),
                        ]);
                        EcommerceShippingItems::create([
                            'order_id'=>$order->id,
                            'order_item_id'=>$item->id,
                            'group_id'=>$item->group_id,
                            'ecommerce_shipping_id'=>$order_shipping->id,
                            'tracking_no'=>$package['tracking_number'],
                            'created_at' => date('Y-m-d H:i:s')
                        ]);
                    }

                    $nonShipped = $order->items->filter(function($item) use($order_items_ids){
                        if(!in_array($item->id, $order_items_ids)){
                            if(!$item->is_shipped){
                                return $item;
                            }
                        }
                    });

                    $order->update([
                        'order_status'=>'shipped',
                        'shipping_status'=> count($nonShipped) ?'partially_shipped':'shipped',
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);

                    // $this->sendEmail(new shippingMail($tracking_url,$order,$order_items_ids), $order->client);
                    $conversation = $order->conversation;
                    $vendor = \Systha\Jwellery\Domains\Shared\Models\Vendor::find($order->vendor_id);
                    $provider = strtoupper(implode(" ", explode("_",$labelData['service_code'])));
                    $tracking_no = $labelData['tracking_number'];
                    $tracking_status = strtoupper(implode(" ", explode("_",$labelData['tracking_status'])));
                    $itemsNumber = count($order_items_ids);
                    $vendor->sendMessage($order->client,
                        implode('<br/>', [
                        "$itemsNumber items shipped",
                        "Order no#: $order->order_no",
                        "Shipment Provider: $provider",
                        "Tracking no#: $tracking_no",
                        "Tracking Status:  $tracking_status",
                    ]), $conversation->id, "Order shipped");
                }
                DB::commit();
            return response()->json(['message'=>'label generated sucessfully','data'=>$labelData]);
        }
        catch(\Exception $e){
            DB::rollBack();
            throw $e;
        }
        }
    }

    public function getTrackingLink($carrier_id,$tracking_no)
    {
        switch ($carrier_id) {
            case 'se-542897':
                return "https://tools.usps.com/go/TrackConfirmAction?qtc_tLabels1=$tracking_no";
                break;
            case 'se-542898':
                return "https://wwwapps.ups.com/WebTracking/track?track=yes&trackNums=$tracking_no";
                break;
            case 'se-542899':
                "https://www.fedex.com/fedextrack/?trknbr=$tracking_no";
                break;
            default:
            return "https://tools.usps.com/go/TrackConfirmAction?qtc_tLabels1=$tracking_no";
                break;
        }
    }
    public function saveFile($url,$type)
    {
        $contents = file_get_contents($url);
        $name = substr($url, strrpos($url, '/') + 1);
        $path = storage_path()."/shipping/label/$type";
        File::isDirectory($path) or File::makeDirectory($path, 0777, true, true);
        file_put_contents($path.'/'.$name,$url);
        $fileData = file_get_contents($url);
        return ['base64Img'=> base64_encode($fileData),'fileName'=>$name];
    }
    public function sendEmail($mailable, $vendor) {

        $t = $vendor->contact->email ?? '';
        $vendor_email = $vendor->contact->email ?? '';

        $data = [
            'message' => $mailable->render(),
            'to' =>  $vendor_email,
            'subject' => $mailable->subject,
            'table' => 'orders',
            'table_id' => $mailable->order->id
        ];

        $mail_id = $this->queuePendingEmail($data);

        $try_email =  $this->sendOnlineMail($t, [], $data['message'], $mailable->subject, $mail_id);

        if($try_email){
            return true;
            return response([
                'message' => 'Email sent successfully',
                'vendor' => $vendor
            ]);
        }else{
            return response([
                'message' => 'Error'
            ], 500);
        }

    }
    protected function queuePendingEmail($data)
    {
        $to = [];
        array_push($to, $data['to']);
        $mail = new OnlineMail();
        $mail->table = $data['table'];
        $mail->table_id = $data['table_id'];
        $mail->user_id = $this->user->table_id;
        $mail->from_email = $this->user->email;
        $mail->from_name = $this->user->user()->name;
        $mail->to_email = json_encode($to);
        $mail->subject = $data['subject'];
        $mail->body = $data['message'];
        $mail->html_body = $data['message'];
        $mail->mail_folder = 'queued';
        $mail->is_active = 1;
        $mail->message_date = now();
        $mail->save();
        return $mail;
    }
    public function requestUser(Request $request)
    {
        $usr = auth('contact')->setToken($request->access_token)->user();
        throw_unless($usr, new Exception('Please login to continue..', 401));
        $this->user = $usr;
    }
    protected function sendOnlineMail($to, $cc, $message, $subject, $mail){

        $emailSetup = VendorDefault::where('property','mail_config')->first()['value'];

        $data = explode(",", $emailSetup);
        // dd(explode(':',$data[0])[1]);
        if(count($data) > 3){
            $configurations['to'] = $to;
            $configurations['cc'] = $cc;
            $configurations['smtp_port'] =explode(':',$data[1])[1];
            $configurations['subject'] = $subject;
            $configurations['content_message'] = $message;
            $configurations['id'] = $mail->id;
            $configurations['smtp_host'] =  explode(':', $data[0])[1];
            $configurations['smtp_username'] = explode(':',$data[3])[1];
            $configurations['smtp_password'] = \Illuminate\Support\Facades\Crypt::encryptString(explode(':',$data[4])[1]);
            if(isset($data[2])){
                $configurations['smtp_encryption'] = explode(':',$data[2])[1];
            }

            $configurations['from_name'] = getDefault('company_email');
            $configurations['from_email'] = getDefault('company_email');


            try{
                $t = app()->makeWith('sendOnlineMail.mailer', $configurations);
                $mail->update([
                    'mail_folder' => 'SENT',
                    'is_active' => 0
                ]);
                return $t;
            }catch(\Exception $e){

                dd($e->getMessage(),$e->getLine(),$e->getFile());
            }
        }
    }
    public function shippingDetail(Request $req){
        $shipping = EcommerceShipping::where('tracking_number', $req->tracking_no)->first();
        $order = Order::find($shipping->order_id);
        $orderItems = OrderItem::where(['order_id'=>$order->id, 'tracking_no'=> $req->tracking_no])->get();
        // $orderItems = $order->items()->get()->groupBy('group_id');
        // $formattedItems = [];
        // foreach ($orderItems as $key => $item) {
        //     // return response(["Data"=>$item],200);
        //      $amount = 0;
        //      foreach ($item as $i) {
        //          $amount += ($i['amount'] * $i['quantity']);
        //      }
        //     //  $formattedItems[$key]['group_image'] = Arr::collapse($orderItems[$key]->toArray())['group_img'];
        //     //  $formattedItems[$key]['amount'] = $amount;
        //     //  $formattedItems[$key]['qty'] = $item[0]['quantity'];
        //     //  $formattedItems[$key]['status'] = $item[0]['status'];
        //     //  $formattedItems[$key]['fingerprint_name'] = $item[0]['fingerprint_name'];
        //     //  $formattedItems[$key]['name'] = $item[0]->inventory->name;
        //     //  $formattedItems[$key]['items'] = $item->toArray();
        //     //  $formattedItems[$key]['is_shipped'] = $item[0]->is_shipped;


        //     //  if(isset($item[0]['engraving_line_1'])){
        //     //      $formattedItems[$key]['engraving_line'][] = ["key"=>"1", "value"=> $item[0]['engraving_line_1']];
        //     //  }
        //     //  if(isset($item[0]['engraving_line_2'])){
        //     //      $formattedItems[$key]['engraving_line'][] = ["key"=>"2", "value"=> $item[0]['engraving_line_2']];
        //     //  }
        //     //  if(isset($item[0]['engraving_line_3'])){
        //     //      $formattedItems[$key]['engraving_line'][] = ["key"=>"3", "value"=> $item[0]['engraving_line_3']];
        //     //  }
        //     //  if(isset($item[0]['engraving_line_4'])){
        //     //      $formattedItems[$key]['engraving_line'][] = ["key"=>"4", "value"=> $item[0]['engraving_line_4']];
        //     //  }


        //     //  if(isset($item[0]['fingerprint_1'])){
        //     //      $formattedItems[$key]['fingerprint'][] = ["key"=>"1", "value"=> $item[0]['fingerprint_1']];
        //     //  }
        //     //  if(isset($item[0]['fingerprint_2'])){
        //     //      $formattedItems[$key]['fingerprint'][] = ["key"=>"2", "value"=> $item[0]['fingerprint_2']];
        //     //  }
        //     //  if(isset($item[0]['fingerprint_3'])){
        //     //      $formattedItems[$key]['fingerprint'][] = ["key"=>"3", "value"=> $item[0]['fingerprint_3']];
        //     //  }
        //     //  if(isset($item[0]['fingerprint_4'])){
        //     //      $formattedItems[$key]['fingerprint'][] = ["key"=>"4", "value"=> $item[0]['fingerprint_4']];
        //     //  }
        // }
        $shipping['order'] = $order;
        $shipping['shipped_items'] = $orderItems;
        return response(["data"=>$shipping],200);
    }

}
