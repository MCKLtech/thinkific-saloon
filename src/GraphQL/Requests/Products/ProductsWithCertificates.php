<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Products;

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

final class ProductsWithCertificates extends Request implements HasBody, HasRequestPagination, Paginatable
{
    protected Method $method = Method::POST;

    public ?string $after = null;

    use HasJsonBody;

    public function __construct(
        private readonly int $per_page = 100,
        private readonly array $filter = [],
        private readonly array $orderBy = [],
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): array
    {
        $edges = $response->json('data.site.products.edges') ?? [];
        
        return array_map(function($edge) {
            $node = $edge['node'];
            $item = $node['item'] ?? [];
            
            // Determine if product has certificates
            // Only courses can have certificates (bundles and communities don't)
            $hasCertificates = false;
            if ($node['itemType'] === 'COURSE' && isset($item['certificates']['totalCount'])) {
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
        $orderBy = array_filter($this->orderBy, fn ($v) => ! is_null($v));

        return [
            'query' => '
        query FindProductsWithCertificates($first: Int, $after: String, $filter: ProductFilter, $orderBy: ProductOrderBy) {
  site {
    products(first: $first, after: $after, filter: $filter, orderBy: $orderBy) {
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
                'first' => $this->per_page,
                'after' => $this->after,
                'filter' => empty($filter) ? null : $filter,
                'orderBy' => empty($orderBy) ? null : $orderBy,
            ]
        ];
    }

    public function paginate(Connector $connector): Paginator
    {
        return new class(connector: $connector, request: $this) extends CursorPaginator {
            protected function getNextCursor(Response $response): int|string
            {
                return $response->json('data.site.products.pageInfo.endCursor');
            }

            protected function isLastPage(Response $response): bool
            {
                return empty($response->json('data.site.products.pageInfo.hasNextPage'));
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
