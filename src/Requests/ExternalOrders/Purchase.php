<?php

namespace WooNinja\ThinkificSaloon\Requests\ExternalOrders;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\DataTransferObjects\ExternalOrders\ExternalOrderTransaction;

final class Purchase extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly int                       $external_order_id,
        private readonly ExternalOrderTransaction  $transaction
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return "external_orders/{$this->external_order_id}/transactions/purchase";
    }

    protected function defaultBody(): array
    {
        return $this->transaction->toArray();
    }

}
