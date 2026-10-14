<?php

namespace WooNinja\ThinkificSaloon\Tests\GraphQL\Services;

use Saloon\Http\Faking\MockClient;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Catalog\Bundle as BundleDto;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Bundles\Bundle as BundleRequest;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Bundles\Bundles;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Bundles\Items;
use WooNinja\ThinkificSaloon\GraphQL\Services\BundleService;
use WooNinja\ThinkificSaloon\Tests\GraphQL\GraphQLTestCase;

class BundleServiceTest extends GraphQLTestCase
{
    private function service(): BundleService
    {
        return new BundleService($this->gql);
    }

    private function gqlBundleNode(array $overrides = []): array
    {
        return array_merge([
            'id'            => 'bundle_1',
            'name'          => 'Starter Bundle',
            'slug'          => 'starter-bundle',
            'enforcedOrder' => true,
        ], $overrides);
    }

    // -------------------------------------------------------------------------
    // bundles() — paginated
    // -------------------------------------------------------------------------

    public function test_bundles_returns_dtos(): void
    {
        $this->mockGql([
            Bundles::class => $this->gqlResponse([
                'site' => ['bundles' => $this->gqlConnection([
                    $this->gqlBundleNode(['id' => 'bundle_1', 'name' => 'Starter']),
                    $this->gqlBundleNode(['id' => 'bundle_2', 'name' => 'Pro']),
                ])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->bundles()->items());

        $this->assertCount(2, $items);
        $this->assertInstanceOf(BundleDto::class, $items[0]);
        $this->assertEquals('bundle_1', $items[0]->id);
        $this->assertEquals('Starter', $items[0]->name);
        $this->assertEquals('starter-bundle', $items[0]->slug);
        $this->assertTrue($items[0]->enforcedOrder);
        $this->assertEquals('bundle_2', $items[1]->id);
    }

    public function test_bundles_empty_connection_returns_empty(): void
    {
        $this->mockGql([
            Bundles::class => $this->gqlResponse([
                'site' => ['bundles' => $this->gqlConnection([])],
            ]),
        ]);

        $this->assertSame([], iterator_to_array($this->service()->bundles()->items()));
    }

    public function test_bundles_terminates_at_last_page(): void
    {
        $this->mockGql([
            Bundles::class => $this->gqlResponse([
                'site' => ['bundles' => $this->gqlConnection([$this->gqlBundleNode()], hasNextPage: false)],
            ]),
        ]);

        $pages = 0;
        foreach ($this->service()->bundles() as $_page) {
            $pages++;
        }

        $this->assertEquals(1, $pages);
    }

    public function test_bundles_forwards_filter_and_per_page(): void
    {
        $this->mockGql([
            Bundles::class => $this->gqlResponse([
                'site' => ['bundles' => $this->gqlConnection([$this->gqlBundleNode()])],
            ]),
        ]);

        iterator_to_array($this->service()->bundles(
            per_page: 25,
            filter: ['enforcedOrder' => true, 'name' => 'Starter'],
        )->items());

        MockClient::getGlobal()->assertSent(function (Bundles $request) {
            $vars = $request->body()->all()['variables'];

            return $vars['first'] === 25
                && $vars['filter'] === ['enforcedOrder' => true, 'name' => 'Starter'];
        });
    }

    public function test_bundles_empty_filter_sends_null(): void
    {
        $this->mockGql([
            Bundles::class => $this->gqlResponse([
                'site' => ['bundles' => $this->gqlConnection([$this->gqlBundleNode()])],
            ]),
        ]);

        iterator_to_array($this->service()->bundles()->items());

        MockClient::getGlobal()->assertSent(
            fn (Bundles $request) => $request->body()->all()['variables']['filter'] === null
        );
    }

    public function test_bundles_drops_null_filter_entries(): void
    {
        $this->mockGql([
            Bundles::class => $this->gqlResponse([
                'site' => ['bundles' => $this->gqlConnection([$this->gqlBundleNode()])],
            ]),
        ]);

        iterator_to_array($this->service()->bundles(filter: ['name' => 'Starter', 'enforcedOrder' => null])->items());

        MockClient::getGlobal()->assertSent(
            fn (Bundles $request) => $request->body()->all()['variables']['filter'] === ['name' => 'Starter']
        );
    }

    // -------------------------------------------------------------------------
    // get() — single lookup
    // -------------------------------------------------------------------------

    public function test_get_returns_bundle_dto(): void
    {
        $this->mockGql([
            BundleRequest::class => $this->gqlResponse([
                'bundle' => $this->gqlBundleNode(['id' => 'bundle_9', 'name' => 'Design']),
            ]),
        ]);

        $bundle = $this->service()->get('bundle_9');

        $this->assertInstanceOf(BundleDto::class, $bundle);
        $this->assertEquals('bundle_9', $bundle->id);
        $this->assertEquals('Design', $bundle->name);

        MockClient::getGlobal()->assertSent(
            fn (BundleRequest $request) => $request->body()->all()['variables'] === ['id' => 'bundle_9']
        );
    }

    public function test_get_returns_null_when_bundle_missing(): void
    {
        $this->mockGql([
            BundleRequest::class => $this->gqlResponse(['bundle' => null]),
        ]);

        $this->assertNull($this->service()->get('missing'));
    }

    // -------------------------------------------------------------------------
    // items() — union connection mapped to id + type
    // -------------------------------------------------------------------------

    public function test_items_maps_id_and_typename(): void
    {
        $this->mockGql([
            Items::class => $this->gqlResponse([
                'bundle' => ['items' => $this->gqlConnection([
                    ['__typename' => 'Course', 'id' => '101'],
                    ['__typename' => 'Community', 'id' => 'com_1'],
                ])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->items('bundle_1')->items());

        $this->assertCount(2, $items);
        $this->assertSame(['id' => '101', 'type' => 'Course'], $items[0]);
        $this->assertSame(['id' => 'com_1', 'type' => 'Community'], $items[1]);
    }

    public function test_items_forwards_bundle_id_filter_and_per_page(): void
    {
        $this->mockGql([
            Items::class => $this->gqlResponse([
                'bundle' => ['items' => $this->gqlConnection([
                    ['__typename' => 'Course', 'id' => '101'],
                ])],
            ]),
        ]);

        iterator_to_array($this->service()->items(
            'bundle_7',
            per_page: 15,
            filter: ['includeScormCourseProducts' => true],
        )->items());

        MockClient::getGlobal()->assertSent(function (Items $request) {
            $vars = $request->body()->all()['variables'];

            return $vars['bundleId'] === 'bundle_7'
                && $vars['first'] === 15
                && $vars['filter'] === ['includeScormCourseProducts' => true];
        });
    }

    public function test_items_empty_filter_sends_null(): void
    {
        $this->mockGql([
            Items::class => $this->gqlResponse([
                'bundle' => ['items' => $this->gqlConnection([])],
            ]),
        ]);

        iterator_to_array($this->service()->items('bundle_7')->items());

        MockClient::getGlobal()->assertSent(
            fn (Items $request) => $request->body()->all()['variables']['filter'] === null
        );
    }

    public function test_items_terminates_at_last_page(): void
    {
        $this->mockGql([
            Items::class => $this->gqlResponse([
                'bundle' => ['items' => $this->gqlConnection(
                    [['__typename' => 'Course', 'id' => '101']], hasNextPage: false
                )],
            ]),
        ]);

        $pages = 0;
        foreach ($this->service()->items('bundle_1') as $_page) {
            $pages++;
        }

        $this->assertEquals(1, $pages);
    }
}
