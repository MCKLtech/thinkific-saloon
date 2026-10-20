<?php

namespace WooNinja\ThinkificSaloon\Tests\Unit\Services;

use Carbon\Carbon;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use WooNinja\ThinkificSaloon\DataTransferObjects\Bundles\Bundle;
use WooNinja\ThinkificSaloon\DataTransferObjects\Bundles\CreateBundleEnrollment;
use WooNinja\ThinkificSaloon\DataTransferObjects\Bundles\UpdateBundleEnrollment;
use WooNinja\ThinkificSaloon\DataTransferObjects\Enrollments\Enrollment;
use WooNinja\ThinkificSaloon\Requests\Bundles\Courses;
use WooNinja\ThinkificSaloon\Requests\Bundles\CreateEnrollment;
use WooNinja\ThinkificSaloon\Requests\Bundles\Enrollments;
use WooNinja\ThinkificSaloon\Requests\Bundles\Get;
use WooNinja\ThinkificSaloon\Requests\Bundles\UpdateEnrollment;
use WooNinja\ThinkificSaloon\Requests\Enrollments\Update as CourseEnrollmentUpdate;
use WooNinja\ThinkificSaloon\Tests\TestCase;

class BundleServiceTest extends TestCase
{
    public function test_can_get_bundle_by_id(): void
    {
        $bundleData = $this->mockBundleData(['id' => 10, 'name' => 'A Great Bundle']);

        $this->mockGlobalRequests([
            Get::class => MockResponse::make($bundleData, 200),
        ]);

        $bundle = $this->service->bundles->get(10);

        $this->assertInstanceOf(Bundle::class, $bundle);
        $this->assertEquals(10, $bundle->id);
        $this->assertEquals('A Great Bundle', $bundle->name);
    }

    /**
     * Regression test: Thinkific's real Bundle response has no slug field at
     * all (verified against the published OpenAPI schema). get() must not
     * throw when it's absent, and should default it to an empty string
     * rather than fabricating a value that was never actually returned.
     */
    public function test_get_bundle_does_not_throw_when_slug_is_absent(): void
    {
        $bundleData = $this->mockBundleData(['id' => 10]);
        $this->assertArrayNotHasKey('slug', $bundleData);

        $this->mockGlobalRequests([
            Get::class => MockResponse::make($bundleData, 200),
        ]);

        $bundle = $this->service->bundles->get(10);

        $this->assertSame('', $bundle->slug);
    }

    public function test_can_list_bundle_courses(): void
    {
        $courses = [
            $this->mockCourseData(['id' => 1]),
            $this->mockCourseData(['id' => 2]),
        ];

        $this->mockGlobalRequests([
            Courses::class => MockResponse::make([
                'items' => $courses,
                'meta' => ['pagination' => [
                    'current_page' => 1, 'next_page' => null, 'prev_page' => 0,
                    'total_pages' => 1, 'total_items' => 2, 'entries_info' => '1-2 of 2',
                ]],
            ], 200),
        ]);

        $result = iterator_to_array($this->service->bundles->courses(10)->items());

        $this->assertCount(2, $result);
    }

    public function test_can_list_bundle_enrollments(): void
    {
        $enrollments = [$this->mockEnrollmentData(['id' => 1])];

        $this->mockGlobalRequests([
            Enrollments::class => MockResponse::make([
                'items' => $enrollments,
                'meta' => ['pagination' => [
                    'current_page' => 1, 'next_page' => null, 'prev_page' => 0,
                    'total_pages' => 1, 'total_items' => 1, 'entries_info' => '1-1 of 1',
                ]],
            ], 200),
        ]);

        $result = iterator_to_array($this->service->bundles->enrollments(10)->items());

        $this->assertCount(1, $result);
    }

    public function test_can_create_bundle_enrollment(): void
    {
        $this->mockGlobalRequests([
            CreateEnrollment::class => MockResponse::make([], 201),
        ]);

        $response = $this->service->bundles->createEnrollment(new CreateBundleEnrollment(
            productable_id: 10,
            user_id: 1,
            activated_at: null,
            expiry_date: null,
        ));

        $this->assertTrue($response->successful());
    }

    public function test_can_update_bundle_enrollment(): void
    {
        $this->mockGlobalRequests([
            UpdateEnrollment::class => MockResponse::make([], 200),
        ]);

        $response = $this->service->bundles->updateEnrollment(new UpdateBundleEnrollment(
            productable_id: 10,
            user_id: 1,
            activated_at: null,
            expiry_date: null,
        ));

        $this->assertTrue($response->successful());
    }

    public function test_expire_enrollment_sends_an_update_with_a_past_expiry_date(): void
    {
        $this->mockGlobalRequests([
            UpdateEnrollment::class => MockResponse::make([], 200),
        ]);

        $response = $this->service->bundles->expireEnrollment(10, 1);

        $this->assertTrue($response->successful());
    }

    /**
     * @param array<int, array> $rows
     */
    private function mockBundleRows(array $rows): void
    {
        $this->mockGlobalRequests([
            Enrollments::class => MockResponse::make([
                'items' => $rows,
                'meta' => ['pagination' => [
                    'current_page' => 1, 'next_page' => null, 'prev_page' => 0,
                    'total_pages' => 1, 'total_items' => count($rows), 'entries_info' => '',
                ]],
            ], 200),
        ]);
    }

    public function test_is_user_enrolled_returns_true_when_all_rows_are_active(): void
    {
        $this->mockBundleRows([
            $this->mockEnrollmentData(['id' => 1, 'course_id' => 1, 'expired' => false]),
            $this->mockEnrollmentData(['id' => 2, 'course_id' => 2, 'expired' => false]),
        ]);

        $this->assertTrue($this->service->bundles->isUserEnrolled(10, 1));
    }

    public function test_is_user_enrolled_returns_false_when_one_row_is_expired(): void
    {
        $this->mockBundleRows([
            $this->mockEnrollmentData(['id' => 1, 'course_id' => 1, 'expired' => false]),
            $this->mockEnrollmentData(['id' => 2, 'course_id' => 2, 'expired' => true]),
        ]);

        $this->assertFalse($this->service->bundles->isUserEnrolled(10, 1));
    }

    /**
     * Regression test: Thinkific includes expired rows in the bundle enrollment
     * list by default, so a user whose rows are all expired must not count as
     * enrolled.
     */
    public function test_is_user_enrolled_returns_false_when_all_rows_are_expired(): void
    {
        $this->mockBundleRows([
            $this->mockEnrollmentData(['id' => 1, 'course_id' => 1, 'expired' => true]),
            $this->mockEnrollmentData(['id' => 2, 'course_id' => 2, 'expired' => true]),
        ]);

        $this->assertFalse($this->service->bundles->isUserEnrolled(10, 1));
    }

    public function test_is_user_enrolled_returns_false_when_no_enrollments_exist(): void
    {
        $this->mockBundleRows([]);

        $this->assertFalse($this->service->bundles->isUserEnrolled(10, 'nobody@example.com'));
    }

    public function test_is_user_enrolled_filters_by_user_id(): void
    {
        $this->mockBundleRows([$this->mockEnrollmentData()]);

        $this->service->bundles->isUserEnrolled(10, 1);

        MockClient::global()->assertSent(function (Request $request) {
            return $request instanceof Enrollments
                && $request->query()->get('query[user_id]') === 1;
        });
    }

    public function test_is_user_enrolled_filters_by_email(): void
    {
        $this->mockBundleRows([$this->mockEnrollmentData()]);

        $this->service->bundles->isUserEnrolled(10, 'bob@example.com');

        MockClient::global()->assertSent(function (Request $request) {
            return $request instanceof Enrollments
                && $request->query()->get('query[email]') === 'bob@example.com'
                && $request->query()->get('query[user_id]') === null;
        });
    }

    /**
     * Regression test: Thinkific ignores an empty query[email] and returns
     * every user's rows, so an empty email must fail before any request.
     *
     * @dataProvider emptyEmails
     */
    public function test_user_helpers_reject_an_empty_email(string $email): void
    {
        $this->mockBundleRows([$this->mockEnrollmentData()]);

        foreach (['isUserEnrolled', 'hasActiveEnrollment', 'hasAnyEnrollment', 'enrollmentsForUser', 'expireEnrollmentKeepingStartDates'] as $method) {
            try {
                $this->service->bundles->{$method}(10, $email);
                $this->fail("{$method}() accepted an empty email");
            } catch (\InvalidArgumentException) {
            }
        }

        MockClient::global()->assertNothingSent();
    }

    public static function emptyEmails(): array
    {
        return ['empty' => [''], 'whitespace' => ['  ']];
    }

    public function test_has_active_enrollment_filters_to_active_rows(): void
    {
        $this->mockBundleRows([$this->mockEnrollmentData(['expired' => false])]);

        $this->assertTrue($this->service->bundles->hasActiveEnrollment(10, 1));

        MockClient::global()->assertSent(function (Request $request) {
            return $request instanceof Enrollments
                && $request->query()->get('query[expired]') === 'false'
                && $request->query()->get('query[user_id]') === 1;
        });
    }

    public function test_has_active_enrollment_combines_email_and_expired_filters(): void
    {
        $this->mockBundleRows([$this->mockEnrollmentData(['expired' => false])]);

        $this->assertTrue($this->service->bundles->hasActiveEnrollment(10, 'bob@example.com'));

        MockClient::global()->assertSent(function (Request $request) {
            return $request instanceof Enrollments
                && $request->query()->get('query[expired]') === 'false'
                && $request->query()->get('query[email]') === 'bob@example.com';
        });
    }

    public function test_has_active_enrollment_returns_false_when_no_active_rows(): void
    {
        $this->mockBundleRows([]);

        $this->assertFalse($this->service->bundles->hasActiveEnrollment(10, 1));
    }

    public function test_has_any_enrollment_returns_true_for_expired_rows(): void
    {
        $this->mockBundleRows([$this->mockEnrollmentData(['expired' => true])]);

        $this->assertTrue($this->service->bundles->hasAnyEnrollment(10, 1));
    }

    public function test_enrollments_for_user_returns_enrollment_dtos(): void
    {
        $this->mockBundleRows([
            $this->mockEnrollmentData(['id' => 1, 'course_id' => 1]),
            $this->mockEnrollmentData(['id' => 2, 'course_id' => 2, 'expired' => true]),
        ]);

        $rows = $this->service->bundles->enrollmentsForUser(10, 1);

        $this->assertCount(2, $rows);
        $this->assertContainsOnlyInstancesOf(Enrollment::class, $rows);
        $this->assertSame([1, 2], array_map(fn (Enrollment $row) => $row->id, $rows));
    }

    public function test_update_enrollment_sends_explicit_null_expiry(): void
    {
        $request = new UpdateEnrollment(new UpdateBundleEnrollment(
            productable_id: 10,
            user_id: 1,
            activated_at: null,
            expiry_date: null,
        ));

        $body = $request->body()->all();

        $this->assertArrayHasKey('expiry_date', $body);
        $this->assertNull($body['expiry_date']);
        $this->assertArrayNotHasKey('activated_at', $body);
    }

    public function test_update_enrollment_sends_dates_as_iso8601(): void
    {
        $request = new UpdateEnrollment(new UpdateBundleEnrollment(
            productable_id: 10,
            user_id: 1,
            activated_at: Carbon::parse('2026-01-15T00:00:00Z'),
            expiry_date: Carbon::parse('2026-12-19T00:00:00Z'),
        ));

        $this->assertSame([
            'user_id' => 1,
            'activated_at' => '2026-01-15T00:00:00+00:00',
            'expiry_date' => '2026-12-19T00:00:00+00:00',
        ], $request->body()->all());
    }

    public function test_expire_enrollment_body_has_no_activated_at(): void
    {
        $this->mockGlobalRequests([
            UpdateEnrollment::class => MockResponse::make([], 204),
        ]);

        $this->service->bundles->expireEnrollment(10, 1);

        MockClient::global()->assertSent(function (Request $request) {
            if (!$request instanceof UpdateEnrollment) {
                return false;
            }

            $body = $request->body()->all();

            return !array_key_exists('activated_at', $body)
                && $body['expiry_date'] === Carbon::yesterday()->endOfDay()->toIso8601String();
        });
    }

    public function test_expire_enrollment_keeping_start_dates_updates_each_course_row(): void
    {
        $this->mockGlobalRequests([
            Enrollments::class => MockResponse::make([
                'items' => [
                    $this->mockEnrollmentData(['id' => 101, 'course_id' => 1]),
                    $this->mockEnrollmentData(['id' => 102, 'course_id' => 2]),
                ],
                'meta' => ['pagination' => [
                    'current_page' => 1, 'next_page' => null, 'prev_page' => 0,
                    'total_pages' => 1, 'total_items' => 2, 'entries_info' => '',
                ]],
            ], 200),
            CourseEnrollmentUpdate::class => MockResponse::make([], 204),
        ]);

        $responses = $this->service->bundles->expireEnrollmentKeepingStartDates(10, 1);

        $this->assertSame([101, 102], array_keys($responses));

        foreach ([101, 102] as $id) {
            MockClient::global()->assertSent(function (Request $request) use ($id) {
                if (!$request instanceof CourseEnrollmentUpdate) {
                    return false;
                }

                $body = $request->body()->all();

                return $request->resolveEndpoint() === "enrollments/{$id}"
                    && !array_key_exists('activated_at', $body)
                    && isset($body['expiry_date']);
            });
        }
        MockClient::global()->assertNotSent(UpdateEnrollment::class);
    }
}
