<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Order;

use Systha\Jwellery\Domains\Shared\Models\OnlineMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Mail;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\OrderItem;
use Systha\Jwellery\Domains\Shared\Models\Transaction;
use Systha\Jwellery\Domains\Shared\Models\InvoiceHead;
use Systha\Jwellery\Domains\Shared\Models\InvoiceItem;
use Systha\Jwellery\Domains\Shared\Models\OrderReturn;
use Systha\Jwellery\Domains\Shared\Models\ChatConversation;
use Systha\Jwellery\Domains\Shared\Models\OrderReturnDetail;
use Systha\systhaecommerce\Lib\Filter\OrderItemFilter;
use Systha\systhaecommerce\Http\Controllers\VendorSupport\Mail\MailReturnsController;

class OrderReturnApiController extends Controller
{
    public function allData(Request $request)
    {
        $page = $request->pagination['page'] ?: 1;
        $perPage = $request->pagination['perpage'] ?: 50;
        $offset = ($page - 1) * $perPage;
        if ($request->sort) {
            $sort = $request->sort['sort'];
            $field = $request->sort['field'];
        } else {
            $sort = '';
            $field = '';
        }
        // $query = OrderItem::where('is_deleted', 0)->where('status', 'return request')
        $query = OrderItem::where('is_deleted', 0)->whereIn('status', ['confirmed', 'return approved', 'return received', 'refunded'])
            ->with('order.tax', 'order.client', 'inventory.product');
        // OrderSorter::getSorted($query);
        $queryFilter = new OrderItemFilter($request);
        $queryBuilder = $queryFilter->getQuery($query);
        $total = $queryBuilder->count();
        $paginatedBuilder =  $queryBuilder->limit($perPage)
            ->offset($offset);
        $data['meta'] = [
            "page" => $request->pagination["page"],
            "pages" => ceil($total / $perPage),
            "perpage" => $perPage,
            "total" => $total,
            "sort" => $sort,
            "field" => $field,
        ];

        $res = $paginatedBuilder->orderBy('created_at', 'desc')->get();

        $orderItems = $res->groupBy('group_id');

        $formattedItems = [];
        foreach ($orderItems as $key => $item) {
            $amount = 0;
            foreach ($item as $i) {
                $amount += ($i['amount'] * $i['quantity']);
            }
            $formattedItems[$key]['group_image'] = \Arr::collapse($orderItems[$key]->toArray())['group_img'];
            $formattedItems[$key]['amount'] = $amount;
            $formattedItems[$key]['qty'] = $item[0]['quantity'];
            $formattedItems[$key]['group_id'] = $item[0]['group_id'];
            $formattedItems[$key]['fingerprint_name'] = $item[0]['fingerprint_name'];
            $formattedItems[$key]['items'] = $item->toArray();
            if (isset($item[0]['engraving_line_1'])) {
                $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_1'];
            }
            if (isset($item[0]['engraving_line_2'])) {
                $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_2'];
            }
            if (isset($item[0]['engraving_line_3'])) {
                $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_3'];
            }
            if (isset($item[0]['engraving_line_4'])) {
                $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_4'];
            }
        }

        $data['data'] = $formattedItems;
        return response()->json($data);
    }

    public function returnRequestModal($id)
    {
        $ids = explode(",", $id);
        $orderItems = OrderItem::where('is_deleted', 0)->whereIn('group_id', $ids)->orderBy('created_at', 'desc')->get()->groupBy('group_id');

        $formattedItems = [];
        foreach ($orderItems as $key => $item) {
            $amount = 0;
            foreach ($item as $i) {
                $amount += ($i['amount'] * $i['quantity']);
            }
            $formattedItems[$key]['group_image'] = \Arr::collapse($orderItems[$key]->toArray())['group_img'];
            $formattedItems[$key]['amount'] = $amount;
            $formattedItems[$key]['group_id'] = $key;
            $formattedItems[$key]['status'] = $item[0]['status'];
            $formattedItems[$key]['qty'] = $item[0]['quantity'];
            $formattedItems[$key]['fingerprint_name'] = $item[0]['fingerprint_name'];
            $formattedItems[$key]['items'] = $item->toArray();
            if (isset($item[0]['engraving_line_1'])) {
                $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_1'];
            }
            if (isset($item[0]['engraving_line_2'])) {
                $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_2'];
            }
            if (isset($item[0]['engraving_line_3'])) {
                $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_3'];
            }
            if (isset($item[0]['engraving_line_4'])) {
                $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_4'];
            }
        }

        $item = $formattedItems;
        $reason = OrderReturnDetail::where('is_deleted', 0)->whereIn('group_id', $ids)->orderBy('created_at', 'desc')->get()->groupBy('group_id');

        $formattedReason = [];
        foreach ($reason as $key => $value) {
            foreach ($value as $k => $v) {
                $formattedReason['return_reason'] = $v['return_reason'];
            }
        }

        $reason = $formattedReason;

        return view('vendorstore::vendor.Content.stores.order.modal.return-request', compact('item', 'reason'));
    }

    public function returnConfirmModal($id)
    {
        $ids = explode(",", $id);
        $orderItems = OrderItem::where('is_deleted', 0)->whereIn('group_id', $ids)->orderBy('created_at', 'desc')->get()->groupBy('group_id');

        $formattedItems = [];
        foreach ($orderItems as $key => $item) {
            $amount = 0;
            foreach ($item as $i) {
                $amount += ($i['amount'] * $i['quantity']);
            }
            $formattedItems[$key]['group_image'] = \Arr::collapse($orderItems[$key]->toArray())['group_img'];
            $formattedItems[$key]['amount'] = $amount;
            $formattedItems[$key]['group_id'] = $key;
            $formattedItems[$key]['status'] = $item[0]['status'];
            $formattedItems[$key]['qty'] = $item[0]['quantity'];
            $formattedItems[$key]['fingerprint_name'] = $item[0]['fingerprint_name'];
            $formattedItems[$key]['items'] = $item->toArray();
            if (isset($item[0]['engraving_line_1'])) {
                $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_1'];
            }
            if (isset($item[0]['engraving_line_2'])) {
                $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_2'];
            }
            if (isset($item[0]['engraving_line_3'])) {
                $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_3'];
            }
            if (isset($item[0]['engraving_line_4'])) {
                $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_4'];
            }
        }

        $item = $formattedItems;
        $returnOrderDetails = OrderReturnDetail::where('is_deleted', 0)->whereIn('group_id', $ids)->orderBy('created_at', 'desc')->get()->groupBy('group_id');

        $formattedReturnOrderDetails = [];
        foreach ($returnOrderDetails as $key => $value) {
            foreach ($value as $k => $v) {
                $formattedReturnOrderDetails['return_reason'] = $v['return_reason'];
                $formattedReturnOrderDetails['comment'] = $v['comment'];
            }
        }

        // returnOrderDetail
        $rod = $formattedReturnOrderDetails;
        return view('vendorstore::vendor.Content.stores.order.modal.return-confirm', compact('item', 'rod'));
    }

    public function orderReturnRequest(Request $request)
    {
        $request->validate([
            'return_reason' => 'required',
            'order_id' => 'required',
            'items' => 'required',
        ], [
            'return_reason.required' => 'Please specify your reason for a return',
        ]);

        // $items = OrderItem::where('is_deleted', 0)->whereIn('group_id', $request->group_id)->orderBy('created_at', 'desc')->get()->groupBy('group_id');

        DB::beginTransaction();

        try {
            // if ($items) {
                $order = Order::find($request->order_id);
                $order->order_status = "return_request";
                $order->update([
                    "order_status" =>"return request",
                    "status" =>"return request",
                ]);
                $items = explode(",",$request->items);
                // return response(["items"=>$items],200);
                foreach ($items as $key => $itemId) {
          
                        $orderItem = OrderItem::find((int)$itemId);
                        // $orderItem->status = "return_request";
                        $orderItem->update([
                            "status" =>"return request"
                        ]);
                        // return response(["data"=>$orderItem],200);
                        // $orderItem->update(['status' => 'return_request']);
                        // $order = Order::where('is_deleted', 0)->where('id', $orderItem->order_id)->update(['status' => 'return_request']);
                    
                        $orderReturn = OrderReturn::updateOrCreate(
                            [
                                'order_no' => $order->order_no,
                                'order_id' => $order->id,
                                // 'group_id' => $v->group_id,
                                'order_item_id' => (int)$itemId,
                                // 'vendor_id' => $order->vendor_id ?: NULL,
                            ],
                            [
                                'order_no' => $order->order_no,
                                'item_name' => $orderItem->inventory->name,
                                'order_id' => $order->id,
                                // 'group_id' => $v->group_id,
                                'order_item_id' => (int)$itemId,
                                'vendor_id' => $order->vendor_id ?: NULL,
                                'price' => $orderItem->amount,
                                'tax' => $order->tax ? $order->tax->applied_amount : NULL,
                                // 'userc_id' => Auth::id() ?: NULL,
                            ]
                        );

                        OrderReturnDetail::updateOrCreate(
                            [
                                'order_return_id' => $orderReturn->id,
                                'order_id' => $orderReturn->order_id,
                                // 'group_id' => $orderReturn->group_id,
                                'vendor_id' => $orderReturn->vendor_id ?: NULL,
                            ],
                            [
                                'order_return_id' => $orderReturn->id,
                                'order_id' => $orderReturn->order_id,
                                // 'group_id' => $orderReturn->group_id,
                                'vendor_id' => $orderReturn->vendor_id ?: NULL,
                                'return_reason' => $request->return_reason,
                                'status' => 'return_request',
                                // 'userc_id' => Auth::id() ?: NULL,
                            ]
                        );

                }
                // send mail to vendor and client
                $mailOrderItems = $this->mailOrderItems($request);
                
                $this->sendReturnEmails($mailOrderItems, $request);

                // return response(["data"=>$mailOrderItems],200);
                // $item = OrderItem::where('is_deleted', 0)->whereIn('group_id', $request->group_id)->get();
            if (sizeof($items) > 0) {
                // $order = Order::find($request->order_id);
                $shipping = $order->shippingAddr;
                $conversation = ChatConversation::where(["table_name" => 'orders', "table_id" => $order->id])->first();
                $client = \Systha\Jwellery\Domains\Auth\Models\Client::find($order->client_id);
                // return response(['vendor'=>$client],200);
                $client->sendMessage($order->vendor, implode('<br/>', [
                    "Order Return Request",
                    "<a href='#' class='order' data-order='$order->id'>Go To Order</a>",
                ]), $conversation->id);
            }

            DB::commit();
            return response(['message' => 'Return Request processed!'], 200);
        } catch (\Exception $e) {
            // dd($e->getMessage(),$e->getLine());
            DB::rollBack();
            return response(["message" => $e->getMessage()." line ".$e->getLine()], 500);
        }
    }

    public function returnConfirm(Request $request)
    {

        $items = OrderItem::where('is_deleted', 0)->whereIn('group_id', $request->group_id)->orderBy('created_at', 'desc')->get()->groupBy('group_id');

        DB::beginTransaction();

        try {
            if ($items) {

                foreach ($items as $key => $item) {

                    foreach ($item as $k => $v) {
                        # code...

                        // update order item status
                        OrderItem::where('is_deleted', 0)->where('group_id', $v->group_id)->update(['status' => 'return approved']);
                        Order::where('is_deleted', 0)->where('id', $v->order_id)->update(['order_status' => 'return approved']);

                        $orderReturn = OrderReturn::updateOrCreate(
                            [
                                'order_no' => $v->order->order_no,
                                'order_id' => $v->order_id,
                                'group_id' => $v->group_id,
                                'order_item_id' => $v->id,
                                'vendor_id' => $v->order->vendor_id ?: NULL,
                            ],
                            [
                                'date' => date('Y-m-d H:i:s'),
                                'order_no' => $v->order->order_no,
                                'item_name' => $v->inventory->product->name . ' ( ' . $v->inventory->name . ' )',
                                'order_id' => $v->order_id,
                                'group_id' => $v->group_id,
                                'order_item_id' => $v->id,
                                'vendor_id' => $v->order->vendor_id ?: NULL,
                                'price' => $v->amount,
                                'tax' => $v->order->tax ? $v->order->tax->applied_amount : NULL,
                                'created_at' => date('Y-m-d H:i:s'),
                                'userc_id' => Auth::id() ?: NULL,
                            ]
                        );

                        OrderReturnDetail::updateOrCreate(
                            [
                                'order_return_id' => $orderReturn->id,
                                'order_id' => $orderReturn->order_id,
                                'group_id' => $orderReturn->group_id,
                                'vendor_id' => $orderReturn->vendor_id ?: NULL,
                            ],
                            [
                                'order_return_id' => $orderReturn->id,
                                'order_id' => $orderReturn->order_id,
                                'group_id' => $orderReturn->group_id,
                                'vendor_id' => $orderReturn->vendor_id ?: NULL,
                                'return_reason' => $request->return_reason,
                                'comment' => $request->comment,
                                'status' => $v->status,
                                'userc_id' => Auth::id() ?: NULL,
                            ]
                        );
                    }
                }

                // send mail to vendor and client
                // $mailOrderItems = $this->mailOrderItems($request);
                // dd($mailOrderItems);
                // $this->sendReturnEmails($mailOrderItems);
            }
            DB::commit();
            return response(['message' => 'Return Request processed!'], 200);
        } catch (\Exception $e) {
            // dd($e->getMessage(),$e->getLine());
            DB::rollBack();
            return response(["message" => $e->getMessage()], 500);
        }
    }

    protected function sendReturnEmails($orderItems, $request)
    {
        // $vendor = $orderItems['order']->vendor;
        $vendor = Order::find($request->order_id)->vendor;
        $client = Order::find($request->order_id)->client;

        // return response(["vendor_email"=>$vendor->contact->email,"client_email"=>$client->email],200);
        $orderItems['vendor'] = $vendor;

        $vendor_email = $vendor->contact ? $vendor->contact->email : $vendor->email;

        // $client = $orderItems['order']['client'];
        
        $orderItems['client'] = $client;
        
        $client_email = $client->email;
        
        // $mailview = str_replace(' ', '-', $request->status);
        
        $mailview = "return-request";
        if ($vendor_email != '') {
            Mail::to($vendor_email)->send((new MailReturnsController($orderItems, $mailview . '-mail-vendor',"Order Return Request", $client_email))
                ->subject($this->subject($request, 'vendor')));
        }

        Mail::to($client_email)->send((new MailReturnsController($orderItems, $mailview . '-mail-client',"Order Return Request", $vendor_email))
            ->subject($this->subject($request, 'client')));

        // $client_email_template = view('vendorstore::mail.' . $mailview . '-mail-client', compact('orderItems'))->render();

        //  dd($client_email_template);

        $data = [
            // 'message' => $client_email_template,
            'message'=>"success",
            'to' => $client_email,
            'subject' => $this->subject($request, 'client'),
            'table' => 'orders',
            'table_id' => $orderItems['order']['id'],
            'from_email' => $client->email,
            'from_name' => $client->fname." ".$client->lname,
            'user_id' => $client->id,
        ];
        // $this->makeOnlineMailLog($data);
    }

    protected function makeOnlineMailLog($data)
    {
        $to = [];
        array_push($to, $data['to']);
        $mail = new OnlineMail();
        $mail->table = $data['table'];
        $mail->table_id = $data['table_id'];
        // $mail->user_id = auth()->user()->id;
        // $mail->from_email = auth()->user()->email;
        // $mail->from_name = auth()->user()->name;
        $mail->user_id = $data['user_id'];
        $mail->from_email = $data['from_email'];
        $mail->from_name = $data['from_name'];
        $mail->to_email = json_encode($to);
        $mail->subject = $data['subject'];
        $mail->body = $data['message'];
        $mail->html_body = $data['message'];
        $mail->mail_folder = 'processing';
        $mail->is_active = 1;
        $mail->message_date = now();
        $mail->save();
        return $mail;
    }


    protected function mailOrderItems($request)
    {

        // $orderItems = OrderItem::with('order')->where('is_deleted', 0)->whereIn('group_id', $request->group_id)->orderBy('created_at', 'desc')->get()->groupBy('group_id');

        $formattedItems = [];
        $order = [];

        // foreach ($orderItems as $key => $item) {

        //     $amount = 0;
        //     foreach ($item as $i) {
        //         $amount += ($i['amount'] * $i['quantity']);
        //         $order = $i->order;
        //     }
        //     $formattedItems[$key]['group_image'] = \Arr::collapse($orderItems[$key]->toArray())['group_img'];
        //     $formattedItems[$key]['amount'] = $amount;
        //     $formattedItems[$key]['qty'] = $item[0]['quantity'];
        //     $formattedItems[$key]['fingerprint_name'] = $item[0]['fingerprint_name'];
        //     $formattedItems[$key]['items'] = $item->toArray();
        //     if (isset($item[0]['engraving_line_1'])) {
        //         $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_1'];
        //     }
        //     if (isset($item[0]['engraving_line_2'])) {
        //         $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_2'];
        //     }
        //     if (isset($item[0]['engraving_line_3'])) {
        //         $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_3'];
        //     }
        //     if (isset($item[0]['engraving_line_4'])) {
        //         $formattedItems[$key]['engraving_line'][] = $item[0]['engraving_line_4'];
        //     }
        // }

        // $reason = OrderReturnDetail::where('is_deleted', 0)->whereIn('group_id', $request->group_id)->orderBy('created_at', 'desc')->get()->groupBy('group_id');

        $items = explode(",",$request->items);
        foreach($items as $itemId){
            $item = OrderItem::find($itemId);
            $formattedItems[] = $item;
        }
        // $formattedReason = [];

        // foreach ($reason as $key => $value) {
        //     foreach ($value as $k => $v) {
        //         $formattedReason['group_id'] = $v['group_id'];
        //         $formattedReason[$key] = $v;
        //         $formattedReason['return_reason'] = $v['return_reason'];
        //     }
        // }

        // $order = Order::with('vendor','client')->where('is_deleted',0)->where('id',$formattedItems['order_id'])->first();
        // $formattedItems['order'] = $order;
        $order = Order::find($request->order_id);
        $data = [
            'orderItems' => $formattedItems,
            'reason' => $request->return_reason,
            'order' => $order,
        ];

        return $data;
    }

    public function updateStatusModal(Request $request, $groupid)
    {
        $orderItem = OrderItem::where('is_deleted', 0)->where('group_id', $groupid)->first();
        return view("vendorstore::vendor.Content.stores.order.modal.update-return-status-modal", compact('orderItem'));
    }

    public function updateReturnStatus(Request $request, $id)
    {
        $orderItems = $this->mailOrderItems($request, $id);
        DB::beginTransaction();
        $check = true;
        try {
            $item = OrderItem::where('is_deleted', 0)->where('group_id', $id);
            $item->update(['status' => $request->status]);
            // dump($item->get());
            // dd($item->status);

            $ord = OrderReturnDetail::where('is_deleted', 0)->where('group_id', $id);
            $ord->update(['status' => $request->status]);
            
            if ($request->status == 'refunded') {
                $check = $this->refundOrderItemInvoice($item, 'refund');
            }

            if ($request->status == 'return request' || $request->status == 'refunded') {
                if ($check == true) {
                    $mailOrderItems = $this->mailOrderItems($request);
                    $this->sendReturnEmails($mailOrderItems, $request);
                }
            }

            DB::commit();
            if ($check == false) {
                return response(["message" => 'Refund already requested!'], 500);
            } else {
                return response(['message' => 'Return Status Updated!'], 200);
            }
        } catch (\Exception $e) {
            // dd($e->getMessage(),$e->getLine());
            DB::rollBack();
            return response(["message" => $e->getMessage()." file name : - ".$e->getFile()], 500);
        }
    }

    protected function subject($request, $sendTo)
    {
        $mail = [];
        switch ($request->status) {
            case 'return request':
                $mail['vendor'] = 'Order Return Request';
                $mail['client'] = 'Order Return Request Received';
                break;

            case 'refunded':
                $mail['vendor'] = 'Order Refunded';
                $mail['client'] = 'Order Refund Successful';
                break;

            default:
                # code...
                break;
        }

        return $mail[$sendTo] ?? $mail;
    }

    public function refundOrderItemInvoice($item, $ttype)
    {
        $items = $item->get();
        $order = $items->first()->order;
        $invoice = $order->invoices->first();

        try {
            // dump($invoice->id);
            // dd(Transaction::where(['order_id' => $order->id, 'transaction_type' => $ttype, 'is_deleted' => 0, 'invoice_id' => $invoice->id])->count() > 0);
            if (Transaction::where(['order_id' => $order->id, 'transaction_type' => $ttype, 'is_deleted' => 0, 'invoice_id' => $invoice->id])->count() > 0 == true) {
                return false;
            } else {

                // create invoice
                $inv_head = new InvoiceHead;
                $inv_head->table_name = 'orders';
                $inv_head->table_id = $order->id;
                $inv_head->vendor_id = $order->vendor_id;
                $inv_head->client_id = $order->client_id;
                $inv_head->invoice_no = $this->orderNo();
                $inv_head->amount = $items->sum('amount');
                $inv_head->type = "credit";
                $inv_head->userc_id = \Auth::id();
                $inv_head->save();

                // create transaction
                $desc = [
                    'refund' => $order->order_no . ' Refunded',
                    'order' => $order->order_no . ' Invoice Generated',
                    'payment' => $order->order_no . ' Invoice Paid',
                ];
                $transaction = new Transaction;
                $transaction->transaction_type = 'refund';
                $transaction->client_type = $order->client->client_type == 1 ? 'store' : 'client';
                $transaction->vendor_id = $order->vendor_id;
                $transaction->store_id =  $order->client->client_type == 1 ? $order->client_id : '';
                $transaction->client_id = $order->client->client_type == 1 ? '' : $order->client_id;
                $transaction->order_id = $order->id;
                $transaction->invoice_id = $invoice->id;
                $transaction->description = $desc[$ttype];
                $transaction->amount = $inv_head->amount;
                $transaction->status = $inv_head->is_fully_paid == 1 ? 'paid' : 'unpaid';
                $transaction->userc_id = \Auth::id();
                $transaction->save();

                // create invoice items
                foreach ($items as $key => $i) {
                    $inv_item = new InvoiceItem;
                    $inv_item->invoice_head_id = $inv_head->id;
                    $inv_item->vendor_id = $order->vendor_id;
                    $inv_item->quantity = $i->quantity;
                    $inv_item->amount = $i->amount * $i->quantity;
                    $inv_item->userc_id = \Auth::id();
                    $inv_item->save();
                }
                return true;
            }
        } catch (\Exception $e) {
            throw $e;
            return response(["message" => $e->getMessage()], 500);
        }
    }

    public function orderNo()
    {
        $invoice = InvoiceHead::where('is_deleted', 0)->orderByDesc('created_at')->first();
        if (!$invoice) {
            return "#INV-" . str_pad(1, 5, 0, STR_PAD_LEFT);
        }
        $iterate = (int) str_replace('#INV-', "", $invoice->invoice_no) + 1;
        return "#INV-" . str_pad($iterate, 5, 0, STR_PAD_LEFT);
    }
}
