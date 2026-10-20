<?php

namespace WooNinja\ThinkificSaloon\Services;

use Carbon\Carbon;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\PagedPaginator;
use WooNinja\ThinkificSaloon\DataTransferObjects\Bundles\Bundle;
use WooNinja\ThinkificSaloon\DataTransferObjects\Bundles\CreateBundleEnrollment;
use WooNinja\ThinkificSaloon\DataTransferObjects\Bundles\UpdateBundleEnrollment;
use WooNinja\ThinkificSaloon\DataTransferObjects\Enrollments\Enrollment;
use WooNinja\ThinkificSaloon\DataTransferObjects\Enrollments\UpdateEnrollment as UpdateCourseEnrollment;
use WooNinja\ThinkificSaloon\Requests\Bundles\Courses;
use WooNinja\ThinkificSaloon\Requests\Bundles\CreateEnrollment;
use WooNinja\ThinkificSaloon\Requests\Bundles\Enrollments;
use WooNinja\ThinkificSaloon\Requests\Bundles\Get;
use WooNinja\ThinkificSaloon\Requests\Bundles\UpdateEnrollment;
use WooNinja\ThinkificSaloon\Requests\Enrollments\Update as UpdateCourseEnrollmentRequest;

class BundleService extends Resource
{
    /**
     * Get a Bundle by its ID.
     * @see https://developers.thinkific.com/api/api-documentation/#/Bundles/getBundleByID
     * @param int $productable_id
     * @return Bundle
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function get(int $productable_id): Bundle
    {
        return $this->connector
            ->send(new Get($productable_id))
            ->dtoOrFail();
    }

    /**
     * Get the Courses of a Bundle
     * @see https://developers.thinkific.com/api/api-documentation/#/Bundles/get_bundles__id__courses
     * @param int $productable_id
     * @return PagedPaginator
     */
    public function courses(int $productable_id): PagedPaginator
    {
        return $this->connector
            ->paginate(new Courses($productable_id));
    }

    /**
     * Get the enrollments of a Bundle. Optional filters can be passed.
     *
     * Returns one row per course per user. Each row is an ordinary course
     * enrollment (same id as in GET /enrollments). Expired rows are included
     * unless filtered out.
     *
     * Verified filters:
     * - query[user_id]: only that user's rows
     * - query[email]: only that user's rows. Exact match, case-insensitive.
     *   An empty value is ignored by Thinkific and returns every user's rows
     * - query[expired]: true for expired rows only, false for active rows only.
     *   Combines with the user filters
     *
     * @see https://developers.thinkific.com/api/api-documentation/#/Bundles/getBundleEnrollments
     * @param int $productable_id
     * @param array $filters
     * @return PagedPaginator
     */
    public function enrollments(int $productable_id, array $filters = []): PagedPaginator
    {
        return $this->connector
            ->paginate(new Enrollments($productable_id, $filters));
    }

    /**
     * Create an enrollment in a bundle
     * @see https://developers.thinkific.com/api/api-documentation/#/Bundles/createEnrollmentInBundle
     *
     * @param CreateBundleEnrollment $createBundleEnrollment
     * @return Response
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function createEnrollment(CreateBundleEnrollment $createBundleEnrollment): Response
    {
        return $this->connector
            ->send(new CreateEnrollment($createBundleEnrollment));
    }

    /**
     * Update a user's enrollment in a bundle.
     *
     * Writes the same activated_at/expiry_date to every course row, immediately.
     * A null expiry_date removes the end date; a null activated_at clears the
     * start date on every row. See UpdateBundleEnrollment.
     *
     * @see https://developers.thinkific.com/api/api-documentation/#/Bundles/updateEnrollmentsInBundle
     *
     * @param UpdateBundleEnrollment $updateBundleEnrollment
     * @return Response
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function updateEnrollment(UpdateBundleEnrollment $updateBundleEnrollment): Response
    {
        return $this->connector
            ->send(new UpdateEnrollment($updateBundleEnrollment));
    }

    /**
     * Expire an enrollment in a bundle by setting the expiry to the end of yesterday.
     *
     * This sends no activated_at, so Thinkific clears activated_at on every
     * course row of the bundle. expireEnrollmentKeepingStartDates() keeps them,
     * but costs one request per course; use it only if absolutely necessary.
     *
     * @param int $productable_id
     * @param int $user_id
     * @return Response
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function expireEnrollment(int $productable_id, int $user_id): Response
    {
        $enrollment = new UpdateBundleEnrollment(
            productable_id: $productable_id,
            user_id: $user_id,
            activated_at: null,
            expiry_date: Carbon::yesterday()->endOfDay()
        );

        return $this->connector
            ->send(new UpdateEnrollment($enrollment));
    }

    /**
     * Expire each of the user's course rows in a bundle with a course-level
     * update, which keeps every row's activated_at. Costs one request per course
     * row instead of one per bundle.
     *
     * Only use this if keeping start dates is absolutely necessary. A bundle can
     * hold hundreds of courses, so this can send hundreds of requests per user
     * and quickly exhaust the rate limit (120/min by default). Prefer
     * expireEnrollment(), which is a single request.
     *
     * @param int $productable_id
     * @param int|string $user_id_or_email
     * @return Response[] Keyed by enrollment ID
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function expireEnrollmentKeepingStartDates(int $productable_id, int|string $user_id_or_email): array
    {
        $expiry_date = Carbon::yesterday()->endOfDay();
        $responses = [];

        foreach ($this->enrollmentsForUser($productable_id, $user_id_or_email) as $row) {
            $responses[$row->id] = $this->connector->send(new UpdateCourseEnrollmentRequest(
                new UpdateCourseEnrollment(
                    enrollment_id: $row->id,
                    activated_at: null,
                    expiry_date: $expiry_date
                )
            ));
        }

        return $responses;
    }

    /**
     * The user's rows in the bundle, one per course, expired rows included.
     *
     * @param int $productable_id
     * @param int|string $user_id_or_email
     * @param array $filters
     * @return Enrollment[]
     */
    public function enrollmentsForUser(int $productable_id, int|string $user_id_or_email, array $filters = []): array
    {
        return iterator_to_array(
            $this->enrollments($productable_id, array_merge($filters, $this->getUserFilter($user_id_or_email)))->items(),
            false
        );
    }

    /**
     * Determine if a user is enrolled in a bundle: they have at least one course
     * row and every row is active (not expired).
     *
     * @param int $productable_id
     * @param int|string $user_id_or_email
     * @param array $filters
     * @return bool
     */
    public function isUserEnrolled(int $productable_id, int|string $user_id_or_email, array $filters = []): bool
    {
        $rows = $this->enrollmentsForUser($productable_id, $user_id_or_email, $filters);

        if (empty($rows)) {
            return false;
        }

        foreach ($rows as $row) {
            if ($row->expired) {
                return false;
            }
        }

        return true;
    }

    /**
     * Determine if a user has at least one active (not expired) course row in a bundle.
     *
     * @param int $productable_id
     * @param int|string $user_id_or_email
     * @param array $filters
     * @return bool
     */
    public function hasActiveEnrollment(int $productable_id, int|string $user_id_or_email, array $filters = []): bool
    {
        return $this->hasAnyEnrollment($productable_id, $user_id_or_email, array_merge($filters, ['query[expired]' => 'false']));
    }

    /**
     * Determine if a user has any course row in a bundle, expired or not.
     * This was the behaviour of isUserEnrolled() before 2.3.0.
     *
     * @param int $productable_id
     * @param int|string $user_id_or_email
     * @param array $filters
     * @return bool
     */
    public function hasAnyEnrollment(int $productable_id, int|string $user_id_or_email, array $filters = []): bool
    {
        /**
         * Only the first matching enrollment is needed to confirm existence.
         */
        $filters['limit'] = 1;

        return $this->paginatorHasAnyItems(
            $this->enrollments($productable_id, array_merge($filters, $this->getUserFilter($user_id_or_email)))
        );
    }
}
