<?php

namespace WooNinja\ThinkificSaloon\Tests\GraphQL\Services;

use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Certificates\Certificate;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Course;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Products\Product;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Certificates\CertificatesForCourse;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Certificates\CertificatesForUser;
use Saloon\Http\Faking\MockClient;
use WooNinja\ThinkificSaloon\Tests\GraphQL\GraphQLTestCase;

class CertificateServiceTest extends GraphQLTestCase
{
    // -------------------------------------------------------------------------
    // certificatesByUserEmail() — user hoisted to userByEmail level
    // -------------------------------------------------------------------------

    public function test_certificates_by_user_email_returns_certificate_dtos(): void
    {
        $certNode = $this->gqlCertificateNode();
        $userByEmail = array_merge(
            $this->gqlUserMinimal(),
            ['certificates' => $this->gqlConnection([$certNode])]
        );

        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse(['userByEmail' => $userByEmail]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByUserEmail('bob@example.com')->items());

        $this->assertCount(1, $items);
        $this->assertInstanceOf(Certificate::class, $items[0]);
        $this->assertEquals('cert_1', $items[0]->id);
        $this->assertIsString($items[0]->credential_id);
        $this->assertEquals('CRED-001', $items[0]->credential_id);
        $this->assertEquals('https://example.com/cert.pdf', $items[0]->pdf_download_path);
    }

    public function test_certificates_by_user_email_credential_id_round_trips_issued_id(): void
    {
        // issuedId is non-null in the schema, but the DTO keeps it nullable
        // defensively; a present value surfaces as a string.
        $certNode = $this->gqlCertificateNode(['issuedId' => 'CRED-USER-42']);
        $userByEmail = array_merge(
            $this->gqlUserMinimal(),
            ['certificates' => $this->gqlConnection([$certNode])]
        );

        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse(['userByEmail' => $userByEmail]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByUserEmail('bob@example.com')->items());

        $this->assertIsString($items[0]->credential_id);
        $this->assertSame('CRED-USER-42', $items[0]->credential_id);
    }

    public function test_certificates_by_user_email_user_is_hoisted_and_shared(): void
    {
        // After the hoist optimisation, user is read once from userByEmail level
        // and reused for every certificate — all certs share the same User instance.
        $cert1 = $this->gqlCertificateNode(['id' => 'cert_1']);
        $cert2 = $this->gqlCertificateNode(['id' => 'cert_2']);
        $userByEmail = array_merge(
            $this->gqlUserMinimal(['id' => 42, 'email' => 'alice@example.com']),
            ['certificates' => $this->gqlConnection([$cert1, $cert2])]
        );

        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse(['userByEmail' => $userByEmail]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByUserEmail('alice@example.com')->items());

        $this->assertCount(2, $items);
        $this->assertInstanceOf(User::class, $items[0]->user);
        $this->assertInstanceOf(User::class, $items[1]->user);
        // Both certs carry the queried user's identity
        $this->assertEquals(42, $items[0]->user->id);
        $this->assertEquals(42, $items[1]->user->id);
        $this->assertEquals('alice@example.com', $items[0]->user->email);
    }

    public function test_certificates_by_user_email_maps_course_and_product(): void
    {
        $certNode = $this->gqlCertificateNode([
            'course' => array_merge(
                $this->gqlCourseNode(['id' => '999', 'title' => 'Advanced PHP', 'slug' => 'advanced-php', 'name' => 'advanced-php']),
                ['product' => $this->gqlProductNode(['id' => 'prod_999', 'itemId' => '999', 'name' => 'Advanced PHP'])]
            ),
        ]);
        $userByEmail = array_merge(
            $this->gqlUserMinimal(),
            ['certificates' => $this->gqlConnection([$certNode])]
        );

        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse(['userByEmail' => $userByEmail]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByUserEmail('bob@example.com')->items());

        $this->assertInstanceOf(Course::class, $items[0]->course);
        $this->assertEquals(999, $items[0]->course->id);
        $this->assertEquals('Advanced PHP', $items[0]->course->title);

        $this->assertInstanceOf(Product::class, $items[0]->product);
        $this->assertEquals('prod_999', $items[0]->product->id);
        $this->assertEquals('Advanced PHP', $items[0]->product->name);
    }

    public function test_certificates_by_user_email_expiry_date_nullable(): void
    {
        $certNode = $this->gqlCertificateNode(['expiryDate' => null]);
        $userByEmail = array_merge(
            $this->gqlUserMinimal(),
            ['certificates' => $this->gqlConnection([$certNode])]
        );

        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse(['userByEmail' => $userByEmail]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByUserEmail('bob@example.com')->items());

        $this->assertNull($items[0]->expiry_date);
    }

    public function test_certificates_by_user_email_issued_at_is_carbon(): void
    {
        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse([
                'userByEmail' => array_merge(
                    $this->gqlUserMinimal(),
                    ['certificates' => $this->gqlConnection([$this->gqlCertificateNode()])]
                ),
            ]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByUserEmail('bob@example.com')->items());

        $this->assertInstanceOf(\Carbon\Carbon::class, $items[0]->issued_at);
        $this->assertEquals('2024-01-15', $items[0]->issued_at->toDateString());
    }

    public function test_certificates_by_user_email_returns_empty_for_unknown_user(): void
    {
        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse(['userByEmail' => null]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByUserEmail('nobody@example.com')->items());

        $this->assertEmpty($items);
    }

    public function test_certificates_by_user_email_returns_empty_when_no_nodes(): void
    {
        $userByEmail = array_merge(
            $this->gqlUserMinimal(),
            ['certificates' => $this->gqlConnection([])]
        );

        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse(['userByEmail' => $userByEmail]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByUserEmail('bob@example.com')->items());

        $this->assertEmpty($items);
    }

    public function test_certificates_by_user_email_pagination_terminates(): void
    {
        $userByEmail = array_merge(
            $this->gqlUserMinimal(),
            ['certificates' => $this->gqlConnection([$this->gqlCertificateNode()], hasNextPage: false)]
        );

        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse(['userByEmail' => $userByEmail]),
        ]);

        $pages = 0;
        foreach ($this->gql->certificates->certificatesByUserEmail('bob@example.com') as $_page) {
            $pages++;
        }

        $this->assertEquals(1, $pages);
    }

    // -------------------------------------------------------------------------
    // certificatesByUserEmail() — nullable course / null nodes
    // -------------------------------------------------------------------------

    public function test_certificates_by_user_email_tolerates_null_course(): void
    {
        // CertificateRecord.course is nullable in the schema; a null course must
        // not fail the page, and the certificate is returned with course/product null.
        $valid = $this->gqlCertificateNode(['id' => 'cert_1']);
        $orphan = $this->gqlCertificateNode(['id' => 'cert_2', 'course' => null]);
        $userByEmail = array_merge(
            $this->gqlUserMinimal(),
            ['certificates' => $this->gqlConnection([$valid, $orphan])]
        );

        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse(['userByEmail' => $userByEmail]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByUserEmail('bob@example.com')->items());

        $this->assertCount(2, $items);
        $this->assertInstanceOf(Course::class, $items[0]->course);
        $this->assertInstanceOf(Product::class, $items[0]->product);

        $this->assertSame('cert_2', $items[1]->id);
        $this->assertNull($items[1]->course);
        $this->assertNull($items[1]->product);
        $this->assertInstanceOf(User::class, $items[1]->user);
    }

    public function test_certificates_by_user_email_tolerates_missing_course_key(): void
    {
        $node = $this->gqlCertificateNode();
        unset($node['course']);
        $userByEmail = array_merge(
            $this->gqlUserMinimal(),
            ['certificates' => $this->gqlConnection([$node])]
        );

        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse(['userByEmail' => $userByEmail]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByUserEmail('bob@example.com')->items());

        $this->assertCount(1, $items);
        $this->assertNull($items[0]->course);
        $this->assertNull($items[0]->product);
    }

    public function test_certificates_by_user_email_skips_null_nodes(): void
    {
        // nodes is [CertificateRecord] (nullable items) in the schema.
        $userByEmail = array_merge(
            $this->gqlUserMinimal(),
            ['certificates' => $this->gqlConnection([null, $this->gqlCertificateNode(['id' => 'cert_1'])])]
        );

        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse(['userByEmail' => $userByEmail]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByUserEmail('bob@example.com')->items());

        $this->assertCount(1, $items);
        $this->assertSame('cert_1', $items[0]->id);
    }

    public function test_certificates_by_user_email_null_course_does_not_stop_pagination(): void
    {
        $page1 = array_merge(
            $this->gqlUserMinimal(),
            ['certificates' => $this->gqlConnection(
                [$this->gqlCertificateNode(['id' => 'cert_1', 'course' => null])],
                hasNextPage: true,
                endCursor: 'cursor_page2'
            )]
        );
        $page2 = array_merge(
            $this->gqlUserMinimal(),
            ['certificates' => $this->gqlConnection([$this->gqlCertificateNode(['id' => 'cert_2'])])]
        );

        MockClient::global([
            $this->gqlResponse(['userByEmail' => $page1]),
            $this->gqlResponse(['userByEmail' => $page2]),
        ]);

        $items = iterator_to_array(
            $this->gql->certificates->certificatesByUserEmail('bob@example.com')->items(),
            false
        );

        $this->assertSame(['cert_1', 'cert_2'], array_map(fn (Certificate $c) => $c->id, $items));
        $this->assertNull($items[0]->course);
        $this->assertInstanceOf(Course::class, $items[1]->course);

        MockClient::getGlobal()->assertSent(
            fn (CertificatesForUser $request) => $request->body()->all()['variables']['after'] === 'cursor_page2'
        );
    }

    // -------------------------------------------------------------------------
    // certificatesByCourse() — course/product hoisted to course-node level
    // -------------------------------------------------------------------------

    public function test_certificates_for_course_returns_certificate_dtos(): void
    {
        $courseNode = $this->gqlCourseWithCertificates([$this->gqlCourseCertificateNode()]);

        $this->mockGql([
            CertificatesForCourse::class => $this->gqlResponse([
                'site' => [
                    'courses' => [
                        'nodes' => [$courseNode],
                        'pageInfo' => $this->gqlPageInfo(),
                    ],
                ],
            ]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByCourse('Intro to PHP')->items());

        $this->assertCount(1, $items);
        $this->assertInstanceOf(Certificate::class, $items[0]);
        $this->assertEquals('cert_1', $items[0]->id);
    }

    public function test_certificates_for_course_credential_id_round_trips_issued_id(): void
    {
        // issuedId is non-null in the schema, but the DTO keeps it nullable
        // defensively; a present value surfaces as a string.
        $courseNode = $this->gqlCourseWithCertificates([
            $this->gqlCourseCertificateNode(['issuedId' => 'CRED-COURSE-7']),
        ]);

        $this->mockGql([
            CertificatesForCourse::class => $this->gqlResponse([
                'site' => ['courses' => ['nodes' => [$courseNode], 'pageInfo' => $this->gqlPageInfo()]],
            ]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByCourse('Intro to PHP')->items());

        $this->assertIsString($items[0]->credential_id);
        $this->assertSame('CRED-COURSE-7', $items[0]->credential_id);
    }

    public function test_certificates_for_course_course_is_hoisted_and_shared(): void
    {
        // After the hoist optimisation, course/product are read from the course-node
        // and reused for all certificates — both certs carry the same Course/Product.
        $cert1 = $this->gqlCourseCertificateNode(['id' => 'cert_1']);
        $cert2 = $this->gqlCourseCertificateNode(['id' => 'cert_2']);
        $courseNode = $this->gqlCourseWithCertificates([$cert1, $cert2]);

        $this->mockGql([
            CertificatesForCourse::class => $this->gqlResponse([
                'site' => ['courses' => ['nodes' => [$courseNode], 'pageInfo' => $this->gqlPageInfo()]],
            ]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByCourse('Intro to PHP')->items());

        $this->assertCount(2, $items);
        $this->assertInstanceOf(Course::class, $items[0]->course);
        $this->assertInstanceOf(Course::class, $items[1]->course);
        $this->assertEquals(101, $items[0]->course->id);
        $this->assertEquals(101, $items[1]->course->id);
        $this->assertEquals('prod_101', $items[0]->product->id);
        $this->assertEquals('prod_101', $items[1]->product->id);
    }

    public function test_certificates_for_course_user_is_per_node(): void
    {
        // Unlike CertificatesForUser, each cert here has its OWN user (different enrollees)
        $cert1 = $this->gqlCourseCertificateNode(['user' => $this->gqlUserMinimal(['id' => 1, 'email' => 'alice@example.com'])]);
        $cert2 = $this->gqlCourseCertificateNode(['user' => $this->gqlUserMinimal(['id' => 2, 'email' => 'bob@example.com'])]);
        $courseNode = $this->gqlCourseWithCertificates([$cert1, $cert2]);

        $this->mockGql([
            CertificatesForCourse::class => $this->gqlResponse([
                'site' => ['courses' => ['nodes' => [$courseNode], 'pageInfo' => $this->gqlPageInfo()]],
            ]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByCourse('Intro to PHP')->items());

        $this->assertEquals('alice@example.com', $items[0]->user->email);
        $this->assertEquals('bob@example.com', $items[1]->user->email);
    }

    public function test_certificates_for_course_returns_empty_when_course_not_found(): void
    {
        $this->mockGql([
            CertificatesForCourse::class => $this->gqlResponse([
                'site' => ['courses' => ['nodes' => [], 'pageInfo' => $this->gqlPageInfo()]],
            ]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByCourse('No Such Course')->items());

        $this->assertEmpty($items);
    }

    // -------------------------------------------------------------------------
    // filter arguments — courseId (by user) / userId (by course)
    // -------------------------------------------------------------------------

    public function test_certificates_by_user_email_forwards_course_id(): void
    {
        $userByEmail = array_merge(
            $this->gqlUserMinimal(),
            ['certificates' => $this->gqlConnection([$this->gqlCertificateNode()])]
        );

        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse(['userByEmail' => $userByEmail]),
        ]);

        iterator_to_array($this->gql->certificates->certificatesByUserEmail('bob@example.com', 50, 'course_999')->items());

        MockClient::getGlobal()->assertSent(
            fn (CertificatesForUser $request) => $request->body()->all()['variables']['courseId'] === 'course_999'
        );
    }

    public function test_certificates_by_user_email_course_id_null_by_default(): void
    {
        $userByEmail = array_merge(
            $this->gqlUserMinimal(),
            ['certificates' => $this->gqlConnection([$this->gqlCertificateNode()])]
        );

        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse(['userByEmail' => $userByEmail]),
        ]);

        iterator_to_array($this->gql->certificates->certificatesByUserEmail('bob@example.com')->items());

        MockClient::getGlobal()->assertSent(
            fn (CertificatesForUser $request) => $request->body()->all()['variables']['courseId'] === null
        );
    }

    public function test_certificates_for_user_and_course_delegates_course_id(): void
    {
        $userByEmail = array_merge(
            $this->gqlUserMinimal(),
            ['certificates' => $this->gqlConnection([$this->gqlCertificateNode()])]
        );

        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse(['userByEmail' => $userByEmail]),
        ]);

        iterator_to_array($this->gql->certificates->certificatesForUserAndCourse('bob@example.com', 'course_999')->items());

        MockClient::getGlobal()->assertSent(
            fn (CertificatesForUser $request) => $request->body()->all()['variables']['courseId'] === 'course_999'
        );
    }

    public function test_certificates_by_course_forwards_user_id(): void
    {
        $courseNode = $this->gqlCourseWithCertificates([$this->gqlCourseCertificateNode()]);

        $this->mockGql([
            CertificatesForCourse::class => $this->gqlResponse([
                'site' => ['courses' => ['nodes' => [$courseNode], 'pageInfo' => $this->gqlPageInfo()]],
            ]),
        ]);

        iterator_to_array($this->gql->certificates->certificatesByCourse('Intro to PHP', 50, 'gid://thinkific/User/1')->items());

        MockClient::getGlobal()->assertSent(
            fn (CertificatesForCourse $request) => $request->body()->all()['variables']['userId'] === 'gid://thinkific/User/1'
        );
    }

    public function test_certificates_by_course_user_id_null_by_default(): void
    {
        $courseNode = $this->gqlCourseWithCertificates([$this->gqlCourseCertificateNode()]);

        $this->mockGql([
            CertificatesForCourse::class => $this->gqlResponse([
                'site' => ['courses' => ['nodes' => [$courseNode], 'pageInfo' => $this->gqlPageInfo()]],
            ]),
        ]);

        iterator_to_array($this->gql->certificates->certificatesByCourse('Intro to PHP')->items());

        MockClient::getGlobal()->assertSent(
            fn (CertificatesForCourse $request) => $request->body()->all()['variables']['userId'] === null
        );
    }

    public function test_credential_id_is_null_when_issued_id_absent(): void
    {
        // issuedId is ID! in the schema, but I kept the DTO nullable defensively:
        // a missing value must not crash hydration.
        $certNode = $this->gqlCertificateNode();
        unset($certNode['issuedId']);

        $userByEmail = array_merge(
            $this->gqlUserMinimal(),
            ['certificates' => $this->gqlConnection([$certNode])]
        );

        $this->mockGql([
            CertificatesForUser::class => $this->gqlResponse(['userByEmail' => $userByEmail]),
        ]);

        $items = iterator_to_array($this->gql->certificates->certificatesByUserEmail('bob@example.com')->items());

        $this->assertCount(1, $items);
        $this->assertNull($items[0]->credential_id);
    }
}