<?php

namespace WooNinja\ThinkificSaloon\Requests\ProductPublishRequests;

use Carbon\Carbon;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\Contracts\Paginatable;
use WooNinja\ThinkificSaloon\DataTransferObjects\ProductPublishRequests\ProductPublishRequest;

final class Requests extends Request implements Paginatable
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly array $filters = [],
    ) {
    }

    public function resolveEndpoint(): string
    {
        return "product_publish_requests";
    }

    protected function defaultQuery(): array
    {
        return $this->filters;
    }

    public function createDtoFromResponse(Response $response): array
    {
        return array_map(function (array $publishRequest) {
            return new ProductPublishRequest(
                product_id: $publishRequest['product_id'],
                status: $publishRequest['status'],
                response_text: $publishRequest['response_text'] ?? null,
                requesting_user_id: $publishRequest['requesting_user_id'],
                responding_user_id: $publishRequest['responding_user_id'] ?? null,
                completed_at: isset($publishRequest['completed_at']) ? Carbon::parse($publishRequest['completed_at']) : null,
                created_at: isset($publishRequest['created_at']) ? Carbon::parse($publishRequest['created_at']) : null,
                updated_at: isset($publishRequest['updated_at']) ? Carbon::parse($publishRequest['updated_at']) : null,
            );
        }, $response->json('items'));
    }
}
