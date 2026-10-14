<?php

namespace WooNinja\ThinkificSaloon\Requests\ExternalOrders;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\DataTransferObjects\ExternalOrders\CreateExternalOrder;
use WooNinja\ThinkificSaloon\DataTransferObjects\ExternalOrders\ExternalOrder;

final class Create extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly CreateExternalOrder $order
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return "external_orders";
    }

    protected function defaultBody(): array
    {
        return array_filter([
            'payment_provider' => $this->order->payment_provider,
            'user_id' => $this->order->user_id,
            'product_id' => $this->order->product_id,
            'order_type' => $this->order->order_type,
            'transaction' => $this->order->transaction?->toArray(),
        ], fn($value) => $value !== null);
    }

    public function createDtoFromResponse(Response $response): ExternalOrder
    {
        return new ExternalOrder(
            id: (int) $response->json('id'),
        );
    }

}
