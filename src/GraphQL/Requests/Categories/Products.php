<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Categories;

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
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Products\Product;

final class Products extends Request implements HasBody, HasRequestPagination, Paginatable
{
    protected Method $method = Method::POST;

    public ?string $after = null;

    use HasJsonBody;

    public function __construct(
        private readonly string $category_id,
        private readonly array $filter = [],
        private readonly int $per_page = 50,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    /**
     * @return Product[]
     */
    public function createDtoFromResponse(Response $response): array
    {
        $edges = $response->json('data.category.products.edges') ?? [];

        return array_map(function ($edge) {
            $node = $edge['node'];
            $item = $node['item'] ?? [];

            // Only courses can have certificates (bundles and communities don't)
            $hasCertificates = false;
            if (($node['itemType'] ?? null) === 'COURSE' && isset($item['certificates']['totalCount'])) {
                $hasCertificates = $item['certificates']['totalCount'] > 0;
            }

            return new Product(
                id: $node['id'],
                productable_id: $item['id'] ?? '',
                status: $node['status'],
                slug: $node['slug'],
                name: $node['name'],
                productable_type: $node['itemType'],
                hasCertificates: $hasCertificates
            );
        }, $edges);
    }

    protected function defaultBody(): array
    {
        $filter = array_filter($this->filter, fn ($v) => ! is_null($v));

        return [
            'query' => '
        query CategoryProducts($categoryId: ID!, $first: Int, $after: String, $filter: ProductFilter) {
  category(id: $categoryId) {
    products(first: $first, after: $after, filter: $filter) {
      edges {
        node {
          id
          name
          slug
          status
          itemType
          item {
            ... on Course {
              id
              name
              slug
              certificates(first: 1) {
                totalCount
              }
            }
          }
        }
      }
      pageInfo {
        hasNextPage
        endCursor
      }
    }
  }
}
',
            'variables' => [
                'categoryId' => $this->category_id,
                'first' => $this->per_page,
                'after' => $this->after,
                'filter' => empty($filter) ? null : $filter,
            ]
        ];
    }

    public function paginate(Connector $connector): Paginator
    {
        return new class(connector: $connector, request: $this) extends CursorPaginator {
            protected function getNextCursor(Response $response): int|string
            {
                return $response->json('data.category.products.pageInfo.endCursor');
            }

            protected function isLastPage(Response $response): bool
            {
                return empty($response->json('data.category.products.pageInfo.hasNextPage'));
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
