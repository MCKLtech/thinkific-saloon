<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Community;

use Carbon\Carbon;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Connector;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\Contracts\HasRequestPagination;
use Saloon\PaginationPlugin\Contracts\Paginatable;
use Saloon\PaginationPlugin\Paginator;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\CommunityUser;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\Concerns\MapsPosts;

/**
 * Paginated Community.members.
 *
 * The node selection is deliberately light: `community` is a NON_NULL field on
 * the CommunityUser type, but selecting it here would nest the whole community
 * object inside every member of a paginated connection. The DTO's $community is
 * therefore left null for list results; fetch it with the single CommunityUser
 * request when needed.
 */
final class Members extends Request implements HasBody, HasRequestPagination, Paginatable
{
    use HasJsonBody;
    use MapsPosts;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $community_id,
        private readonly int    $per_page = 25,
        private readonly array  $filter = [],
        private readonly array  $orderBy = [],
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): array
    {
        $nodes = $response->json('data.community.members.nodes') ?? [];

        return array_map(fn (array $node): CommunityUser => new CommunityUser(
            id: (string) $node['id'],
            activatedAt: isset($node['activatedAt']) ? Carbon::parse($node['activatedAt']) : null,
            expiresAt: isset($node['expiresAt']) ? Carbon::parse($node['expiresAt']) : null,
            community: null,
            user: isset($node['user']) ? $this->mapUserNode($node['user']) : null,
        ), $nodes);
    }

    protected function defaultBody(): array
    {
        $filter  = array_filter($this->filter, fn ($v) => ! is_null($v));
        $orderBy = array_filter($this->orderBy, fn ($v) => ! is_null($v));

        return [
            'query' => 'query CommunityMembers($communityId: ID!, $first: Int, $after: String, $filter: CommunityUserFilterInput, $orderBy: CommunityUserOrderByInput) {
  community(id: $communityId) {
    members(first: $first, after: $after, filter: $filter, orderBy: $orderBy) {
      pageInfo {
        endCursor
        hasNextPage
        hasPreviousPage
        startCursor
      }
      nodes {
        id
        activatedAt
        expiresAt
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
                'communityId' => $this->community_id,
                'first' => $this->per_page,
                'after' => $this->after,
                'filter' => empty($filter) ? null : $filter,
                'orderBy' => empty($orderBy) ? null : $orderBy,
            ],
        ];
    }

    public function paginate(Connector $connector): Paginator
    {
        return $this->cursorPaginate($connector, 'data.community.members');
    }
}
