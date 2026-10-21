<?php

namespace WooNinja\ThinkificSaloon\DataTransferObjects\Bundles;

use Carbon\Carbon;

final class UpdateBundleEnrollment
{
    /**
     * A bundle update writes the same dates to every course row of the bundle,
     * and takes effect immediately.
     *
     * - A null expiry_date removes the end date on every course row (unlike
     *   PUT /enrollments/{id}, where a null keeps the current end date).
     * - A null activated_at clears the start date on every course row.
     *
     * To give courses different dates, follow up with a course-level
     * EnrollmentService::update() per row.
     */
    public function __construct(
        public int $productable_id,
        public int $user_id,
        public ?Carbon $activated_at,
        public ?Carbon $expiry_date,
    ) {}

}