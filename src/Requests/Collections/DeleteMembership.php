<?php

namespace WooNinja\ThinkificSaloon\Requests\Collections;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

final class DeleteMembership extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::DELETE;

    public function __construct(
        private readonly int $collection_id,
        private readonly array $product_ids,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return "collection_memberships/{$this->collection_id}";
    }

    protected function defaultBody(): array
    {
        return [
            'product_ids' => $this->product_ids,
        ];
    }
}
