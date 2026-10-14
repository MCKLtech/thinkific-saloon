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
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Catalog\Bundle;

final class Bundles extends Request implements HasBody, HasRequestPagination, Paginatable
{
    protected Method $method = Method::POST;

    public ?string $after = null;

    use HasJsonBody;

    public function __construct(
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
     * @return Bundle[]
     */
    public function createDtoFromResponse(Response $response): array
    {
        $nodes = $response->json('data.site.bundles.nodes') ?? [];

        return array_map(fn ($bundle) => new Bundle(
            id: (string) $bundle['id'],
            name: (string) $bundle['name'],
            slug: (string) $bundle['slug'],
            enforcedOrder: (bool) ($bundle['enforcedOrder'] ?? false),
        ), $nodes);
    }

    protected function defaultBody(): array
    {
        $filter = array_filter($this->filter, fn ($v) => ! is_null($v));

        return [
            'query' => '
        query ThinkificSiteBundles($first: Int, $after: String, $filter: BundleFilter) {
  site {
    bundles(first: $first, after: $after, filter: $filter) {
      nodes {
        id
        name
        slug
        enforcedOrder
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
                'filter' => empty($filter) ? null : $filter,
            ]
        ];
    }

    public function paginate(Connector $connector): Paginator
    {
        return new class(connector: $connector, request: $this) extends CursorPaginator {
            protected function getNextCursor(Response $response): int|string
            {
                return $response->json('data.site.bundles.pageInfo.endCursor');
            }

            protected function isLastPage(Response $response): bool
            {
                return empty($response->json('data.site.bundles.pageInfo.hasNextPage'));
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
