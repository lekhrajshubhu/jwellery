<?php

namespace Systha\Jwellery\Domains\Shared\Support;

use Illuminate\Database\Eloquent\Model;

class OrderMapper
{
    public function __construct(
        protected Model $order
    ) {
    }

    public function mapper(?object $template = null): string
    {
        $orderNo = $this->order->order_no ?? $this->order->id ?? 'order';

        if ($template && isset($template->template_location)) {
            return "Order {$orderNo} message";
        }

        return "Order {$orderNo} message";
    }
}
