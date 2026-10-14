<?php

namespace WooNinja\ThinkificSaloon\Requests\Collections;

use Saloon\Enums\Method;
use Saloon\Http\Request;

final class Delete extends Request
{
    protected Method $method = Method::DELETE;

    public function __construct(
        private readonly int $collection_id,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return "collections/{$this->collection_id}";
    }
}
