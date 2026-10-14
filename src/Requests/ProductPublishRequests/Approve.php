<?php

namespace WooNinja\ThinkificSaloon\Requests\ProductPublishRequests;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\Traits\RequestTrait;

final class Approve extends Request implements HasBody
{
    use HasJsonBody;
    use RequestTrait;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly int $request_id,
        private readonly array $payload = [],
    ) {
    }

    public function resolveEndpoint(): string
    {
        return "product_publish_requests/{$this->request_id}/approve";
    }

    protected function defaultBody(): array
    {
        return $this->removeEmptyArrayValues($this->payload);
    }
}
