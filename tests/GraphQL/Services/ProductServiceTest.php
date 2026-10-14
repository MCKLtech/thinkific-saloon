<?php

namespace WooNinja\ThinkificSaloon\Tests\GraphQL\Services;

use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Products\Product;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Products\ProductBy;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Products\ProductsWithCertificates;
use Saloon\Http\Faking\MockClient;
use WooNinja\ThinkificSaloon\Tests\GraphQL\GraphQLTestCase;

class ProductServiceTest extends GraphQLTestCase
{
    // -------------------------------------------------------------------------
    // productsWithCertificates() — paginated via edges
    // -------------------------------------------------------------------------

    public function test_returns_product_dtos(): void
    {
        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([$this->gqlProductWithCertificates()])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->products->productsWithCertificates()->items());

        $this->assertCount(1, $items);
        $this->assertInstanceOf(Product::class, $items[0]);
        $this->assertEquals('prod_101', $items[0]->id);
        $this->assertEquals('Intro to PHP', $items[0]->name);
        $this->assertEquals('intro-to-php', $items[0]->slug);
        $this->assertEquals('PUBLISHED', $items[0]->status);
    }

    public function test_course_product_with_certificates_sets_has_certificates_true(): void
    {
        $product = $this->gqlProductWithCertificates(['item' => [
            'id'           => '101',
            'name'         => 'intro-to-php',
            'slug'         => 'intro-to-php',
            'certificates' => ['totalCount' => 5],
        ]]);

        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([$product])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->products->productsWithCertificates()->items());

        $this->assertTrue($items[0]->hasCertificates);
    }

    public function test_course_product_with_zero_certificates_sets_has_certificates_false(): void
    {
        $product = $this->gqlProductWithCertificates(['item' => [
            'id'           => '101',
            'name'         => 'intro-to-php',
            'slug'         => 'intro-to-php',
            'certificates' => ['totalCount' => 0],
        ]]);

        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([$product])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->products->productsWithCertificates()->items());

        $this->assertFalse($items[0]->hasCertificates);
    }

    public function test_bundle_product_has_certificates_false_regardless_of_item(): void
    {
        // Bundles cannot hold certificates — itemType drives the check
        $bundleProduct = [
            'id'             => 'prod_200',
            'name'           => 'Pro Bundle',
            'slug'           => 'pro-bundle',
            'status'         => 'PUBLISHED',
            'itemType'       => 'BUNDLE',
            'item'           => [],   // fragment won't match Course, so item is empty
        ];

        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([$bundleProduct])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->products->productsWithCertificates()->items());

        $this->assertFalse($items[0]->hasCertificates);
        $this->assertEquals('BUNDLE', $items[0]->productable_type);
    }

    public function test_maps_productable_type(): void
    {
        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([$this->gqlProductWithCertificates()])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->products->productsWithCertificates()->items());

        $this->assertEquals('COURSE', $items[0]->productable_type);
    }

    public function test_maps_productable_id_from_item(): void
    {
        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([$this->gqlProductWithCertificates()])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->products->productsWithCertificates()->items());

        $this->assertEquals('101', $items[0]->productable_id);
    }

    public function test_terminates_at_last_page(): void
    {
        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection(
                    [$this->gqlProductWithCertificates()], hasNextPage: false
                )],
            ]),
        ]);

        $pages = 0;
        foreach ($this->gql->products->productsWithCertificates() as $_page) {
            $pages++;
        }

        $this->assertEquals(1, $pages);
    }

    public function test_returns_empty_for_no_products(): void
    {
        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->products->productsWithCertificates()->items());

        $this->assertEmpty($items);
    }

    public function test_multiple_products_mapped_correctly(): void
    {
        $p1 = $this->gqlProductWithCertificates(['id' => 'prod_1', 'name' => 'Course A', 'slug' => 'course-a']);
        $p2 = $this->gqlProductWithCertificates(['id' => 'prod_2', 'name' => 'Course B', 'slug' => 'course-b']);

        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([$p1, $p2])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->products->productsWithCertificates()->items());

        $this->assertCount(2, $items);
        $this->assertEquals('Course A', $items[0]->name);
        $this->assertEquals('Course B', $items[1]->name);
    }

    // -------------------------------------------------------------------------
    // Filter / orderBy forwarding
    // -------------------------------------------------------------------------

    public function test_forwards_filter_and_order_by_variables(): void
    {
        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([$this->gqlProductWithCertificates()])],
            ]),
        ]);

        iterator_to_array($this->gql->products->productsWithCertificates(
            filter: ['productType' => ['COURSE']],
            orderBy: ['field' => 'NAME', 'direction' => 'ASC'],
        )->items());

        MockClient::getGlobal()->assertSent(function (ProductsWithCertificates $request) {
            $body = $request->body()->all();

            return $body['variables']['filter'] === ['productType' => ['COURSE']]
                && $body['variables']['orderBy'] === ['field' => 'NAME', 'direction' => 'ASC']
                && str_contains($body['query'], 'filter: $filter, orderBy: $orderBy')
                && str_contains($body['query'], '$filter: ProductFilter, $orderBy: ProductOrderBy');
        });
    }

    public function test_sends_null_filter_and_order_by_when_empty(): void
    {
        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([$this->gqlProductWithCertificates()])],
            ]),
        ]);

        iterator_to_array($this->gql->products->productsWithCertificates()->items());

        MockClient::getGlobal()->assertSent(function (ProductsWithCertificates $request) {
            $body = $request->body()->all();

            return array_key_exists('filter', $body['variables'])
                && $body['variables']['filter'] === null
                && array_key_exists('orderBy', $body['variables'])
                && $body['variables']['orderBy'] === null;
        });
    }

    public function test_drops_null_entries_from_filter(): void
    {
        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([$this->gqlProductWithCertificates()])],
            ]),
        ]);

        iterator_to_array($this->gql->products->productsWithCertificates(
            filter: ['name' => 'Intro', 'groupIds' => null],
        )->items());

        MockClient::getGlobal()->assertSent(
            fn (ProductsWithCertificates $request) => $request->body()->all()['variables']['filter'] === ['name' => 'Intro']
        );
    }

    // -------------------------------------------------------------------------
    // Filter helpers
    // -------------------------------------------------------------------------

    public function test_products_in_groups_builds_group_ids_filter(): void
    {
        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([$this->gqlProductWithCertificates()])],
            ]),
        ]);

        iterator_to_array($this->gql->products->productsInGroups(['a' => 201, 'b' => 202])->items());

        MockClient::getGlobal()->assertSent(
            fn (ProductsWithCertificates $request) => $request->body()->all()['variables']['filter'] === ['groupIds' => [201, 202]]
        );
    }

    public function test_products_by_ids_builds_ids_filter(): void
    {
        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([$this->gqlProductWithCertificates()])],
            ]),
        ]);

        iterator_to_array($this->gql->products->productsByIds(['prod_1', 'prod_2'])->items());

        MockClient::getGlobal()->assertSent(
            fn (ProductsWithCertificates $request) => $request->body()->all()['variables']['filter'] === ['ids' => ['prod_1', 'prod_2']]
        );
    }

    public function test_products_by_type_accepts_string(): void
    {
        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([$this->gqlProductWithCertificates()])],
            ]),
        ]);

        iterator_to_array($this->gql->products->productsByType('COURSE')->items());

        MockClient::getGlobal()->assertSent(
            fn (ProductsWithCertificates $request) => $request->body()->all()['variables']['filter'] === ['productType' => ['COURSE']]
        );
    }

    public function test_products_by_type_accepts_array(): void
    {
        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([$this->gqlProductWithCertificates()])],
            ]),
        ]);

        iterator_to_array($this->gql->products->productsByType(['COURSE', 'BUNDLE'])->items());

        MockClient::getGlobal()->assertSent(
            fn (ProductsWithCertificates $request) => $request->body()->all()['variables']['filter'] === ['productType' => ['COURSE', 'BUNDLE']]
        );
    }

    public function test_helper_forwards_per_page(): void
    {
        $this->mockGql([
            ProductsWithCertificates::class => $this->gqlResponse([
                'site' => ['products' => $this->gqlEdgeConnection([$this->gqlProductWithCertificates()])],
            ]),
        ]);

        iterator_to_array($this->gql->products->productsByType('COURSE', per_page: 25)->items());

        MockClient::getGlobal()->assertSent(
            fn (ProductsWithCertificates $request) => $request->body()->all()['variables']['first'] === 25
        );
    }

    // -------------------------------------------------------------------------
    // by() — single product lookup
    // -------------------------------------------------------------------------

    public function test_by_id_returns_product_dto(): void
    {
        $this->mockGql([
            ProductBy::class => $this->gqlResponse([
                'product' => $this->gqlProductWithCertificates(),
            ]),
        ]);

        $product = $this->gql->products->by('prod_101');

        $this->assertInstanceOf(Product::class, $product);
        $this->assertEquals('prod_101', $product->id);
        $this->assertEquals('Intro to PHP', $product->name);
        $this->assertEquals('intro-to-php', $product->slug);
        $this->assertEquals('PUBLISHED', $product->status);
        $this->assertEquals('101', $product->productable_id);
        $this->assertEquals('COURSE', $product->productable_type);
    }

    public function test_by_id_forwards_product_by_input(): void
    {
        $this->mockGql([
            ProductBy::class => $this->gqlResponse([
                'product' => $this->gqlProductWithCertificates(),
            ]),
        ]);

        $this->gql->products->by('prod_101');

        MockClient::getGlobal()->assertSent(function (ProductBy $request) {
            $body = $request->body()->all();

            return $body['variables']['by'] === ['id' => 'prod_101']
                && str_contains($body['query'], 'product(by: $by)')
                && str_contains($body['query'], '$by: ProductByInput');
        });
    }

    public function test_by_item_forwards_product_item_ref(): void
    {
        $this->mockGql([
            ProductBy::class => $this->gqlResponse([
                'product' => $this->gqlProductWithCertificates(),
            ]),
        ]);

        $this->gql->products->by(null, ['id' => '101', 'type' => 'COURSE']);

        MockClient::getGlobal()->assertSent(
            fn (ProductBy $request) => $request->body()->all()['variables']['by'] === ['item' => ['id' => '101', 'type' => 'COURSE']]
        );
    }

    public function test_by_sends_null_when_no_arguments(): void
    {
        $this->mockGql([
            ProductBy::class => $this->gqlResponse(['product' => null]),
        ]);

        $this->gql->products->by();

        MockClient::getGlobal()->assertSent(
            fn (ProductBy $request) => $request->body()->all()['variables']['by'] === null
        );
    }

    public function test_by_returns_null_when_product_missing(): void
    {
        $this->mockGql([
            ProductBy::class => $this->gqlResponse(['product' => null]),
        ]);

        $this->assertNull($this->gql->products->by('missing'));
    }
}