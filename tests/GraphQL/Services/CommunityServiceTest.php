<?php

namespace WooNinja\ThinkificSaloon\Tests\GraphQL\Services;

use Carbon\Carbon;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\PendingRequest;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\Attachment;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\Community as CommunityDto;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\CommunityUser as CommunityUserDto;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\Post as PostDto;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\Space;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;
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
use WooNinja\ThinkificSaloon\Tests\GraphQL\GraphQLTestCase;

class CommunityServiceTest extends GraphQLTestCase
{
    // -------------------------------------------------------------------------
    // communities()
    // -------------------------------------------------------------------------

    public function test_communities_returns_dtos(): void
    {
        $this->mockGql([
            Communities::class => $this->gqlResponse([
                'site' => ['communities' => $this->gqlConnection([
                    $this->gqlCommunityNode(['id' => 'com_1', 'name' => 'General', 'slug' => 'general']),
                    $this->gqlCommunityNode(['id' => 'com_2', 'name' => 'Study', 'slug' => 'study']),
                ])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->community->communities()->items());

        $this->assertCount(2, $items);
        $this->assertInstanceOf(CommunityDto::class, $items[0]);
        $this->assertEquals('com_1', $items[0]->id);
        $this->assertEquals('General', $items[0]->name);
        $this->assertEquals('general', $items[0]->slug);
        $this->assertEquals('com_2', $items[1]->id);
    }

    public function test_communities_empty_connection_returns_empty(): void
    {
        $this->mockGql([
            Communities::class => $this->gqlResponse([
                'site' => ['communities' => $this->gqlConnection([])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->community->communities()->items());

        $this->assertSame([], $items);
    }

    public function test_communities_terminates_at_last_page(): void
    {
        $this->mockGql([
            Communities::class => $this->gqlResponse([
                'site' => ['communities' => $this->gqlConnection([$this->gqlCommunityNode()], hasNextPage: false)],
            ]),
        ]);

        $pages = 0;
        foreach ($this->gql->community->communities() as $_page) {
            $pages++;
        }

        $this->assertEquals(1, $pages);
    }

    public function test_communities_nullable_fields_default_when_absent(): void
    {
        $node = [
            'id'   => 'com_min',
            'name' => 'Minimal',
            'slug' => 'minimal',
        ];

        $this->mockGql([
            Communities::class => $this->gqlResponse([
                'site' => ['communities' => $this->gqlConnection([$node])],
            ]),
        ]);

        $community = iterator_to_array($this->gql->community->communities()->items())[0];

        $this->assertNull($community->description);
        $this->assertNull($community->published);
        $this->assertNull($community->accessType);
    }

    // -------------------------------------------------------------------------
    // community()
    // -------------------------------------------------------------------------

    public function test_community_returns_single_dto(): void
    {
        $this->mockGql([
            CommunityRequest::class => $this->gqlResponse([
                'community' => $this->gqlCommunityNode(['id' => 'com_9', 'name' => 'Design']),
            ]),
        ]);

        $community = $this->gql->community->community('com_9');

        $this->assertInstanceOf(CommunityDto::class, $community);
        $this->assertEquals('com_9', $community->id);
        $this->assertEquals('Design', $community->name);
        $this->assertEquals('general', $community->slug);
    }

    // -------------------------------------------------------------------------
    // spaces()
    // -------------------------------------------------------------------------

    public function test_spaces_returns_dtos(): void
    {
        $this->mockGql([
            Spaces::class => $this->gqlResponse([
                'community' => ['spaces' => $this->gqlConnection([
                    $this->gqlSpaceNode(['id' => 'space_1', 'name' => 'Announcements']),
                    $this->gqlSpaceNode(['id' => 'space_2', 'name' => 'Support', 'readOnly' => false]),
                ])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->community->spaces('com_1')->items());

        $this->assertCount(2, $items);
        $this->assertInstanceOf(Space::class, $items[0]);
        $this->assertEquals('space_1', $items[0]->id);
        $this->assertEquals('Announcements', $items[0]->name);
        $this->assertTrue($items[0]->readOnly);
        $this->assertFalse($items[1]->readOnly);
    }

    public function test_spaces_empty_connection_returns_empty(): void
    {
        $this->mockGql([
            Spaces::class => $this->gqlResponse([
                'community' => ['spaces' => $this->gqlConnection([])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->community->spaces('com_1')->items());

        $this->assertSame([], $items);
    }

    // -------------------------------------------------------------------------
    // posts()
    // -------------------------------------------------------------------------

    public function test_posts_returns_post_dtos_with_author_and_attachments(): void
    {
        $this->mockGql([
            Posts::class => $this->gqlResponse([
                'community' => ['posts' => $this->gqlConnection([$this->gqlPostNode()])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->community->posts('com_1')->items());

        $this->assertCount(1, $items);
        $this->assertInstanceOf(PostDto::class, $items[0]);
        $this->assertEquals('post_1', $items[0]->id);
        $this->assertEquals('Welcome', $items[0]->title);
        $this->assertSame(1, $items[0]->replyCount);
        $this->assertInstanceOf(User::class, $items[0]->author);
        $this->assertEquals('bob@example.com', $items[0]->author->email);
        $this->assertCount(1, $items[0]->attachments);
        $this->assertInstanceOf(Attachment::class, $items[0]->attachments[0]);
        $this->assertEquals('att_1', $items[0]->attachments[0]->id);
        $this->assertSame(2048, $items[0]->attachments[0]->rawSize);
        $this->assertInstanceOf(Carbon::class, $items[0]->createdAt);
        $this->assertSame('2024-03-01', $items[0]->createdAt->toDateString());
    }

    public function test_posts_query_does_not_select_nested_replies(): void
    {
        $body = (new Posts('com_1'))->body()->all();

        $this->assertStringNotContainsString('replies', $body['query']);
        $this->assertStringContainsString('community(id: $communityId)', $body['query']);
        $this->assertStringContainsString('posts(first: $first, after: $after, filter: $filter, orderBy: $orderBy)', $body['query']);
    }

    public function test_posts_maps_nullable_fields_without_throwing(): void
    {
        // author, content and timestamps are all nullable / may be unselected.
        $node = ['id' => 'post_bare', 'replyCount' => 0];

        $this->mockGql([
            Posts::class => $this->gqlResponse([
                'community' => ['posts' => $this->gqlConnection([$node])],
            ]),
        ]);

        $post = iterator_to_array($this->gql->community->posts('com_1')->items())[0];

        $this->assertSame('post_bare', $post->id);
        $this->assertNull($post->title);
        $this->assertNull($post->content);
        $this->assertNull($post->author);
        $this->assertNull($post->createdAt);
        $this->assertSame(0, $post->depth);
        $this->assertSame([], $post->attachments);
        $this->assertSame([], $post->replies);
        $this->assertFalse($post->hasMoreReplies);
    }

    public function test_posts_passes_filter_and_order_by_variables(): void
    {
        $this->mockGql([
            Posts::class => $this->gqlResponse([
                'community' => ['posts' => $this->gqlConnection([$this->gqlPostNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->community->posts(
            'com_1',
            filter: ['pinned' => true],
            orderBy: ['field' => 'CREATED_AT', 'direction' => 'ASC'],
        )->items());

        MockClient::getGlobal()->assertSent(function (Posts $request) {
            $vars = $request->body()->all()['variables'];

            return $vars['filter'] === ['pinned' => true]
                && $vars['orderBy'] === ['field' => 'CREATED_AT', 'direction' => 'ASC'];
        });
    }

    public function test_posts_sends_null_filter_and_order_by_by_default(): void
    {
        $this->mockGql([
            Posts::class => $this->gqlResponse([
                'community' => ['posts' => $this->gqlConnection([$this->gqlPostNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->community->posts('com_1')->items());

        MockClient::getGlobal()->assertSent(
            fn (Posts $request) => $request->body()->all()['variables']['filter'] === null
                && $request->body()->all()['variables']['orderBy'] === null
        );
    }

    public function test_posts_paginates_with_next_after_cursor(): void
    {
        $mock = function (PendingRequest $pending) {
            $after = $pending->body()->all()['variables']['after'];

            if ($after === null) {
                return $this->gqlResponse([
                    'community' => ['posts' => $this->gqlConnection(
                        [$this->gqlPostNode(['id' => 'p1'])],
                        hasNextPage: true,
                        endCursor: 'cursor_2',
                    )],
                ]);
            }

            return $this->gqlResponse([
                'community' => ['posts' => $this->gqlConnection([$this->gqlPostNode(['id' => 'p2'])], hasNextPage: false)],
            ]);
        };

        $this->mockGql([Posts::class => $mock]);

        $pages = 0;
        $ids   = [];
        foreach ($this->gql->community->posts('com_1') as $response) {
            $pages++;
            foreach ($response->dto() as $post) {
                $ids[] = $post->id;
            }
        }

        $this->assertSame(2, $pages);
        $this->assertSame(['p1', 'p2'], $ids);
        MockClient::getGlobal()->assertSent(
            fn (Posts $request) => $request->body()->all()['variables']['after'] === 'cursor_2'
        );
    }

    // -------------------------------------------------------------------------
    // spacePosts()
    // -------------------------------------------------------------------------

    public function test_space_posts_returns_dtos_rooted_at_space(): void
    {
        $this->mockGql([
            SpacePosts::class => $this->gqlResponse([
                'space' => ['posts' => $this->gqlConnection([$this->gqlPostNode(['id' => 'sp_1'])])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->community->spacePosts('space_1')->items());

        $this->assertCount(1, $items);
        $this->assertEquals('sp_1', $items[0]->id);

        $body = (new SpacePosts('space_1'))->body()->all();
        $this->assertStringContainsString('space(id: $spaceId)', $body['query']);
        $this->assertStringNotContainsString('replies', $body['query']);
    }

    // -------------------------------------------------------------------------
    // post()
    // -------------------------------------------------------------------------

    public function test_post_returns_single_dto_with_replies(): void
    {
        $node = $this->gqlPostNode([
            'replies' => [
                'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'reply_cursor_2'],
                'nodes'    => [$this->gqlReplyNode(['id' => 'reply_1'])],
            ],
        ]);

        $this->mockGql([
            PostRequest::class => $this->gqlResponse(['post' => $node]),
        ]);

        $post = $this->gql->community->post('post_1');

        $this->assertInstanceOf(PostDto::class, $post);
        $this->assertEquals('post_1', $post->id);
        $this->assertCount(1, $post->replies);
        $this->assertInstanceOf(PostDto::class, $post->replies[0]);
        $this->assertEquals('reply_1', $post->replies[0]->id);
        $this->assertTrue($post->hasMoreReplies);
        $this->assertEquals('reply_cursor_2', $post->repliesEndCursor);
    }

    public function test_post_query_selects_light_reply_fields_only(): void
    {
        $body = (new PostRequest('post_1'))->body()->all();

        $this->assertStringContainsString('replies(first: $repliesFirst, after: $repliesAfter, orderBy: $orderBy)', $body['query']);
        // The reply sub-selection must not nest attachments inside replies.
        $this->assertSame(1, substr_count($body['query'], 'attachments('));
    }

    public function test_post_handles_missing_author_and_content(): void
    {
        $this->mockGql([
            PostRequest::class => $this->gqlResponse([
                'post' => ['id' => 'post_bare', 'replyCount' => 0],
            ]),
        ]);

        $post = $this->gql->community->post('post_bare');

        $this->assertSame('post_bare', $post->id);
        $this->assertNull($post->author);
        $this->assertNull($post->content);
        $this->assertSame([], $post->replies);
        $this->assertFalse($post->hasMoreReplies);
        $this->assertNull($post->repliesEndCursor);
    }

    // -------------------------------------------------------------------------
    // replies()
    // -------------------------------------------------------------------------

    public function test_replies_pages_through_a_posts_replies(): void
    {
        $mock = function (PendingRequest $pending) {
            $after = $pending->body()->all()['variables']['after'];

            if ($after === null) {
                return $this->gqlResponse([
                    'post' => ['replies' => $this->gqlConnection(
                        [$this->gqlReplyNode(['id' => 'r1'])],
                        hasNextPage: true,
                        endCursor: 'rc_2',
                    )],
                ]);
            }

            return $this->gqlResponse([
                'post' => ['replies' => $this->gqlConnection([$this->gqlReplyNode(['id' => 'r2'])], hasNextPage: false)],
            ]);
        };

        $this->mockGql([Replies::class => $mock]);

        $ids = [];
        $pages = 0;
        foreach ($this->gql->community->replies('post_1') as $response) {
            $pages++;
            foreach ($response->dto() as $reply) {
                $ids[] = $reply->id;
            }
        }

        $this->assertSame(2, $pages);
        $this->assertSame(['r1', 'r2'], $ids);
    }

    public function test_replies_empty_connection_returns_empty(): void
    {
        $this->mockGql([
            Replies::class => $this->gqlResponse([
                'post' => ['replies' => $this->gqlConnection([])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->community->replies('post_1')->items());

        $this->assertSame([], $items);
    }

    // -------------------------------------------------------------------------
    // thread()
    // -------------------------------------------------------------------------

    public function test_thread_merges_reply_pages_and_recurses_by_depth(): void
    {
        $mock = function (PendingRequest $pending) {
            $vars = $pending->body()->all()['variables'];
            $postId = $vars['postId'] ?? null;
            $after  = $vars['after'];

            if ($postId === 'post_1') {
                if ($after === null) {
                    return $this->gqlResponse([
                        'post' => ['replies' => $this->gqlConnection(
                            [$this->gqlReplyNode(['id' => 'reply_1', 'depth' => 1, 'replyCount' => 1])],
                            hasNextPage: true,
                            endCursor: 'rc_2',
                        )],
                    ]);
                }

                return $this->gqlResponse([
                    'post' => ['replies' => $this->gqlConnection([$this->gqlReplyNode(['id' => 'reply_2', 'depth' => 1, 'replyCount' => 0])], hasNextPage: false)],
                ]);
            }

            if ($postId === 'reply_1') {
                return $this->gqlResponse([
                    'post' => ['replies' => $this->gqlConnection([$this->gqlReplyNode(['id' => 'reply_1a', 'depth' => 2, 'replyCount' => 0])], hasNextPage: false)],
                ]);
            }

            return $this->gqlResponse([
                'post' => ['replies' => $this->gqlConnection([])],
            ]);
        };

        $this->mockGql([
            PostRequest::class => fn (PendingRequest $pending) => $this->gqlResponse([
                'post' => array_merge(
                    $this->gqlPostNode(['id' => 'post_1', 'replyCount' => 2]),
                    ['replies' => $this->gqlConnection(
                        [$this->gqlReplyNode(['id' => 'reply_1', 'depth' => 1, 'replyCount' => 1])],
                        hasNextPage: true,
                        endCursor: 'rc_2',
                    )],
                ),
            ]),
            Replies::class => $mock,
        ]);

        $post = $this->gql->community->thread('post_1', per_page: 25, max_depth: 3);

        $this->assertSame(['reply_1', 'reply_2'], array_map(fn (PostDto $r) => $r->id, $post->replies));
        $this->assertSame(['reply_1a'], array_map(fn (PostDto $r) => $r->id, $post->replies[0]->replies));
        $this->assertFalse($post->hasMoreReplies);
        $this->assertNull($post->repliesEndCursor);
    }

    public function test_thread_respects_max_depth(): void
    {
        $repliesCalls = 0;
        $mock = function (PendingRequest $pending) use (&$repliesCalls) {
            $repliesCalls++;

            return $this->gqlResponse([
                'post' => ['replies' => $this->gqlConnection([])],
            ]);
        };

        $this->mockGql([
            PostRequest::class => fn (PendingRequest $pending) => $this->gqlResponse([
                'post' => array_merge(
                    $this->gqlPostNode(['id' => 'post_1']),
                    ['replies' => $this->gqlConnection(
                        [$this->gqlReplyNode(['id' => 'reply_1', 'depth' => 1, 'replyCount' => 5])],
                        hasNextPage: false,
                    )],
                ),
            ]),
            Replies::class => $mock,
        ]);

        $post = $this->gql->community->thread('post_1', per_page: 25, max_depth: 1);

        // depth 1 is not < max_depth 1, so the reply's children are never fetched.
        $this->assertSame([], $post->replies[0]->replies);
        $this->assertSame(0, $repliesCalls);
    }

    public function test_thread_stops_on_non_advancing_reply_cursor(): void
    {
        $calls = 0;
        $mock = function (PendingRequest $pending) use (&$calls) {
            $calls++;

            if ($calls > 10) {
                throw new \RuntimeException('thread() hung on a non-advancing reply cursor.');
            }

            return $this->gqlResponse([
                'post' => ['replies' => $this->gqlConnection(
                    [$this->gqlReplyNode(['id' => 'reply_' . $calls, 'depth' => 1, 'replyCount' => 0])],
                    hasNextPage: true,
                    endCursor: 'same_cursor',
                )],
            ]);
        };

        $this->mockGql([
            PostRequest::class => fn (PendingRequest $pending) => $this->gqlResponse([
                'post' => array_merge(
                    $this->gqlPostNode(['id' => 'post_1']),
                    ['replies' => $this->gqlConnection(
                        [$this->gqlReplyNode(['id' => 'root_reply', 'depth' => 1, 'replyCount' => 0])],
                        hasNextPage: true,
                        endCursor: 'same_cursor',
                    )],
                ),
            ]),
            Replies::class => $mock,
        ]);

        $post = $this->gql->community->thread('post_1');

        // First drain page adds reply_1, then the cursor fails to advance and the walk stops.
        $this->assertSame(['root_reply', 'reply_1'], array_map(fn (PostDto $r) => $r->id, $post->replies));
    }

    // -------------------------------------------------------------------------
    // postsWithReplies()
    // -------------------------------------------------------------------------

    public function test_posts_with_replies_attaches_replies_to_each_post(): void
    {
        $this->mockGql([
            Posts::class => $this->gqlResponse([
                'community' => ['posts' => $this->gqlConnection([
                    $this->gqlPostNode(['id' => 'post_1']),
                    $this->gqlPostNode(['id' => 'post_2']),
                ])],
            ]),
            PostRequest::class => fn (PendingRequest $pending) => $this->gqlResponse([
                'post' => array_merge(
                    $this->gqlPostNode(['id' => $pending->body()->all()['variables']['id']]),
                    ['replies' => $this->gqlConnection(
                        [$this->gqlReplyNode(['id' => 'reply_for_' . $pending->body()->all()['variables']['id'], 'depth' => 1, 'replyCount' => 0])],
                        hasNextPage: false,
                    )],
                ),
            ]),
            Replies::class => $this->gqlResponse([
                'post' => ['replies' => $this->gqlConnection([])],
            ]),
        ]);

        $index = $this->gql->community->postsWithReplies('com_1');

        $this->assertCount(2, $index);
        $this->assertArrayHasKey('post_1', $index);
        $this->assertArrayHasKey('post_2', $index);
        $this->assertInstanceOf(PostDto::class, $index['post_1']);
        $this->assertSame('reply_for_post_1', $index['post_1']->replies[0]->id);
        $this->assertSame('reply_for_post_2', $index['post_2']->replies[0]->id);
    }

    public function test_posts_with_replies_returns_empty_for_empty_community(): void
    {
        $this->mockGql([
            Posts::class => $this->gqlResponse([
                'community' => ['posts' => $this->gqlConnection([])],
            ]),
        ]);

        $index = $this->gql->community->postsWithReplies('com_1');

        $this->assertSame([], $index);
    }

    // -------------------------------------------------------------------------
    // communities() — filter / orderBy forwarding
    // -------------------------------------------------------------------------

    public function test_communities_forwards_filter_and_order_by(): void
    {
        $this->mockGql([
            Communities::class => $this->gqlResponse([
                'site' => ['communities' => $this->gqlConnection([$this->gqlCommunityNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->community->communities(
            filter: ['archived' => false, 'name' => 'Study'],
            orderBy: ['field' => 'NAME', 'direction' => 'ASC'],
        )->items());

        MockClient::getGlobal()->assertSent(function (Communities $request) {
            $vars = $request->body()->all()['variables'];

            return $vars['filter'] === ['archived' => false, 'name' => 'Study']
                && $vars['orderBy'] === ['field' => 'NAME', 'direction' => 'ASC'];
        });
    }

    public function test_communities_filter_and_order_by_default_to_null(): void
    {
        $this->mockGql([
            Communities::class => $this->gqlResponse([
                'site' => ['communities' => $this->gqlConnection([$this->gqlCommunityNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->community->communities()->items());

        MockClient::getGlobal()->assertSent(
            fn (Communities $request) => $request->body()->all()['variables']['filter'] === null
                && $request->body()->all()['variables']['orderBy'] === null
        );
    }

    public function test_communities_by_ids_builds_ids_filter(): void
    {
        $this->mockGql([
            Communities::class => $this->gqlResponse([
                'site' => ['communities' => $this->gqlConnection([$this->gqlCommunityNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->community->communitiesByIds(['com_1', 'com_2'])->items());

        MockClient::getGlobal()->assertSent(
            fn (Communities $request) => $request->body()->all()['variables']['filter'] === ['ids' => ['com_1', 'com_2']]
        );
    }

    // -------------------------------------------------------------------------
    // spaces() — orderBy forwarding
    // -------------------------------------------------------------------------

    public function test_spaces_forwards_order_by(): void
    {
        $this->mockGql([
            Spaces::class => $this->gqlResponse([
                'community' => ['spaces' => $this->gqlConnection([$this->gqlSpaceNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->community->spaces(
            'com_1',
            orderBy: ['field' => 'POSITION', 'direction' => 'ASC'],
        )->items());

        MockClient::getGlobal()->assertSent(
            fn (Spaces $request) => $request->body()->all()['variables']['orderBy'] === ['field' => 'POSITION', 'direction' => 'ASC']
        );
    }

    public function test_spaces_order_by_defaults_to_null(): void
    {
        $this->mockGql([
            Spaces::class => $this->gqlResponse([
                'community' => ['spaces' => $this->gqlConnection([$this->gqlSpaceNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->community->spaces('com_1')->items());

        MockClient::getGlobal()->assertSent(
            fn (Spaces $request) => $request->body()->all()['variables']['orderBy'] === null
        );
    }

    // -------------------------------------------------------------------------
    // space() — single space lookup
    // -------------------------------------------------------------------------

    public function test_space_returns_single_dto(): void
    {
        $this->mockGql([
            SpaceRequest::class => $this->gqlResponse([
                'space' => $this->gqlSpaceNode(['id' => 'space_9', 'name' => 'Design']),
            ]),
        ]);

        $space = $this->gql->community->space('space_9');

        $this->assertInstanceOf(Space::class, $space);
        $this->assertEquals('space_9', $space->id);
        $this->assertEquals('Design', $space->name);
        $this->assertTrue($space->readOnly);

        MockClient::getGlobal()->assertSent(
            fn (SpaceRequest $request) => $request->body()->all()['variables'] === ['id' => 'space_9']
        );
    }

    public function test_space_declares_space_query(): void
    {
        $body = (new SpaceRequest('space_9'))->body()->all();

        $this->assertStringContainsString('space(id: $id)', $body['query']);
        $this->assertStringContainsString('$id: ID!', $body['query']);
        $this->assertSame(['id' => 'space_9'], $body['variables']);
    }

    public function test_space_coalesces_missing_fields(): void
    {
        $this->mockGql([
            SpaceRequest::class => $this->gqlResponse([
                'space' => ['id' => 'space_bare'],
            ]),
        ]);

        $space = $this->gql->community->space('space_bare');

        $this->assertSame('space_bare', $space->id);
        $this->assertNull($space->name);
        $this->assertNull($space->description);
        $this->assertNull($space->isPrivate);
        $this->assertFalse($space->readOnly);
        $this->assertNull($space->iconName);
    }

    // -------------------------------------------------------------------------
    // pinnedPosts() / postsByUser() — PostFilterInput helpers
    // -------------------------------------------------------------------------

    public function test_pinned_posts_builds_pinned_filter(): void
    {
        $this->mockGql([
            Posts::class => $this->gqlResponse([
                'community' => ['posts' => $this->gqlConnection([$this->gqlPostNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->community->pinnedPosts('com_1')->items());

        MockClient::getGlobal()->assertSent(
            fn (Posts $request) => $request->body()->all()['variables']['filter'] === [
                'communityId' => 'com_1',
                'pinned'      => true,
            ]
        );
    }

    public function test_posts_by_user_builds_user_gid_filter(): void
    {
        $this->mockGql([
            Posts::class => $this->gqlResponse([
                'community' => ['posts' => $this->gqlConnection([$this->gqlPostNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->community->postsByUser('com_1', 'gid://thinkific/User/99')->items());

        MockClient::getGlobal()->assertSent(
            fn (Posts $request) => $request->body()->all()['variables']['filter'] === [
                'communityId' => 'com_1',
                'userGid'     => 'gid://thinkific/User/99',
            ]
        );
    }

    /**
     * Regression guard: the refreshed schema types Query.community/post/space
     * ids as ID! — a nullable ID variable is rejected by the API at runtime
     * (mock-based tests cannot catch that). Assert the declarations stay non-null.
     */
    public function test_community_requests_declare_non_null_id_variables(): void
    {
        $queries = [
            CommunityRequest::class => (new CommunityRequest('1'))->body()->all()['query'],
            PostRequest::class      => (new PostRequest('1'))->body()->all()['query'],
            Posts::class            => (new Posts('1'))->body()->all()['query'],
            Replies::class          => (new Replies('1'))->body()->all()['query'],
            Spaces::class           => (new Spaces('1'))->body()->all()['query'],
            SpacePosts::class       => (new SpacePosts('1'))->body()->all()['query'],
            SpaceRequest::class     => (new SpaceRequest('1'))->body()->all()['query'],
        ];

        $expected = [
            CommunityRequest::class => '$id: ID!',
            PostRequest::class      => '$id: ID!',
            Posts::class            => '$communityId: ID!',
            Replies::class          => '$postId: ID!',
            Spaces::class           => '$communityId: ID!',
            SpacePosts::class       => '$spaceId: ID!',
            SpaceRequest::class     => '$id: ID!',
        ];

        foreach ($queries as $class => $query) {
            $this->assertStringContainsString($expected[$class], $query, $class);
        }
    }

    // -------------------------------------------------------------------------
    // members()
    // -------------------------------------------------------------------------

    public function test_members_returns_community_user_dtos(): void
    {
        $this->mockGql([
            Members::class => $this->gqlResponse([
                'community' => ['members' => $this->gqlConnection([
                    $this->gqlCommunityUserNode(['id' => 'cu_1']),
                    $this->gqlCommunityUserNode(['id' => 'cu_2']),
                ])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->community->members('com_1')->items());

        $this->assertCount(2, $items);
        $this->assertInstanceOf(CommunityUserDto::class, $items[0]);
        $this->assertEquals('cu_1', $items[0]->id);
        $this->assertInstanceOf(Carbon::class, $items[0]->activatedAt);
        $this->assertSame('2024-01-01', $items[0]->activatedAt->toDateString());
        $this->assertInstanceOf(User::class, $items[0]->user);
        $this->assertEquals('bob@example.com', $items[0]->user->email);
        // The list selection omits the nested community object.
        $this->assertNull($items[0]->community);
    }

    public function test_members_forwards_filter_and_order_by(): void
    {
        $this->mockGql([
            Members::class => $this->gqlResponse([
                'community' => ['members' => $this->gqlConnection([$this->gqlCommunityUserNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->community->members(
            'com_1',
            filter: ['active' => true, 'userGids' => ['gid://thinkific/User/1']],
            orderBy: ['field' => 'ACTIVATED_AT', 'direction' => 'DESC'],
        )->items());

        MockClient::getGlobal()->assertSent(function (Members $request) {
            $vars = $request->body()->all()['variables'];

            return $vars['filter'] === ['active' => true, 'userGids' => ['gid://thinkific/User/1']]
                && $vars['orderBy'] === ['field' => 'ACTIVATED_AT', 'direction' => 'DESC'];
        });
    }

    public function test_members_filter_and_order_by_default_to_null(): void
    {
        $this->mockGql([
            Members::class => $this->gqlResponse([
                'community' => ['members' => $this->gqlConnection([$this->gqlCommunityUserNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->community->members('com_1')->items());

        MockClient::getGlobal()->assertSent(
            fn (Members $request) => $request->body()->all()['variables']['filter'] === null
                && $request->body()->all()['variables']['orderBy'] === null
        );
    }

    public function test_members_paginates_with_next_after_cursor(): void
    {
        $mock = function (PendingRequest $pending) {
            $after = $pending->body()->all()['variables']['after'];

            if ($after === null) {
                return $this->gqlResponse([
                    'community' => ['members' => $this->gqlConnection(
                        [$this->gqlCommunityUserNode(['id' => 'cu_1'])],
                        hasNextPage: true,
                        endCursor: 'cursor_2',
                    )],
                ]);
            }

            return $this->gqlResponse([
                'community' => ['members' => $this->gqlConnection([$this->gqlCommunityUserNode(['id' => 'cu_2'])], hasNextPage: false)],
            ]);
        };

        $this->mockGql([Members::class => $mock]);

        $pages = 0;
        $ids   = [];
        foreach ($this->gql->community->members('com_1') as $response) {
            $pages++;
            foreach ($response->dto() as $member) {
                $ids[] = $member->id;
            }
        }

        $this->assertSame(2, $pages);
        $this->assertSame(['cu_1', 'cu_2'], $ids);
        MockClient::getGlobal()->assertSent(
            fn (Members $request) => $request->body()->all()['variables']['after'] === 'cursor_2'
        );
    }

    public function test_members_null_user_and_timestamps_do_not_throw(): void
    {
        $node = ['id' => 'cu_bare'];

        $this->mockGql([
            Members::class => $this->gqlResponse([
                'community' => ['members' => $this->gqlConnection([$node])],
            ]),
        ]);

        $member = iterator_to_array($this->gql->community->members('com_1')->items())[0];

        $this->assertSame('cu_bare', $member->id);
        $this->assertNull($member->activatedAt);
        $this->assertNull($member->expiresAt);
        $this->assertNull($member->user);
        $this->assertNull($member->community);
    }

    // -------------------------------------------------------------------------
    // searchableMembers()
    // -------------------------------------------------------------------------

    public function test_searchable_members_returns_dtos(): void
    {
        $this->mockGql([
            SearchableMembers::class => $this->gqlResponse([
                'community' => ['searchableMembers' => $this->gqlConnection([$this->gqlCommunityUserNode(['id' => 'cu_9'])])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->community->searchableMembers('com_1')->items());

        $this->assertCount(1, $items);
        $this->assertInstanceOf(CommunityUserDto::class, $items[0]);
        $this->assertEquals('cu_9', $items[0]->id);
    }

    public function test_searchable_members_forwards_search_arguments(): void
    {
        $this->mockGql([
            SearchableMembers::class => $this->gqlResponse([
                'community' => ['searchableMembers' => $this->gqlConnection([$this->gqlCommunityUserNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->community->searchableMembers(
            'com_1',
            search_term: 'bob',
            search_filters: ['EMAIL', 'NAME'],
            space_id: 'space_1',
        )->items());

        MockClient::getGlobal()->assertSent(function (SearchableMembers $request) {
            $vars = $request->body()->all()['variables'];

            return $vars['searchTerm'] === 'bob'
                && $vars['searchFilters'] === ['EMAIL', 'NAME']
                && $vars['spaceId'] === 'space_1';
        });
    }

    public function test_searchable_members_search_arguments_default_to_null(): void
    {
        $this->mockGql([
            SearchableMembers::class => $this->gqlResponse([
                'community' => ['searchableMembers' => $this->gqlConnection([$this->gqlCommunityUserNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->community->searchableMembers('com_1')->items());

        MockClient::getGlobal()->assertSent(function (SearchableMembers $request) {
            $vars = $request->body()->all()['variables'];

            return $vars['searchTerm'] === null
                && $vars['searchFilters'] === null
                && $vars['spaceId'] === null
                && $vars['orderBy'] === null;
        });
    }

    // -------------------------------------------------------------------------
    // trendingPosts()
    // -------------------------------------------------------------------------

    public function test_trending_posts_returns_post_dtos(): void
    {
        $this->mockGql([
            TrendingPosts::class => $this->gqlResponse([
                'community' => ['trendingPosts' => $this->gqlConnection([$this->gqlPostNode(['id' => 'post_trend'])])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->community->trendingPosts('com_1')->items());

        $this->assertCount(1, $items);
        $this->assertInstanceOf(PostDto::class, $items[0]);
        $this->assertEquals('post_trend', $items[0]->id);
        $this->assertEquals('Welcome', $items[0]->title);

        $body = (new TrendingPosts('com_1'))->body()->all();
        $this->assertStringContainsString('trendingPosts(first: $first, after: $after)', $body['query']);
    }

    // -------------------------------------------------------------------------
    // communityUser()
    // -------------------------------------------------------------------------

    public function test_community_user_returns_dto_with_community_and_user(): void
    {
        $this->mockGql([
            CommunityUserRequest::class => $this->gqlResponse([
                'communityUser' => $this->gqlCommunityUserNode(['id' => 'cu_42']),
            ]),
        ]);

        $member = $this->gql->community->communityUser('com_1', 'cu_42');

        $this->assertInstanceOf(CommunityUserDto::class, $member);
        $this->assertEquals('cu_42', $member->id);
        $this->assertInstanceOf(CommunityDto::class, $member->community);
        $this->assertEquals('General', $member->community->name);
        $this->assertInstanceOf(User::class, $member->user);
        $this->assertEquals('bob@example.com', $member->user->email);
    }

    public function test_community_user_returns_null_when_payload_is_null(): void
    {
        $this->mockGql([
            CommunityUserRequest::class => $this->gqlResponse(['communityUser' => null]),
        ]);

        $this->assertNull($this->gql->community->communityUser('com_1', 'missing'));
    }

    public function test_community_user_forwards_optional_arguments(): void
    {
        $this->mockGql([
            CommunityUserRequest::class => $this->gqlResponse(['communityUser' => null]),
        ]);

        $this->gql->community->communityUser('com_1', null, 'user_9');

        MockClient::getGlobal()->assertSent(
            fn (CommunityUserRequest $request) => $request->body()->all()['variables'] === [
                'communityId' => 'com_1',
                'id'          => null,
                'userId'      => 'user_9',
            ]
        );
    }

    private function gqlCommunityUserNode(array $overrides = []): array
    {
        return array_merge([
            'id'          => 'cu_1',
            'activatedAt' => '2024-01-01T00:00:00Z',
            'expiresAt'   => '2025-01-01T00:00:00Z',
            'community'   => $this->gqlCommunityNode(),
            'user'        => $this->gqlUserMinimal(),
        ], $overrides);
    }

    // -------------------------------------------------------------------------
    // Live-verified resolver constraints
    // -------------------------------------------------------------------------

    public function test_searchable_members_omits_resolver_breaking_date_fields(): void
    {
        // Live-verified: requesting activatedAt/expiresAt on searchableMembers
        // 500s the resolver, so they must not appear in the selection.
        $body = (new SearchableMembers('com_1'))->body()->all();

        $this->assertStringContainsString('searchableMembers(', $body['query']);
        $this->assertStringNotContainsString('activatedAt', $body['query']);
        $this->assertStringNotContainsString('expiresAt', $body['query']);
    }

    public function test_community_user_requires_id_or_user_id(): void
    {
        // Live-verified: communityUser with only communityId 500s; guard locally.
        $this->expectException(\InvalidArgumentException::class);

        $this->gql->community->communityUser('com_1');
    }

    public function test_community_user_accepts_user_id(): void
    {
        $this->mockGql([
            CommunityUserRequest::class => $this->gqlResponse([
                'communityUser' => $this->gqlCommunityUserNode(),
            ]),
        ]);

        $user = $this->gql->community->communityUser('com_1', null, '40890581');

        $this->assertInstanceOf(CommunityUserDto::class, $user);
    }
}
