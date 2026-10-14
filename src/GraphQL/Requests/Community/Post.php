<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Community;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\Post as PostDto;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\Concerns\MapsPosts;

/**
 * Fetch a single Post with its first page of direct replies.
 *
 * Replies use a light field set (no nested attachments/replies) so that the
 * reply connection never runs away in cost. When a post has more replies than
 * the page size, the DTO reports hasMoreReplies = true and repliesEndCursor;
 * drain them with Replies (see CommunityService::thread()).
 */
final class Post extends Request implements HasBody
{
    use HasJsonBody;
    use MapsPosts;

    protected Method $method = Method::POST;

    /** Cursor into the post's replies connection (settable for draining). */
    public ?string $repliesAfter = null;

    public function __construct(
        private readonly string $id,
        private readonly int    $replies_per_page = 10,
        ?string                 $replies_after = null,
        private readonly array  $orderBy = [],
    )
    {
        $this->repliesAfter = $replies_after;
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): PostDto
    {
        return $this->mapPostNode($response->json('data.post') ?? []);
    }

    protected function defaultBody(): array
    {
        $orderBy = array_filter($this->orderBy, fn ($v) => ! is_null($v));
        $fields  = $this->postNodeFields();
        $replies = $this->lightPostNodeFields();

        return [
            'query' => 'query PostById($id: ID!, $repliesFirst: Int, $repliesAfter: String, $orderBy: PostOrderByInput) {
  post(id: $id) {
    ' . $fields . '
    replies(first: $repliesFirst, after: $repliesAfter, orderBy: $orderBy) {
      pageInfo {
        endCursor
        hasNextPage
      }
      nodes {
        ' . $replies . '
      }
    }
  }
}',
            'variables' => [
                'id' => $this->id,
                'repliesFirst' => $this->replies_per_page,
                'repliesAfter' => $this->repliesAfter,
                'orderBy' => empty($orderBy) ? null : $orderBy,
            ],
        ];
    }
}
