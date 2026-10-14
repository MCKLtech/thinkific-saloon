<?php

namespace WooNinja\ThinkificSaloon\Services;

use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\PagedPaginator;
use WooNinja\ThinkificSaloon\DataTransferObjects\Collections\Collection;
use WooNinja\ThinkificSaloon\DataTransferObjects\Collections\CreateCollection;
use WooNinja\ThinkificSaloon\Requests\Collections\AddMembership;
use WooNinja\ThinkificSaloon\Requests\Collections\Collections;
use WooNinja\ThinkificSaloon\Requests\Collections\Create;
use WooNinja\ThinkificSaloon\Requests\Collections\Delete;
use WooNinja\ThinkificSaloon\Requests\Collections\DeleteMembership;
use WooNinja\ThinkificSaloon\Requests\Collections\Get;
use WooNinja\ThinkificSaloon\Requests\Collections\Products;
use WooNinja\ThinkificSaloon\Requests\Collections\Update;

class CollectionService extends Resource
{
    /**
     * List Collections
     * @see https://developers.thinkific.com/api/api-documentation/#/Categories/getCollections
     *
     * @param array $filters
     * @return PagedPaginator
     */
    public function collections(array $filters = []): PagedPaginator
    {
        return $this->connector
            ->paginate(new Collections($filters));
    }

    /**
     * Get Collection by ID
     * @see https://developers.thinkific.com/api/api-documentation/#/Categories/GetCollectionbyID
     *
     * @param int $collection_id
     * @return Collection
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function get(int $collection_id): Collection
    {
        return $this->connector
            ->send(new Get($collection_id))
            ->dtoOrFail();
    }

    /**
     * Create a Collection
     * @see https://developers.thinkific.com/api/api-documentation/#/Categories/crateCollection
     *
     * @param CreateCollection $collection
     * @return Collection
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function create(CreateCollection $collection): Collection
    {
        return $this->connector
            ->send(new Create($collection))
            ->dtoOrFail();
    }

    /**
     * Update a Collection
     * @see https://developers.thinkific.com/api/api-documentation/#/Categories/updateCollectioByID
     *
     * @param int $collection_id
     * @param CreateCollection $collection
     * @return Response
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function update(int $collection_id, CreateCollection $collection): Response
    {
        return $this->connector
            ->send(new Update($collection_id, $collection));
    }

    /**
     * Delete a Collection
     * @see https://developers.thinkific.com/api/api-documentation/#/Categories/deleteCollectionByID
     *
     * @param int $collection_id
     * @return Response
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function delete(int $collection_id): Response
    {
        return $this->connector
            ->send(new Delete($collection_id));
    }

    /**
     * List the Products within a Collection
     * @see https://developers.thinkific.com/api/api-documentation/#/Categories/getProductsbyID
     *
     * @param int $collection_id
     * @param array $filters
     * @return PagedPaginator
     */
    public function products(int $collection_id, array $filters = []): PagedPaginator
    {
        return $this->connector
            ->paginate(new Products($collection_id, $filters));
    }

    /**
     * Add one or more Products to a Collection
     * @see https://developers.thinkific.com/api/api-documentation/#/Category%20Memberships/addProductsToCategory
     *
     * @param int $collection_id
     * @param array $product_ids
     * @return Response
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function addProducts(int $collection_id, array $product_ids): Response
    {
        return $this->connector
            ->send(new AddMembership($collection_id, $product_ids));
    }

    /**
     * Remove one or more Products from a Collection
     * @see https://developers.thinkific.com/api/api-documentation/#/Category%20Memberships/deleteProductsByID
     *
     * @param int $collection_id
     * @param array $product_ids
     * @return Response
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function removeProducts(int $collection_id, array $product_ids): Response
    {
        return $this->connector
            ->send(new DeleteMembership($collection_id, $product_ids));
    }
}
