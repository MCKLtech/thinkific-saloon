<?php

namespace WooNinja\ThinkificSaloon\DataTransferObjects\ExternalOrders;

class CreateExternalOrder
{
    public function __construct(
        public string                    $payment_provider,
        public int                       $user_id,
        public int                       $product_id,
        public string                    $order_type,
        public ?ExternalOrderTransaction $transaction = null,
    )
    {
    }

}
