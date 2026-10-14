<?php

namespace WooNinja\ThinkificSaloon\Requests\Collections;

use Carbon\Carbon;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use WooNinja\ThinkificSaloon\DataTransferObjects\Collections\Collection;

final class Get extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly int $collection_id,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return "collections/{$this->collection_id}";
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
