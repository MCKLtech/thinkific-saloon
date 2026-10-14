<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Services;

use Saloon\PaginationPlugin\Paginator;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Catalog\Bundle as BundleDto;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Bundles\Bundle as BundleRequest;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Bundles\Bundles;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Bundles\Items;

/**
 * Read-only access to Thinkific Bundles and their items.
 */
class BundleService extends Resource
{
    /**
     * Return a cursor-paginated list of the Site's bundles.
     *
     * Filter keys (BundleFilter): see the schema; passed through raw.
     *
     * @param int   $per_page
     * @param array $filter
     * @return Paginator
     */
    public function bundles(int $per_page = 50, array $filter = []): Paginator
    {
        $bundles = new Bundles($per_page, $filter);

        return $bundles->paginate($this->connector);
    }

    /**
     * Fetch a single Bundle by id.
     *
     * @param string $id
     * @return BundleDto|null
     */
    public function get(string $id): ?BundleDto
    {
        return $this->connector
            ->send(new BundleRequest($id))
            ->dto();
    }

    /**
     * Return a cursor-paginated list of a bundle's items.
     *
     * Items are returned as ['id' => .., 'type' => ..] arrays; Bundle.items is
     * a union connection and is not hydrated into per-type DTOs.
     *
     * Filter keys (BundleItemsFilterInput): includeScormCourseProducts.
     *
     * @param string $bundle_id
     * @param int    $per_page
     * @param array  $filter
     * @return Paginator
     */
    public function items(string $bundle_id, int $per_page = 50, array $filter = []): Paginator
    {
        $items = new Items($bundle_id, $per_page, $filter);

        return $items->paginate($this->connector);
    }
}
