<?php

namespace WooNinja\ThinkificSaloon\Tests\Unit\Services;

use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use WooNinja\ThinkificSaloon\DataTransferObjects\Collections\Collection;
use WooNinja\ThinkificSaloon\DataTransferObjects\Collections\CreateCollection;
use WooNinja\ThinkificSaloon\DataTransferObjects\Products\Product;
use WooNinja\ThinkificSaloon\Requests\Collections\AddMembership;
use WooNinja\ThinkificSaloon\Requests\Collections\Collections;
use WooNinja\ThinkificSaloon\Requests\Collections\Create;
use WooNinja\ThinkificSaloon\Requests\Collections\Delete;
use WooNinja\ThinkificSaloon\Requests\Collections\DeleteMembership;
use WooNinja\ThinkificSaloon\Requests\Collections\Get;
use WooNinja\ThinkificSaloon\Requests\Collections\Products;
use WooNinja\ThinkificSaloon\Requests\Collections\Update;
use WooNinja\ThinkificSaloon\Services\CollectionService;
use WooNinja\ThinkificSaloon\Tests\TestCase;

class CollectionServiceTest extends TestCase
{
    private function collectionData(array $overrides = []): array
    {
        return array_merge([
            'id' => 1,
            'name' => 'All Courses',
            'description' => 'All the Courses in the Site',
            'slug' => 'all',
            'created_at' => '2018-01-01T01:01:00Z',
            'product_ids' => [1, 2],
            'default' => false,
        ], $overrides);
    }

    private function service(): CollectionService
    {
        return new CollectionService($this->service);
    }

    public function test_can_list_collections(): void
    {
        $this->mockGlobalRequests([
            Collections::class => MockResponse::make([
                'items' => [
                    $this->collectionData(['id' => 1]),
                    $this->collectionData(['id' => 2, 'default' => true]),
                ],
                'meta' => ['pagination' => [
                    'current_page' => 1, 'next_page' => null, 'prev_page' => 0,
                    'total_pages' => 1, 'total_items' => 2, 'entries_info' => '1-2 of 2',
                ]],
            ], 200),
        ]);

        $result = iterator_to_array($this->service()->collections()->items());

        $this->assertCount(2, $result);
        $this->assertInstanceOf(Collection::class, $result[0]);
        $this->assertEquals('all', $result[0]->slug);
        $this->assertTrue($result[1]->default);
        $this->assertEquals([1, 2], $result[0]->product_ids);
    }

    public function test_can_get_collection_by_id(): void
    {
        $this->mockGlobalRequests([
            Get::class => MockResponse::make($this->collectionData(['id' => 7, 'name' => 'Featured']), 200),
        ]);

        $collection = $this->service()->get(7);

        $this->assertInstanceOf(Collection::class, $collection);
        $this->assertEquals(7, $collection->id);
        $this->assertEquals('Featured', $collection->name);
    }

    public function test_can_create_collection(): void
    {
        $this->mockGlobalRequests([
            Create::class => MockResponse::make($this->collectionData(['id' => 9, 'name' => 'New Category']), 201),
        ]);

        $collection = $this->service()->create(new CreateCollection(
            name: 'New Category',
            description: 'A category',
            slug: 'new-category',
        ));

        $this->assertEquals(9, $collection->id);
        $this->assertEquals('New Category', $collection->name);

        MockClient::getGlobal()->assertSent(function (Create $request, $response) {
            return $response->getPendingRequest()->body()->all() === [
                'name' => 'New Category',
                'description' => 'A category',
                'slug' => 'new-category',
            ];
        });
    }

    public function test_can_update_collection(): void
    {
        $this->mockGlobalRequests([
            Update::class => MockResponse::make([], 204),
        ]);

        $response = $this->service()->update(3, new CreateCollection(
            name: 'Updated Category',
            description: 'Updated',
            slug: 'updated-category',
        ));

        $this->assertTrue($response->successful());

        MockClient::getGlobal()->assertSent(function (Update $request, $response) {
            return $response->getPendingRequest()->body()->all() === [
                'name' => 'Updated Category',
                'description' => 'Updated',
                'slug' => 'updated-category',
            ];
        });
    }

    public function test_can_delete_collection(): void
    {
        $this->mockGlobalRequests([
            Delete::class => MockResponse::make([], 204),
        ]);

        $response = $this->service()->delete(3);

        $this->assertTrue($response->successful());
    }

    public function test_can_list_products_in_a_collection(): void
    {
        $this->mockGlobalRequests([
            Products::class => MockResponse::make([
                'items' => [$this->mockProductData(['id' => 5])],
                'meta' => ['pagination' => [
                    'current_page' => 1, 'next_page' => null, 'prev_page' => 0,
                    'total_pages' => 1, 'total_items' => 1, 'entries_info' => '1-1 of 1',
                ]],
            ], 200),
        ]);

        $result = iterator_to_array($this->service()->products(3)->items());

        $this->assertCount(1, $result);
        $this->assertInstanceOf(Product::class, $result[0]);
        $this->assertEquals(5, $result[0]->id);
    }

    public function test_can_add_products_to_a_collection(): void
    {
        $this->mockGlobalRequests([
            AddMembership::class => MockResponse::make([], 201),
        ]);

        $response = $this->service()->addProducts(3, [4, 5]);

        $this->assertTrue($response->successful());

        MockClient::getGlobal()->assertSent(function (AddMembership $request, $response) {
            return $response->getPendingRequest()->body()->all() === ['product_ids' => [4, 5]];
        });
    }

    public function test_can_remove_products_from_a_collection(): void
    {
        $this->mockGlobalRequests([
            DeleteMembership::class => MockResponse::make([], 204),
        ]);

        $response = $this->service()->removeProducts(3, [4, 5]);

        $this->assertTrue($response->successful());

        MockClient::getGlobal()->assertSent(function (DeleteMembership $request, $response) {
            return $response->getPendingRequest()->body()->all() === ['product_ids' => [4, 5]];
        });
    }

    public function test_collections_passes_filters_as_query(): void
    {
        $this->mockGlobalRequests([
            Collections::class => MockResponse::make([
                'items' => [],
                'meta' => ['pagination' => [
                    'current_page' => 2, 'next_page' => null, 'prev_page' => 1,
                    'total_pages' => 2, 'total_items' => 0, 'entries_info' => '0-0 of 0',
                ]],
            ], 200),
        ]);

        iterator_to_array($this->service()->collections(['start_page' => 2, 'limit' => 5])->items());

        MockClient::getGlobal()->assertSent(function (Collections $request) {
            $query = $request->query()->all();

            return ($query['page'] ?? null) == 2 && ($query['limit'] ?? null) == 5;
        });
    }
}
