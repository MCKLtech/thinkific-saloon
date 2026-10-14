<?php

namespace WooNinja\ThinkificSaloon\Tests\GraphQL\Services;

use Saloon\Http\Faking\MockClient;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Groups\Group;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Groups\Groups;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Groups\Group as GroupRequest;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Groups\Users;
use WooNinja\ThinkificSaloon\Tests\GraphQL\GraphQLTestCase;

class GroupServiceTest extends GraphQLTestCase
{
    // -------------------------------------------------------------------------
    // groups() — paginated site group list
    // -------------------------------------------------------------------------

    public function test_groups_list_returns_group_dtos(): void
    {
        $group1 = $this->gqlGroupNode(['id' => 201, 'name' => 'Cohort A']);
        $group2 = $this->gqlGroupNode(['id' => 202, 'name' => 'Cohort B']);

        $this->mockGql([
            Groups::class => $this->gqlResponse([
                'site' => ['groups' => $this->gqlConnection([$group1, $group2])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->groups->groups()->items());

        $this->assertCount(2, $items);
        $this->assertInstanceOf(Group::class, $items[0]);
        $this->assertEquals(201, $items[0]->id);
        $this->assertEquals('Cohort A', $items[0]->name);
        $this->assertEquals(202, $items[1]->id);
        $this->assertEquals('Cohort B', $items[1]->name);
    }

    public function test_groups_list_maps_created_at_as_carbon(): void
    {
        $this->mockGql([
            Groups::class => $this->gqlResponse([
                'site' => ['groups' => $this->gqlConnection([$this->gqlGroupNode()])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->groups->groups()->items());

        $this->assertInstanceOf(\Carbon\Carbon::class, $items[0]->created_at);
        $this->assertEquals('2024-01-01', $items[0]->created_at->toDateString());
    }

    public function test_groups_list_terminates_at_last_page(): void
    {
        $this->mockGql([
            Groups::class => $this->gqlResponse([
                'site' => ['groups' => $this->gqlConnection([$this->gqlGroupNode()], hasNextPage: false)],
            ]),
        ]);

        $pages = 0;
        foreach ($this->gql->groups->groups() as $_page) {
            $pages++;
        }

        $this->assertEquals(1, $pages);
    }

    public function test_groups_list_returns_empty_when_no_groups(): void
    {
        $this->mockGql([
            Groups::class => $this->gqlResponse([
                'site' => ['groups' => $this->gqlConnection([])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->groups->groups()->items());

        $this->assertEmpty($items);
    }

    // -------------------------------------------------------------------------
    // groups() — filter forwarding
    // -------------------------------------------------------------------------

    public function test_groups_forwards_ids_filter(): void
    {
        $this->mockGql([
            Groups::class => $this->gqlResponse([
                'site' => ['groups' => $this->gqlConnection([$this->gqlGroupNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->groups->groups(filter: ['ids' => ['1', '2']])->items());

        MockClient::getGlobal()->assertSent(
            fn (Groups $request) => $request->body()->all()['variables']['filter'] === ['ids' => ['1', '2']]
        );
    }

    public function test_groups_forwards_name_filter(): void
    {
        $this->mockGql([
            Groups::class => $this->gqlResponse([
                'site' => ['groups' => $this->gqlConnection([$this->gqlGroupNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->groups->groups(filter: ['name' => 'Cohort'])->items());

        MockClient::getGlobal()->assertSent(
            fn (Groups $request) => $request->body()->all()['variables']['filter'] === ['name' => 'Cohort']
        );
    }

    public function test_groups_forwards_has_products_filter(): void
    {
        $this->mockGql([
            Groups::class => $this->gqlResponse([
                'site' => ['groups' => $this->gqlConnection([$this->gqlGroupNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->groups->groups(filter: ['hasProducts' => true])->items());

        MockClient::getGlobal()->assertSent(
            fn (Groups $request) => $request->body()->all()['variables']['filter'] === ['hasProducts' => true]
        );
    }

    public function test_groups_empty_filter_sends_null(): void
    {
        $this->mockGql([
            Groups::class => $this->gqlResponse([
                'site' => ['groups' => $this->gqlConnection([$this->gqlGroupNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->groups->groups()->items());

        MockClient::getGlobal()->assertSent(
            fn (Groups $request) => $request->body()->all()['variables']['filter'] === null
        );
    }

    public function test_groups_null_filter_entries_are_dropped(): void
    {
        $this->mockGql([
            Groups::class => $this->gqlResponse([
                'site' => ['groups' => $this->gqlConnection([$this->gqlGroupNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->groups->groups(filter: ['name' => 'Cohort', 'hasProducts' => null])->items());

        MockClient::getGlobal()->assertSent(
            fn (Groups $request) => $request->body()->all()['variables']['filter'] === ['name' => 'Cohort']
        );
    }

    public function test_groups_query_declares_filter_variable_and_keeps_per_page(): void
    {
        $body = (new Groups())->body()->all();

        $this->assertStringContainsString('$filter: GroupFilterInput', $body['query']);
        $this->assertStringContainsString('groups(first: $first, after: $after, filter: $filter, orderBy: $orderBy, permission: $permission)', $body['query']);
        $this->assertSame(100, $body['variables']['first']);
        $this->assertNull($body['variables']['filter']);
        $this->assertNull($body['variables']['orderBy']);
        $this->assertNull($body['variables']['permission']);
    }

    // -------------------------------------------------------------------------
    // users() — paginated users within a group
    // -------------------------------------------------------------------------

    public function test_group_users_returns_user_dtos(): void
    {
        $user1 = $this->gqlUserNode(['id' => 1, 'email' => 'alice@example.com', 'firstName' => 'Alice']);
        $user2 = $this->gqlUserNode(['id' => 2, 'email' => 'bob@example.com',   'firstName' => 'Bob']);

        $this->mockGql([
            Users::class => $this->gqlResponse([
                'group' => [
                    'id'        => 201,
                    'name'      => 'Cohort A',
                    'createdAt' => '2024-01-01T00:00:00Z',
                    'users'     => $this->gqlEdgeConnection([$user1, $user2]),
                ],
            ]),
        ]);

        $items = iterator_to_array($this->gql->groups->users(201)->items());

        $this->assertCount(2, $items);
        $this->assertInstanceOf(User::class, $items[0]);
        $this->assertEquals('alice@example.com', $items[0]->email);
        $this->assertEquals('Alice', $items[0]->first_name);
        $this->assertEquals('bob@example.com', $items[1]->email);
    }

    public function test_group_users_maps_gid(): void
    {
        $user = $this->gqlUserNode(['gid' => 'gid://thinkific/User/99']);

        $this->mockGql([
            Users::class => $this->gqlResponse([
                'group' => [
                    'id' => 201, 'name' => 'Cohort A', 'createdAt' => '2024-01-01T00:00:00Z',
                    'users' => $this->gqlEdgeConnection([$user]),
                ],
            ]),
        ]);

        $items = iterator_to_array($this->gql->groups->users(201)->items());

        $this->assertEquals('gid://thinkific/User/99', $items[0]->gid);
    }

    public function test_group_users_terminates_at_last_page(): void
    {
        $this->mockGql([
            Users::class => $this->gqlResponse([
                'group' => [
                    'id' => 201, 'name' => 'Cohort A', 'createdAt' => '2024-01-01T00:00:00Z',
                    'users' => $this->gqlEdgeConnection([$this->gqlUserNode()], hasNextPage: false),
                ],
            ]),
        ]);

        $pages = 0;
        foreach ($this->gql->groups->users(201) as $_page) {
            $pages++;
        }

        $this->assertEquals(1, $pages);
    }

    public function test_group_users_returns_empty_when_no_members(): void
    {
        $this->mockGql([
            Users::class => $this->gqlResponse([
                'group' => [
                    'id' => 201, 'name' => 'Empty Group', 'createdAt' => '2024-01-01T00:00:00Z',
                    'users' => $this->gqlEdgeConnection([]),
                ],
            ]),
        ]);

        $items = iterator_to_array($this->gql->groups->users(201)->items());

        $this->assertEmpty($items);
    }

    // -------------------------------------------------------------------------
    // groups() — orderBy / permission forwarding
    // -------------------------------------------------------------------------

    public function test_groups_forwards_order_by_and_permission(): void
    {
        $this->mockGql([
            Groups::class => $this->gqlResponse([
                'site' => ['groups' => $this->gqlConnection([$this->gqlGroupNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->groups->groups(
            orderBy: ['field' => 'NAME', 'direction' => 'ASC'],
            permission: 'VIEW_USER',
        )->items());

        MockClient::getGlobal()->assertSent(function (Groups $request) {
            $vars = $request->body()->all()['variables'];

            return $vars['orderBy'] === ['field' => 'NAME', 'direction' => 'ASC']
                && $vars['permission'] === 'VIEW_USER';
        });
    }

    public function test_groups_order_by_and_permission_default_to_null(): void
    {
        $this->mockGql([
            Groups::class => $this->gqlResponse([
                'site' => ['groups' => $this->gqlConnection([$this->gqlGroupNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->groups->groups()->items());

        MockClient::getGlobal()->assertSent(
            fn (Groups $request) => $request->body()->all()['variables']['orderBy'] === null
                && $request->body()->all()['variables']['permission'] === null
        );
    }

    public function test_groups_order_by_null_entries_are_dropped(): void
    {
        $this->mockGql([
            Groups::class => $this->gqlResponse([
                'site' => ['groups' => $this->gqlConnection([$this->gqlGroupNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->groups->groups(
            orderBy: ['field' => 'CREATED_AT', 'direction' => null],
        )->items());

        MockClient::getGlobal()->assertSent(
            fn (Groups $request) => $request->body()->all()['variables']['orderBy'] === ['field' => 'CREATED_AT']
        );
    }

    // -------------------------------------------------------------------------
    // get() — single group lookup
    // -------------------------------------------------------------------------

    public function test_get_returns_group_dto(): void
    {
        $this->mockGql([
            GroupRequest::class => $this->gqlResponse([
                'group' => $this->gqlGroupNode(['id' => 201, 'name' => 'Cohort A']),
            ]),
        ]);

        $group = $this->gql->groups->get('201');

        $this->assertInstanceOf(Group::class, $group);
        $this->assertSame(201, $group->id);
        $this->assertEquals('Cohort A', $group->name);
        $this->assertInstanceOf(\Carbon\Carbon::class, $group->created_at);
        $this->assertEquals('2024-01-01', $group->created_at->toDateString());

        MockClient::getGlobal()->assertSent(
            fn (GroupRequest $request) => $request->body()->all()['variables'] === ['id' => '201']
        );
    }

    public function test_get_declares_group_query(): void
    {
        $body = (new GroupRequest('201'))->body()->all();

        $this->assertStringContainsString('group(id: $id)', $body['query']);
        $this->assertStringContainsString('$id: ID!', $body['query']);
        $this->assertSame(['id' => '201'], $body['variables']);
    }

    public function test_get_coalesces_missing_fields(): void
    {
        $this->mockGql([
            GroupRequest::class => $this->gqlResponse([
                'group' => ['id' => 7],
            ]),
        ]);

        $group = $this->gql->groups->get('7');

        $this->assertSame(7, $group->id);
        $this->assertSame('', $group->name);
        $this->assertInstanceOf(\Carbon\Carbon::class, $group->created_at);
    }

    // -------------------------------------------------------------------------
    // byIds() / named() — filter helpers
    // -------------------------------------------------------------------------

    public function test_by_ids_builds_ids_filter(): void
    {
        $this->mockGql([
            Groups::class => $this->gqlResponse([
                'site' => ['groups' => $this->gqlConnection([$this->gqlGroupNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->groups->byIds([201, 202])->items());

        MockClient::getGlobal()->assertSent(
            fn (Groups $request) => $request->body()->all()['variables']['filter'] === ['ids' => [201, 202]]
        );
    }

    public function test_named_builds_name_filter(): void
    {
        $this->mockGql([
            Groups::class => $this->gqlResponse([
                'site' => ['groups' => $this->gqlConnection([$this->gqlGroupNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->groups->named('Cohort A')->items());

        MockClient::getGlobal()->assertSent(
            fn (Groups $request) => $request->body()->all()['variables']['filter'] === ['name' => 'Cohort A']
        );
    }
}