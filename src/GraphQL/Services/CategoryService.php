<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Services;

use Saloon\PaginationPlugin\Paginator;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Catalog\Category as CategoryDto;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Categories\Categories;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Categories\Category as CategoryRequest;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Categories\Products;

/**
 * Read-only access to Thinkific Categories and their Products.
 */
class CategoryService extends Resource
{
    /**
     * Return a cursor-paginated list of the Site's categories.
     *
     * Order by (CategoryOrderByInput): ['field' => 'POSITION', 'direction' => 'ASC'].
     *
     * @param int         $per_page
     * @param bool|null   $exclude_default_category
     * @param bool|null   $exclude_empty_categories
     * @param array       $orderBy
     * @return Paginator
     */
    public function categories(
        int $per_page = 50,
        ?bool $exclude_default_category = null,
        ?bool $exclude_empty_categories = null,
        array $orderBy = [],
    ): Paginator {
        $categories = new Categories($per_page, $exclude_default_category, $exclude_empty_categories, $orderBy);

        return $categories->paginate($this->connector);
    }

    /**
     * Fetch a single Category by id.
     *
     * @param string $id
     * @return CategoryDto|null
     */
    public function get(string $id): ?CategoryDto
    {
        return $this->connector
            ->send(new CategoryRequest($id))
            ->dto();
    }

    /**
     * Return a cursor-paginated list of a category's products.
     *
     * Filter keys (ProductFilter): see the schema; passed through raw.
     *
     * @param string $category_id
     * @param array  $filter
     * @param int    $per_page
     * @return Paginator
     */
    public function products(string $category_id, array $filter = [], int $per_page = 50): Paginator
    {
        $products = new Products($category_id, $filter, $per_page);

        return $products->paginate($this->connector);
    }
}
