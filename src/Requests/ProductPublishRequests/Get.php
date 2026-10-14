<?php

namespace WooNinja\ThinkificSaloon\Requests\ProductPublishRequests;

use Carbon\Carbon;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use WooNinja\ThinkificSaloon\DataTransferObjects\ProductPublishRequests\ProductPublishRequest;

final class Get extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly int $request_id,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return "product_publish_requests/{$this->request_id}";
    }

    public function createDtoFromResponse(Response $response): ProductPublishRequest
    {
        $responseData = $response->json();

        return new ProductPublishRequest(
            product_id: $responseData['product_id'],
            status: $responseData['status'],
            response_text: $responseData['response_text'] ?? null,
            requesting_user_id: $responseData['requesting_user_id'],
            responding_user_id: $responseData['responding_user_id'] ?? null,
            completed_at: isset($responseData['completed_at']) ? Carbon::parse($responseData['completed_at']) : null,
            created_at: isset($responseData['created_at']) ? Carbon::parse($responseData['created_at']) : null,
            updated_at: isset($responseData['updated_at']) ? Carbon::parse($responseData['updated_at']) : null,
        );
    }
}
