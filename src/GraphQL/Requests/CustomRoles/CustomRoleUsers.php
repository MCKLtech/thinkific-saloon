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
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\CustomRoles\CustomRoleUser;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;

final class CustomRoleUsers extends Request implements HasBody, HasRequestPagination, Paginatable
{
    protected Method $method = Method::POST;

    public ?string $after = null;

    use HasJsonBody;

    public function __construct(
        private readonly string $custom_role_id,
        private readonly int $per_page = 50,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    /**
     * @return CustomRoleUser[]
     */
    public function createDtoFromResponse(Response $response): array
    {
        $nodes = $response->json('data.site.customRoleUsers.nodes') ?? [];

        return array_map(function (array $node): CustomRoleUser {
            $user = $node['user'] ?? null;

            return new CustomRoleUser(
                user: empty($user) ? null : new User(
                    id: (int) ($user['id'] ?? 0),
                    email: $user['email'] ?? null,
                    gid: $user['gid'] ?? null,
                    first_name: $user['firstName'] ?? null,
                    last_name: $user['lastName'] ?? null,
                ),
                assigned_at: isset($node['assignedAt']) ? Carbon::parse($node['assignedAt']) : null,
                all_resource_types: $node['allResourceTypes'] ?? [],
                resource_scopes: $node['resourceScopes'] ?? [],
            );
        }, $nodes);
    }

    protected function defaultBody(): array
    {
        return [
            'query' => 'query SiteCustomRoleUsers($customRoleId: ID!, $first: Int, $after: String) {
  site {
    customRoleUsers(customRoleId: $customRoleId, first: $first, after: $after) {
      pageInfo {
        endCursor
        hasNextPage
        hasPreviousPage
        startCursor
      }
      nodes {
        assignedAt
        allResourceTypes
        resourceScopes {
          resourceName
          resourceScopeId
          resourceScopeType
        }
        user {
          id
          gid
          email
          firstName
          lastName
        }
      }
    }
  }
}',
            'variables' => [
                'customRoleId' => $this->custom_role_id,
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
                return $response->json('data.site.customRoleUsers.pageInfo.endCursor');
            }

            protected function isLastPage(Response $response): bool
            {
                return empty($response->json('data.site.customRoleUsers.pageInfo.hasNextPage'));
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
