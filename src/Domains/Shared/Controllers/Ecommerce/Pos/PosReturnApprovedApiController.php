<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Pos;

use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Product;
use Systha\Jwellery\Domains\Shared\Models\Category;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Models\OrderItem;
use Systha\Jwellery\Domains\Shared\Models\OrderReturn;
use Systha\Jwellery\Domains\Shared\Models\RefundPayment;
use Systha\Jwellery\Domains\Shared\Models\ProductCategory;
use Systha\Jwellery\Domains\Shared\Models\ChatConversation;
use Systha\Jwellery\Domains\Shared\Models\OrderReturnDetail;
use Systha\Jwellery\Domains\Shared\Models\VendorPaymentCredential;
use Systha\systhaecommerce\Http\Controllers\VendorSupport\Mail\MailReturnsController;

class PosReturnApprovedApiController extends Controller
{
    public function posReturnApproved(Request $request)
    {
        DB::beginTransaction();
        try {
            $contact = auth('contact')->setToken($request->access_token)->userOrFail();
            $vendor = Vendor::find($contact->table_id);

            $stripe_credential = VendorPaymentCredential::where(['is_deleted' => 0, 'vendor_id' => $contact->table_id, 'is_default' => 1])->first();
            $ids = json_decode($request->item_ids, true);

            $items = OrderItem::where('is_deleted', 0)->whereIn('id', $ids)->orderBy('created_at', 'desc')->get()->groupBy('order_id');

            $now = Carbon::now();
            $payment_code = 'p_' . $now->format('YmdHisu');
            foreach ($items as $key => $item) {
                $order = Order::find($key);
                $payment_type = $order->payment->payment_type;
                $payment_type = 'cash';
                $items_sum = $item->sum('amount');
                $items_discount = $item->sum('discount_amount');
                $items_amount_with_tax = $this->addOrderTax($vendor, $items_sum);
                $order_transation_id = $order->payment->transaction_id;
                $total_amount = $items_sum + $items_amount_with_tax['tax_amount'];
                $order_item_amount = (int) floor($total_amount);
                if ($payment_type != 'cash') {
                    $stripe = new \Stripe\StripeClient($stripe_credential->val2);

                    $resp = $stripe->refunds->create(['charge' => $order_transation_id, 'amount' => strval($order_item_amount)]);
                } else {
                    $resp = ['status' => 'succeeded'];
                }
                $item_ids = $item->pluck('id')->toArray();

                if (strtolower($resp['status']) == 'succeeded') {
                    foreach ($item as $orderItem) {
                        // $order->update(['order_status' => 'return approved']);
                        $orderItem->update(['status' => 'return approved']);
                        $tax = $this->addOrderTax($vendor, $orderItem->amount);
                        $applied_tax = $tax['tax_amount'];
                        $tax_added_amount = $tax['amount'] + $applied_tax;
                        $orderReturn = OrderReturn::updateOrCreate([
                            'order_no' => $order->order_no,
                            'order_id' => $orderItem->order_id,
                            'order_item_id' => $orderItem->id,
                            'vendor_id' => $order->vendor_id ?: NULL,
                        ],
                            [
                                'date' => date('Y-m-d H:i:s'),
                                'order_no' => $order->order_no,
                                'item_name' => $orderItem->inventory->product->name . ' ( ' . $orderItem->inventory->name . ' )',
                                'order_id' => $orderItem->order_id,
                                'order_item_id' => $orderItem->id,
                                'vendor_id' => $order->vendor_id ?: NULL,
                                'price' => $tax_added_amount,
                                'tax' => $applied_tax ?? NULL,
                                'created_at' => date('Y-m-d H:i:s'),
                                'userc_id' => Auth::id() ?: NULL,
                            ]);
                        OrderReturnDetail::updateOrCreate([
                            'order_return_id' => $orderReturn->id,
                            'order_id' => $orderReturn->order_id,
                            'vendor_id' => $orderReturn->vendor_id ?: NULL,
                        ]
                            , [
                                'order_return_id' => $orderReturn->id,
                                'order_id' => $orderReturn->order_id,
                                'vendor_id' => $orderReturn->vendor_id ?: NULL,
                                'return_reason' => $request->return_reason,
                                'comment' => $request->comment ?? '',
                                'status' => 'refunded',
                                'userc_id' => Auth::id() ?: NULL,
                            ]);
                        RefundPayment::create([
                            'stripe_refund_id' => $resp->id ?? '-',
                            'transaction_id' => $resp->charge ?? '-',
                            'balance_transaction_id' => $resp->balance_transaction ?? '-',
                            'order_id' => $order->id,
                            'order_item_id' => $orderItem->id,
                            'order_return_id' => $orderReturn->id,
                            'refunded_amount' => $tax_added_amount,
                            'item_amount' => $orderItem->amount,
                            'tax_amount' => $applied_tax,
                            'payment_type' => $payment_type,
                            'is_cashout' => strtolower($payment_type) == 'cash' ? 1 : 0,
                            'group_id' => $payment_code,
                            'daily_denomination_id' => $order->payment ? $order->payment->daily_denomination_id:null,

                        ]);

                        $inv = Inventory::find($orderItem->inventory_id);
                        $invReturn = $inv->inv_return;
                        if ($invReturn) {
                            $invReturn = $invReturn + 1;
                        } else {
                            $invReturn = 1;
                        }
                        $inv->update(['inv_return' => $invReturn]);
                    }
                    $mailOrderItems = $this->mailOrderItems($item_ids);

                    $this->sendReturnEmails($mailOrderItems, $request, 'Order Return Approved');
                }

            }

            DB::commit();
            return response(['message' => 'Return Request processed!'], 200);
        } catch (\Exception $e) {
            // dd($e->getMessage(),$e->getLine());
            DB::rollBack();
            return response(["message" => $e->getMessage()], 500);
        }
    }

    protected function sendReturnEmails($orderItems, $request, $subject)
    {

        $vendor = $orderItems['order']->vendor;
        $orderItems['vendor'] = $vendor;
        $vendor_email = $vendor->contact ? $vendor->contact->email : $vendor->email;
        $client = $orderItems['order']['client'];
        $orderItems['client'] = $client;
        $client_email = $client['contact'] ? $client['contact']['email'] : $client['email'];
        $mailview = str_replace(' ', '-', $request->status);
        $emailFrom = env('MAIL_FROM_ADDRESS');
        // dd(default_company('company_email'));
        if (!$emailFrom) {
            $emailFrom = default_company('company_email');
        }
        // dd($mailview);

        if ($vendor_email != '') {

            Mail::to($vendor_email)->send((new MailReturnsController($orderItems, $mailview . '-mail-vendor', $subject, $emailFrom))
                ->subject($this->subject($request, 'vendor')));

            Mail::to($client_email)->send((new MailReturnsController($orderItems, $mailview . '-mail-client', $subject, $emailFrom))
                ->subject($this->subject($request, 'client')));

            // $this->sendEmail(new MailReturnsController($orderItems, $mailview . '-mail-client',$subject,$emailFrom), $client_email);
            // $this->sendEmail(new MailReturnsController($orderItems, $mailview . '-mail-vendor',$subject,$emailFrom), $vendor_email);
        }
    }

    public function addOrderTax($vendor, $amount)
    {
        $tax = $vendor->salesTax;
        $taxvalue = 0;
        $taxamount = 0;
        $type = '';
        if ($tax) {
            if ($tax->type == 'percentage') {
                $taxamount = $tax->value / 100 * $amount;
            } else {
                $taxamount = $tax->value;
            }

        }
        return ['amount' => $amount, 'tax_amount' => $taxamount];
        // return $amount + $taxamount;
    }

    protected function subject($request, $sendTo)
    {
        $mail = [];
        switch ($request->status) {
            case 'return request':
                $mail['vendor'] = 'Order Return Request';
                $mail['client'] = 'Order Return Request Received';
                break;

            case 'confirmed':
                $mail['vendor'] = 'Order Refunded';
                $mail['client'] = 'Order Refund Successful';
                break;

            default:
                # code...
                break;
        }

        return $mail[$sendTo] ?? $mail;
    }


    protected function mailOrderItems($itemIds)
    {

        $orderItems = OrderItem::with('order')->where('is_deleted', 0)->whereIn('id', $itemIds)->orderBy('created_at', 'desc')->get();
        // dd($orderItems);
        $data = [];
        if (count($orderItems) < 1) {
            return $data;
        }
        $order = $orderItems[0]['order'];

        // $reason = OrderReturnDetail::where('is_deleted', 0)->whereIn('_id', $request->group_id)->orderBy('created_at', 'desc')->get()->groupBy('group_id');
        $formattedReason = [];
        // $formattedItems['order'] = $order;
        $data = [
            'orderItems' => $orderItems,
            'reason' => $formattedReason['return_reason'] ?? '',
            'order' => $order,
        ];

        return $data;
    }
}
