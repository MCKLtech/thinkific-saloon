<?php

namespace WooNinja\ThinkificSaloon\Requests\Promotions;

use Carbon\Carbon;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use WooNinja\ThinkificSaloon\DataTransferObjects\Promotions\Promotion;

final class ByCoupon extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly int $product_id,
        private readonly string $coupon_code,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return "promotions/by_coupon";
    }

    protected function defaultQuery(): array
    {
        return [
            'product_id' => $this->product_id,
            'coupon_code' => $this->coupon_code,
        ];
    }

    public function createDtoFromResponse(Response $response): Promotion
    {
        $responseData = $response->json();

        return new Promotion(
            id: $responseData['id'],
            name: $responseData['name'],
            description: $responseData['description'] ?? null,
            starts_at: isset($responseData['starts_at']) ? Carbon::parse($responseData['starts_at']) : null,
            expires_at: isset($responseData['expires_at']) ? Carbon::parse($responseData['expires_at']) : null,
            discount_type: $responseData['discount_type'],
            amount: $responseData['amount'],
            coupon_ids: $responseData['coupon_ids'] ?? null,
            product_ids: $responseData['product_ids'] ?? [],
            duration: $responseData['duration'] ?? null,
        );
    }
}
