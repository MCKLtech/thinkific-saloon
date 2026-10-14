<?php

namespace WooNinja\ThinkificSaloon\Requests\Collections;

use Carbon\Carbon;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\Contracts\Paginatable;
use WooNinja\ThinkificSaloon\DataTransferObjects\Collections\Collection;

final class Collections extends Request implements Paginatable
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly array $filters = [],
    ) {
    }

    public function resolveEndpoint(): string
    {
        return "collections";
    }

    protected function defaultQuery(): array
    {
        return $this->filters;
    }

    public function createDtoFromResponse(Response $response): array
    {
        return array_map(function (array $collection) {
            return new Collection(
                id: $collection['id'],
                name: $collection['name'],
                description: $collection['description'] ?? null,
                slug: $collection['slug'] ?? null,
                created_at: Carbon::parse($collection['created_at']),
                product_ids: $collection['product_ids'] ?? [],
                default: $collection['default'] ?? false,
            );
        }, $response->json('items'));
    }
}
