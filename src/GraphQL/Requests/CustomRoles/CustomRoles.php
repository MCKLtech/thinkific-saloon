<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\CustomRoles;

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
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\CustomRoles\CustomRole as CustomRoleDto;

final class CustomRoles extends Request implements HasBody, HasRequestPagination, Paginatable
{
    protected Method $method = Method::POST;

    public ?string $after = null;

    use HasJsonBody;

    public function __construct(
        private readonly int $per_page = 50,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    /**
     * @return CustomRoleDto[]
     */
    public function createDtoFromResponse(Response $response): array
    {
        $nodes = $response->json('data.site.customRoles.nodes') ?? [];

        return array_map(fn (array $role) => new CustomRoleDto(
            id: (string) ($role['id'] ?? ''),
            name: (string) ($role['name'] ?? ''),
            slug: (string) ($role['slug'] ?? ''),
            description: $role['description'] ?? null,
            permissions: $role['permissions'] ?? [],
            assigned_user_count: (int) ($role['assignedUserCount'] ?? 0),
            created_at: isset($role['createdAt']) ? Carbon::parse($role['createdAt']) : null,
            updated_at: isset($role['updatedAt']) ? Carbon::parse($role['updatedAt']) : null,
        ), $nodes);
    }

    protected function defaultBody(): array
    {
        return [
            'query' => 'query ThinkificSiteCustomRoles($first: Int, $after: String) {
  site {
    customRoles(first: $first, after: $after) {
      pageInfo {
        endCursor
        hasNextPage
        hasPreviousPage
        startCursor
      }
      nodes {
        id
        name
        slug
        description
        permissions
        assignedUserCount
        createdAt
        updatedAt
      }
    }
  }
}',
            'variables' => [
                'first' => $this->per_page,
                'after' => $this->after,
            ],
        ];
    }

    public function paginate(Connector $connector): Paginator
    {
        return new class(connector: $connector, request: $this) extends CursorPaginator {
            protected function getNextCursor(Response $response): int|string
            {
                return $response->json('data.site.customRoles.pageInfo.endCursor');
            }

            protected function isLastPage(Response $response): bool
            {
                return empty($response->json('data.site.customRoles.pageInfo.hasNextPage'));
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
