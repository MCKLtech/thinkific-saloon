<?php

namespace WooNinja\ThinkificSaloon\DataTransferObjects\ExternalOrders;

class ExternalOrderTransaction
{
    public function __construct(
        public int|float $amount,
        public string    $currency,
        public ?string   $reference = null,
        public ?string   $action = null,
    )
    {
    }

    /**
     * Build the transaction payload, dropping unset optional fields.
     *
     * @return array
     */
    public function toArray(): array
    {
        return array_filter([
            'amount' => $this->amount,
            'currency' => $this->currency,
            'reference' => $this->reference,
            'action' => $this->action,
        ], fn($value) => $value !== null);
    }

}
