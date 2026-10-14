<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Groups;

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
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Groups\Group;

final class Groups extends Request implements HasBody, HasRequestPagination, Paginatable
{
    protected Method $method = Method::POST;

    public ?string $after = null;

    use HasJsonBody;

    public function __construct(
        private readonly int $per_page = 100,
        private readonly array $filter = [],
        private readonly array $orderBy = [],
        private readonly ?string $permission = null,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): array
    {
        $nodes = $response->json('data.site.groups.nodes') ?? [];

        return array_map(fn($group) => new Group(
            created_at: Carbon::parse($group['createdAt']),
            id: $group['id'],
            name: $group['name']
        ), $nodes);
    }

    protected function defaultBody(): array
    {
        $filter  = array_filter($this->filter, fn ($v) => ! is_null($v));
        $orderBy = array_filter($this->orderBy, fn ($v) => ! is_null($v));

        return [
            'query' => '
        query ThinkificSiteGroups($first: Int, $after: String, $filter: GroupFilterInput, $orderBy: GroupOrderByInput, $permission: GroupPermission) {
  site {
    groups(first: $first, after: $after, filter: $filter, orderBy: $orderBy, permission: $permission) {
      nodes {
        name
        id
        createdAt
      }
      pageInfo {
        endCursor
        hasNextPage
        hasPreviousPage
        startCursor
      }
    }
  }
}',
            'variables' => [
                'first' => $this->per_page,
                'after' => $this->after,
                'filter' => empty($filter) ? null : $filter,
                'orderBy' => empty($orderBy) ? null : $orderBy,
                'permission' => $this->permission,
            ]
        ];

    }


    public function paginate(Connector $connector): Paginator
    {
        return new class(connector: $connector, request: $this) extends CursorPaginator {
            protected function getNextCursor(Response $response): int|string
            {
                return $response->json('data.site.groups.pageInfo.endCursor');
            }

            protected function isLastPage(Response $response): bool
            {
                return empty($response->json('data.site.groups.pageInfo.hasNextPage'));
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