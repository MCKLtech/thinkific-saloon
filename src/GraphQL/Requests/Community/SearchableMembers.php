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
 * Paginated Community.searchableMembers.
 *
 * Same light node selection as Members: `community` is left null on the DTO for
 * list results. $search_term, $search_filters and $space_id are optional and
 * forwarded as null when empty.
 *
 * NOTE: `activatedAt` / `expiresAt` are deliberately NOT selected here - the
 * searchableMembers resolver 500s when either is requested (live-verified), so
 * those DTO fields stay null for search results. Use Members for those.
 */
final class SearchableMembers extends Request implements HasBody, HasRequestPagination, Paginatable
{
    use HasJsonBody;
    use MapsPosts;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string  $community_id,
        private readonly int     $per_page = 25,
        private readonly ?string $search_term = null,
        private readonly array   $search_filters = [],
        private readonly ?string $space_id = null,
        private readonly array   $orderBy = [],
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): array
    {
        $nodes = $response->json('data.community.searchableMembers.nodes') ?? [];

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
        $orderBy = array_filter($this->orderBy, fn ($v) => ! is_null($v));
        $searchFilters = array_filter($this->search_filters, fn ($v) => ! is_null($v));

        return [
            'query' => 'query CommunitySearchableMembers($communityId: ID!, $first: Int, $after: String, $orderBy: SearchableMemberOrderByInput, $searchFilters: [SearchFilters!], $searchTerm: String, $spaceId: ID) {
  community(id: $communityId) {
    searchableMembers(first: $first, after: $after, orderBy: $orderBy, searchFilters: $searchFilters, searchTerm: $searchTerm, spaceId: $spaceId) {
      pageInfo {
        endCursor
        hasNextPage
        hasPreviousPage
        startCursor
      }
      nodes {
        id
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
                'orderBy' => empty($orderBy) ? null : $orderBy,
                'searchFilters' => empty($searchFilters) ? null : $searchFilters,
                'searchTerm' => $this->search_term,
                'spaceId' => $this->space_id,
            ],
        ];
    }

    public function paginate(Connector $connector): Paginator
    {
        return $this->cursorPaginate($connector, 'data.community.searchableMembers');
    }
}
