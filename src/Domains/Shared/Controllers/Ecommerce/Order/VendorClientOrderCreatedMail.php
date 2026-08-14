<?php

namespace Systha\firstimpression\Http\Controllers\Order;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class VendorClientOrderCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $invoice;
    public $formattedItems;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($order,$invoice,$formattedItems)
    {
        //
        $this->order = $order;
        $this->invoice = $invoice;
        $this->formattedItems=$formattedItems;

    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $d=array();
        $d['invoice']=$this->invoice;
        $d['order']=$this->order;
        $d['fromattedItems']=$this->formattedItems;
        $this->subject('Your Order has been placed');

        return $this->view('firstimpression::page.email_template.mail-order-client-template')->with($d);
    }
}
