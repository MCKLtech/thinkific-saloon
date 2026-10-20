<?php

namespace WooNinja\ThinkificSaloon\DataTransferObjects\Bundles;

use Carbon\Carbon;
use WooNinja\LMSContracts\Contracts\DTOs\Bundles\CreateBundleEnrollmentInterface;

final class CreateBundleEnrollment implements CreateBundleEnrollmentInterface
{
    /**
     * Creates one course enrollment per course of the bundle, immediately, all
     * with the same activated_at/expiry_date.
     */
    public function __construct(
        public int $productable_id,
        public int $user_id,
        public ?Carbon $activated_at,
        public ?Carbon $expiry_date,
    ) {}

}