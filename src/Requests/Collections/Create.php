<?php

namespace WooNinja\ThinkificSaloon\Requests\Collections;

use Carbon\Carbon;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\DataTransferObjects\Collections\Collection;
use WooNinja\ThinkificSaloon\DataTransferObjects\Collections\CreateCollection;
use WooNinja\ThinkificSaloon\Traits\RequestTrait;

final class Create extends Request implements HasBody
{
    use HasJsonBody;
    use RequestTrait;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly CreateCollection $collection,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return "collections";
    }

    protected function defaultBody(): array
    {
        return $this->removeEmptyArrayValues([
            'name' => $this->collection->name,
            'description' => $this->collection->description ?? null,
            'slug' => $this->collection->slug ?? null,
        ]);
    }

    public function createDtoFromResponse(Response $response): Collection
    {
        $responseData = $response->json();

        return new Collection(
            id: $responseData['id'],
            name: $responseData['name'],
            description: $responseData['description'] ?? null,
            slug: $responseData['slug'] ?? null,
            created_at: Carbon::parse($responseData['created_at']),
            product_ids: $responseData['product_ids'] ?? [],
            default: $responseData['default'] ?? false,
        );
    }
}
