<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Services;

use Saloon\PaginationPlugin\Paginator;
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
}
