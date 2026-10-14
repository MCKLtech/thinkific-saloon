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
 * Paginated Community.posts.
 *
 * Deliberately does NOT select nested `replies`: nesting a connection inside a
 * paginated connection multiplies the query cost and Thinkific rejects any
 * single request costing more than 1000 points. Replies are fetched separately
 * per post (see Post / Replies and CommunityService::thread()).
 */
final class Posts extends Request implements HasBody, HasRequestPagination, Paginatable
{
    use HasJsonBody;
    use MapsPosts;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $community_id,
        private readonly array  $filter = [],
        private readonly array  $orderBy = [],
        private readonly int    $per_page = 25,
        private readonly int    $attachments_per_page = 10,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): array
    {
        return $this->mapPostNodes($response->json('data.community.posts.nodes') ?? []);
    }

    protected function defaultBody(): array
    {
        $filter  = array_filter($this->filter, fn ($v) => ! is_null($v));
        $orderBy = array_filter($this->orderBy, fn ($v) => ! is_null($v));
        $fields  = $this->postNodeFields($this->attachments_per_page);

        return [
            'query' => 'query CommunityPosts($communityId: ID!, $first: Int, $after: String, $filter: PostFilterInput, $orderBy: PostOrderByInput) {
  community(id: $communityId) {
    posts(first: $first, after: $after, filter: $filter, orderBy: $orderBy) {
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
                'filter' => empty($filter) ? null : $filter,
                'orderBy' => empty($orderBy) ? null : $orderBy,
            ],
        ];
    }

    public function paginate(Connector $connector): Paginator
    {
        return $this->cursorPaginate($connector, 'data.community.posts');
    }
}
