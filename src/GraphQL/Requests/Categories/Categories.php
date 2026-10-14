<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Categories;

use Carbon\Carbon;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Connector;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\Contracts\HasRequestPagination;
use Saloon\PaginationPlugin\Contracts\Paginatable;
use Saloon\PaginationPlugin\CursorPaginator;
use Saloon\PaginationPlugin\Paginator;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Catalog\Category;

final class Categories extends Request implements HasBody, HasRequestPagination, Paginatable
{
    protected Method $method = Method::POST;

    public ?string $after = null;

    use HasJsonBody;

    public function __construct(
        private readonly int $per_page = 50,
        private readonly ?bool $exclude_default_category = null,
        private readonly ?bool $exclude_empty_categories = null,
        private readonly array $orderBy = [],
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    /**
     * @return Category[]
     */
    public function createDtoFromResponse(Response $response): array
    {
        $nodes = $response->json('data.site.categories.nodes') ?? [];

        return array_map(fn ($category) => new Category(
            id: (string) $category['id'],
            name: (string) $category['name'],
            slug: (string) $category['slug'],
            description: $category['description'] ?? null,
            position: (int) ($category['position'] ?? 0),
            default: (bool) ($category['default'] ?? false),
            imageUrl: $category['imageUrl'] ?? null,
            createdAt: isset($category['createdAt']) ? Carbon::parse($category['createdAt']) : null,
            updatedAt: isset($category['updatedAt']) ? Carbon::parse($category['updatedAt']) : null,
        ), $nodes);
    }

    protected function defaultBody(): array
    {
        $orderBy = array_filter($this->orderBy, fn ($v) => ! is_null($v));

        return [
            'query' => '
        query ThinkificSiteCategories($first: Int, $after: String, $excludeDefaultCategory: Boolean, $excludeEmptyCategories: Boolean, $orderBy: CategoryOrderByInput) {
  site {
    categories(first: $first, after: $after, excludeDefaultCategory: $excludeDefaultCategory, excludeEmptyCategories: $excludeEmptyCategories, orderBy: $orderBy) {
      nodes {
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
      pageInfo {
        endCursor
        hasNextPage
        hasPreviousPage
        startCursor
      }
    }
  }
}
',
            'variables' => [
                'first' => $this->per_page,
                'after' => $this->after,
                'excludeDefaultCategory' => $this->exclude_default_category,
                'excludeEmptyCategories' => $this->exclude_empty_categories,
                'orderBy' => empty($orderBy) ? null : $orderBy,
            ]
        ];
    }

    public function paginate(Connector $connector): Paginator
    {
        return new class(connector: $connector, request: $this) extends CursorPaginator {
            protected function getNextCursor(Response $response): int|string
            {
                return $response->json('data.site.categories.pageInfo.endCursor');
            }

            protected function isLastPage(Response $response): bool
            {
                return empty($response->json('data.site.categories.pageInfo.hasNextPage'));
            }

            protected function getPageItems(Response $response, Request $request): array
            {
                return $response->dto();
            }

            protected function applyPagination(Request $request): Request
            {
                if (is_null($this->currentResponse)) {
                    return $request;
                }

                $request->after = $this->getNextCursor($this->currentResponse);

                return $request;
            }
        };
    }
}
