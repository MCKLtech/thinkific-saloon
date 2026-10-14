<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Bundles;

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

/**
 * Cursor-paginated item list for a single Bundle.
 *
 * Bundle.items returns ProductItemInterfaceConnection, a union of
 * Bundle, Community, Course, DigitalDownload, LiveEvent and Thinker. Only the
 * node id and __typename are selected, returned as ['id' => .., 'type' => ..]
 * arrays; hydrating every union member is intentionally out of scope.
 */
final class Items extends Request implements HasBody, HasRequestPagination, Paginatable
{
    protected Method $method = Method::POST;

    public ?string $after = null;

    use HasJsonBody;

    public function __construct(
        private readonly string $bundle_id,
        private readonly int $per_page = 50,
        private readonly array $filter = [],
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    /**
     * @return array<int, array{id: string, type: string}>
     */
    public function createDtoFromResponse(Response $response): array
    {
        $nodes = $response->json('data.bundle.items.nodes') ?? [];

        return array_map(fn ($node) => [
            'id' => (string) ($node['id'] ?? ''),
            'type' => (string) ($node['__typename'] ?? ''),
        ], $nodes);
    }

    protected function defaultBody(): array
    {
        $filter = array_filter($this->filter, fn ($v) => ! is_null($v));

        return [
            'query' => '
        query BundleItems($bundleId: ID!, $first: Int, $after: String, $filter: BundleItemsFilterInput) {
  bundle(id: $bundleId) {
    items(first: $first, after: $after, filter: $filter) {
      nodes {
        __typename
        ... on Bundle {
          id
        }
        ... on Community {
          id
        }
        ... on Course {
          id
        }
        ... on DigitalDownload {
          id
        }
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
                'bundleId' => $this->bundle_id,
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
                return $response->json('data.bundle.items.pageInfo.endCursor');
            }

            protected function isLastPage(Response $response): bool
            {
                return empty($response->json('data.bundle.items.pageInfo.hasNextPage'));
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
