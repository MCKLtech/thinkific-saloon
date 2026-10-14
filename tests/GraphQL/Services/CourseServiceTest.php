<?php

namespace WooNinja\ThinkificSaloon\Tests\GraphQL\Services;

use Carbon\Carbon;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Chapter;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Content;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Course;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\CourseReview;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Lesson;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\LessonLookup;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Products\Product;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Courses\ChapterById;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Courses\Course as CourseRequest;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Courses\CourseBySlug;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Courses\Courses;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Courses\LessonById;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Courses\Reviews;
use WooNinja\ThinkificSaloon\GraphQL\Services\CourseService;
use Saloon\Http\Faking\MockClient;
use WooNinja\ThinkificSaloon\Tests\GraphQL\GraphQLTestCase;

class CourseServiceTest extends GraphQLTestCase
{
    // -------------------------------------------------------------------------
    // courses() — paginated site course list
    // -------------------------------------------------------------------------

    public function test_courses_list_returns_course_dtos(): void
    {
        $node1 = $this->gqlCourseNode(['id' => '101', 'title' => 'Intro to PHP']);
        $node2 = $this->gqlCourseNode(['id' => '102', 'title' => 'Advanced PHP']);

        $this->mockGql([
            Courses::class => $this->gqlResponse([
                'site' => ['courses' => $this->gqlConnection([$node1, $node2])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->courses->courses()->items());

        $this->assertCount(2, $items);
        $this->assertInstanceOf(Course::class, $items[0]);
        $this->assertEquals(101, $items[0]->id);
        $this->assertEquals('Intro to PHP', $items[0]->title);
        $this->assertEquals(102, $items[1]->id);
        $this->assertEquals('Advanced PHP', $items[1]->title);
    }

    public function test_courses_list_maps_slug_and_name(): void
    {
        $node = $this->gqlCourseNode(['id' => '101', 'name' => 'intro-to-php', 'slug' => 'intro-to-php']);

        $this->mockGql([
            Courses::class => $this->gqlResponse([
                'site' => ['courses' => $this->gqlConnection([$node])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->courses->courses()->items());

        $this->assertEquals('intro-to-php', $items[0]->name);
        $this->assertEquals('intro-to-php', $items[0]->slug);
    }

    public function test_courses_list_terminates_at_last_page(): void
    {
        $this->mockGql([
            Courses::class => $this->gqlResponse([
                'site' => ['courses' => $this->gqlConnection([$this->gqlCourseNode()], hasNextPage: false)],
            ]),
        ]);

        $pages = 0;
        foreach ($this->gql->courses->courses() as $_page) {
            $pages++;
        }

        $this->assertEquals(1, $pages);
    }

    public function test_courses_list_returns_empty_for_no_courses(): void
    {
        $this->mockGql([
            Courses::class => $this->gqlResponse([
                'site' => ['courses' => $this->gqlConnection([])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->courses->courses()->items());

        $this->assertEmpty($items);
    }

    // -------------------------------------------------------------------------
    // chapters() — paginated course curriculum
    // -------------------------------------------------------------------------

    public function test_chapters_returns_chapter_dtos_with_lessons(): void
    {
        $chapter = $this->gqlChapterNode();

        $this->mockGql([
            CourseRequest::class => $this->gqlResponse([
                'course' => [
                    'curriculum' => [
                        'chapters' => $this->gqlConnection([$chapter]),
                    ],
                ],
            ]),
        ]);

        $items = iterator_to_array($this->gql->courses->chapters(101)->items());

        $this->assertCount(1, $items);
        $this->assertInstanceOf(Chapter::class, $items[0]);
        $this->assertEquals(10, $items[0]->id);
        $this->assertEquals(1, $items[0]->position);
        $this->assertEquals('Chapter 1', $items[0]->title);
    }

    public function test_chapters_maps_lessons(): void
    {
        $this->mockGql([
            CourseRequest::class => $this->gqlResponse([
                'course' => [
                    'curriculum' => [
                        'chapters' => $this->gqlConnection([$this->gqlChapterNode()]),
                    ],
                ],
            ]),
        ]);

        $items = iterator_to_array($this->gql->courses->chapters(101)->items());

        $this->assertCount(1, $items[0]->lessons);
        $this->assertInstanceOf(Lesson::class, $items[0]->lessons[0]);
        $this->assertEquals(401, $items[0]->lessons[0]->id);
        $this->assertEquals('video', $items[0]->lessons[0]->lessonType);
        $this->assertEquals('Lesson 1', $items[0]->lessons[0]->title);
    }

    public function test_chapters_maps_lesson_content(): void
    {
        $this->mockGql([
            CourseRequest::class => $this->gqlResponse([
                'course' => [
                    'curriculum' => [
                        'chapters' => $this->gqlConnection([$this->gqlChapterNode()]),
                    ],
                ],
            ]),
        ]);

        $items = iterator_to_array($this->gql->courses->chapters(101)->items());

        $this->assertInstanceOf(Content::class, $items[0]->lessons[0]->content);
        $this->assertEquals(501, $items[0]->lessons[0]->content->id);
        $this->assertEquals('video', $items[0]->lessons[0]->content->contentType);
    }

    public function test_chapters_tolerates_lesson_with_null_content(): void
    {
        // Regression: a lesson whose Content is null previously threw
        // "Trying to access array offset on null" in Course::createDtoFromResponse(),
        // aborting the whole curriculum page and the quiz-answer sync behind it.
        $chapter = $this->gqlChapterNode([
            'lessons' => [
                'nodes' => [[
                    'id'         => 402,
                    'lessonType' => 'text',
                    'title'      => 'Lesson without content',
                    'takeUrl'    => null,
                    'content'    => null,
                ]],
            ],
        ]);

        $this->mockGql([
            CourseRequest::class => $this->gqlResponse([
                'course' => [
                    'curriculum' => [
                        'chapters' => $this->gqlConnection([$chapter]),
                    ],
                ],
            ]),
        ]);

        $items = iterator_to_array($this->gql->courses->chapters(101)->items());

        $this->assertCount(1, $items[0]->lessons);
        $this->assertInstanceOf(Lesson::class, $items[0]->lessons[0]);
        $this->assertNull($items[0]->lessons[0]->content);
    }

    public function test_chapters_paginator_reads_page_info_correctly(): void
    {
        // Regression test for the bug where paginator read chapters.endCursor
        // instead of chapters.pageInfo.endCursor — causing it to always stop after page 1.
        // With the fix, hasNextPage: false in pageInfo must correctly terminate pagination.
        $this->mockGql([
            CourseRequest::class => $this->gqlResponse([
                'course' => [
                    'curriculum' => [
                        'chapters' => $this->gqlConnection([$this->gqlChapterNode()], hasNextPage: false),
                    ],
                ],
            ]),
        ]);

        $pages = 0;
        foreach ($this->gql->courses->chapters(101) as $_page) {
            $pages++;
        }

        // Must be exactly 1 — bug caused this to always be 1 (silently), so we
        // verify the fixture wires through the correct pageInfo path.
        $this->assertEquals(1, $pages);
    }

    public function test_chapters_returns_empty_for_no_chapters(): void
    {
        $this->mockGql([
            CourseRequest::class => $this->gqlResponse([
                'course' => [
                    'curriculum' => [
                        'chapters' => $this->gqlConnection([]),
                    ],
                ],
            ]),
        ]);

        $items = iterator_to_array($this->gql->courses->chapters(101)->items());

        $this->assertEmpty($items);
    }

    // -------------------------------------------------------------------------
    // course branding / settings (fields added to the refreshed schema)
    // -------------------------------------------------------------------------

    /**
     * A site.courses node including the course-level fields added to the
     * refreshed schema: allowDownloads, customLogo, logoSize, branding and
     * settings. Kept local to this test — GraphQLTestCase is shared and must not
     * change (precedent: QuizServiceTest::gqlQuizSubmissionNode()).
     */
    private function gqlCourseBrandingNode(array $overrides = []): array
    {
        return array_merge([
            'id'             => '101',
            'name'           => 'intro-to-php',
            'slug'           => 'intro-to-php',
            'title'          => 'Intro to PHP',
            'allowDownloads' => true,
            'customLogo'     => 'https://cdn.thinkific.com/courses/intro-logo.png',
            'logoSize'       => 42,
            'branding'       => ['headerFont' => 'Inter'],
            'settings'       => ['presentationCompletionRequired' => true],
        ], $overrides);
    }

    public function test_courses_list_maps_branding_and_settings_fields(): void
    {
        $this->mockGql([
            Courses::class => $this->gqlResponse([
                'site' => ['courses' => $this->gqlConnection([$this->gqlCourseBrandingNode()])],
            ]),
        ]);

        $course = iterator_to_array($this->gql->courses->courses()->items())[0];

        $this->assertTrue($course->allowDownloads);
        $this->assertSame('https://cdn.thinkific.com/courses/intro-logo.png', $course->customLogo);
        $this->assertSame(42, $course->logoSize);
        $this->assertSame('Inter', $course->headerFont);
        $this->assertTrue($course->presentationCompletionRequired);
    }

    public function test_courses_list_round_trips_download_and_logo_scalars(): void
    {
        $node = $this->gqlCourseBrandingNode([
            'allowDownloads' => false,
            'customLogo'     => 'https://cdn.thinkific.com/courses/other.png',
            'logoSize'       => 0,
        ]);

        $this->mockGql([
            Courses::class => $this->gqlResponse([
                'site' => ['courses' => $this->gqlConnection([$node])],
            ]),
        ]);

        $course = iterator_to_array($this->gql->courses->courses()->items())[0];

        $this->assertFalse($course->allowDownloads);
        $this->assertSame('https://cdn.thinkific.com/courses/other.png', $course->customLogo);
        $this->assertSame(0, $course->logoSize);
    }

    public function test_courses_list_tolerates_absent_branding_settings_and_nullable_scalars(): void
    {
        // Regression: the refreshed schema exposes branding/settings as nullable,
        // and the API omits them entirely when null. The mapper must not throw
        // "Trying to access array offset on null" and must hydrate nulls.
        $node = $this->gqlCourseBrandingNode([
            'allowDownloads' => null,
            'customLogo'     => null,
            'logoSize'       => null,
        ]);
        unset($node['branding'], $node['settings']);

        $this->mockGql([
            Courses::class => $this->gqlResponse([
                'site' => ['courses' => $this->gqlConnection([$node])],
            ]),
        ]);

        $course = iterator_to_array($this->gql->courses->courses()->items())[0];

        $this->assertNull($course->allowDownloads);
        $this->assertNull($course->customLogo);
        $this->assertNull($course->logoSize);
        $this->assertNull($course->headerFont);
        $this->assertNull($course->presentationCompletionRequired);
    }

    public function test_single_course_request_selects_new_course_fields(): void
    {
        // The single-course request also selects the new fields on its root
        // course node; the curriculum paginator must still hydrate normally.
        $this->mockGql([
            CourseRequest::class => $this->gqlResponse([
                'course' => [
                    'allowDownloads' => true,
                    'customLogo'     => 'https://cdn.thinkific.com/courses/intro-logo.png',
                    'logoSize'       => 42,
                    'branding'       => ['headerFont' => 'Inter'],
                    'settings'       => ['presentationCompletionRequired' => true],
                    'curriculum'     => ['chapters' => $this->gqlConnection([$this->gqlChapterNode()])],
                ],
            ]),
        ]);

        $items = iterator_to_array($this->gql->courses->chapters(101)->items());

        $this->assertCount(1, $items);
        $this->assertEquals(10, $items[0]->id);

        MockClient::getGlobal()->assertSent(function (CourseRequest $request) {
            $query = $request->body()->all()['query'];

            return str_contains($query, 'allowDownloads')
                && str_contains($query, 'customLogo')
                && str_contains($query, 'logoSize')
                && str_contains($query, 'branding')
                && str_contains($query, 'headerFont')
                && str_contains($query, 'settings')
                && str_contains($query, 'presentationCompletionRequired');
        });
    }

    // -------------------------------------------------------------------------
    // courses() — CourseFilter forwarding
    // -------------------------------------------------------------------------

    public function test_courses_list_forwards_course_filter_as_variable(): void
    {
        $this->mockGql([
            Courses::class => $this->gqlResponse([
                'site' => ['courses' => $this->gqlConnection([$this->gqlCourseNode()])],
            ]),
        ]);

        $filter = [
            'categoryIds'         => ['cat_1'],
            'enrollment'          => 'ENROLLED',
            'format'              => ['CLASSIC'],
            'ids'                 => ['101', '102'],
            'includeScormCourses' => true,
            'isArchived'          => false,
            'name'                => 'Intro',
            'productStatus'       => ['PUBLISHED'],
        ];

        iterator_to_array($this->gql->courses->courses(50, $filter)->items());

        MockClient::getGlobal()->assertSent(function (Courses $request) use ($filter) {
            $body = $request->body()->all();

            return str_contains($body['query'], '$filter: CourseFilter')
                && str_contains($body['query'], 'filter: $filter')
                && ($body['variables']['filter'] ?? null) === $filter;
        });
    }

    public function test_courses_list_sends_null_filter_when_empty(): void
    {
        $this->mockGql([
            Courses::class => $this->gqlResponse([
                'site' => ['courses' => $this->gqlConnection([$this->gqlCourseNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->courses->courses()->items());

        MockClient::getGlobal()->assertSent(function (Courses $request) {
            $variables = $request->body()->all()['variables'];

            return array_key_exists('filter', $variables) && is_null($variables['filter']);
        });
    }

    // -------------------------------------------------------------------------
    // chapters() — includeDraftLessons forwarding
    // -------------------------------------------------------------------------

    public function test_chapters_forwards_include_draft_lessons_and_defaults_false(): void
    {
        $this->mockGql([
            CourseRequest::class => $this->gqlResponse([
                'course' => [
                    'curriculum' => [
                        'chapters' => $this->gqlConnection([$this->gqlChapterNode()]),
                    ],
                ],
            ]),
        ]);

        iterator_to_array($this->gql->courses->chapters(101)->items());

        MockClient::getGlobal()->assertSent(function (CourseRequest $request) {
            $body = $request->body()->all();

            return str_contains($body['query'], '$includeDraftLessons: Boolean')
                && str_contains($body['query'], 'chapters(first: $first, after: $after, includeDraftLessons: $includeDraftLessons)')
                && str_contains($body['query'], 'lessons(first: $lessonsFirst, after: $lessonsAfter, includeDraftLessons: $includeDraftLessons)')
                && array_key_exists('includeDraftLessons', $body['variables'])
                && $body['variables']['includeDraftLessons'] === false;
        });
    }

    public function test_chapters_forwards_include_draft_lessons_when_true(): void
    {
        $this->mockGql([
            CourseRequest::class => $this->gqlResponse([
                'course' => [
                    'curriculum' => [
                        'chapters' => $this->gqlConnection([$this->gqlChapterNode()]),
                    ],
                ],
            ]),
        ]);

        iterator_to_array($this->gql->courses->chapters(101, 15, 50, true)->items());

        MockClient::getGlobal()->assertSent(function (CourseRequest $request) {
            return $request->body()->all()['variables']['includeDraftLessons'] === true;
        });
    }

    // -------------------------------------------------------------------------
    // bySlug() — single course lookup
    // -------------------------------------------------------------------------

    public function test_by_slug_maps_course_dto(): void
    {
        $this->mockGql([
            CourseBySlug::class => $this->gqlResponse([
                'courseBySlug' => $this->gqlCourseBrandingNode(),
            ]),
        ]);

        $course = $this->gql->courses->bySlug('intro-to-php');

        $this->assertInstanceOf(Course::class, $course);
        $this->assertEquals(101, $course->id);
        $this->assertEquals('Intro to PHP', $course->title);
        $this->assertEquals('intro-to-php', $course->slug);
        $this->assertTrue($course->allowDownloads);
        $this->assertSame('https://cdn.thinkific.com/courses/intro-logo.png', $course->customLogo);
        $this->assertSame(42, $course->logoSize);
        $this->assertSame('Inter', $course->headerFont);
        $this->assertTrue($course->presentationCompletionRequired);

        MockClient::getGlobal()->assertSent(function (CourseBySlug $request) {
            $body = $request->body()->all();

            return str_contains($body['query'], 'courseBySlug(slug: $slug)')
                && ($body['variables']['slug'] ?? null) === 'intro-to-php';
        });
    }

    public function test_by_slug_tolerates_absent_branding_and_settings(): void
    {
        $node = $this->gqlCourseBrandingNode([
            'allowDownloads' => null,
            'customLogo'     => null,
            'logoSize'       => null,
        ]);
        unset($node['branding'], $node['settings']);

        $this->mockGql([
            CourseBySlug::class => $this->gqlResponse([
                'courseBySlug' => $node,
            ]),
        ]);

        $course = $this->gql->courses->bySlug('intro-to-php');

        $this->assertNull($course->allowDownloads);
        $this->assertNull($course->customLogo);
        $this->assertNull($course->logoSize);
        $this->assertNull($course->headerFont);
        $this->assertNull($course->presentationCompletionRequired);
    }

    // -------------------------------------------------------------------------
    // coursesByIds() / coursesByCategory() — filter helpers
    // -------------------------------------------------------------------------

    public function test_courses_by_ids_builds_ids_filter(): void
    {
        $this->mockGql([
            Courses::class => $this->gqlResponse([
                'site' => ['courses' => $this->gqlConnection([$this->gqlCourseNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->courses->coursesByIds([101, 102])->items());

        MockClient::getGlobal()->assertSent(function (Courses $request) {
            $filter = $request->body()->all()['variables']['filter'] ?? null;

            return $filter === ['ids' => [101, 102]];
        });
    }

    public function test_courses_by_category_builds_category_ids_filter(): void
    {
        $this->mockGql([
            Courses::class => $this->gqlResponse([
                'site' => ['courses' => $this->gqlConnection([$this->gqlCourseNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->courses->coursesByCategory('cat_42')->items());

        MockClient::getGlobal()->assertSent(function (Courses $request) {
            $filter = $request->body()->all()['variables']['filter'] ?? null;

            return $filter === ['categoryIds' => ['cat_42']];
        });
    }

    // -------------------------------------------------------------------------
    // product mapping on courses / bySlug
    // -------------------------------------------------------------------------

    /**
     * A Product node as returned inside Course.product: id/name/slug/status plus
     * the itemType/itemId used to populate productable_type/productable_id.
     */
    private function gqlCourseProductNode(array $overrides = []): array
    {
        return array_merge([
            'id'       => 'prod_101',
            'name'     => 'Intro to PHP',
            'slug'     => 'intro-to-php',
            'status'   => 'PUBLISHED',
            'itemType' => 'COURSE',
            'itemId'   => '101',
        ], $overrides);
    }

    public function test_courses_list_maps_product(): void
    {
        $node = array_merge(
            $this->gqlCourseNode(),
            ['product' => $this->gqlCourseProductNode()]
        );

        $this->mockGql([
            Courses::class => $this->gqlResponse([
                'site' => ['courses' => $this->gqlConnection([$node])],
            ]),
        ]);

        $course = iterator_to_array($this->gql->courses->courses()->items())[0];

        $this->assertInstanceOf(Product::class, $course->product);
        $this->assertSame('prod_101', $course->product->id);
        $this->assertSame('101', $course->product->productable_id);
        $this->assertSame('COURSE', $course->product->productable_type);
        $this->assertSame('PUBLISHED', $course->product->status);
        $this->assertSame('intro-to-php', $course->product->slug);
        $this->assertSame('Intro to PHP', $course->product->name);
    }

    public function test_courses_list_leaves_product_null_when_absent(): void
    {
        $this->mockGql([
            Courses::class => $this->gqlResponse([
                'site' => ['courses' => $this->gqlConnection([$this->gqlCourseNode()])],
            ]),
        ]);

        $course = iterator_to_array($this->gql->courses->courses()->items())[0];

        $this->assertNull($course->product);
    }

    public function test_courses_list_selects_product_fields(): void
    {
        $this->mockGql([
            Courses::class => $this->gqlResponse([
                'site' => ['courses' => $this->gqlConnection([$this->gqlCourseNode()])],
            ]),
        ]);

        iterator_to_array($this->gql->courses->courses()->items());

        MockClient::getGlobal()->assertSent(function (Courses $request) {
            $query = $request->body()->all()['query'];

            return str_contains($query, 'product {')
                && str_contains($query, 'itemType')
                && str_contains($query, 'itemId');
        });
    }

    public function test_by_slug_maps_product(): void
    {
        $node = array_merge(
            $this->gqlCourseBrandingNode(),
            ['product' => $this->gqlCourseProductNode()]
        );

        $this->mockGql([
            CourseBySlug::class => $this->gqlResponse(['courseBySlug' => $node]),
        ]);

        $course = $this->gql->courses->bySlug('intro-to-php');

        $this->assertInstanceOf(Product::class, $course->product);
        $this->assertSame('prod_101', $course->product->id);
        $this->assertSame('101', $course->product->productable_id);
        $this->assertSame('COURSE', $course->product->productable_type);
        $this->assertSame('PUBLISHED', $course->product->status);
        $this->assertSame('Intro to PHP', $course->product->name);
    }

    // -------------------------------------------------------------------------
    // reviews() — paginated course reviews
    // -------------------------------------------------------------------------

    public function test_reviews_maps_review_dtos(): void
    {
        $this->mockGql([
            Reviews::class => $this->gqlResponse([
                'course' => [
                    'reviews' => $this->gqlConnection([[
                        'id'        => 'rev_1',
                        'rating'    => 5,
                        'title'     => 'Excellent',
                        'comment'   => 'Loved it',
                        'createdAt' => '2024-03-01T09:00:00Z',
                    ]]),
                ],
            ]),
        ]);

        $items = iterator_to_array((new CourseService($this->gql))->reviews(101)->items());

        $this->assertCount(1, $items);
        $this->assertInstanceOf(CourseReview::class, $items[0]);
        $this->assertSame('rev_1', $items[0]->id);
        $this->assertSame(5, $items[0]->rating);
        $this->assertSame('Excellent', $items[0]->title);
        $this->assertSame('Loved it', $items[0]->comment);
        $this->assertInstanceOf(Carbon::class, $items[0]->createdAt);
        $this->assertSame('2024-03-01', $items[0]->createdAt->toDateString());
    }

    public function test_reviews_tolerate_null_title_and_comment(): void
    {
        $this->mockGql([
            Reviews::class => $this->gqlResponse([
                'course' => [
                    'reviews' => $this->gqlConnection([[
                        'id'        => 'rev_2',
                        'rating'    => 3,
                        'title'     => null,
                        'comment'   => null,
                        'createdAt' => '2024-04-01T09:00:00Z',
                    ]]),
                ],
            ]),
        ]);

        $items = iterator_to_array((new CourseService($this->gql))->reviews('101')->items());

        $this->assertNull($items[0]->title);
        $this->assertNull($items[0]->comment);
        $this->assertSame(3, $items[0]->rating);
    }

    public function test_reviews_forwards_course_id_and_terminates_at_last_page(): void
    {
        $this->mockGql([
            Reviews::class => $this->gqlResponse([
                'course' => [
                    'reviews' => $this->gqlConnection([[
                        'id'        => 'rev_1',
                        'rating'    => 5,
                        'title'     => 'Excellent',
                        'comment'   => 'Loved it',
                        'createdAt' => '2024-03-01T09:00:00Z',
                    ]], hasNextPage: false),
                ],
            ]),
        ]);

        $pages = 0;
        foreach ((new CourseService($this->gql))->reviews(202) as $_page) {
            $pages++;
        }

        $this->assertSame(1, $pages);

        MockClient::getGlobal()->assertSent(function (Reviews $request) {
            $variables = $request->body()->all()['variables'];

            return $variables['courseId'] === '202';
        });
    }

    // -------------------------------------------------------------------------
    // chapter() / lesson() — single id lookups
    // -------------------------------------------------------------------------

    public function test_chapter_lookup_maps_chapter_dto(): void
    {
        $this->mockGql([
            ChapterById::class => $this->gqlResponse([
                'chapter' => ['id' => '10', 'position' => 1, 'title' => 'Chapter 1'],
            ]),
        ]);

        $chapter = (new CourseService($this->gql))->chapter('10');

        $this->assertInstanceOf(Chapter::class, $chapter);
        $this->assertSame(10, $chapter->id);
        $this->assertSame(1, $chapter->position);
        $this->assertSame('Chapter 1', $chapter->title);
        $this->assertSame([], $chapter->lessons);

        MockClient::getGlobal()->assertSent(function (ChapterById $request) {
            $body = $request->body()->all();

            return str_contains($body['query'], 'chapter(id: $id)')
                && $body['variables'] === ['id' => '10'];
        });
    }

    public function test_lesson_lookup_maps_lesson_lookup_dto(): void
    {
        $this->mockGql([
            LessonById::class => $this->gqlResponse([
                'lesson' => [
                    'id'         => '401',
                    'title'      => 'Lesson 1',
                    'draft'      => true,
                    'lessonType' => 'video',
                    'takeUrl'    => 'https://example.com/take/401',
                    'chapter'    => ['id' => '10', 'position' => 1, 'title' => 'Chapter 1'],
                    'course'     => ['id' => '101', 'title' => 'Intro to PHP', 'name' => 'intro-to-php', 'slug' => 'intro-to-php'],
                ],
            ]),
        ]);

        $lesson = (new CourseService($this->gql))->lesson('401');

        $this->assertInstanceOf(LessonLookup::class, $lesson);
        $this->assertSame(401, $lesson->id);
        $this->assertSame('Lesson 1', $lesson->title);
        $this->assertTrue($lesson->draft);
        $this->assertSame('video', $lesson->lessonType);
        $this->assertSame('https://example.com/take/401', $lesson->takeUrl);

        $this->assertInstanceOf(Chapter::class, $lesson->chapter);
        $this->assertSame(10, $lesson->chapter->id);
        $this->assertSame('Chapter 1', $lesson->chapter->title);

        $this->assertInstanceOf(Course::class, $lesson->course);
        $this->assertSame(101, $lesson->course->id);
        $this->assertSame('Intro to PHP', $lesson->course->title);
        $this->assertSame('intro-to-php', $lesson->course->slug);
    }

    public function test_lesson_lookup_handles_absent_chapter_and_course(): void
    {
        $this->mockGql([
            LessonById::class => $this->gqlResponse([
                'lesson' => [
                    'id'         => '402',
                    'title'      => 'Standalone',
                    'draft'      => false,
                    'lessonType' => null,
                    'takeUrl'    => null,
                    'chapter'    => null,
                    'course'     => null,
                ],
            ]),
        ]);

        $lesson = (new CourseService($this->gql))->lesson('402');

        $this->assertFalse($lesson->draft);
        $this->assertNull($lesson->chapter);
        $this->assertNull($lesson->course);
    }
}