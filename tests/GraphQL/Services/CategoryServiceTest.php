<?php

namespace WooNinja\ThinkificSaloon\Tests\GraphQL\Services;

use Carbon\Carbon;
use Saloon\Http\Faking\MockClient;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Catalog\Category as CategoryDto;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Products\Product;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Categories\Categories;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Categories\Category as CategoryRequest;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Categories\Products;
use WooNinja\ThinkificSaloon\GraphQL\Services\CategoryService;
use WooNinja\ThinkificSaloon\Tests\GraphQL\GraphQLTestCase;

class CategoryServiceTest extends GraphQLTestCase
{
    private function service(): CategoryService
    {
        return new CategoryService($this->gql);
    }

    private function gqlCategoryNode(array $overrides = []): array
    {
        return array_merge([
            'id'          => 'cat_1',
            'name'        => 'General',
            'slug'        => 'general',
            'description' => 'The main category',
            'position'    => 1,
            'default'     => false,
            'imageUrl'    => 'https://cdn.thinkific.com/cat.png',
            'createdAt'   => '2024-01-01T00:00:00Z',
            'updatedAt'   => '2024-02-01T00:00:00Z',
        ], $overrides);
    }

    private function gqlCategoryProductNode(array $overrides = []): array
    {
        return array_merge([
            'id'       => 'prod_101',
            'name'     => 'Intro to PHP',
            'slug'     => 'intro-to-php',
            'status'   => 'PUBLISHED',
            'itemType' => 'COURSE',
            'item'     => [
                'id'           => '101',
                'name'         => 'intro-to-php',
                'slug'         => 'intro-to-php',
                'certificates' => ['totalCount' => 3],
            ],
        ], $overrides);
    }

    // -------------------------------------------------------------------------
    // categories() — paginated
    // -------------------------------------------------------------------------

    public function test_categories_returns_dtos(): void
    {
        $this->mockGql([
            Categories::class => $this->gqlResponse([
                'site' => ['categories' => $this->gqlConnection([
                    $this->gqlCategoryNode(['id' => 'cat_1', 'name' => 'General']),
                    $this->gqlCategoryNode(['id' => 'cat_2', 'name' => 'Study']),
                ])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->categories()->items());

        $this->assertCount(2, $items);
        $this->assertInstanceOf(CategoryDto::class, $items[0]);
        $this->assertEquals('cat_1', $items[0]->id);
        $this->assertEquals('General', $items[0]->name);
        $this->assertEquals('general', $items[0]->slug);
        $this->assertEquals(1, $items[0]->position);
        $this->assertFalse($items[0]->default);
        $this->assertEquals('cat_2', $items[1]->id);
    }

    public function test_categories_maps_timestamps_as_carbon(): void
    {
        $this->mockGql([
            Categories::class => $this->gqlResponse([
                'site' => ['categories' => $this->gqlConnection([$this->gqlCategoryNode()])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->categories()->items());

        $this->assertInstanceOf(Carbon::class, $items[0]->createdAt);
        $this->assertEquals('2024-01-01', $items[0]->createdAt->toDateString());
        $this->assertInstanceOf(Carbon::class, $items[0]->updatedAt);
        $this->assertEquals('2024-02-01', $items[0]->updatedAt->toDateString());
    }

    public function test_categories_timestamps_null_safe_when_absent(): void
    {
        $node = [
            'id'       => 'cat_min',
            'name'     => 'Minimal',
            'slug'     => 'minimal',
            'position' => 0,
            'default'  => false,
        ];

        $this->mockGql([
            Categories::class => $this->gqlResponse([
                'site' => ['categories' => $this->gqlConnection([$node])],
            ]),
        ]);

        $category = iterator_to_array($this->service()->categories()->items())[0];

        $this->assertNull($category->createdAt);
        $this->assertNull($category->updatedAt);
        $this->assertNull($category->description);
        $this->assertNull($category->imageUrl);
    }

    public function test_categories_empty_connection_returns_empty(): void
    {
        $this->mockGql([
            Categories::class => $this->gqlResponse([
                'site' => ['categories' => $this->gqlConnection([])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->categories()->items());

        $this->assertSame([], $items);
    }

    public function test_categories_terminates_at_last_page(): void
    {
        $this->mockGql([
            Categories::class => $this->gqlResponse([
                'site' => ['categories' => $this->gqlConnection([$this->gqlCategoryNode()], hasNextPage: false)],
            ]),
        ]);

        $pages = 0;
        foreach ($this->service()->categories() as $_page) {
            $pages++;
        }

        $this->assertEquals(1, $pages);
    }

    // -------------------------------------------------------------------------
    // categories() — exclude flags / orderBy forwarding
    // -------------------------------------------------------------------------

    public function test_categories_forwards_exclude_flags_and_order_by(): void
    {
        $this->mockGql([
            Categories::class => $this->gqlResponse([
                'site' => ['categories' => $this->gqlConnection([$this->gqlCategoryNode()])],
            ]),
        ]);

        iterator_to_array($this->service()->categories(
            exclude_default_category: true,
            exclude_empty_categories: false,
            orderBy: ['field' => 'POSITION', 'direction' => 'ASC'],
        )->items());

        MockClient::getGlobal()->assertSent(function (Categories $request) {
            $vars = $request->body()->all()['variables'];

            return $vars['excludeDefaultCategory'] === true
                && $vars['excludeEmptyCategories'] === false
                && $vars['orderBy'] === ['field' => 'POSITION', 'direction' => 'ASC'];
        });
    }

    public function test_categories_defaults_exclude_flags_and_order_by_to_null(): void
    {
        $this->mockGql([
            Categories::class => $this->gqlResponse([
                'site' => ['categories' => $this->gqlConnection([$this->gqlCategoryNode()])],
            ]),
        ]);

        iterator_to_array($this->service()->categories()->items());

        MockClient::getGlobal()->assertSent(function (Categories $request) {
            $vars = $request->body()->all()['variables'];

            return $vars['excludeDefaultCategory'] === null
                && $vars['excludeEmptyCategories'] === null
                && $vars['orderBy'] === null
                && $vars['first'] === 50;
        });
    }

    public function test_categories_forwards_per_page(): void
    {
        $this->mockGql([
            Categories::class => $this->gqlResponse([
                'site' => ['categories' => $this->gqlConnection([$this->gqlCategoryNode()])],
            ]),
        ]);

        iterator_to_array($this->service()->categories(per_page: 25)->items());

        MockClient::getGlobal()->assertSent(
            fn (Categories $request) => $request->body()->all()['variables']['first'] === 25
        );
    }

    // -------------------------------------------------------------------------
    // get() — single lookup
    // -------------------------------------------------------------------------

    public function test_get_returns_category_dto(): void
    {
        $this->mockGql([
            CategoryRequest::class => $this->gqlResponse([
                'category' => $this->gqlCategoryNode(['id' => 'cat_9', 'name' => 'Design']),
            ]),
        ]);

        $category = $this->service()->get('cat_9');

        $this->assertInstanceOf(CategoryDto::class, $category);
        $this->assertEquals('cat_9', $category->id);
        $this->assertEquals('Design', $category->name);
        $this->assertInstanceOf(Carbon::class, $category->createdAt);

        MockClient::getGlobal()->assertSent(
            fn (CategoryRequest $request) => $request->body()->all()['variables'] === ['id' => 'cat_9']
        );
    }

    public function test_get_returns_null_when_category_missing(): void
    {
        $this->mockGql([
            CategoryRequest::class => $this->gqlResponse(['category' => null]),
        ]);

        $this->assertNull($this->service()->get('missing'));
    }

    // -------------------------------------------------------------------------
    // products() — paginated within a category
    // -------------------------------------------------------------------------

    public function test_products_returns_product_dtos(): void
    {
        $this->mockGql([
            Products::class => $this->gqlResponse([
                'category' => ['products' => $this->gqlEdgeConnection([$this->gqlCategoryProductNode()])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->products('cat_1')->items());

        $this->assertCount(1, $items);
        $this->assertInstanceOf(Product::class, $items[0]);
        $this->assertEquals('prod_101', $items[0]->id);
        $this->assertEquals('Intro to PHP', $items[0]->name);
        $this->assertEquals('101', $items[0]->productable_id);
        $this->assertEquals('COURSE', $items[0]->productable_type);
        $this->assertTrue($items[0]->hasCertificates);
    }

    public function test_products_non_course_has_no_certificates(): void
    {
        $product = $this->gqlCategoryProductNode([
            'id'       => 'prod_200',
            'itemType' => 'BUNDLE',
            'item'     => [],
        ]);

        $this->mockGql([
            Products::class => $this->gqlResponse([
                'category' => ['products' => $this->gqlEdgeConnection([$product])],
            ]),
        ]);

        $items = iterator_to_array($this->service()->products('cat_1')->items());

        $this->assertFalse($items[0]->hasCertificates);
        $this->assertEquals('BUNDLE', $items[0]->productable_type);
    }

    public function test_products_forward_category_id_and_filter(): void
    {
        $this->mockGql([
            Products::class => $this->gqlResponse([
                'category' => ['products' => $this->gqlEdgeConnection([$this->gqlCategoryProductNode()])],
            ]),
        ]);

        iterator_to_array($this->service()->products('cat_7', ['productType' => ['COURSE']])->items());

        MockClient::getGlobal()->assertSent(function (Products $request) {
            $vars = $request->body()->all()['variables'];

            return $vars['categoryId'] === 'cat_7'
                && $vars['filter'] === ['productType' => ['COURSE']];
        });
    }

    public function test_products_empty_filter_sends_null(): void
    {
        $this->mockGql([
            Products::class => $this->gqlResponse([
                'category' => ['products' => $this->gqlEdgeConnection([$this->gqlCategoryProductNode()])],
            ]),
        ]);

        iterator_to_array($this->service()->products('cat_7')->items());

        MockClient::getGlobal()->assertSent(
            fn (Products $request) => $request->body()->all()['variables']['filter'] === null
        );
    }

    public function test_products_terminates_at_last_page(): void
    {
        $this->mockGql([
            Products::class => $this->gqlResponse([
                'category' => ['products' => $this->gqlEdgeConnection([$this->gqlCategoryProductNode()], hasNextPage: false)],
            ]),
        ]);

        $pages = 0;
        foreach ($this->service()->products('cat_1') as $_page) {
            $pages++;
        }

        $this->assertEquals(1, $pages);
    }
}
