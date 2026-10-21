<?php

namespace WooNinja\ThinkificSaloon\Requests\Bundles;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\DataTransferObjects\Bundles\UpdateBundleEnrollment;

final class UpdateEnrollment extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::PUT;

    public function __construct(
        private readonly UpdateBundleEnrollment $updateBundleEnrollment,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return "bundles/{$this->updateBundleEnrollment->productable_id}/enrollments";
    }

    protected function defaultBody(): array
    {
        $body = [
            'user_id' => $this->updateBundleEnrollment->user_id,
            'activated_at' => $this->updateBundleEnrollment->activated_at?->toIso8601String(),
            'expiry_date' => $this->updateBundleEnrollment->expiry_date?->toIso8601String(),
        ];

        /**
         * On this endpoint Thinkific clears an omitted expiry_date, so a null is
         * always sent explicitly to make "no end date" visible in the request.
         * activated_at is still omitted when null, which clears it on every
         * course row of the bundle.
         */
        return array_filter($body, fn($value, $key) => $value !== null || $key === 'expiry_date', ARRAY_FILTER_USE_BOTH);
    }

}