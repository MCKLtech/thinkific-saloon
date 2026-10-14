<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Services;

use InvalidArgumentException;
use Saloon\PaginationPlugin\Paginator;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\Community as CommunityDto;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\CommunityUser as CommunityUserDto;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\Post as PostDto;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\Space as SpaceDto;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\Communities;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\Community as CommunityRequest;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\CommunityUser as CommunityUserRequest;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\Members;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\Post as PostRequest;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\Posts;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\Replies;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\SearchableMembers;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\Space as SpaceRequest;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\SpacePosts;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\Spaces;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\TrendingPosts;

/**
 * Read-only access to Thinkific Communities, Spaces, Posts and replies.
 *
 * There are no write operations here by design: the SDK exposes the community
 * export surface (posts plus their reply threads) and nothing that mutates.
 */
class CommunityService extends Resource
{
    /**
     * Return a cursor-paginated list of the Site's communities.
     *
     * Site.communities is the only way to list communities; there is no
     * top-level list query.
     *
     * Filter keys (CommunitiesFilterInput): archived, canModerate, ids, name.
     * Order by (CommunityOrderByInput): ['field' => 'NAME', 'direction' => 'ASC'].
     *
     * @param int   $per_page
     * @param array $filter
     * @param array $orderBy
     * @return Paginator
     */
    public function communities(int $per_page = 25, array $filter = [], array $orderBy = []): Paginator
    {
        return (new Communities($per_page, $filter, $orderBy))->paginate($this->connector);
    }

    /**
     * Return the communities matching the given ids.
     *
     * @param array $ids
     * @param int   $per_page
     * @return Paginator
     */
    public function communitiesByIds(array $ids, int $per_page = 25): Paginator
    {
        return $this->communities($per_page, ['ids' => array_values($ids)]);
    }

    /**
     * Fetch a single community by id.
     *
     * @param string $id
     * @return CommunityDto
     */
    public function community(string $id): CommunityDto
    {
        return $this->connector
            ->send(new CommunityRequest($id))
            ->dtoOrFail();
    }

    /**
     * Return a cursor-paginated list of a community's spaces.
     *
     * Order by (CommunitySpaceOrderByInput):
     * ['field' => 'POSITION', 'direction' => 'ASC'].
     *
     * @param string $community_id
     * @param int    $per_page
     * @param array  $orderBy
     * @return Paginator
     */
    public function spaces(string $community_id, int $per_page = 25, array $orderBy = []): Paginator
    {
        return (new Spaces($community_id, $per_page, $orderBy))->paginate($this->connector);
    }

    /**
     * Fetch a single space by id.
     *
     * @param string $id
     * @return SpaceDto
     */
    public function space(string $id): SpaceDto
    {
        return $this->connector
            ->send(new SpaceRequest($id))
            ->dtoOrFail();
    }

    /**
     * Return a cursor-paginated list of a community's posts.
     *
     * Nested replies are NOT selected: nesting a connection inside a paginated
     * connection multiplies query cost and Thinkific rejects any single request
     * costing more than 1000 points (budget: 2000 points/minute). The returned
     * Post DTOs therefore always have empty $replies; fetch them per post with
     * replies() / thread(). The attachments block is bounded by
     * $attachments_per_page.
     *
     * Filter keys (PostFilterInput): communityId, pinned, userGid.
     * Order by (PostOrderByInput): ['field' => 'CREATED_AT', 'direction' => 'ASC'].
     *
     * @param string $community_id
     * @param array  $filter
     * @param array  $orderBy
     * @param int    $per_page
     * @param int    $attachments_per_page
     * @return Paginator
     */
    public function posts(string $community_id, array $filter = [], array $orderBy = [], int $per_page = 25, int $attachments_per_page = 10): Paginator
    {
        return (new Posts($community_id, $filter, $orderBy, $per_page, $attachments_per_page))
            ->paginate($this->connector);
    }

    /**
     * Return a cursor-paginated list of a community's pinned posts.
     *
     * Builds the PostFilterInput pinned flag for the caller.
     *
     * @param string $community_id
     * @param int    $per_page
     * @return Paginator
     */
    public function pinnedPosts(string $community_id, int $per_page = 25): Paginator
    {
        return $this->posts(
            $community_id,
            ['communityId' => $community_id, 'pinned' => true],
            [],
            $per_page,
        );
    }

    /**
     * Return a cursor-paginated list of a community's posts by a given author.
     *
     * Builds the PostFilterInput userGid for the caller.
     *
     * @param string $community_id
     * @param string $user_gid
     * @param int    $per_page
     * @return Paginator
     */
    public function postsByUser(string $community_id, string $user_gid, int $per_page = 25): Paginator
    {
        return $this->posts(
            $community_id,
            ['communityId' => $community_id, 'userGid' => $user_gid],
            [],
            $per_page,
        );
    }

    /**
     * Return a cursor-paginated list of a single space's posts.
     *
     * Same shapes and cost caveats as posts().
     *
     * @param string $space_id
     * @param array  $filter
     * @param array  $orderBy
     * @param int    $per_page
     * @param int    $attachments_per_page
     * @return Paginator
     */
    public function spacePosts(string $space_id, array $filter = [], array $orderBy = [], int $per_page = 25, int $attachments_per_page = 10): Paginator
    {
        return (new SpacePosts($space_id, $filter, $orderBy, $per_page, $attachments_per_page))
            ->paginate($this->connector);
    }

    /**
     * Fetch a single post with its first page of direct replies.
     *
     * The DTO's hasMoreReplies / repliesEndCursor flag a truncated reply page;
     * thread() drains it, or use replies() to walk the connection yourself.
     *
     * @param string $id
     * @param int    $replies_per_page
     * @param array  $orderBy
     * @return PostDto
     */
    public function post(string $id, int $replies_per_page = 10, array $orderBy = []): PostDto
    {
        return $this->connector
            ->send(new PostRequest($id, $replies_per_page, null, $orderBy))
            ->dtoOrFail();
    }

    /**
     * Return a cursor-paginated list of a single post's direct replies.
     *
     * Reply nodes carry a light field set only (no nested attachments/replies),
     * so walking replies cannot multiply cost.
     *
     * @param string $post_id
     * @param int    $per_page
     * @param array  $orderBy
     * @return Paginator
     */
    public function replies(string $post_id, int $per_page = 25, array $orderBy = []): Paginator
    {
        return (new Replies($post_id, $per_page, $orderBy))
            ->paginate($this->connector);
    }

    /**
     * Fetch a post and recursively drain its reply tree depth-first.
     *
     * For every direct reply with replyCount > 0 whose depth is below
     * $max_depth, its own replies are fetched and the walk recursees. Cursors
     * that fail to advance, and replies already seen, stop the walk.
     *
     * Cost: this issues one request per post node plus one per truncated reply
     * page, so a deep/large thread costs many requests against the 2000
     * points/minute budget. Each individual reply request stays cheap (light
     * reply fields, bounded page size). Prefer replies() with an explicit depth
     * for partial exports.
     *
     * @param string $post_id
     * @param int    $per_page
     * @param int    $max_depth
     * @return PostDto
     */
    public function thread(string $post_id, int $per_page = 25, int $max_depth = 3): PostDto
    {
        $post = $this->post($post_id, $per_page);

        // The post's first reply page is already loaded by post(); drain the
        // remainder (if any) and then recurse into descendants.
        $this->drainReplies($post, $per_page, $max_depth, true);

        return $post;
    }

    /**
     * Export every post of a community with its reply thread attached.
     *
     * Walks the whole community post list (draining each page) then calls
     * thread() on each post, returning the result keyed by post id.
     *
     * Cost: this is a heavy export. It is one list request per post page plus
     * a full thread() walk (one request per post plus one per truncated reply
     * page) for every post. Nesting replies multiplies the request count, so
     * size $per_page / $replies_per_page / $max_depth to the budget and run it
     * as a background job for large communities.
     *
     * @param string $community_id
     * @param int    $per_page
     * @param int    $replies_per_page
     * @param int    $max_depth
     * @return array<string, PostDto> Keyed by Post id
     */
    public function postsWithReplies(string $community_id, int $per_page = 25, int $replies_per_page = 25, int $max_depth = 3): array
    {
        $index = [];

        foreach ($this->posts($community_id, per_page: $per_page) as $response) {
            foreach ($response->dto() as $post) {
                $index[$post->id] = $this->thread($post->id, $replies_per_page, $max_depth);
            }
        }

        return $index;
    }

    /**
     * Drain a post's direct replies and recurse into descendants.
     *
     * When $firstPageLoaded is true the post already carries its first reply
     * page (as returned by post()); otherwise the first page is fetched here.
     * A non-advancing cursor, duplicate reply ids, and $max_depth all stop the
     * walk so it cannot loop forever.
     */
    private function drainReplies(PostDto $post, int $per_page, int $max_depth, bool $firstPageLoaded): void
    {
        $cursor = $firstPageLoaded && $post->hasMoreReplies
            ? $post->repliesEndCursor
            : null;

        $seen = [];
        foreach ($post->replies as $existing) {
            $seen[$existing->id] = true;
        }

        // When the first page is already attached and nothing more remains,
        // there is nothing to fetch. Otherwise fetch from $cursor, which is
        // either the continuation cursor or null (meaning "first page").
        if (! ($firstPageLoaded && ! $post->hasMoreReplies)) {
            while (true) {
                $response = $this->connector->send($this->repliesRequest($post->id, $per_page, $cursor));
                $pageInfo = $response->json('data.post.replies.pageInfo') ?? [];

                foreach ($response->dto() as $reply) {
                    if (! isset($seen[$reply->id])) {
                        $post->replies[] = $reply;
                        $seen[$reply->id] = true;
                    }
                }

                $hasNext = (bool) ($pageInfo['hasNextPage'] ?? false);
                $end     = $pageInfo['endCursor'] ?? null;

                if (! $hasNext || $end === null || $end === '' || $end === $cursor) {
                    break;
                }

                $cursor = $end;
            }
        }

        $post->hasMoreReplies   = false;
        $post->repliesEndCursor = null;

        foreach ($post->replies as $reply) {
            if ($reply->replyCount > 0 && $reply->depth < $max_depth) {
                $this->drainReplies($reply, $per_page, $max_depth, false);
            }
        }
    }

    private function repliesRequest(string $post_id, int $per_page, ?string $after): Replies
    {
        $request        = new Replies($post_id, $per_page);
        $request->after = $after;

        return $request;
    }

    /**
     * Return a cursor-paginated list of a community's members.
     *
     * Filter keys (CommunityUserFilterInput): active, userGids.
     * Order by (CommunityUserOrderByInput):
     * ['field' => 'ACTIVATED_AT', 'direction' => 'ASC'].
     *
     * The node selection is light, so each DTO's $community is null; use
     * communityUser() to fetch a single member with its community attached.
     *
     * @param string $community_id
     * @param int    $per_page
     * @param array  $filter
     * @param array  $orderBy
     * @return Paginator
     */
    public function members(string $community_id, int $per_page = 25, array $filter = [], array $orderBy = []): Paginator
    {
        return (new Members($community_id, $per_page, $filter, $orderBy))
            ->paginate($this->connector);
    }

    /**
     * Return a cursor-paginated list of a community's searchable members.
     *
     * Search a member by name or email: $search_term is the user-supplied
     * string, $search_filters restricts which fields are searched
     * (SearchFilters enum: EMAIL, NAME), and $space_id scopes to a space.
     *
     * Order by (SearchableMemberOrderByInput):
     * ['field' => 'NAME', 'direction' => 'ASC'].
     *
     * @param string      $community_id
     * @param int         $per_page
     * @param string|null $search_term
     * @param array       $search_filters
     * @param string|null $space_id
     * @param array       $orderBy
     * @return Paginator
     */
    public function searchableMembers(string $community_id, int $per_page = 25, ?string $search_term = null, array $search_filters = [], ?string $space_id = null, array $orderBy = []): Paginator
    {
        return (new SearchableMembers($community_id, $per_page, $search_term, $search_filters, $space_id, $orderBy))
            ->paginate($this->connector);
    }

    /**
     * Return a cursor-paginated list of a community's currently trending posts.
     *
     * Nodes map to the same Post DTOs as posts() but with a light field set
     * (no nested attachments/replies).
     *
     * @param string $community_id
     * @param int    $per_page
     * @return Paginator
     */
    public function trendingPosts(string $community_id, int $per_page = 25): Paginator
    {
        return (new TrendingPosts($community_id, $per_page))
            ->paginate($this->connector);
    }

    /**
     * Find a single community user.
     *
     * Requires an $id (community user id) OR a $user_id. $community_id alone is
     * not a valid lookup - the API returns a server error for it - so this
     * throws InvalidArgumentException instead.
     *
     * @param string|null $community_id
     * @param string|null $id
     * @param string|null $user_id
     * @return CommunityUserDto|null
     * @throws InvalidArgumentException when neither $id nor $user_id is given
     */
    public function communityUser(?string $community_id = null, ?string $id = null, ?string $user_id = null): ?CommunityUserDto
    {
        if ($id === null && $user_id === null) {
            throw new InvalidArgumentException(
                'communityUser() requires an $id or a $user_id; communityId alone is rejected by the API.'
            );
        }

        return $this->connector
            ->send(new CommunityUserRequest($community_id, $id, $user_id))
            ->dtoOrFail();
    }
}
