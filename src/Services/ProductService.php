<?php

namespace WooNinja\ThinkificSaloon\Services;

use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\PagedPaginator;
use WooNinja\LMSContracts\Contracts\DTOs\Products\ProductInterface;
use WooNinja\LMSContracts\Contracts\Services\ProductServiceInterface;
use WooNinja\ThinkificSaloon\DataTransferObjects\ProductPublishRequests\ProductPublishRequest;
use WooNinja\ThinkificSaloon\DataTransferObjects\Products\Product;
use WooNinja\ThinkificSaloon\Requests\ProductPublishRequests\Approve as ApprovePublishRequest;
use WooNinja\ThinkificSaloon\Requests\ProductPublishRequests\Deny as DenyPublishRequest;
use WooNinja\ThinkificSaloon\Requests\ProductPublishRequests\Get as GetPublishRequest;
use WooNinja\ThinkificSaloon\Requests\ProductPublishRequests\Requests as ProductPublishRequests;
use WooNinja\ThinkificSaloon\Requests\Products\Get;
use WooNinja\ThinkificSaloon\Requests\Products\Products;
use WooNinja\ThinkificSaloon\Requests\Products\RelatedProducts;

class ProductService extends Resource implements ProductServiceInterface
{

    /**
     * Get Products by ID
     *
     * @param int $product_id
     * @return ProductInterface
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function get(int $product_id): ProductInterface
    {
        return $this->connector
            ->send(new Get($product_id))
            ->dtoOrFail();
    }

    /**
     * List Products
     * @see https://developers.thinkific.com/api/api-documentation/#/Products/getProducts
     *
     * @param array $filters
     * @return PagedPaginator
     */
    public function products(array $filters = []): PagedPaginator
    {
        return $this->connector
            ->paginate(new Products($filters));
    }

    /**
     * Return the Course(s) associated with a Product
     *
     * @param int $product_id
     * @return array []Course
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function courses(int $product_id): array
    {
        $product = $this->get($product_id);

        $courses = [];

        if ($product->productable_type == 'Course') {

            $courseService = new CourseService($this->service);

            $courses[] = $courseService->get($product->productable_id);
        }

        if ($product->productable_type == 'Bundle') {
            $bundleService = new BundleService($this->service);

            foreach ($bundleService->courses($product->productable_id)->items() as $course) {
                $courses[] = $course;
            }
        }

        return $courses;

    }

    /**
     * List Related Products
     * @see https://developers.thinkific.com/api/api-documentation/#/Products/getRelatedProductByProductID
     *
     * @param int $product_id
     * @return PagedPaginator
     */
    public function related(int $product_id): PagedPaginator
    {
        return $this->connector
            ->paginate(new RelatedProducts($product_id));
    }

    /**
     * List unhandled Product Publish Requests
     * @see https://developers.thinkific.com/api/api-documentation/#/Product%20Publish%20Request/getProductPublishRequests
     *
     * @param array $filters
     * @return PagedPaginator
     */
    public function publishRequests(array $filters = []): PagedPaginator
    {
        return $this->connector
            ->paginate(new ProductPublishRequests($filters));
    }

    /**
     * Get a Product Publish Request by ID
     * @see https://developers.thinkific.com/api/api-documentation/#/Product%20Publish%20Request/getProductPublishRequestByID
     *
     * @param int $request_id
     * @return ProductPublishRequest
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function publishRequest(int $request_id): ProductPublishRequest
    {
        return $this->connector
            ->send(new GetPublishRequest($request_id))
            ->dtoOrFail();
    }

    /**
     * Approve a Product Publish Request
     * @see https://developers.thinkific.com/api/api-documentation/#/Product%20Publish%20Request/approvePublishRequest
     *
     * @param int $request_id
     * @param array $body
     * @return Response
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function approvePublishRequest(int $request_id, array $body = []): Response
    {
        return $this->connector
            ->send(new ApprovePublishRequest($request_id, $body));
    }

    /**
     * Deny a Product Publish Request
     * @see https://developers.thinkific.com/api/api-documentation/#/Product%20Publish%20Request/denyPublicationRequest
     *
     * @param int $request_id
     * @param array $body
     * @return Response
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function denyPublishRequest(int $request_id, array $body = []): Response
    {
        return $this->connector
            ->send(new DenyPublishRequest($request_id, $body));
    }

}