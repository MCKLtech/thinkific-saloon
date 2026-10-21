<?php

namespace WooNinja\ThinkificSaloon\Requests\Enrollments;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\DataTransferObjects\Enrollments\UpdateEnrollment;
use WooNinja\ThinkificSaloon\Traits\RequestTrait;

final class Update extends Request implements HasBody
{
    use HasJsonBody;
    use RequestTrait;

    protected Method $method = Method::PUT;

    public function __construct(
        private readonly UpdateEnrollment $updateEnrollment
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return "enrollments/{$this->updateEnrollment->enrollment_id}";
    }

    protected function defaultBody(): array
    {
        $body = [
            'activated_at' => $this->updateEnrollment->activated_at?->toIso8601String(),
            'expiry_date' => $this->updateEnrollment->expiry_date?->toIso8601String()
        ];

        $body = $this->removeEmptyArrayValues($body);

        /**
         * Thinkific keeps the current end date when expiry_date is omitted, so
         * removing it requires an explicit null.
         */
        if ($this->updateEnrollment->clear_expiry_date && $this->updateEnrollment->expiry_date === null) {
            $body['expiry_date'] = null;
        }

        return $body;
    }

}