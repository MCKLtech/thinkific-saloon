<?php

namespace WooNinja\ThinkificSaloon\DataTransferObjects\ProductPublishRequests;

use Carbon\Carbon;

final class ProductPublishRequest
{
    public function __construct(
        public int $product_id,
        public string $status,
        public ?string $response_text,
        public int $requesting_user_id,
        public ?int $responding_user_id,
        public ?Carbon $completed_at,
        public ?Carbon $created_at,
        public ?Carbon $updated_at,
    ) {
    }
}
