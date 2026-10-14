<?php

namespace WooNinja\ThinkificSaloon\Tests\GraphQL\Services;

use Saloon\Http\Faking\MockClient;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\CustomRoles\CustomRole;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\CustomRoles\CustomRoleUser;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;
use WooNinja\ThinkificSaloon\GraphQL\Requests\CustomRoles\CustomRole as CustomRoleRequest;
use WooNinja\ThinkificSaloon\GraphQL\Requests\CustomRoles\CustomRoles;
use WooNinja\ThinkificSaloon\GraphQL\Requests\CustomRoles\CustomRoleUsers;
use WooNinja\ThinkificSaloon\GraphQL\Services\CustomRoleService;
use WooNinja\ThinkificSaloon\Tests\GraphQL\GraphQLTestCase;

class CustomRoleServiceTest extends GraphQLTestCase
{
    // -------------------------------------------------------------------------
    // Fixtures
    // -------------------------------------------------------------------------

    private function customRoleNode(array $overrides = []): array
    {
        return array_merge([
            'id'                => 'role_1',
            'name'              => 'Instructor',
            'slug'              => 'instructor',
            'description'       => 'Can author courses',
            'permissions'       => ['course.view', 'course.edit'],
            'assignedUserCount' => 3,
            'createdAt'         => '2024-01-01T00:00:00Z',
            'updatedAt'         => '2024-02-01T00:00:00Z',
        ], $overrides);
    }

    private function resourceScopeNode(array $overrides = []): array
    {
        return array_merge([
            'resourceName'      => 'Intro to PHP',
            'resourceScopeId'   => '101',
            'resourceScopeType' => 'COURSE',
        ], $overrides);
    }

    private function customRoleUserNode(array $overrides = []): array
    {
        return array_merge([
            'assignedAt'       => '2024-03-01T00:00:00Z',
            'allResourceTypes' => ['COURSE', 'GROUP'],
            'resourceScopes'   => [$this->resourceScopeNode()],
            'user'             => [
                'id'        => '1',
                'gid'       => 'gid://thinkific/User/1',
                'email'     => 'bob@example.com',
                'firstName' => 'Bob',
                'lastName'  => 'Smith',
            ],
        ], $overrides);
    }

    private function service(): CustomRoleService
    {
        return new CustomRoleService($this->gql);
    }

    // -------------------------------------------------------------------------
    // roles() — paginated custom role list
    // -------------------------------------------------------------------------

    public function test_roles_list_returns_custom_role_dtos(): void
    {
        $role1 = $this->customRoleNode(['id' => 'role_1', 'name' => 'Instructor']);
        $role2 = $this->customRoleNode(['id' => 'role_2', 'name' => 'Assistant']);

        $this->mockGql([
            CustomRoles::class => $this->gqlResponse([
                'site' => ['customRoles' => $this->gqlConnection([$role1, $role2])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->roles()->items());

        $this->assertCount(2, $items);
        $this->assertInstanceOf(CustomRole::class, $items[0]);
        $this->assertEquals('role_1', $items[0]->id);
        $this->assertEquals('Instructor', $items[0]->name);
        $this->assertEquals('role_2', $items[1]->id);
    }

    public function test_roles_maps_fields_and_timestamps_as_carbon(): void
    {
        $this->mockGql([
            CustomRoles::class => $this->gqlResponse([
                'site' => ['customRoles' => $this->gqlConnection([$this->customRoleNode()])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->roles()->items());

        $this->assertEquals('instructor', $items[0]->slug);
        $this->assertEquals('Can author courses', $items[0]->description);
        $this->assertEquals(['course.view', 'course.edit'], $items[0]->permissions);
        $this->assertEquals(3, $items[0]->assigned_user_count);
        $this->assertInstanceOf(\Carbon\Carbon::class, $items[0]->created_at);
        $this->assertInstanceOf(\Carbon\Carbon::class, $items[0]->updated_at);
        $this->assertEquals('2024-01-01', $items[0]->created_at->toDateString());
        $this->assertEquals('2024-02-01', $items[0]->updated_at->toDateString());
    }

    public function test_roles_terminates_at_last_page(): void
    {
        $this->mockGql([
            CustomRoles::class => $this->gqlResponse([
                'site' => ['customRoles' => $this->gqlConnection([$this->customRoleNode()], hasNextPage: false)],
            ]),
        ]);

        $pages = 0;
        foreach ($this->service()->roles() as $_page) {
            $pages++;
        }

        $this->assertEquals(1, $pages);
    }

    public function test_roles_returns_empty_when_no_roles(): void
    {
        $this->mockGql([
            CustomRoles::class => $this->gqlResponse([
                'site' => ['customRoles' => $this->gqlConnection([])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->roles()->items());

        $this->assertEmpty($items);
    }

    public function test_roles_query_keeps_per_page(): void
    {
        $body = (new CustomRoles())->body()->all();

        $this->assertStringContainsString('customRoles(first: $first, after: $after)', $body['query']);
        $this->assertSame(50, $body['variables']['first']);
        $this->assertNull($body['variables']['after']);
    }

    // -------------------------------------------------------------------------
    // role() — single custom role lookup
    // -------------------------------------------------------------------------

    public function test_role_returns_custom_role_dto(): void
    {
        $this->mockGql([
            CustomRoleRequest::class => $this->gqlResponse([
                'site' => ['customRole' => $this->customRoleNode()],
            ]),
        ]);

        $role = $this->service()->role('role_1');

        $this->assertInstanceOf(CustomRole::class, $role);
        $this->assertEquals('role_1', $role->id);
        $this->assertEquals('Instructor', $role->name);
        $this->assertInstanceOf(\Carbon\Carbon::class, $role->created_at);

        MockClient::getGlobal()->assertSent(
            fn (CustomRoleRequest $request) => $request->body()->all()['variables'] === ['id' => 'role_1']
        );
    }

    public function test_role_returns_null_when_payload_null(): void
    {
        $this->mockGql([
            CustomRoleRequest::class => $this->gqlResponse([
                'site' => ['customRole' => null],
            ]),
        ]);

        $this->assertNull($this->service()->role('role_404'));
    }

    public function test_role_declares_query(): void
    {
        $body = (new CustomRoleRequest('role_1'))->body()->all();

        $this->assertStringContainsString('$id: ID!', $body['query']);
        $this->assertStringContainsString('customRole(id: $id)', $body['query']);
        $this->assertSame(['id' => 'role_1'], $body['variables']);
    }

    public function test_role_null_safe_fields(): void
    {
        $this->mockGql([
            CustomRoleRequest::class => $this->gqlResponse([
                'site' => ['customRole' => [
                    'id'                => 'role_9',
                    'name'              => 'Minimal',
                    'slug'              => 'minimal',
                    'description'       => null,
                    'permissions'       => [],
                    'assignedUserCount' => 0,
                    'createdAt'         => null,
                    'updatedAt'         => null,
                ]],
            ]),
        ]);

        $role = $this->service()->role('role_9');

        $this->assertNull($role->description);
        $this->assertSame([], $role->permissions);
        $this->assertSame(0, $role->assigned_user_count);
        $this->assertNull($role->created_at);
        $this->assertNull($role->updated_at);
    }

    // -------------------------------------------------------------------------
    // users() — paginated users assigned to a custom role
    // -------------------------------------------------------------------------

    public function test_users_returns_custom_role_user_dtos(): void
    {
        $this->mockGql([
            CustomRoleUsers::class => $this->gqlResponse([
                'site' => ['customRoleUsers' => $this->gqlConnection([
                    $this->customRoleUserNode(),
                    $this->customRoleUserNode(['user' => ['id' => '2', 'gid' => 'gid://thinkific/User/2', 'email' => 'alice@example.com', 'firstName' => 'Alice', 'lastName' => 'Jones']]),
                ])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->users('role_1')->items());

        $this->assertCount(2, $items);
        $this->assertInstanceOf(CustomRoleUser::class, $items[0]);
        $this->assertInstanceOf(User::class, $items[0]->user);
        $this->assertEquals('bob@example.com', $items[0]->user->email);
        $this->assertEquals('alice@example.com', $items[1]->user->email);
    }

    public function test_users_maps_user_and_assigned_at(): void
    {
        $this->mockGql([
            CustomRoleUsers::class => $this->gqlResponse([
                'site' => ['customRoleUsers' => $this->gqlConnection([$this->customRoleUserNode()])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->users('role_1')->items());

        $this->assertEquals(1, $items[0]->user->id);
        $this->assertEquals('Bob', $items[0]->user->first_name);
        $this->assertEquals('Smith', $items[0]->user->last_name);
        $this->assertInstanceOf(\Carbon\Carbon::class, $items[0]->assigned_at);
        $this->assertEquals('2024-03-01', $items[0]->assigned_at->toDateString());
    }

    public function test_users_maps_resource_scopes_and_all_resource_types_raw(): void
    {
        $this->mockGql([
            CustomRoleUsers::class => $this->gqlResponse([
                'site' => ['customRoleUsers' => $this->gqlConnection([$this->customRoleUserNode()])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->users('role_1')->items());

        $this->assertSame(['COURSE', 'GROUP'], $items[0]->all_resource_types);
        $this->assertSame([
            ['resourceName' => 'Intro to PHP', 'resourceScopeId' => '101', 'resourceScopeType' => 'COURSE'],
        ], $items[0]->resource_scopes);
    }

    public function test_users_null_user_is_preserved(): void
    {
        $this->mockGql([
            CustomRoleUsers::class => $this->gqlResponse([
                'site' => ['customRoleUsers' => $this->gqlConnection([$this->customRoleUserNode(['user' => null])])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->users('role_1')->items());

        $this->assertNull($items[0]->user);
    }

    public function test_users_terminates_at_last_page(): void
    {
        $this->mockGql([
            CustomRoleUsers::class => $this->gqlResponse([
                'site' => ['customRoleUsers' => $this->gqlConnection([$this->customRoleUserNode()], hasNextPage: false)],
            ]),
        ]);

        $pages = 0;
        foreach ($this->service()->users('role_1') as $_page) {
            $pages++;
        }

        $this->assertEquals(1, $pages);
    }

    public function test_users_forwards_custom_role_id_and_per_page(): void
    {
        $this->mockGql([
            CustomRoleUsers::class => $this->gqlResponse([
                'site' => ['customRoleUsers' => $this->gqlConnection([$this->customRoleUserNode()])],
            ]),
        ]);

        iterator_to_array($this->service()->users('role_1', 10)->items());

        MockClient::getGlobal()->assertSent(
            fn (CustomRoleUsers $request) => $request->body()->all()['variables']['customRoleId'] === 'role_1'
                && $request->body()->all()['variables']['first'] === 10
        );
    }
}
