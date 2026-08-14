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

namespace Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Order;

use Systha\Jwellery\Domains\Shared\Models\SmsLog;
use Systha\Jwellery\Domains\Shared\Models\OnlineMail;
use Systha\Jwellery\Domains\Shared\Models\Maintenance;
use Illuminate\Support\Arr;
use Jenssegers\Agent\Agent;
use Systha\Jwellery\Domains\Shared\Models\EmailTemplate;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Systha\Jwellery\Domains\Shared\Models\File;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Systha\Jwellery\Domains\Shared\Models\Payment;
use Systha\Jwellery\Domains\Shared\Models\Cart;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\StateTax;
use Systha\Jwellery\Domains\Shared\Models\Transaction;
use Systha\Jwellery\Domains\Shared\Models\OrderTax;
use Systha\Jwellery\Domains\Shared\Models\Shipping;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Models\InvoiceHead;
use Systha\Jwellery\Domains\Shared\Models\OrderPrint;
use Systha\Jwellery\Domains\Shared\Models\SignatureLog;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;

use Systha\Jwellery\Domains\Shared\Support\OrderMapper;
use Systha\Jwellery\Domains\Shared\Support\NotifyFactory;
use Systha\Jwellery\Domains\Shared\Models\VendorClientLocation;
use Systha\Jwellery\Domains\Shared\Support\ScreenCapture;

use Systha\Jwellery\Domains\Shared\Services\ProgrammableSMS\SMSSender;
use Systha\Jwellery\Domains\Shared\Services\ShippingAPI\USPS\Usps as SysthaUsps;
use Systha\Jwellery\Domains\Shared\Controllers\Payment\PaymentController;
use Systha\Jwellery\Domains\Shared\Services\Payments\SquarePaymentDetails;
use Systha\firstimpression\Http\Controllers\Order\VendorOrderCreatedMail;
use Systha\firstimpression\Http\Controllers\Order\VendorClientOrderCreatedMail;


class FirstimpressionOrderApiController extends PaymentController
{
    protected $vendor, $invoice;
    public function __construct()
    {
        // Keep construction side-effect free so route discovery does not hit the database.
    }

    /**
     * generate order no for new order
     *
     * @return void
     */
    public function orderNo()
    {
        $order = Order::where('is_deleted', 0)->orderByDesc('created_at')->first();
        if (!$order) {
            return "#ORDR-" . str_pad(1, 5, 0, STR_PAD_LEFT);
        }
        $iterate = (int)str_replace('#ORDR-', "", $order->order_no) + 1;
        return "#ORDR-" . str_pad($iterate, 5, 0, STR_PAD_LEFT);
    }
    public function updateCart(Request $request, $cart)
    {
        $storeType = $this->client->store_type ?? 'RI';
        $realStoreType = $this->client->store_type ?? 'RI';
        if ($storeType == "FIR" || $storeType == "FHR") {
            $storeType = "RI";
        }

        foreach ($cart as $cartItem) {
            $inv = Inventory::find($cartItem['id']);
            $newInventory = $inv;
            if ($inv->code) {
                $newInventory = Inventory::where(["code" => $inv->code, "store_type" => $storeType])->first();
            } else {
                $newInventory = Inventory::where(["title_code" => $inv->title_code, "store_type" => $storeType])->first();
            }
            if ($newInventory) {
                $amount = in_array($realStoreType, ["RI", "FIR", "FHR"]) ? $newInventory['retail_price'] : $newInventory['amount'];
                $rowId = $cartItem['rowId'];
                // dd($newInventory->id);
                // Cart::update($rowId, ['id' => $newInventory->id]);
                Cart::update($rowId, [
                    'id' => $newInventory->id,
                    'price' => $amount
                ]);
            }
        }
        Cart::store($request->guest_token);
        // dd($cart);

    }

    public function storeOrder(Request $request)
    {
        // header('Access-Control-Allow-Origin:*');
        DB::beginTransaction();
        try {

            // 1. CLIENT CREATE
            $this->client = $this->createClient($request, $this->vendor ? $this->vendor->id : NULL);

            $store_type = $this->client->store_type ?? 'RI';
            Cart::instance($request->guest_token)->restore($request->guest_token);
            $cart = Cart::instance($request->guest_token)->content()->toArray();
            $this->updateCart($request, $cart);
            // dd($cart);
            // Cart::store($request->guest_token);
            // dd($this->client, $sub_total, $total_amount);
            // 2. SHIPPING AND BILLING ADDRESS
            $shipping = $this->createShipping($request);
            $billing = $shipping;

            // 3. CREATE ORDER
            $order = $this->createNewOrder($request, $shipping, $billing, $this->vendor ? $this->vendor->id : NULL);

            // dd($order);
            // dd($order);
            // 4. ORDER INVOICE
            $invoice = $this->makeOrderInvoice($order);
            $this->invoice = $invoice;

            // save transaction
            Transaction::create([
                "transaction_type" => "order",
                "client_type" => $this->client->client_type == 1 ? 'store' : 'client',
                "vendor_id" => $this->vendor->id,
                "store_id" => $this->client->client_type == 1 ? $this->client->id : null,
                "client_id" => $this->client->client_type == 1 ? null : $this->client->id,
                "order_id" => $order->id,
                "amount" => $order->total_amount,
                "invoice_id" => $this->invoice->id,
                "description" => $order->order_no . " invoice generated",
                "created_at" => now(),
            ]);
            $taxAmount = Cart::tax();
            // $tax = $this->addOrderTax($request, $order, $taxAmount);

            // 6. PAYMENT
            $this->makePayment($request, $order);

            // 7. NOTIFICATION AND MAIL

            // 8. FORMAT ORDER AND ITEMS FOR ORDER DETAIL
            $orderItems = $order->items()->get()->groupBy('group_id');
            $prints = OrderPrint::where('order_id', $order->id)->get()->groupBy('group_id')->toArray();
            $formattedItems = [];
            foreach ($orderItems as $key => $item) {
                $amount = 0;
                foreach ($item as $i) {
                    // $amount += ($i['amount'] * $i['quantity']);
                    $amount += ($i['retail_price'] * $i['quantity']);
                }
                $formattedItems[$key]['group_image'] = Arr::collapse($orderItems[$key]->toArray())['group_img'];
                $formattedItems[$key]['amount'] = $amount;
                $formattedItems[$key]['qty'] = $item[0]['quantity'];
                $formattedItems[$key]['items'] = $item->toArray();
                $formattedItems[$key]['prints'] = array_key_exists($key, $prints) ? $prints[$key] : [];
            }

            // $this->sendNotificationAlt($order);
            $conversation = $order->conversation()->create([
                "title" => $order->order_no,
                "userc_id" => $this->client->id,
            ]);

            // insert member in conversation
            $conversation->members()->updateOrCreate([
                "table_name" => 'clients',
                "table_id" => $this->client->id,
            ]);
            $conversation->members()->updateOrCreate([
                "table_name" => 'vendors',
                "table_id" => $this->vendor->id,
            ]);

            $client = \Systha\Jwellery\Domains\Auth\Models\Client::find($this->client->id);
            if (! $client) {
                DB::rollBack();

                return response([
                    'message' => 'Client not found.',
                ], 404);
            }
            $client->sendMessage(
                $this->vendor,
                implode('<br/>', [
                    "New order received",
                    "<a href='/#/order-detail/$order->id'>Go To $order->order_no</a>",
                    $clientName = "Name : $client->fname $client->lname",
                    $addr = "Address : $shipping->add1",
                    $addr1 = "$shipping->city, $shipping->state - $shipping->zip",
                ]),
                $conversation->id,
                "New Order Received"
            );


            Cart::instance($request->guest_token)->restore($request->guest_token);

            $this->generateInvoicePDF($invoice, $order);

            $this->sendEmail(new VendorClientOrderCreatedMail($order,$invoice, $formattedItems, $client->store_type), $this->client, $prints);
            $this->sendEmail(new VendorOrderCreatedMail($order,$invoice, $formattedItems, $client->store_type), $this->vendor, $prints);

            DB::commit();

            return response([
                "order_items" => $formattedItems,
                "order" => $order,
                "message" => "Order success"
            ]);
        } catch (\Exception $e) {
            return response(['message' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()], 500);
            DB::rollBack();
        }
    }
    public function generateInvoicePDF($invoice, $order)
    {
        $screenCapture = new ScreenCapture();
        $vendor = $order->vendor;

        $orderItems = $order->items()->get()->groupBy('group_id');
        $prints = OrderPrint::where('order_id', $order->id)->get()->groupBy('group_id')->toArray();
        $formattedItems = [];
        foreach ($orderItems as $key => $item) {
            $item_total = 0;
            $amount_total = 0;
            $retail_total = 0;

            foreach ($item as $i) {
                $item_total += ($i['item_price']);
                $amount_total += ($i['amount']);
                $retail_total += ($i['retail_price']);
            }
            $formattedItems[$key]['group_image'] = Arr::collapse($orderItems[$key]->toArray())['group_img'];
            $formattedItems[$key]['item_total'] = $item_total;
            $formattedItems[$key]['amount_total'] = $amount_total;
            $formattedItems[$key]['retail_total'] = $retail_total;
            $formattedItems[$key]['qty'] = $item[0]['quantity'];
            $formattedItems[$key]['prints'] = array_key_exists($key, $prints) ? $prints[$key] : [];
            $formattedItems[$key]['items'] = $item->toArray();
        }

        $path = ($invoice->is_fully_paid == 1) ? public_path() . '/images/paid.jpg' : public_path() . '/images/unpaid.jpg';
        $file_type = pathinfo($path, PATHINFO_EXTENSION);
        $data = file_get_contents($path);
        $logo = 'data:image/' . $file_type . ';base64,' . base64_encode($data);

        $invoice->logo = $logo;


        $viewTemplate = view('firstimpression::mail.invoice_pdf', compact('invoice', 'order', 'vendor', 'orderItems', 'formattedItems'));
        $pdf = $screenCapture->load($viewTemplate);

        $savePdf  = File::create([
            "file_name" => basename($pdf),
            "title" => trim($invoice->invoice_no, "#") . ".pdf",
            "table_name" => $invoice->getTable(),
            "table_id" => $invoice->id,
            "type" => "pdf",
        ]);
    }

    /**
     * Store new client of not logged in of does not exist
     *
     * @param [type] $request
     * @return void
     */
    public function createClient($request)
    {
        $client = Client::where('email', $request->email)->where('is_deleted', 0)->first();
        if (!$client) {
            $client = Client::create([
                'fname' => $request->fname,
                'mname' => $request->mname ?: '',
                'lname' => $request->lname ?: '',
                'email' => $request->email,
                'company_name' => $request->company_name,
                'phone_no' => $request->phone_no,
                'user_id' => Auth::check() ? Auth::id() : NULL,
                'is_active' => 1,
                'client_type' => 0,
                'store_type' => 'RI',
                'password' => $request->password ? Hash::make(base64_decode($request->password)) : Hash::make('password'),
                'vendor_id' => $this->vendor->id ?: NULL,
                'company_id' => $request->company_id ?: NULL,
                'state' => 'publish',
                'userc_id' => Auth::id() ?: NULL,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } else {
            $client->company_name = $request->company_name ? $request->company_name : $client->company_name;
            $client->update();
        }
        $this->storeClientContact($client, $request);
        $this->storeClientAddress($client, $request);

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
        // $contact = Contact::where([
        //     "email" => $client->email,
        //     "is_deleted"=>0,
        // ])->first();
        if ($client->address) {
            $client->contact()->update([
                "email" => $request->email,
                'mobile_no' => $request->phone_no,
                'mobile_no' => $request->phone_no,
            ]);
        } else {
            $client->contact()->create([
                "email" => $request->email,
                'mobile_no' => $request->phone_no,
                'mobile_no' => $request->phone_no,
            ]);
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
            'add1' => $request->add1 ?? '',
            'add2' => $request->add2 ?? '',
            'city' => $request->city ?? '',
            'state' => $request->state ?? '',
            'zip' => $request->zip ?? '',
            'country' => $request->country ?? '',
            'country_code' => $request->country_code ?? '',
            'lon' => $request->lng ?? '',
            'lat' => $request->lat ?? '',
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
        dd($client, $request->all());
    }



    public function getStoreType()
    {
        $store_type = "RI";
        if ($this->client->store_type == 'FI' || $this->client->store_type == 'FIR') {
            $store_type = "FI";
        } else if ($this->client->store_type == 'FH' || $this->client->store_type == 'FHR') {
            $store_type = "FH";
        }
        return $store_type;
    }
    public function createNewOrder($request, $shipping, $billing = NULL, $vendor_id = NULL)
    {
        // header('Access-Control-Allow-Origin:*');
        Cart::instance($request->guest_token)->restore($request->guest_token);
        Cart::store($request->guest_token);

        $subTotal = 0;
        $totalAmount = 0;
        $taxAmount = 0;
        $store_type = $this->client->store_type ?? 'RI';


        // dd($store_type)
        if (in_array($store_type, ["FHR", "FIR", "RI"])) {
            $subTotal = implode("", explode(",", Cart::subtotal()));
            $totalAmount = implode("", explode(",", Cart::total()));
            $taxAmount = implode("", explode(",", Cart::tax()));
        } else {
            foreach (Cart::content()->toArray() as $key => $inv) {
                $inventory = Inventory::find($inv['id']);

                $exactInv = Inventory::where([
                    "code" => $inventory->code,
                    "store_type" => $store_type
                ])->first();

                if (!$exactInv) {
                    $subTotal += $inventory["amount"];
                } else {
                    $subTotal += $exactInv["amount"];
                }
                // dd($inventory);
            }
            // $totalAmount = $subTotal;
        }


        $salesTax = $this->vendor->salesTax;
        $taxAmount = 0;

        if ($salesTax && isset($salesTax->value)) {
            $taxAmount = ($salesTax->value / 100) * $subTotal;
        }

        $totalAmount = $subTotal + $taxAmount;
        $totalAmount = round($totalAmount, 2);

        $invCode = "";
        $wholesaleAmount = 0;
        $retailAmount = 0;

        foreach (Cart::content()->toArray() as $key => $inv) {
            if (isset($inv['options']) && $inv['options'][2]->type == 'inv_main') {
                $invCode = isset($inv['options'][5]) ? $inv['options'][5]->inventory_code : '';
            }
            $inventory = Inventory::where(['id' => $inv['id']])->first();


            $wholesaleAmount += $inv['qty'] * $inventory->amount;
            $retailAmount += $inv['qty'] * $inventory->retail_price;
        }

        $groupedCart = [];
        foreach (Cart::content()->toArray() as $key => $inv) {
            if (array_key_exists('group_id', $inv['options'][0])) {
                $groupedCart[$inv['options'][0]->group_id][] = $inv;
            }
        }
        $order = Order::create([
            'table_name' => 'orders',
            'location_id' => $request->location_id ?: NULL,
            'order_no' => $this->orderNo(),
            'order_status' => 'confirmed',
            'shipping_status' => 'pending',
            'client_id' => $this->client ? $this->client->id : NULL,
            'vendor_id' => $vendor_id ?: NULL,
            'user_id' => $this->client ? $this->client->user_id : NULL,
            'shipping_addr_id' => $shipping->id,
            'billing_addr_id' => $billing ? $billing->id : $shipping->id,
            'extra_note' => $request->extra_note ? $request->extra_note : '',
            'userc_id' => Auth::id() ?: NULL,
            'created_at' => now(),
            // 'amount' => $retailAmount,
            // 'total_amount' => $total_amount,
            // 'wholesell_amount' => $amountWholesell,
            'amount' => $subTotal,
            'total_amount' => $totalAmount,
            'wholesell_amount' => $wholesaleAmount,
            'total_amount_retail' => $retailAmount,

            'inv_code' => $invCode,
            'po_number' => $request->po_number ?? null,
            'created_at' => now(),
        ]);
        $this->addOrderTax($request, $order, $taxAmount,$salesTax);

        foreach ($groupedCart as $key => $grp) {
            $item = Arr::collapse($grp);
            foreach ($item['options'][4]->prints as $print) {
                $data = $order->prints()->create([
                    "print_name" => !empty($print->print_name) ? $print->print_name : '',
                    "group_id" => $print->group_id,
                    "print_image" => isset($print->print_image) ? $print->print_image : '',
                    "print_index" => $print->print_index,
                ]);
                // return $print->engraving_lines;
                if (count($print->engraving_lines)) {
                    foreach ($print->engraving_lines as $engraving) {
                        $data->lines()->create([
                            "engraving_line" => $engraving->line,
                            "engraving_line_index" => $engraving->line_index,
                        ]);
                    }
                }
            }
        }


        // header('Access-Control-Allow-Origin:*');

        $formattedItem = [];
        foreach (Cart::content()->toArray() as $key => $inv) {
            // dd($inv);
            $inventory = Inventory::find($inv['id']);


            $newInv = Inventory::where([
                "code" => $inventory->code,
                "store_type" => $store_type,
            ])->first();

            if (!$newInv) {
                $newInv = $inventory;
            }

            $formattedItem = [
                'vendor_id' => $vendor_id,
                'inventory_id' => $newInv->id,
                'quantity' => $inv['qty'],
                'item_price' => $newInv->amount,
                'retail_price' => $newInv->retail_price,
                'amount' => $newInv['amount'],
                'group_id' => $inv['options'][0]->group_id,
                'group_img' => $inv['options'][1]->group_image,
                'item_type' => $inv['options'][2]->type,
                'inv_code' => $inv['options'][5]->inventory_code,
                'created_at' => $order->created_at,
            ];
            $order->items()->create($formattedItem);
        }
        // dd($formattedItem);
        return $order;
    }

    public function checkInventory(Inventory $inventory)
    {
        dd($inventory);
    }

    public function createShipping($request)
    {
        return Address::create([
            // 'table' => 'clients',
            // 'table_id' => $this->client->id,
            'first_name' => $request->fname,
            'middle_name' => $request->mname ?: '',
            'last_name' => $request->lname ?: '',
            'city' => $request->city,
            'state' => $request->state,
            'zip' => $request->zip,
            'add1' => $request->add1,
            'add2' => $request->apt ?: '',
            'lat' => $request->lat ?: '',
            'lon' => $request->lng ?: '',
            'country' => $request->country ?: '',
            'country_code' => $request->country_code ?: '',
            "address_type" => "shipping_billing"
        ]);
    }

    public function createBilling($request)
    {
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
            'country' => $request->country ?: '',
            'country_code' => $request->country_code ?: '',
            "address_type" => "shipping_billing"
        ]);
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


    public function addOrderTax($request, $order, $taxAmount, $salesTax)
    {
        // // header('Access-Control-Allow-Origin:*');
        // $ordertax = null;
        // $storeType = "RI";

        // if ($request->has('access_token')) {
        //     $storeType = $this->client->store_type;
        //     if ($storeType == 'RI') {
        //         $ordertax = $this->defaultOrderTax($request, $order, $taxAmount);
        //     } else {
        //         $data = [
        //             'type' => 'sales_tax',
        //             'tax_value' => 0,
        //             'tax_code' => "sales_tax",
        //             'applied_amount' => 0,
        //             'order_id' => $order->id,
        //         ];
        //         $ordertax = OrderTax::updateOrCreate($data);
        //     }
        // } else {
        //     $ordertax = $this->defaultOrderTax($request, $order, $taxAmount);
        // }
        
        $data = [
            'type' => 'sales_tax',
            'tax_value' => $salesTax->value,
            'tax_code' => "sales_tax",
            'applied_amount' => $taxAmount,
            'order_id' => $order->id,
        ];
        $ordertax = OrderTax::updateOrCreate($data);

        return $ordertax;
    }

    public function defaultOrderTax($request, $order, $taxAmount)
    {
        $ordertax = null;
        if ($request->state) {
            $tax = StateTax::where(['state' => $request->state, 'is_deleted' => 0])->first();
            if ($tax) {
                $data = [
                    'type' => $tax->tax_type,
                    'tax_value' => $tax->tax_value,
                    'tax_code' => "State Tax - " . $request->state,
                    'applied_amount' => $taxAmount,
                    'order_id' => $order->id,
                ];
                $ordertax = OrderTax::create($data);
            } else {
                $tax = $this->vendor->salesTax;
                if ($tax) {
                    $data = [
                        'type' => $tax->type,
                        'tax_value' => $tax->value,
                        'tax_code' => "sales_tax",
                        'applied_amount' => $taxAmount,
                        'order_id' => $order->id,
                    ];
                    $ordertax = OrderTax::updateOrCreate($data);
                }
            }
        } else {
            $tax = $this->vendor->salesTax;
            if ($tax) {
                $data = [
                    'type' => $tax->type,
                    'tax_value' => $tax->value,
                    'tax_code' => "sales_tax",
                    'applied_amount' => $taxAmount,
                    'order_id' => $order->id,
                ];
                $ordertax = OrderTax::updateOrCreate($data);
            }
        }

        return $ordertax;
    }



    /**
     * Send SMSs
     *
     */
    public function sendOrderSms($request, $order)
    {
        $request->request->add(['phone_number' => $request->phone_no]);

        $template = EmailTemplate::where('code', 'order_notification')
            ->where('is_deleted', 0)
            ->orderByDesc('updated_at')
            ->first();
        $message = (new OrderMapper($order))->mapper($template);
        $this->validate($request, [
            "phone_number" => "required"
        ]);

        if (default_company('send_order_sms') && default_company('send_order_sms') !== "true") {
            return response()->json(['message' => 'Send sms feature has been turned off'], 401);
        }

        $sms = new SMSSender(default_company('sms_sid'), default_company('sms_auth_token'));
        $response = $sms->sendSms(
            $request->phone_number,
            default_company('sms_phone_number'),
            $message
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
        // header('Access-Control-Allow-Origin:*');

        $total_amount = $order->total_amount;

        $status = 'confirmed';
        $order->update(['order_status' => $status, 'total_amount' => $total_amount]);

        // dd($request->check_payment);
        if ($request->check_payment == 2) {
            $paymentData = $this->mapPaymentData($request, $order);
            if ($request->gateway == 'square') {
                $paymentDetails = $this->withClient($this->client)->withRequest($request)->initSquarePayment($paymentData);
                $newpayment = $this->storePaymentBySquare($request, $paymentDetails, $order);
            } elseif ($request->gateway == 'authourize') {
                $paymentDetails = $this->withClient($this->client)->withRequest($request)->initPayment($paymentData);
                $newpayment = $this->storePayment($request, $paymentDetails, $order);
            } elseif ($request->gateway == 'stripe') {
                // dd($paymentData);
                $paymentDetails = $this->withClient($this->client)->withRequest($request)->initStripePayment($paymentData);
                // dd($paymentDetails);
                $newpayment = $this->storePaymentByStripe($request, $paymentDetails, $order);
                // save transaction
                Transaction::create([
                    "transaction_type" => "payment",
                    "client_type" => $this->client->client_type == 1 ? 'store' : 'client',
                    "vendor_id" => $this->vendor->id,
                    "store_id" => $this->client->client_type == 1 ? $this->client->id : null,
                    "client_id" => $this->client->client_type == 1 ? null : $this->client->id,
                    "order_id" => $order->id,
                    "invoice_id" => $this->invoice->id,
                    "amount" => $order->total_amount,
                    "payment_id" => $newpayment->id,
                    "description" => $order->order_no . " invoice paid",
                    "created_at" => now(),
                ]);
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
            Transaction::create([
                "transaction_type" => "payment",
                "client_type" => $this->client->client_type == 1 ? 'store' : 'client',
                "vendor_id" => $this->vendor->id,
                "store_id" => $this->client->client_type == 1 ? $this->client->id : null,
                "client_id" => $this->client->client_type == 1 ? null : $this->client->id,
                "order_id" => $order->id,
                "invoice_id" => $this->invoice->id,
                "amount" => $order->total_amount,
                "payment_id" => $newpayment->id,
                "description" => $order->order_no . " invoice paid",
                "created_at" => now(),
            ]);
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
        // if (!$request->code) {
        //     $request->request->add(['code' => $request->security_code]);
        // };
        // if (!$request->expy) {
        //     $request->request->add(['expy' => "20" . explode('/', $request->exp_date)[1]]);
        // };
        // if (!$request->expm) {
        //     $request->request->add(['expm' => explode('/', $request->exp_date)[0]]);
        // };
        // if (!$request->name_per_card) {
        //     $request->request->add(['name_per_card' => $order->client->fullName]);
        // };
        /**
         * End of Request Sanitization
         */

        return array_merge(
            [
                "first_name" => $order->client->fname,
                "last_name" => $order->client->lname,
                "email" => $order->client->email,
                "gateway" => $request->gateway ?: '-',
                "nonce" => $request->nonce ?: '-',
                "stripeToken" => $request->stripeToken ?: '-',
                "country" => $request->country ?? '',
                'name_per_card' =>  $request->fname . " " . $request->lname,
                // "amount" => NumberHelper::amount_format($order->amount),
                "amount" => $order->total_amount,
                "inv_number" => $order->order_no,
                "des" => "Order Made Successfully",
                "vendor" => $order->vendor,
            ],
            ["card" => str_replace(" ", "", $request->card ?: $request->card_num)],
            $request->only([
                'code',
                'expy',
                'expm',
                'zip',
                'email',
                'name_per_card'
            ])
        );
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
            'amount' => $order->amount,
            'userc_id' => Auth::id() ?? '',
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
    protected function storePaymentBySquare(Request $request, SquarePaymentDetails $paymentDetails, mixed $order) :mixed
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
        $payment = Payment::create($paymentData);
        $invoice = $payment->invoice;

        if (! $invoice) {
            return $payment;
        }

        if ((float) $payment->amount == $invoice->amount) {
            $invoice->update([
                'is_fully_paid' => 1,
            ]);
        } else {
            $invoice->update([
                'is_fully_paid' => 0,
            ]);
        }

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
    protected function storePaymentByStripe(Request $request, mixed $paymentDetails, mixed $order): mixed
    {
        $invoice_id = NULL;
        if (count($order->invoices) === 1) {
            $invoice_id = $order->invoices[0]->id;
        }
        $month = $paymentDetails['payment_method_details']['card']['exp_month'];
        $month = $month < 10 ? "0$month" : $month;
        $paymentData = [
            'order_id' => $order->id,
            'table_id' => $order->id,
            'table_name' => 'orders',
            'payment_type' => $paymentDetails['payment_method_details']['card']['brand'],
            'gateway' => "Stripe",
            'cr_last4' => $paymentDetails['payment_method_details']['card']['last4'],
            'cr_exp_month' => $month,
            'cr_exp_year' => $request['expm'],
            'transaction_id' => $paymentDetails['id'],
            'billing_zip_code' => $request->delivery_zip,
            'card_last_name' => $request->name_per_card ?? $request->lname,
            'amount' => $paymentDetails['amount'] / 100,
            'ref_no' => $paymentDetails['id'],
            // 'userc_id' => Auth::id()
        ];
        $payment = Payment::create($paymentData);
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

    public function makeSignature(Request $request, Order $order, $type)
    {
        $agent = new Agent();
        $signature = new SignatureLog();
        $signature->signature = $request->signature;
        if ($type === "pickup") {
            $signature->type = "Pickup";
            $message = "Pickup Signature signed Successfully";
        } else {
            $signature->type = "Delivery";
            $message = "Delivery Signature signed Successfully";
        }
        $signature->order_id = $order->id;
        $signature->fingerprint = request()->fingerprint();
        $signature->ip = request()->ip();
        $signature->operating_system = $agent->platform();
        $signature->browser = $agent->browser();
        $signature->device = $agent->device();
        $signature->signature_by = $request->signature_by;
        $signature->userc_id = null;
        $signature->save();

        if ($type === "pickup") {
            $order->order_status = "picked_up";
            $order->update();
            \Systha\Jwellery\Domains\Shared\Support\NotifyFactory::notify($order, new OrderMapper($order), [
                'url' => 'admin/order/detail/' . $order->id,
                'code' => 'order_pickup'
            ]);
        } else {
            $order->order_status = "delivered";
            $order->update();
            \Systha\Jwellery\Domains\Shared\Support\NotifyFactory::notify($order, new OrderMapper($order), [
                'url' => 'admin/order/detail/' . $order->id,
                'code' => 'order_delivery'
            ]);
        }

        return response()->json([
            "message" => $message,
            "data" => $signature
        ]);
    }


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


    public function getLoyaltyPointRate()
    {
        $maintenance = Maintenance::where(['code' => 'loyalty_point_rate', 'is_deleted' => 0])->first();
        if (!$maintenance) return 0.01;
        if ($maintenance->is_numeric_value) {
            return $maintenance->numeric_value;
        }
        return floatval($maintenance->string_value);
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
        if ($origin_address === null) {
            return null;
        }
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
     * @param object|null $vendor
     * @return array<string, mixed>|null
     */
    public function makeOriginAddressForShipping($order, $vendor)
    {
        if ($order->location_id) {
            $location = VendorClientLocation::find($order->location_id);
        } elseif ($vendor) {
            $location = $vendor->locations()->latest()->first();
        } else {
            return null;
        }

        if (! $location) {
            return null;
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

    public function sendEmail($mailable, $vendor, $prints)
    {
        // $t = $mailable->order->client->contact ? $mailable->order->client->contact->email : $mailable->order->client->email;
        // dd($prints);
        $t = $vendor->contact->email ?? '';
        // $mailable = new VendorOrderCreatedMail($order);
        $vendor_email = $vendor->contact->email ?? '';

        $data = [
            'message' => $mailable->render(),
            'to' =>  $vendor_email,
            'subject' => $mailable->subject,
            'table' => 'orders',
            'table_id' => $mailable->order->id,
            'pdf' => True,
        ];



        // $mail_id = $this->makeOnlineMailLog($data);
        // $vendor->update([
        //     'no_of_email' => $vendor->no_of_email?$vendor->no_of_email+1:1
        // ]);
        $mail_id = $this->queuePendingEmail($data);
        // dd($mail_id);
        foreach ($prints as $grp) {
            foreach ($grp as $print) {
                File::query()->insert([
                    'table_name' => 'Mail',
                    'table_id' => $mail_id['id'],
                    'file_name' => $print['print_image'],
                    'title' => 'csv file'

                ]);
            }
        }

        foreach ($mailable->attachments as $attachment) {
            // dd("here",basename($attachment["file"]));
            File::create([
                'table_name' => 'Mail',
                'table_id' => $mail_id['id'],
                "file_name" => basename($attachment["file"]),
                "title" => $attachment["options"]["as"],
                "type" => "pdf",
                "description" => "uploads",
            ]);
        }
        $try_email =  $this->sendOnlineMail($t, [], $data['message'], $mailable->subject, $mail_id);

        if ($try_email) {
            return true;
        } else {
            return response([
                'message' => 'Error'
            ], 500);
        }
    }
    protected function sendOnlineMail($to, $cc, $message, $subject, $mail)
    {
        // dd($mail->id);
        $emailSetup = getDefault('email_setup');
        // dd($emailSetup);
        $data = explode(":", $emailSetup);
        if (count($data) > 3) {
            $configurations['to'] = $to;
            $configurations['cc'] = $cc;
            $configurations['smtp_port'] = $data[1];
            $configurations['subject'] = $subject;
            $configurations['content_message'] = $message;
            $configurations['id'] = $mail->id;
            $configurations['smtp_host'] =   $data[0];
            $configurations['smtp_username'] = $data[2];
            $configurations['smtp_password'] = \Illuminate\Support\Facades\Crypt::encryptString($data[3]);
            if (isset($data[4])) {
                $configurations['smtp_encryption'] = $data[4];
            }

            $configurations['from_name'] = getDefault('company_name');
            $configurations['from_email'] =  getDefault('company_email');
            $configurations['pdf'] = True;

            try {
                $t = app()->makeWith('sendOnlineMail.mailer', $configurations);
                // dd($t);
                $mail->update([
                    'mail_folder' => 'SENT',
                    'is_active' => 0
                ]);
                return $t;
            } catch (\Exception $e) {

                // dd($e->getMessage(),$e->getLine(),$e->getFile());
                return response(["error" => $e->getMessage()], 422);
            }
        }
    }
}
