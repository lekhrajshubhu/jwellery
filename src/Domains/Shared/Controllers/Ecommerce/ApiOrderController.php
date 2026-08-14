<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce;

use Systha\Jwellery\Domains\Shared\Models\OnlineMail;
use Systha\Jwellery\Domains\Shared\Models\Maintenance;
use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Jenssegers\Agent\Agent;
use Systha\Jwellery\Domains\Shared\Models\EmailTemplate;
use Illuminate\Http\Request;
use pdt256\Shipping\Package;
use App\Helpers\NumberHelper;
use pdt256\Shipping\Shipment;
use pdt256\Shipping\USPS\Rate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
// use Systha\Jwellery\Domains\Shared\Models\SmsLog;
use Systha\Jwellery\Domains\Shared\Models\SignatureLog;
use Illuminate\Support\Facades\Cookie;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Coupon;
use Systha\Jwellery\Domains\Shared\Models\SmsLog;
// use Systha\Jwellery\Domains\Shared\Models\SignatureLog;
use Systha\Jwellery\Domains\Shared\Models\Payment;
use App\Mail\SendOnlineMail;
use Systha\Jwellery\Domains\Shared\Models\TaxMaster;
use Systha\Jwellery\Domains\Shared\Models\GiftCard;
use Systha\Jwellery\Domains\Shared\Models\OrderTax;
use Systha\Jwellery\Domains\Shared\Models\Shipping;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Models\InvoiceHead;
use Systha\Jwellery\Domains\Shared\Models\PendingClient;
use Systha\Jwellery\Domains\Shared\Models\VendorLocation;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\Jwellery\Domains\Shared\Models\VendorDefault;
use Systha\systhaecommerce\Mail\ClientOrderMail;
use Systha\Jwellery\Domains\Shared\Models\VendorCommission;
use Systha\Jwellery\Domains\Shared\Support\OrderMapper;
use Systha\systhaecommerce\Mail\SupplierOrderMail;
use Systha\Jwellery\Domains\Shared\Support\NotifyFactory;
use Systha\Jwellery\Domains\Shared\Support\TemplateRenderTrait;
use Systha\Jwellery\Domains\Shared\Services\ProgrammableSMS\SMSSender;
use Systha\Jwellery\Domains\Shared\Services\ShippingAPI\USPS\Usps as SysthaUsps;
use Systha\Jwellery\Domains\Shared\Controllers\Payment\PaymentController;


class ApiOrderController extends PaymentController
{
    use TemplateRenderTrait;

    protected $client;

    public function __construct()
    {
        $h = request()->getHttpHost();
        $host = $h;
        if (strpos($h, 'www.') !== false) {
            $indexof = strpos($h, 'www.') + 4;
            $host = substr($h, $indexof, strlen($h) - 1);
        }
        $temp = VendorTemplate::where('host', $host)->where('is_active', 1)->where('is_deleted', 0)->first();
        // $temp = VendorTemplate::where('host', request()->getHttpHost())->where('is_active', 1)->first();
        $this->template = $temp;
        $this->vendor = $temp->vendor;
    }
    // public function addOrder(Request $request)
    // {
    //     if ($request->id) {
    //         $order = Order::find($request->id);
    //         return view('Ecommerce::order.modal.save-update', compact('order'));
    //     }
    //     return view('Ecommerce::order.modal.save-update');
    //     // return view('Ecommerce::order.modals.add');
    // }

    /**
     * generate order no for new order
     *
     * @return void
     */
    public function orderNo()
    {
        $order = Order::where('is_deleted', 0)->orderByDesc('created_at')->first();

        if (!$order) {
            return "#ORDR-" .$this->vendor->id.str_pad(1, 5, 0, STR_PAD_LEFT);
        }
        $iterate = (int)str_replace('#ORDR-', "", $order->order_no) + 1;

        return "#ORDR-" .$this->vendor->id. str_pad($iterate, 5, 0, STR_PAD_LEFT);
    }


    public function validatePersonalInfo(Request $request)
    {
        $client = Client::where('email', $request->email)->where('state', 'publish')->first();
        if ($client && $client->is_deleted) {
            $request->validate([
                'fname' => 'required',
                'email' => 'required|email|unique:clients,email,' . $client->id,
            ], [
                'fname.required' => "First name is required",
                'email.required' => 'Email is required',
                'email.email' => 'Email format does not match',
                'email.unique' => 'That email is already in use',
            ]);
        }
        if (!$client) {
            $request->validate([
                'fname' => 'required',
                'email' => 'required|email|unique:clients,email',
                'password' => 'required|min:6|confirmed'
            ], [
                'fname.required' => "First name is required",
                'email.required' => 'Email is required',
                'email.email' => 'Email format does not match',
                'email.unique' => 'That email is already in use',
                'password.required' => 'Password is required',
                'password.min' => "Password must be at least 6 characters",
                'password.confirmed' => 'Password confirmation does not match',
            ]);
        }

        return response()->json($request->all());
    }


    public function apiStoreOrder(Request $request)
    {


        // dd($request->all());
        $mail_config = config('mail');
        $mail_config1=getVendorEmail();
       /*
        $mail_config1 = [
            'transport' => 'smtp',
            'host' => "smtp.gmail.com",
            'port' => 587,
            'encryption' =>'tls',
            'username' => "sales@systhatech.com",
            'password' => "xsfppxnxnkfntnnx",
            'mail_from_address'=> "sales@systhatech.com",
            'mail_from_name'=> "Everything Nepali",
            'timeout' => null,
             'from'=>['address'=>'sales@systhatech.com', 'name'=>"Everything Nepali"]
            ];
          */
            $mailConfig=  array_merge($mail_config, $mail_config1);
            config(['mail' => $mailConfig]);



        $client = Client::where('email', $request->email)->where('state', 'publish')->first();
        if (!$client) {
            $request->validate([
                'password' => 'required|min:6|confirmed',
            ], [
                'password.required' => 'password is required',
                'password.min' => 'Password must at least be 6 characters long',
                'password.confirmed' => 'Password confirmation does not match'
            ]);
        }
        // the post request for this api expects following input parameters to be sent from your order placement form (checkout form)
        $request->validate([
            "email" => 'required|email',
            "fname" => 'required',
            "lname" => 'required',
            "add1" => 'required',
            "city" => 'required',
            "state" => 'required',
            "zip" => 'required',
            "card_num" => 'required',
            "exp_date" => 'required',
            "card_cvv" => 'required',
        ], [
            'email.required' => 'Email is required.',
            'phone_no.required'  => 'Phone number is required.',
            'fname.required' => 'First Name is required.',
            'lname.required' => 'Last Name is required.',
            'add1.required' => 'Address is required.',
            'city.required' => 'City is required.',
            'state.required' => 'State is required.',
            'zip.required' => 'Zip is required.',
            'card_num.required' => 'Card Number is required.',
            'exp_date.required' => 'Exp Date is required.',
            'card_cvv.required' => 'Security Code is required.',
            'bill_fname.required_without' => 'First Name is required.',
            'bill_lname.required_without' => 'Last Name is required.',
            'bill_add1.required_without' => 'Address is required.',
            'bill_city.required_without' => 'City is required.',
            'bill_state.required_without' => 'State is required.',
            'bill_zip.required_without' => 'Zip is required.',
            'bill_zip.numeric' => 'Zip must be a number.',
            'bill_zip.digits' => 'Zip must be of 5 digits.',
            'phone_no.digits' => 'Phone number must be of 10 digits.',
            'card_num.min' => 'Card Number must be of 16 digits.',
            'security_code.min' => 'Security Code must be of 3 digits.',
            'zip.min' => 'Zip must be of 5 digits.',
            'card_num.max' => 'Card Number must be of 16 digits.',
            'security_code.max' => 'Security Code must be of 3 digits.',
            'zip.max' => 'Zip must be of 5 digits.',
        ]);

        if ($request->cr_month) {
            $request->merge([
                'exp_date' => $request->cr_month . '/' . $request->cr_year,
            ]);
        }

        $data = $this->storeOrder($request, $this->vendor, $this->template);

        if ($data->getStatusCode() == 500) {
            return response()->json(['errors' => ['status' => 500, 'message' => 'Sorry, something went wrong.', 'errordata' => $data]]);
        } else {
            $fdata = $data->getData();
            $original = $data->getOriginalContent();
            // dd($fdata);
            // $controller->makeRugPayment($request);



            $email_template = "Ecommerce::mail.order_invoice_mail";
            if ($request->email_template) {
                $email_template = $this->template->template_location . "::" . $request->email_template;
            }
            $enc_string = $original['invoice']->client->email . '|' . explode('#', $fdata->order->order_no)[1] . '|' . $request->zip;
            $tracking_url_encoded = base64_encode($enc_string);

                $a=$this->sendEmail(new ClientOrderMail(Order::find($fdata->order->id), $original['invoice'], $email_template, $tracking_url_encoded,$mail_from,$subject="Thank you for shopping with us.") , $fdata->client->email);
            // $a= Mail::to($fdata->client->email)->send((new ClientOrderMail(Order::find($fdata->order->id), $original['invoice'], $email_template, $tracking_url_encoded,$mail_from) )->subject("Thank you for shopping with us."));
            if($this->template->is_global){
                $this->sendEmail(new ClientOrderMail(Order::find($fdata->order->id), $original['invoice'], $email_template, $tracking_url_encoded,$mail_from,$subject="Order Placed") , getDefault('company_email'));
            }
            else{
                if($this->vendor){
                    $this->sendEmail(new ClientOrderMail(Order::find($fdata->order->id), $original['invoice'], $email_template, $tracking_url_encoded,$mail_from,$subject="Order Placed") , $mail_from);
                }
            }
            // $a= Mail::to($fdata->client->email)->send((new ClientOrderMail(Order::find($fdata->order->id), $original['invoice'], $email_template, $tracking_url_encoded))->subject("Thank you for shopping with us."));


            // if ($this->template->is_global) {
            //     Mail::to(getDefault('company_email'))->send((new ClientOrderMail(Order::find($fdata->order->id), $original['invoice'], $email_template, $tracking_url_encoded))->subject("Thank you for shopping with us."));
            // } else {
            //     if ($this->vendor) {
            //         Mail::to($this->vendor->contact->email)->send((new ClientOrderMail(Order::find($fdata->order->id), $original['invoice'], $email_template, $tracking_url_encoded))->subject("Thank you for shopping with us."));
            //     }
            // }
            if (!is_null($fdata->billing)) {
                if ($request->view_location) {
                    return view($this->template->template_location . "::" . $request->view_location, ['order' => $original['order'], 'buyer_client' => $original['client'], 'response' => ['subTotal' => $original['order']->amount, 'total' => $original['order']->amount, 'tax' => $original['order']->tax ? $original['order']->tax->tax_value : '0', 'shipping' => '0.00', 'shippingAddress' => $original['shipping']]]);
                }
                return response()->json(['client' => $fdata->client, 'amount' => $fdata->order->amount, 'shipadd' => $fdata->shipping, 'billadd' => $fdata->billing, 'order' => $fdata->order, 'tax' => $original['order']->tax ? $original['order']->tax->tax_value : '0.00']);
            } else {
                if ($request->view_location) {
                    return view($this->template->template_location . "::" . $request->view_location, ['order' => $original['order'], 'buyer_client' => $original['client'], 'response' => ['subTotal' => $original['order']->amount, 'total' => $original['order']->amount, 'tax' => $original['order']->tax ? $original['order']->tax->tax_value : '0', 'shipping' => '0.00', 'shippingAddress' => $original['shipping']]]);
                }
                return response()->json(['client' => $fdata->client, 'amount' => $fdata->order->amount, 'shipadd' => $fdata->shipping, 'billadd' => $fdata->billing, 'order' => $fdata->order, 'tax' => $original['order']->tax ? $original['order']->tax->tax_value : '0.00']);
            }
        }
    }

    public function storeOrder(Request $request, $vendor = NULL, $template = NULL)
    {
        DB::beginTransaction();
        try {
            $this->client = $this->createClient($request, $vendor ? $vendor->id : NULL);
            $shipping = $this->createShipping($request);
            $billing = NULL;
            // if ($request->same_billing != 'on') {

            $billing = $this->createBilling($request);
            // }
            $order = $this->createNewOrder($request, $shipping, $billing, $vendor ? $vendor->id : NULL);

            if ($template->is_global) {
                $tax = $this->addGlobalOrderTax($order, $vendor);
                if(!empty($order->discount_amount)){
                     $order->total_amount = ($order->amount + $tax->applied_amount) - $order->discount_amount;
                 } else {
                    $order->total_amount = $order->amount + $tax->applied_amount;
                 }

                $order->update();

                if (settingsValue('default_commission')) {
                    $commission_rate = settingsValue('default_commission');
                    $commission_amt = $order->total_amount * (settingsValue('default_commission') / 100);

                    $order->commission_rate = $commission_rate;
                    $order->commission_amount = $commission_amt;
                    $order->update();
                }
            } else {
                if ($vendor) {
                    $tax = $this->addOrderTax($order, $vendor);
                    if(!empty($order->discount_amount)){
                     $order->total_amount = ($order->amount + $tax->applied_amount) - $order->discount_amount;
                         } else {
                            $order->total_amount = $order->amount + $tax->applied_amount;
                         }


                    $order->update();
                    $commission = VendorCommission::where('vendor_id', $vendor->id)->where('state', 'publish')
                        ->where('is_deleted', 0)->where('success_amount', '<', $order->total_amount)->first();
                    if ($commission) {
                        $commission_rate = $commission->commission;
                        $commission_amt = $order->total_amount * ($commission->commission / 100);

                        $order->commission_rate = $commission_rate;
                        $order->commission_amount = $commission_amt;
                        $order->update();
                    }
                }
            }

            $invoice = $this->makeOrderInvoice($order);

            // request for shipping api and store data for it
            // $this->queueForShipment($request, $order, $shipping, $vendor);
            if (!$order->Payments()->count()) {
                $this->makePayment($request, $order);
            } else {
                if (($order->amount - $order->Payments->sum('amount')) > 0) {
                    $this->makePayment($request, $order);
                }
            }


            $this->sendOrderSms($request, $order);
            $this->sendNotificationAlt($order);
            // return response()->json([
            //     'data' => $order,
            //     'message' => 'Order Added Successfully.'
            // ]);

            if ($request->pending_client_id) {
                $pending_client = PendingClient::find($request->pending_client_id);
                if ($pending_client) {
                    if (count($pending_client->items)) {
                        $pending_client->items()->delete();
                    }
                    $pending_client->delete();
                }
            }

            $t = $this->reviewMail($order);
            DB::commit();
            return response()->json(
                [
                    'order' => $order,
                    'client' => $this->client,
                    'shipping' => $shipping,
                    'billing' => $billing,
                    'message' => 'Order Created',
                    'invoice' => $invoice,
                ]
            );
        } catch (\Exception $e) {
            return response(['message' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()], 500);
            DB::rollBack();
        }
    }


    /**
     * Store new client of not logged in of does not exist
     *
     * @param [type] $request
     * @return void
     */
    public function createClient($request,$vendorId)
    {

        $client = Client::where('email', $request->email)->where('is_deleted', 0)->first();
        if (!$client) {

            $client = Client::create([
                'fname' => $request->fname,
                'mname' => $request->mname ?: '',
                'lname' => $request->lname ?: '',
                'email' => $request->email,
                'phone_no' => $request->phone_no,
                'user_id' => Auth::check() ? Auth::id() : NULL,
                'password' => $request->password ? Hash::make($request->password) : Hash::make('password'),
                'vendor_id' => $vendorId?: NULL,
                'company_id' => $request->company_id ?: NULL,
                'state' => 'publish',
                'userc_id' => Auth::id() ?: NULL,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } else {
            $client->update([
                'fname' => $request->fname,
                'mname' => $request->mname ?: '',
                'lname' => $request->lname ?: '',
                'email' => $request->email ?: $client->email,
                'phone_no' => $request->phone_no,
                'state' => 'publish',
                'useru_id' => Auth::id() ?: NULL,
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        }
        $this->storeClientContact($client, $request);
        $this->storeClientAddress($client, $request);
        //commented due to lack of data : ['profile_id', 'payment_id']
        // if ($request->check_payment == '2') {
        //     $this->createClientPaymentProfile($client, $request);
        // }
        return $client;
    }


    /**
     * Create or update client contact information
     *
     * @param [type] $client
     * @param [type] $request
     * @return void
     */
    public function storeClientContact($client, $request)
    {
        $existingContact = $client->contact;
        $data = [
            'mobile_no' => $request->phone_no,
            'email' => $request->email,
        ];
        if ($existingContact) {
            $client->contact()->update(
                array_merge($data, ['useru_id' => Auth::id()])
            );
        } else {
            $client->contact()->create(array_merge($data, ['userc_id' => Auth::id()]));
        }
    }


    /**
     * Create or update Client address info
     *
     * @param [type] $client
     * @param [type] $request
     * @return void
     */
    public function storeClientAddress($client, $request)
    {
        $data = [
            'add1' => $request->add1,
            'add2' => $request->add2 ?: '',
            'city' => $request->city,
            'state' => $request->state,
            'zip' => $request->zip,
        ];
        $address = $client->address;
        if ($address) {
            $client->address()->update(
                array_merge($data, ['useru_id' => Auth::id()])
            );
        } else {
            $client->address()->create(array_merge($data, ['userc_id' => Auth::id()]));
        }
    }

    /**
     * Create new payment profile for client
     *
     * @param [type] $client
     * @param [type] $request
     * @return void
     */
    public function createClientPaymentProfile($client, $request)
    {
        // TODO: CREATE PAYMENT PROFILES
        dd($client, $request->all());
    }



    public function createNewOrder($request, $shipping, $billing = NULL, $vendor_id = NULL)
    {
        $order = Order::create([
            'table_name' => 'orders',
            'location_id' => $request->location_id ?: NULL,
            'order_no' => $this->orderNo(),
            'order_status' => 'confirmed',
            'client_id' => $this->client ? $this->client->id : NULL,
            'vendor_id' => $vendor_id ?: NULL,
            'user_id' => $this->client ? $this->client->user_id : NULL,
            'shipping_addr_id' => $shipping->id,
            'billing_addr_id' => $billing ? $billing->id : $shipping->id,
            'userc_id' => Auth::id() ?: NULL,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        foreach ($request->inventory as $key => $inv) {
            $inventory = Inventory::find($inv);
            $order->items()->create([
                'vendor_id' => $vendor_id,
                'inventory_id' => $inventory->id,
                'inv_id' => $inventory->id,
                'quantity' => $request->qty[$key],
                'item_price' => $inventory->amount,
                'amount' => (float)$request->qty[$key] * $inventory->amount,
                'created_at' => $order->created_at,
                'userc_id' => $order->userc_id,
            ]);
            $inventory->available -= $request->qty[$key];
            $inventory->inv_sold += $request->qty[$key];
            $inventory->inv_hold -= $request->qty[$key];
            $inventory->update();
            if (!$this->client->loyaltyPoint) {
                $point = $this->client->loyaltyPoint()->create([]);
            } else {
                $point = $this->client->loyaltyPoint;
            }
            $point->total_points += $inventory->product->loyalty_points ? $request->qty[$key] * $inventory->product->loyalty_points : 0;
            $point->update();
        }
        $order->update([
            'amount' => $order->items->sum('amount'),
            'total_amount' => $order->items->sum('amount'),
        ]);

            if(!isset($request->coupon)){
                $request->coupon= $request->checkout_coupon;
            }

         if($request->coupon ) {

            $coupon = Coupon::find($request->coupon);
             if(empty($coupon)){
                $coupon = Coupon::where('code', $request->checkout_coupon)->first();

            }


            if ($coupon) {

                if ($coupon->type == 'flat') {
                    $namount = $order->amount - $coupon->value;

                } else {
                    $namount = $order->amount - (($coupon->value / 100) * $order->amount);
                }
            } else {
                $namount = $order->amount;
            }
            $order->update([
                'total_amount' => $namount,
                'discount_amount'=>($coupon->type == 'flat') ? $coupon->value : (($coupon->value / 100) * $order->amount)
            ]);
            if ($coupon) {
                $order->discount()->create([
                    'name' => 'Coupon',
                    'description' => 'Coupon code applied during purchase.',
                    'code' => $coupon->code,
                    'amount' => ($coupon->type == 'flat') ? $coupon->value : (($coupon->value / 100) * $order->amount),
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                Cookie::queue(Cookie::forget('coupon'));
            }
        }

        if ($request->gift_card) {
            $giftcard = GiftCard::find($request->gift_card);
            $giftcard_amount = $request->gift_card_amt;

            $payment = $this->makeGiftCardPayment($order, $giftcard, $giftcard_amount);
            if (!is_null($payment)) {
                Cookie::queue(Cookie::forget('giftcard'));
            }
        }
        if ($request->apply_l_points) {
            $this->client->loyaltyPoint->used_points += (int)$request->apply_l_points_val;
            $this->client->loyaltyPoint->save();
            $order->amount -= ($this->getLoyaltyPointRate() * (int)$request->apply_l_points_val);
            $order->save();
        }
        return $order;
    }

    public function makeGiftCardPayment(Order $order, GiftCard $giftcard, $paid_amt)
    {
        $paymentData = [
            'table_id' => $order->id,
            'table_name' => 'orders',
            'payment_type' => 'giftcard',
            'gateway' => "-",
            'cr_last4' => '-',
            'cr_exp_month' => NULL,
            'cr_exp_year' => NULL,
            'transaction_id' => '-',
            'billing_zip_code' => $order->billingAddr ? $order->billingAddr->zip : '',
            'card_last_name' => '-',
            'amount' => $paid_amt,
            'ref_no' => $giftcard->vc_code,
            // 'userc_id' => Auth::id()
        ];
        return Payment::create($paymentData);
    }

    public function checkInventory(Inventory $inventory)
    {
        dd($inventory);
    }

    public function createShipping($request)
    {
        return Address::create([
            'table' => 'clients',
            'table_id' => $this->client->id,
            'first_name' => $request->fname,
            'middle_name' => $request->mname ?: '',
            'last_name' => $request->lname ?: '',
            'city' => $request->city,
            'state' => $request->state,
            'zip' => $request->zip,
            'add1' => $request->add1,
            'add2' => $request->apt ? ($request->apt ?: '') : '',
            "address_type" => "shipping_billing"
        ]);
    }

    public function createBilling($request)
    {
        if ($request->same_billing != 'on') {

            return Address::create([
                'table' => 'clients',
                'table_id' => $this->client->id,
                'first_name' => $request->bill_fname,
                'middle_name' => $request->bill_mname ?: '',
                'last_name' => $request->bill_lname ?: '',
                'city' => $request->bill_city,
                'state' => $request->bill_state,
                'zip' => $request->bill_zip,
                'add1' => $request->bill_add1,
                'add2' => $request->bill_apt ?: '',
                "address_type" => "shipping_billing"
            ]);
        } else {
            return Address::create([
                'table' => 'clients',
                'table_id' => $this->client->id,
                'first_name' => $request->fname,
                'middle_name' => $request->mname ?: '',
                'last_name' => $request->lname ?: '',
                'city' => $request->city,
                'state' => $request->state,
                'zip' => $request->zip,
                'add1' => $request->add1,
                'add2' => $request->apt ? ($request->add2 ?: '') : '',
                "address_type" => "shipping_billing"
            ]);
        }
    }

    public function invoiceNo()
    {
        $inv = InvoiceHead::where('is_deleted', 0)->orderByDesc('created_at')->first();
        if (!$inv) {
            $iterate = 1;
        } else {
            $iterate = (int)str_replace('#INV-', "", $inv->invoice_no) + 1;
        }
        return "#INV-" . str_pad($iterate, 5, 0, STR_PAD_LEFT);
    }

    public function makeOrderInvoice($order)
    {
        $invoice = InvoiceHead::create([
            'table_name' => 'orders',
            'table_id' => $order->id,
            'client_id' => $order->client_id,
            'invoice_no' => $this->invoiceNo(),
            'vendor_id' => $order->vendor_id,
            'amount' => $order->total_amount,
            'created_at' => date('Y-m-d H:i:s'),
            'type' => 'debit',
            'userc_id' => Auth::id() ?: NULL
        ]);

        foreach ($order->items as $key => $item) {
            $invoice->items()->create([
                'vendor_id' => $invoice->vendor_id,
                'quantity' => $item->quantity,
                'amount' => $item->amount,
                'created_at' => $invoice->created_at,
                'userc_id' => $invoice->userc_id,
            ]);
        }

        return $invoice;
    }



    public function addGlobalOrderTax($order, $vendor)
    {

        $tax = TaxMaster::where('is_deleted', 0)->where('tax_code', 'sales_tax')->whereNull('vendor_id')->first();
        $taxvalue = 0;
        $taxamount = 0;
        $type = '';
        if ($tax) {
            if ($tax->type == 'percentage') {
                $taxamount = $tax->value / 100 * $order->total_amount;
            } else {
                $taxamount = $tax->value;
            }
            $taxvalue = $tax->value;
            $type = $tax->type;
        }
        // $order->total_amount += $taxamount;
        // $order->update();
        $data = [
            'type' => $type,
            'tax_value' => $taxamount,
            'tax_code' => "sales_tax",
            'applied_amount' => $taxamount
        ];
        $ordertax = OrderTax::updateOrCreate(['order_id' => $order->id], $data);
        return $ordertax;
    }


    public function addOrderTax($order, $vendor)
    {

        $tax = $vendor->salesTax;
        $taxvalue = 0;
        $taxamount = 0;
        $type = '';
        if ($tax) {
            if ($tax->type == 'percentage') {
                $taxamount = $tax->value / 100 * $order->total_amount;
            } else {
                $taxamount = $tax->value;
            }
            $taxvalue = $tax->value;
            $type = $tax->type;
        }
        // $order->total_amount += $taxamount;
        // $order->update();
        $data = [
            'type' => $type,
            'tax_value' => $taxamount,
            'tax_code' => "sales_tax",
            'applied_amount' => $taxamount
        ];

        $ordertax = OrderTax::updateOrCreate(['order_id' => $order->id], $data);
        return $ordertax;
    }



    /**
     * Send SMSs
     *
     */
    public function sendOrderSms($request, $order)
    {
        $request->request->add(['phone_number' => $request->phone_no]);
        $phone_no = null;
        if ($this->vendor && $this->vendor->contact) {
            if ($this->vendor->contact->phone_no) {
                $phone_no = preg_replace("/[^0-9]/", "", $this->vendor->contact->phone_no);
            }
            if ($this->vendor->contact->mobile_no) {
                $phone_no = preg_replace("/[^0-9]/", "", $this->vendor->contact->phone_no);
            }
            if (!$phone_no || $phone_no === '') {
                $phone_no = getVendorDefault('phone_number');
            }
        }
        if (!$phone_no || $phone_no === '') {
            return response()->json(['message' => 'Vendor does not have a default phone number to send sms'], 401);
        }
        $template = EmailTemplate::where('code', 'order_notification')
            ->where('is_deleted', 0)
            ->orderByDesc('updated_at')
            ->first();

        if (!$template) {
            $template = EmailTemplate::query()->create([
                'section' => 'order_notification',
                'subject' => "New Order",
                'code' => 'order_notification',
                'temp_type' => 'Order',
                'temp_name' => "Order Placed",
                'temp_html' => "<p>You have an received a new order<br></p><p>Order# : {order_no}</p><p><a href='{url}'>{url}</a></p><p>Thank You.</p>",
                'temp_json' => 'order_no,id',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $message = (new OrderMapper($order))->mapper($template);
        // $this->validate($request, [
        //     "phone_number" => "required"
        // ]);

        if (default_company('send_order_sms') && default_company('send_order_sms') !== "true") {
            return response()->json(['message' => 'Send sms feature has been turned off'], 401);
        }

        $sms = new SMSSender(default_company('sms_sid'), default_company('sms_auth_token'));
        $response = $sms->sendSms(
            "+1{$phone_no}",
            default_company('sms_phone_number'),
            strip_tags($message)
        );
        $res = json_decode($response, true);
        if ($res['status'] === 400 || $res['status'] === 500 || $res['status'] === 401) {
            SmsLog::create([
                "user_id" => Auth::id(),
                "is_sent" => 0,
                "error" => $res['message'],
                "userc_id" => Auth::id(),
                "phone_number" => $request->phone_number,
                "table_id" => $order->id,
                "table_name" => 'orders',
                "created_at" => now()
            ]);
            return $res['message'];
        }
        return SmsLog::create([
            "user_id" => Auth::id(),
            "is_sent" => 1,
            "userc_id" => Auth::id(),
            "message" => $res['body'],
            "phone_number" => $request->phone_number,
            "table_id" => $order->id,
            "table_name" => 'orders',
            "created_at" => now()
        ]);
    }

    public function sendNotificationAlt(Order $order)
    {
        NotifyFactory::notify($order, new OrderMapper($order), [
            'url' => 'admin/order/detail/' . $order->id,
            'code' => 'order_notification'
        ]);
    }




    public function makePayment(Request $request, Order $order)
    {
        // DB::beginTransaction();
        // try {
        $total_amount = $order->total_amount;
        $status = 'confirmed';
        $order->update(['order_status' => $status, 'total_amount' => $total_amount]);

        if ($request->check_payment == 2) {
            $paymentData = $this->mapPaymentData($request, $order);
            if ($request->gateway == 'square') {
                $paymentDetails = $this->withClient($this->client)->withRequest($request)->initSquarePayment($paymentData);
                $newpayment = $this->storePaymentBySquare($request, $paymentDetails, $order);
            } elseif ($request->gateway == 'authourize') {
                $paymentDetails = $this->withClient($this->client)->withRequest($request)->initPayment($paymentData);
                $newpayment = $this->storePayment($request, $paymentDetails, $order);
            } elseif ($request->gateway == 'stripe') {
                $paymentDetails = $this->withClient($this->client)->withRequest($request)->initStripePayment($paymentData);

                $newpayment = $this->storePaymentByStripe($request, $paymentDetails, $order);

            } elseif ($request->gateway == 'paypal') {
                $paymentDetails = $this->withClient($this->client)->withRequest($request)->initPaypalPayment($paymentData);
                $newpayment = $this->storePaymentByPaypal($request, $paymentDetails, $order);
            } else {
                $paymentData = $this->mapPaymentData($request, $order);
                $newpayment = $this->storePaymentByCash($request, $paymentData, $order);
            }
        } else {
            $paymentData = $this->mapPaymentData($request, $order);
            $newpayment = $this->storePaymentByCash($request, $paymentData, $order);
        }

        //     DB::commit();
        //     return response()->json([
        //         'data' => $order,
        //         'message' => 'Appointment Status changed Successfully.'
        //     ]);
        // } catch (\Exception $e) {
        //     DB::rollBack();
        //     return response(["message" => $e->getMessage(), "line" => $e->getLine(), "file" => $e->getFile()], 500);
        // }
    }



    /**
     * Maps Data According to Payment Geteway
     *
     * @param Request $request
     * @param [type] $order
     * @return array
     */
    protected function mapPaymentData(Request $request, $order): array
    {
        /*
        * Request Sanitization
        *
        * Comment by Nabin Sapkota
        * this piece of code is only for current frontend.
        * You should always name your input fields in your frontend template accordingly.
        *
        */
        if (!$request->code) {
            $request->request->add(['code' => $request->security_code]);
        };
        if (!$request->expy) {
            $request->request->add(['expy' => "20" . explode('/', $request->exp_date)[1]]);
        };
        if (!$request->expm) {
            $request->request->add(['expm' => explode('/', $request->exp_date)[0]]);
        };
        if (!$request->name_per_card) {
            $request->request->add(['name_per_card' => $order->client->fullName]);
        };
        /**
         * End of Request Sanitization
         */
        if ($this->template->is_global) {
            return array_merge(
                [
                    "first_name" => $order->client->fname,
                    "last_name" => $order->client->lname,
                    "email" => $order->client->email,
                    "gateway" => $request->gateway ?: '-',
                    "nonce" => $request->nonce ?: '-',
                    "stripeToken" => $request->stripeToken ?: '-',
                    "country" => "USA",
                    "amount" => NumberHelper::amount_format($order->total_amount),
                    "inv_number" => $order->order_no,
                    "des" => "Order Made Successfully",
                ],
                ["card" => str_replace(" ", "", $request->card ?: $request->card_num)],
                $request->only([
                    'code', 'expy', 'expm', 'zip', 'email', 'name_per_card'
                ])
            );
        } else {
            return array_merge(
                [
                    "first_name" => $order->client->fname,
                    "last_name" => $order->client->lname,
                    "email" => $order->client->email,
                    "gateway" => $request->gateway ?: '-',
                    "nonce" => $request->nonce ?: '-',
                    "stripeToken" => $request->stripeToken ?: '-',
                    "country" => "USA",
                    "amount" => NumberHelper::amount_format($order->total_amount),
                    "inv_number" => $order->order_no,
                    "des" => "Order Made Successfully",
                    "vendor" => $order->vendor,
                ],
                ["card" => str_replace(" ", "", $request->card ?: $request->card_num)],
                $request->only([
                    'code', 'expy', 'expm', 'zip', 'email', 'name_per_card'
                ])
            );
        }
    }



    /**
     * Store Payment Details
     *
     * @param Request $request
     * @param [type] $paymentDetails
     * @param Order $order
     * @return Payment
     */
    protected function storePaymentByCash(Request $request, $paymentData, Order $order)
    {
        $invoice_id = NULL;
        if (count($order->invoices) === 1) {
            $invoice_id = $order->invoices[0]->id;
        }
        $amount = $paymentData['amount'];
        $paymentData = [
            // 'order_id' => $order->id,
            'table_id' => $order->id,
            'table_name' => 'orders',
            'payment_type' => "Cash",
            'gateway' => "-",
            'cr_last4' => "-",
            'cr_exp_month' => null,
            'cr_exp_year' => null,
            'transaction_id' => "-",
            'billing_zip_code' => $request->delivery_zip,
            'card_last_name' => "-",
            'amount' => NumberHelper::amount_format($amount),
            'userc_id' => Auth::id(),
            'ref_no' => "-",
            'invoice_id' => $invoice_id
            // 'userc_id' => Auth::id()
        ];
        $payment = save_update(new Payment(), $paymentData);
        if ($payment->invoice) {
            if ((float) $payment->amount == $payment->invoice->amount) {
                $payment->invoice->update([
                    'is_fully_paid' => 1,
                ]);
            } else {
                $payment->invoice->update([
                    'is_fully_paid' => 0,
                ]);
            }
        }
        // Create Payment Journal
        return $payment;
    }

    /**
     * Store Payment Details
     *
     * @param Request $request
     * @param [type] $paymentDetails
     * @param Order $order
     * @return Payment
     */
    protected function storePaymentBySquare(Request $request, \Systha\Jwellery\Domains\Shared\Services\Payments\SquarePaymentDetails $paymentDetails, mixed $order): mixed
    {
        $month = $paymentDetails->getCardDetails()->getCard()->getExpMonth();
        $paymentData = [
            // 'order_id' => $order->id,
            'table_id' => $order->id,
            'table_name' => 'orders',
            'payment_type' => $paymentDetails->getCardDetails()->getCard()->getCardBrand(),
            'gateway' => "Square",
            'cr_last4' => $paymentDetails->getCardDetails()->getCard()->getLast4(),
            'cr_exp_month' => $month,
            'cr_exp_year' => $request['expm'],
            'transaction_id' => $paymentDetails->getId(),
            'billing_zip_code' => $request->delivery_zip,
            'card_last_name' => $request->name_per_card ?: $this->name_per_card,
            'amount' => $paymentDetails->getAmountMoney()->getAmount() / 100,
            'ref_no' => $paymentDetails->getId(),
            // 'userc_id' => Auth::id()
        ];
        return Payment::create($paymentData);
    }

    /**
     * Store Payment Details
     *
     * @param Request $request
     * @param [type] $paymentDetails
     * @param Order $order
     * @return Payment
     */
    protected function storePaymentByStripe(Request $request, mixed $paymentDetails, mixed $order): mixed
    {
        $month = $paymentDetails['payment_method_details']['card']['exp_month'];
        $month = $month < 10 ? "0$month" : $month;
        $paymentData = [
            'table_id' => $order->id,
            'table_name' => 'orders',
            'payment_type' => $paymentDetails['payment_method_details']['card']['brand'],
            'gateway' => "Stripe",
            'cr_last4' => $paymentDetails['payment_method_details']['card']['last4'],
            'cr_exp_month' => $month,
            'cr_exp_year' => $request['expm'],
            'transaction_id' => $paymentDetails['id'],
            'billing_zip_code' => $request->delivery_zip,
            'card_last_name' => $request->name_per_card ?: $this->name_per_card,
            'amount' => $paymentDetails['amount'] / 100,
            'ref_no' => $paymentDetails['id'],
            // 'userc_id' => Auth::id()
        ];
        return Payment::create($paymentData);
    }

    /**
     * Store Payment Details
     *
     * @param Request $request
     * @param [type] $paymentDetails
     * @param Order $order
     * @return Payment
     */
    protected function storePaymentByPaypal(Request $request, mixed $paymentDetails, mixed $order): mixed
    {
        $cnum = explode('x', $paymentDetails['data']['credit_card']['number']);
        $card_num = $cnum[array_key_last($cnum)];
        $month = $paymentDetails['data']['credit_card']['expire_month'];
        $month = $month < 10 ? "0$month" : $month;
        $paymentData = [
            // 'order_id' => $order->id,
            'table_id' => $order->id,
            'table_name' => 'orders',
            'payment_type' => $paymentDetails['data']['credit_card']['type'],
            'gateway' => "Paypal",
            'cr_last4' => $card_num,
            'cr_exp_month' => $month,
            'cr_exp_year' => $paymentDetails['data']['credit_card']['expire_year'],
            'transaction_id' => $paymentDetails['data']['id'],
            'billing_zip_code' => $request->delivery_zip,
            'card_last_name' => $request->name_per_card ?: $this->name_per_card,
            'amount' => $paymentDetails['data']['amount']['total'],
            'ref_no' => $paymentDetails['data']['id'],
            // 'userc_id' => Auth::id()
        ];
        return Payment::create($paymentData);
    }

    // public function makeSignature(Request $request, Order $order, $type)
    // {
    //     $agent = new Agent();
    //     $signature = new SignatureLog();
    //     $signature->signature = $request->signature;
    //     if ($type === "pickup") {
    //         $signature->type = "Pickup";
    //         $message = "Pickup Signature signed Successfully";
    //     } else {
    //         $signature->type = "Delivery";
    //         $message = "Delivery Signature signed Successfully";
    //     }
    //     $signature->order_id = $order->id;
    //     $signature->fingerprint = request()->fingerprint();
    //     $signature->ip = request()->ip();
    //     $signature->operating_system = $agent->platform();
    //     $signature->browser = $agent->browser();
    //     $signature->device = $agent->device();
    //     $signature->signature_by = $request->signature_by;
    //     $signature->userc_id = null;
    //     $signature->save();

    //     if ($type === "pickup") {
    //         $order->order_status = "picked_up";
    //         $order->update();
    //         \Systha\Jwellery\Domains\Shared\Support\NotifyFactory::notify($order, new OrderMapper($order), [
    //             'url' => 'admin/order/detail/' . $order->id,
    //             'code' => 'order_pickup'
    //         ]);
    //     } else {
    //         $order->order_status = "delivered";
    //         $order->update();
    //         \Systha\Jwellery\Domains\Shared\Support\NotifyFactory::notify($order, new OrderMapper($order), [
    //             'url' => 'admin/order/detail/' . $order->id,
    //             'code' => 'order_delivery'
    //         ]);
    //     }

    //     return response()->json([
    //         "message" => $message,
    //         "data" => $signature
    //     ]);
    // }


    // review Mail
    public function reviewMail(Order $order)
    {
        $email_temp = EmailTemplate::where('code', 'review_mail')->first();
        if (!$email_temp) return response([
            'error' => 'Email Template not found!'
        ], 500);
        $logo = '<img src="' . URL::to('/') . '/admin/companylogo" style="width: 120px;" class="main-logo">';
        $email_temp->temp_html = str_replace("{" . 'logo' . "}", $logo, $email_temp->temp_html);

        $link = '';

        foreach ($order->items as $key =>  $item) {
            $url = URL::to("/Ecommerce/products/review/" . $order->id . "/" . $item->id);
            $link .= '<a href="' . $url . '">Link ' . ($key + 1) . '</a> &nbsp;';
        }

        $template = [
            'body' => $this->customTemplateRenderer(
                $this->clientFieldMapper($order->client, $link),
                $email_temp->temp_html
            ),
            'subject' => $email_temp->subject ?? '',
        ];
        $t = $order->client->contact ? $order->client->contact->email : $order->client->email;
        $data = [
            'message' => $template['body'],
            'to' => $t,
            'subject' => $template['subject'],
            'table' => 'reviews',
            'table_id' => $order->id
        ];
        $mail_id = $this->queuePendingEmail($data);
        if ($mail_id) {
            return response([
                'message' => 'Queued email to pending client'
            ], 200);
        } else {
            return response([
                'message' => $mail_id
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
        $mail->user_id = auth()->user()->id;
        $mail->from_email = auth()->user()->email;
        $mail->from_name = auth()->user()->name;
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


    public function getLoyaltyPointRate()
    {
        $maintenance = SiteSetting::where(['code' => 'loyalty_point_conversion', 'is_deleted' => 0])->first();

        if (!$maintenance) {
            $maintenance = SiteSetting::create([
                'code' => 'loyalty_point_conversion',
                'value' => '1000:10',
                'description' => 'Points to Dollar conversion rate ({point}:{dollar})',
                'is_deleted' => 0,
                'is_active' => 1,
                'created_at' => now(),
            ]);
        };
        $ratio = explode(':', $maintenance->value);
        $point = (float) $ratio[0];
        $dollar = (float) $ratio[1];
        return ($dollar / $point);
    }


    // for shipping

    /**
     * Send API request to USPS shipping API
     *
     * @return void
     */
    public function queueForShipment($request, $order, $shipping, $vendor)
    {
        $destination_address = $this->makeDestinationAddressForShipping($shipping);
        // if (!isset($destination_address['error'])) {
        $origin_address = $this->makeOriginAddressForShipping($order, $vendor);
        $price_array = $this->getShippingRates($order, $origin_address, $destination_address);
        $set_shipping_price = $this->setRatesOnDatabase($order, $price_array);
        $labels = $this->generateShippingLabels($order, $destination_address, $origin_address);
        // }
        // $shippings = $this->createShipping($order, $destination_address, $origin_address, $labels);
        // return $shippings;
    }


    /**
     * Make destination address using USPS standard
     *
     * @param object $shipping
     * @return array
     */
    public function makeDestinationAddressForShipping($shipping)
    {
        $data = [
            'Apartment' => $shipping->add2,
            'Address' => $shipping->add1,
            'City' => $shipping->city,
            'State' => $shipping->state,
            'Zip' => $shipping->zip,
        ];
        $destination = new SysthaUsps();
        $return_add = $destination->validate($data);
        return $return_add;
    }

    /**
     * Make Origin address using USPS standards
     *
     * @param object $order
     * @param object $vendor
     * @return void
     */
    public function makeOriginAddressForShipping($order, $vendor)
    {
        if ($order->location_id) {
            $location = VendorLocation::find($order->location_id);
        } else {
            $location = $vendor->locations()->latest()->first();
        }

        $data = [
            'Apartment' => $location->add1,
            'Address' => $location->add2,
            'City' => $location->city,
            'State' => $location->state,
            'Zip' => $location->zip,
        ];
        $origin = new SysthaUsps();
        $return_add = $origin->validate($data);
        return $return_add;
    }

    // public function getShippingRates($order, $origin_address, $destination_address)
    // {
    //     $shipment = new Shipment;
    //     $shipment
    //         ->setFromIsResidential(false)
    //         ->setFromStateProvinceCode($origin_address['address']['State'])
    //         ->setFromPostalCode($origin_address['address']['Zip5'])
    //         ->setFromCountryCode('US')
    //         ->setToIsResidential(true)
    //         ->setToPostalCode($destination_address['address']['Zip5'])
    //         ->setToCountryCode('US');

    //     foreach ($order->items as $key => $item) {
    //         $weight_kg = floatval($item->inventory->product->weight);
    //         $wt_in_pounds = $weight_kg * 2.205;
    //         $pounds = floor($wt_in_pounds);
    //         $ounces = $wt_in_pounds - $pounds;
    //         array_push($pkg_array, [
    //             'pounds' => $pounds,
    //             'ounces' => $ounces,
    //             'origin' => $origin_address['address']['Zip5'],
    //             'destination' => $destination_address['address']['Zip5'],
    //         ]);
    //         $package = new Package;
    //         $package
    //             ->setLength(0)
    //             ->setWidth(0)
    //             ->setHeight(0)
    //             ->setWeight($pounds);

    //         $shipment->addPackage($package);
    //     }

    //     $usps = new Rate([
    //         'prod'     => true,
    //         'username' => '180SYSTH7577',
    //         'password' => '032JC55HT400',
    //         'shipment' => $shipment,
    //         'approvedCodes'  => [
    //             '1', // 1-3 business days
    //             '4', // 2-8 business days
    //         ],
    //     ]);
    //     // $rate = new Usps();
    //     // $rate->getRate($pkg_array);
    //     return $usps;
    // }


    /**
     * Get shipping price for all items on order
     *
     * @param object $order
     * @param object $origin_address
     * @param object $destination_address
     * @return array
     */
    public function getShippingRates($order, $origin_address, $destination_address)
    {
        $rates = new SysthaUsps();
        $pkg_array = [];
        foreach ($order->items as $item) {
            $weight_kg = $item->inventory->product->weight;
            $conv_wt = $weight_kg * 2.205;
            $pounds = floor($conv_wt);
            $ounces = $conv_wt - $pounds;
            array_push($pkg_array, [
                'pounds' => $pounds,
                'ounces' => $ounces,
                'origin' => $origin_address['address']['Zip5'],
                'destination' => $destination_address['address']['Zip5'],
            ]);
        }
        return $rates->getPkgRate($pkg_array);
    }


    public function setRatesOnDatabase($order, $prices)
    {
        foreach ($order->items as $key => $item) {
            $item->shipping_cost_cents = $prices[$key]['Price'];
            $item->update();
        }
    }

    /**
     * Generate Shipping Label and tracking number
     *
     * @param object $order
     * @param array $destination_address
     * @param array $origin_address
     * @return void
     */
    public function generateShippingLabels($order, $destination_address, $origin_address)
    {
        $labels = new SysthaUsps();
        $from = [
            'fname' => 'Suman',
            'lname' => 'Thapa',
            'company' => 'Systha Tech LLC',
            'add2' => $origin_address['address']['Address2'],
            'city' => $origin_address['address']['City'],
            'state' => $origin_address['address']['State'],
            'zip' => $origin_address['address']['Zip5'],
        ];
        $to = [
            'name' => $order->client->fullName,
            'add2' => $destination_address['address']['Address2'],
            'city' => $destination_address['address']['City'],
            'state' => $destination_address['address']['State'],
            'zip' => $destination_address['address']['Zip5'],
            'apt' => $destination_address['address']['Address1'],
        ];
        $response_array = [];
        foreach ($order->items as $key => $item) {
            $weight_kg = $item->inventory->product->weight;
            $ounces = $weight_kg * 35.274;
            $label = $labels->createOpenLabel($from, $to, $ounces);
            $shipping = $this->storeShipping($order, $item, $origin_address, $destination_address, $label);
            array_push($response_array, $shipping);
        }
        return $response_array;
    }

    public function storeShipping($order, $item, $origin_address, $destination_address, $label)
    {
        $shipped_in_group = 0;
        $shipped_single = 0;
        if ($order->items()->count() > 1) {
            $shipped_in_group = 1;
            $shipped_single = 1;
        }
        $shipping = Shipping::create([
            'vendor_id' => $order->vendor_id ?: NULL,
            'client_id' => $order->client_id ?: NULL,
            'order_item_id' => $item->id,
            'tracking_no' => $label['tracking_no'],
            'tracking_url' => 'https://tools.usps.com/go/TrackConfirmAction_input',
            'item_weight' => $item->inventory->product->weight,
            'shipping_cost' => $item->shipping_cost_cents,
            'order_no' => $order->order_no,
            'shipping_provider' => $item->inventory->product->shipping_method ?: 'USPS',
            'status' => 'shipped',
            'shipped_by' => Auth::id() ?: NULL,
            'shipped_in_group' => $shipped_in_group,
            'shipped_single' => $shipped_single,
            'created_at' => date('Y-m-d H:i:s'),
            'userc_id' => Auth::id() ?: NULL
        ]);

        $shipping->origin()->create([
            'address1' => $origin_address['address']['Address1'],
            'address2' => $origin_address['address']['Address2'],
            'city' => $origin_address['address']['City'],
            'state' => $origin_address['address']['State'],
            'zip5' => $origin_address['address']['Zip5'],
            'zip4' => $origin_address['address']['Zip4'],
        ]);
        $shipping->destination()->create([
            'address1' => $destination_address['address']['Address1'],
            'address2' => $destination_address['address']['Address2'],
            'city' => $destination_address['address']['City'],
            'state' => $destination_address['address']['State'],
            'zip5' => $destination_address['address']['Zip5'],
            'zip4' => $destination_address['address']['Zip4'],
        ]);

        return $shipping;
    }


    public function guestCheckout(Request $request)
    {
        return $request->all();
    }




    public function checkCouponCode(Request $request)
    {
        $coupon = null;
        if (isset($_COOKIE['coupon'])) {
            $cookieController = new ApiCookieController();
            $x = $cookieController->getCookie(request(), 'coupon');
            $cdata = json_decode($x);
            $coupon = Coupon::where('code', $cdata->coupon_code)->where('is_deleted', 0)->first();
        }
        return response(['coupon' => $coupon], 200);
    }


    public function checkGiftCardValidity(Request $request, Client $client, string $code)
    {
        $giftcard = GiftCard::where(['client_id' => $client->id, 'vc_code' => $code, 'is_deleted' => 0])->first();

        if (!$giftcard) {
            return response(['message' => 'The code you entered is invalid.'], 422);
        }

        $available_amt = $giftcard->amount;

        if ($giftcard->amount < 1) {
            return response(['message' => 'The gift card has no redeemable amount left!'], 422);
        }

        if ($giftcard->redeems()->count()) {
            $available_amt = $giftcard->amount - $giftcard->redeems->sum('amount');
            if ($available_amt < 1) {
                return response(['message' => 'The gift card has no redeemable amount left!'], 422);
            }
        }

        return response(['data' => $giftcard, 'available_amt' => $available_amt], 200);
    }

     protected function queuePendingOrderEmail($data)
    {
        // dd($data);
        $to = [];
        array_push($to, $data['to']);
        $mail = new OnlineMail();
        $mail->table = $data['table'];
        $mail->table_id = $data['table_id'];
        $mail->user_id = $this->vendor->id;
        $mail->from_email = $this->vendor->email;
        $mail->from_name = $this->vendor->name;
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

        public function sendEmail($mailable, $vendor)
    {
        // $t = $mailable->order->client->contact ? $mailable->order->client->contact->email : $mailable->order->client->email;

        $t = $vendor;
        // $mailable = new VendorOrderCreatedMail($order);
        // $vendor_email = $vendor->contact->email ?? '';

        $data = [
            'message' => $mailable->render(),
            'to' =>  $t,
            'subject' => $mailable->subject,
            'table' => 'orders',
            'table_id' => $mailable->order->id
        ];
        // dd($data);
        // $mail_id = $this->makeOnlineMailLog($data);
        // $vendor->update([
        //     'no_of_email' => $vendor->no_of_email?$vendor->no_of_email+1:1
        // ]);
        $mail_id = $this->queuePendingOrderEmail($data);

        $try_email =  $this->sendOnlineMail($t, [], $data['message'], $mailable->subject, $mail_id);

        if ($try_email) {
            return true;
            return response([
                'message' => 'Email sent successfully',
                'vendor' => $vendor
            ]);
        } else {
            return response([
                'message' => 'Error'
            ], 500);
        }
    }

        protected function sendOnlineMail($to, $cc, $message, $subject, $mail){
        // dd($mail->id);
        // $emailSetup = getDefault('email_setup');
        $emailSetup = VendorDefault::where(['is_deleted'=>0,'property'=>'email_setup','vendor_id'=>$this->vendor->id])->first();
        $emailSetupValue = $emailSetup->value;
        $data = explode(":", $emailSetupValue);
        // dd($emailSetup);
        $data = explode(":", $emailSetup);
        if(count($data) > 3){
            $configurations['to'] = $to;
            $configurations['cc'] = $cc;
            $configurations['smtp_port'] = $data[1];
            $configurations['subject'] = $subject;
            $configurations['content_message'] = $message;
            $configurations['id'] = $mail->id;
            $configurations['smtp_host'] =   $data[0];
            $configurations['smtp_username'] = $data[2];
            $configurations['view_path'] = 'everythingnepali::mail.mail';
            $configurations['smtp_password'] = \Illuminate\Support\Facades\Crypt::encryptString($data[3]);
            if(isset($data[4])){
                $configurations['smtp_encryption'] = $data[4];
            }

            $configurations['from_name'] = getDefault('company_email');
            $configurations['from_email'] = getDefault('company_email');

            // dd($configurations);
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
}
