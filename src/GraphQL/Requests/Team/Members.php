<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Team;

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
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Team\TeamMember;

final class Members extends Request implements HasBody, HasRequestPagination, Paginatable
{
    protected Method $method = Method::POST;

    public ?string $after = null;

    use HasJsonBody;

    public function __construct(
        private readonly int $per_page = 50,
        private readonly array $filter = [],
        private readonly array $orderBy = [],
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    /**
     * @return TeamMember[]
     */
    public function createDtoFromResponse(Response $response): array
    {
        $nodes = $response->json('data.site.teamMembers.nodes') ?? [];

        return array_map(fn (array $member) => new TeamMember(
            gid: (string) ($member['gid'] ?? ''),
            full_name: (string) ($member['fullName'] ?? ''),
            email: (string) ($member['email'] ?? ''),
            first_name: $member['firstName'] ?? null,
            last_name: $member['lastName'] ?? null,
            lifecycle_state: $member['lifecycleState'] ?? null,
            date_added: isset($member['dateAdded']) ? Carbon::parse($member['dateAdded']) : null,
            role_slugs: $member['roleSlugs'] ?? [],
            roles: $member['roles'] ?? [],
        ), $nodes);
    }

    protected function defaultBody(): array
    {
        $filter  = array_filter($this->filter, fn ($v) => ! is_null($v));
        $orderBy = array_filter($this->orderBy, fn ($v) => ! is_null($v));

        return [
            'query' => 'query ThinkificSiteTeamMembers($first: Int, $after: String, $filter: TeamMemberFilterInput, $orderBy: TeamMemberOrderByInput) {
  site {
    teamMembers(first: $first, after: $after, filter: $filter, orderBy: $orderBy) {
      pageInfo {
        endCursor
        hasNextPage
        hasPreviousPage
        startCursor
      }
      nodes {
        gid
        fullName
        email
        firstName
        lastName
        lifecycleState
        dateAdded
        roleSlugs
        roles
      }
    }
  }
}',
            'variables' => [
                'first' => $this->per_page,
                'after' => $this->after,
                'filter' => empty($filter) ? null : $filter,
                'orderBy' => empty($orderBy) ? null : $orderBy,
            ],
        ];
    }

    public function paginate(Connector $connector): Paginator
    {
        return new class(connector: $connector, request: $this) extends CursorPaginator {
            protected function getNextCursor(Response $response): int|string
            {
                return $response->json('data.site.teamMembers.pageInfo.endCursor');
            }

            protected function isLastPage(Response $response): bool
            {
                return empty($response->json('data.site.teamMembers.pageInfo.hasNextPage'));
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
