<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Community;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Connector;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\Contracts\HasRequestPagination;
use Saloon\PaginationPlugin\Contracts\Paginatable;
use Saloon\PaginationPlugin\Paginator;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\Concerns\MapsPosts;

/**
 * Paginated Community.trendingPosts.
 *
 * Uses the shared MapsPosts trait so the nodes map to Post DTOs exactly like
 * Community.posts. Only the light post field set is selected: trending posts
 * carry no nested attachments/replies, keeping the query cost bounded.
 */
final class TrendingPosts extends Request implements HasBody, HasRequestPagination, Paginatable
{
    use HasJsonBody;
    use MapsPosts;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $community_id,
        private readonly int    $per_page = 25,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): array
    {
        return $this->mapPostNodes($response->json('data.community.trendingPosts.nodes') ?? []);
    }

    protected function defaultBody(): array
    {
        $fields = $this->lightPostNodeFields();

        return [
            'query' => 'query CommunityTrendingPosts($communityId: ID!, $first: Int, $after: String) {
  community(id: $communityId) {
    trendingPosts(first: $first, after: $after) {
      pageInfo {
        endCursor
        hasNextPage
        hasPreviousPage
        startCursor
      }
      nodes {
        ' . $fields . '
      }
    }
  }
}',
            'variables' => [
                'communityId' => $this->community_id,
                'first' => $this->per_page,
                'after' => $this->after,
            ],
        ];
    }

    public function paginate(Connector $connector): Paginator
    {
        return $this->cursorPaginate($connector, 'data.community.trendingPosts');
    }
}
