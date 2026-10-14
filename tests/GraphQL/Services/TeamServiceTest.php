<?php

namespace WooNinja\ThinkificSaloon\Tests\GraphQL\Services;

use Saloon\Http\Faking\MockClient;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Team\TeamMember;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Team\Member as MemberRequest;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Team\Members;
use WooNinja\ThinkificSaloon\GraphQL\Services\TeamService;
use WooNinja\ThinkificSaloon\Tests\GraphQL\GraphQLTestCase;

class TeamServiceTest extends GraphQLTestCase
{
    // -------------------------------------------------------------------------
    // Fixtures
    // -------------------------------------------------------------------------

    private function teamMemberNode(array $overrides = []): array
    {
        return array_merge([
            'gid'            => 'gid://thinkific/TeamMember/1',
            'fullName'       => 'Bob Smith',
            'email'          => 'bob@example.com',
            'firstName'      => 'Bob',
            'lastName'       => 'Smith',
            'lifecycleState' => 'ACTIVE',
            'dateAdded'      => '2024-01-01T00:00:00Z',
            'roleSlugs'      => ['owner'],
            'roles'          => ['Site Owner'],
        ], $overrides);
    }

    private function service(): TeamService
    {
        return new TeamService($this->gql);
    }

    // -------------------------------------------------------------------------
    // members() — paginated site team member list
    // -------------------------------------------------------------------------

    public function test_members_list_returns_team_member_dtos(): void
    {
        $member1 = $this->teamMemberNode(['gid' => 'gid://thinkific/TeamMember/1', 'email' => 'alice@example.com']);
        $member2 = $this->teamMemberNode(['gid' => 'gid://thinkific/TeamMember/2', 'email' => 'bob@example.com']);

        $this->mockGql([
            Members::class => $this->gqlResponse([
                'site' => ['teamMembers' => $this->gqlConnection([$member1, $member2])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->members()->items());

        $this->assertCount(2, $items);
        $this->assertInstanceOf(TeamMember::class, $items[0]);
        $this->assertEquals('gid://thinkific/TeamMember/1', $items[0]->gid);
        $this->assertEquals('alice@example.com', $items[0]->email);
        $this->assertEquals('gid://thinkific/TeamMember/2', $items[1]->gid);
    }

    public function test_members_maps_scalar_fields_and_date_added_as_carbon(): void
    {
        $this->mockGql([
            Members::class => $this->gqlResponse([
                'site' => ['teamMembers' => $this->gqlConnection([$this->teamMemberNode()])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->members()->items());

        $this->assertEquals('Bob Smith', $items[0]->full_name);
        $this->assertEquals('Bob', $items[0]->first_name);
        $this->assertEquals('Smith', $items[0]->last_name);
        $this->assertEquals('ACTIVE', $items[0]->lifecycle_state);
        $this->assertEquals(['owner'], $items[0]->role_slugs);
        $this->assertEquals(['Site Owner'], $items[0]->roles);
        $this->assertInstanceOf(\Carbon\Carbon::class, $items[0]->date_added);
        $this->assertEquals('2024-01-01', $items[0]->date_added->toDateString());
    }

    public function test_members_terminates_at_last_page(): void
    {
        $this->mockGql([
            Members::class => $this->gqlResponse([
                'site' => ['teamMembers' => $this->gqlConnection([$this->teamMemberNode()], hasNextPage: false)],
            ]),
        ]);

        $pages = 0;
        foreach ($this->service()->members() as $_page) {
            $pages++;
        }

        $this->assertEquals(1, $pages);
    }

    public function test_members_returns_empty_when_no_members(): void
    {
        $this->mockGql([
            Members::class => $this->gqlResponse([
                'site' => ['teamMembers' => $this->gqlConnection([])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->members()->items());

        $this->assertEmpty($items);
    }

    // -------------------------------------------------------------------------
    // members() — filter / orderBy forwarding
    // -------------------------------------------------------------------------

    public function test_members_forwards_filter(): void
    {
        $this->mockGql([
            Members::class => $this->gqlResponse([
                'site' => ['teamMembers' => $this->gqlConnection([$this->teamMemberNode()])],
            ]),
        ]);

        iterator_to_array($this->service()->members(filter: ['query' => 'bob', 'roleSlugs' => ['owner']])->items());

        MockClient::getGlobal()->assertSent(
            fn (Members $request) => $request->body()->all()['variables']['filter'] === ['query' => 'bob', 'roleSlugs' => ['owner']]
        );
    }

    public function test_members_forwards_order_by(): void
    {
        $this->mockGql([
            Members::class => $this->gqlResponse([
                'site' => ['teamMembers' => $this->gqlConnection([$this->teamMemberNode()])],
            ]),
        ]);

        iterator_to_array($this->service()->members(
            orderBy: ['field' => 'FULL_NAME', 'direction' => 'ASC'],
        )->items());

        MockClient::getGlobal()->assertSent(
            fn (Members $request) => $request->body()->all()['variables']['orderBy'] === ['field' => 'FULL_NAME', 'direction' => 'ASC']
        );
    }

    public function test_members_empty_filter_and_order_by_send_null(): void
    {
        $this->mockGql([
            Members::class => $this->gqlResponse([
                'site' => ['teamMembers' => $this->gqlConnection([$this->teamMemberNode()])],
            ]),
        ]);

        iterator_to_array($this->service()->members()->items());

        MockClient::getGlobal()->assertSent(
            fn (Members $request) => $request->body()->all()['variables']['filter'] === null
                && $request->body()->all()['variables']['orderBy'] === null
        );
    }

    public function test_members_null_filter_entries_are_dropped(): void
    {
        $this->mockGql([
            Members::class => $this->gqlResponse([
                'site' => ['teamMembers' => $this->gqlConnection([$this->teamMemberNode()])],
            ]),
        ]);

        iterator_to_array($this->service()->members(filter: ['query' => 'bob', 'roleSlugs' => null])->items());

        MockClient::getGlobal()->assertSent(
            fn (Members $request) => $request->body()->all()['variables']['filter'] === ['query' => 'bob']
        );
    }

    public function test_members_query_declares_filter_variable_and_keeps_per_page(): void
    {
        $body = (new Members())->body()->all();

        $this->assertStringContainsString('$filter: TeamMemberFilterInput', $body['query']);
        $this->assertStringContainsString('$orderBy: TeamMemberOrderByInput', $body['query']);
        $this->assertStringContainsString('teamMembers(first: $first, after: $after, filter: $filter, orderBy: $orderBy)', $body['query']);
        $this->assertSame(50, $body['variables']['first']);
        $this->assertNull($body['variables']['filter']);
        $this->assertNull($body['variables']['orderBy']);
    }

    // -------------------------------------------------------------------------
    // search() — query filter helper
    // -------------------------------------------------------------------------

    public function test_search_builds_query_filter(): void
    {
        $this->mockGql([
            Members::class => $this->gqlResponse([
                'site' => ['teamMembers' => $this->gqlConnection([$this->teamMemberNode()])],
            ]),
        ]);

        iterator_to_array($this->service()->search('Bob Smith')->items());

        MockClient::getGlobal()->assertSent(
            fn (Members $request) => $request->body()->all()['variables']['filter'] === ['query' => 'Bob Smith']
        );
    }

    // -------------------------------------------------------------------------
    // get() — single team member lookup
    // -------------------------------------------------------------------------

    public function test_get_returns_team_member_dto(): void
    {
        $this->mockGql([
            MemberRequest::class => $this->gqlResponse([
                'site' => ['teamMember' => $this->teamMemberNode()],
            ]),
        ]);

        $member = $this->service()->get('gid://thinkific/TeamMember/1');

        $this->assertInstanceOf(TeamMember::class, $member);
        $this->assertEquals('gid://thinkific/TeamMember/1', $member->gid);
        $this->assertEquals('bob@example.com', $member->email);
        $this->assertInstanceOf(\Carbon\Carbon::class, $member->date_added);

        MockClient::getGlobal()->assertSent(
            fn (MemberRequest $request) => $request->body()->all()['variables'] === ['gid' => 'gid://thinkific/TeamMember/1']
        );
    }

    public function test_get_returns_null_when_payload_null(): void
    {
        $this->mockGql([
            MemberRequest::class => $this->gqlResponse([
                'site' => ['teamMember' => null],
            ]),
        ]);

        $this->assertNull($this->service()->get('gid://thinkific/TeamMember/404'));
    }

    public function test_get_declares_query(): void
    {
        $body = (new MemberRequest('gid://thinkific/TeamMember/1'))->body()->all();

        $this->assertStringContainsString('$gid: ID', $body['query']);
        $this->assertStringContainsString('teamMember(gid: $gid)', $body['query']);
        $this->assertSame(['gid' => 'gid://thinkific/TeamMember/1'], $body['variables']);
    }

    public function test_get_null_safe_fields(): void
    {
        $this->mockGql([
            MemberRequest::class => $this->gqlResponse([
                'site' => ['teamMember' => [
                    'gid'            => 'gid://thinkific/TeamMember/7',
                    'fullName'       => 'Pat',
                    'email'          => 'pat@example.com',
                    'firstName'      => null,
                    'lastName'       => null,
                    'lifecycleState' => null,
                    'dateAdded'      => null,
                    'roleSlugs'      => [],
                    'roles'          => [],
                ]],
            ]),
        ]);

        $member = $this->service()->get('gid://thinkific/TeamMember/7');

        $this->assertNull($member->first_name);
        $this->assertNull($member->last_name);
        $this->assertNull($member->lifecycle_state);
        $this->assertNull($member->date_added);
        $this->assertSame([], $member->role_slugs);
        $this->assertSame([], $member->roles);
    }
}
