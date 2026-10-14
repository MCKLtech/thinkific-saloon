<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Categories;

use Carbon\Carbon;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Catalog\Category as CategoryDto;

/**
 * Fetch a single Category by id.
 */
final class Category extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $id,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): ?CategoryDto
    {
        $category = $response->json('data.category');

        if (empty($category)) {
            return null;
        }

        return new CategoryDto(
            id: (string) $category['id'],
            name: (string) ($category['name'] ?? ''),
            slug: (string) ($category['slug'] ?? ''),
            description: $category['description'] ?? null,
            position: (int) ($category['position'] ?? 0),
            default: (bool) ($category['default'] ?? false),
            imageUrl: $category['imageUrl'] ?? null,
            createdAt: isset($category['createdAt']) ? Carbon::parse($category['createdAt']) : null,
            updatedAt: isset($category['updatedAt']) ? Carbon::parse($category['updatedAt']) : null,
        );
    }

    protected function defaultBody(): array
    {
        return [
            'query' => 'query CategoryById($id: ID!) {
  category(id: $id) {
    id
    name
    slug
    description
    position
    default
    imageUrl
    createdAt
    updatedAt
  }
}',
            'variables' => [
                'id' => $this->id,
            ],
        ];
    }
}
