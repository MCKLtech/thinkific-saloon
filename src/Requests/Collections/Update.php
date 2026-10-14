<?php

namespace WooNinja\ThinkificSaloon\Requests\Collections;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\DataTransferObjects\Collections\CreateCollection;
use WooNinja\ThinkificSaloon\Traits\RequestTrait;

final class Update extends Request implements HasBody
{
    use HasJsonBody;
    use RequestTrait;

    protected Method $method = Method::PUT;

    public function __construct(
        private readonly int $collection_id,
        private readonly CreateCollection $collection,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return "collections/{$this->collection_id}";
    }

    protected function defaultBody(): array
    {
        return $this->removeEmptyArrayValues([
            'name' => $this->collection->name,
            'description' => $this->collection->description ?? null,
            'slug' => $this->collection->slug ?? null,
        ]);
    }
}
