<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Community\Concerns;

use Carbon\Carbon;
use Saloon\Http\Connector;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\CursorPaginator;
use Saloon\PaginationPlugin\Paginator;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\Attachment;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\Post;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;

/**
 * Shared machinery for the community post/reply queries.
 *
 * Posts, SpacePosts, Post and Replies all read a PostConnection and map its
 * nodes to Post DTOs, so the node -> DTO mapping and the cursor paginator live
 * here. Only the connection *path* and the selected fields differ per request.
 *
 * Every optional field is null-coalesced: GraphQL omits fields the caller did
 * not select and may return null for nullable ones, and a past bug here came
 * from assuming such fields were always present.
 */
trait MapsPosts
{
    /** Outer cursor, set from pageInfo.endCursor by the paginator. */
    public ?string $after = null;

    /**
     * Map a Post node (or reply node) to a Post DTO.
     *
     * Replies are mapped without their own attachments/replies: the reply
     * field set is deliberately light to keep the query cost bounded. Any
     * nested `replies`/`attachments` keys simply are not selected, so they
     * default to empty.
     */
    protected function mapPostNode(array $node): Post
    {
        return new Post(
            id: (string) $node['id'],
            title: $node['title'] ?? null,
            content: $node['content'] ?? null,
            type: $node['type'] ?? null,
            depth: (int) ($node['depth'] ?? 0),
            replyCount: (int) ($node['replyCount'] ?? 0),
            author: isset($node['author']) ? $this->mapUserNode($node['author']) : null,
            createdAt: isset($node['createdAt']) ? Carbon::parse($node['createdAt']) : null,
            updatedAt: isset($node['updatedAt']) ? Carbon::parse($node['updatedAt']) : null,
            editedAt: isset($node['editedAt']) ? Carbon::parse($node['editedAt']) : null,
            lastInteractionAt: isset($node['lastInteractionAt']) ? Carbon::parse($node['lastInteractionAt']) : null,
            pinnedAt: isset($node['pinnedAt']) ? Carbon::parse($node['pinnedAt']) : null,
            attachments: array_map(
                fn (array $attachment): Attachment => $this->mapAttachmentNode($attachment),
                $node['attachments']['nodes'] ?? [],
            ),
            replies: array_map(
                fn (array $reply): Post => $this->mapPostNode($reply),
                $node['replies']['nodes'] ?? [],
            ),
            hasMoreReplies: (bool) ($node['replies']['pageInfo']['hasNextPage'] ?? false),
            repliesEndCursor: $node['replies']['pageInfo']['endCursor'] ?? null,
        );
    }

    protected function mapUserNode(array $node): User
    {
        return new User(
            id: (int) $node['id'],
            email: $node['email'] ?? null,
            gid: $node['gid'] ?? null,
            first_name: $node['firstName'] ?? null,
            last_name: $node['lastName'] ?? null,
        );
    }

    protected function mapAttachmentNode(array $node): Attachment
    {
        return new Attachment(
            id: (string) $node['id'],
            name: $node['name'] ?? null,
            url: $node['url'] ?? null,
            altText: $node['altText'] ?? null,
            rawSize: isset($node['rawSize']) ? (int) $node['rawSize'] : null,
            // `type` is not present on the Attachment type in the published
            // schema; kept on the DTO for forward compatibility and left null.
            type: $node['type'] ?? null,
        );
    }

    /**
     * @param array<int, array> $nodes
     * @return Post[]
     */
    protected function mapPostNodes(array $nodes): array
    {
        return array_map(fn (array $node): Post => $this->mapPostNode($node), $nodes);
    }

    /**
     * The full post field selection used by the paginated list queries.
     * `first: {$attachmentsFirst}` is embedded rather than plumbed as a
     * variable because the value is a request constant.
     */
    protected function postNodeFields(int $attachmentsFirst = 10): string
    {
        return 'id
        title
        content
        type
        depth
        replyCount
        createdAt
        updatedAt
        editedAt
        lastInteractionAt
        pinnedAt
        author {
          id
          gid
          email
          firstName
          lastName
        }
        attachments(first: ' . $attachmentsFirst . ') {
          pageInfo {
            endCursor
            hasNextPage
          }
          nodes {
            id
            name
            url
            altText
            rawSize
          }
        }';
    }

    /**
     * The light post field selection used for reply nodes: no nested
     * attachments or replies, so nesting replies cannot run away in cost.
     */
    protected function lightPostNodeFields(): string
    {
        return 'id
        title
        content
        type
        depth
        replyCount
        createdAt
        updatedAt
        editedAt
        lastInteractionAt
        pinnedAt
        author {
          id
          gid
          email
          firstName
          lastName
        }';
    }

    /**
     * Build a cursor paginator reading pageInfo from $jsonPath (a dot path such
     * as `data.community.posts`) - the same shape as the Groups paginator.
     */
    protected function cursorPaginate(Connector $connector, string $jsonPath): Paginator
    {
        return new class($connector, $this, $jsonPath) extends CursorPaginator {
            public function __construct(
                Connector $connector,
                Request   $request,
                private readonly string $jsonPath,
            ) {
                parent::__construct($connector, $request);
            }

            protected function getNextCursor(Response $response): int|string
            {
                return $response->json($this->jsonPath . '.pageInfo.endCursor');
            }

            protected function isLastPage(Response $response): bool
            {
                return empty($response->json($this->jsonPath . '.pageInfo.hasNextPage'));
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
