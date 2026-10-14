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
 * Paginated Post.replies - walks a single post's replies connection.
 *
 * Reply nodes use the light field set (no nested attachments/replies), so
 * paging through replies cannot multiply cost the way a nested replies
 * connection on a paginated post list would.
 */
final class Replies extends Request implements HasBody, HasRequestPagination, Paginatable
{
    use HasJsonBody;
    use MapsPosts;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $post_id,
        private readonly int    $per_page = 25,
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
        return $this->mapPostNodes($response->json('data.post.replies.nodes') ?? []);
    }

    protected function defaultBody(): array
    {
        $orderBy = array_filter($this->orderBy, fn ($v) => ! is_null($v));
        $fields  = $this->lightPostNodeFields();

        return [
            'query' => 'query PostReplies($postId: ID!, $first: Int, $after: String, $orderBy: PostOrderByInput) {
  post(id: $postId) {
    replies(first: $first, after: $after, orderBy: $orderBy) {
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
                'postId' => $this->post_id,
                'first' => $this->per_page,
                'after' => $this->after,
                'orderBy' => empty($orderBy) ? null : $orderBy,
            ],
        ];
    }

    public function paginate(Connector $connector): Paginator
    {
        return $this->cursorPaginate($connector, 'data.post.replies');
    }
}
