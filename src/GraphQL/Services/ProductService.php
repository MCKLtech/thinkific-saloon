<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Services;

use Saloon\PaginationPlugin\Paginator;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Products\Product;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Products\ProductBy;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Products\ProductsWithCertificates;

class ProductService extends Resource
{
    /**
     * Return Products with Certificate Information
     *
     * @param int $per_page
     * @param array $filter Raw ProductFilter associative array (empty for none)
     * @param array $orderBy Raw ProductOrderBy associative array (empty for none)
     * @return Paginator
     */
    public function productsWithCertificates(int $per_page = 100, array $filter = [], array $orderBy = []): Paginator
    {
        $products = new ProductsWithCertificates($per_page, $filter, $orderBy);

        return $products->paginate($this->connector);
    }

    /**
     * Products restricted to the given group IDs.
     *
     * @param array $group_ids
     * @param int $per_page
     * @return Paginator
     */
    public function productsInGroups(array $group_ids, int $per_page = 100): Paginator
    {
        return $this->productsWithCertificates(
            per_page: $per_page,
            filter: ['groupIds' => array_values($group_ids)],
        );
    }

    /**
     * Products restricted to the given product IDs.
     *
     * @param array $ids
     * @param int $per_page
     * @return Paginator
     */
    public function productsByIds(array $ids, int $per_page = 100): Paginator
    {
        return $this->productsWithCertificates(
            per_page: $per_page,
            filter: ['ids' => array_values($ids)],
        );
    }

    /**
     * Products restricted to the given product type(s).
     *
     * @param string|array $types
     * @param int $per_page
     * @return Paginator
     */
    public function productsByType(string|array $types, int $per_page = 100): Paginator
    {
        return $this->productsWithCertificates(
            per_page: $per_page,
            filter: ['productType' => (array) $types],
        );
    }

    /**
     * Fetch a single Product by id or by a ProductItemRef.
     *
     * Pass either an $id (Product id) or an $item reference
     * (['id' => .., 'type' => ProductItemType]); both null/empty yields null.
     *
     * @param string|null $id
     * @param array $item ProductItemRefInput fields
     * @return Product|null
     */
    public function by(?string $id = null, array $item = []): ?Product
    {
        return $this->connector
            ->send(new ProductBy($id, $item))
            ->dto();
    }
}
