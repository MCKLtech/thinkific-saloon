<?php

namespace WooNinja\ThinkificSaloon\DataTransferObjects\Enrollments;

use Carbon\Carbon;
use WooNinja\LMSContracts\Contracts\DTOs\Enrollments\UpdateEnrollmentInterface;

final class UpdateEnrollment implements UpdateEnrollmentInterface
{
    /**
     * A null expiry_date keeps the enrollment's current end date (Thinkific
     * ignores an omitted expiry_date on PUT /enrollments/{id}). Set
     * $clear_expiry_date to send an explicit null, which removes the end date.
     */
    public function __construct(
        public int|string $enrollment_id,
        public ?Carbon    $activated_at,
        public ?Carbon    $expiry_date,
        public ?int       $user_id = null,
        public ?int       $course_id = null,
        public bool       $clear_expiry_date = false
    )
    {
    }
}