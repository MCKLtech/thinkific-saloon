<?php

namespace WooNinja\ThinkificSaloon\Tests\GraphQL\Services;

use Carbon\Carbon;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\AssignmentSubmissionCounts;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\AssignmentSubmissionHistory;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\CurrentSubmission;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\Enums\AssignmentStatus;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\Enums\SubmissionFeedbackEmailContext;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\Submission;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\SubmissionFeedbackEmail;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\SubmissionFile;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\SubmissionVersion;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\UpdateAssignment;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;
use WooNinja\ThinkificSaloon\GraphQL\Exceptions\AssignmentSubmissionException;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Assignments\Assignments;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Assignments\SubmissionCounts;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Assignments\SubmissionHistory;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Assignments\Update;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Users\Assignments as UserAssignments;
use WooNinja\ThinkificSaloon\GraphQL\Services\AssignmentService;
use WooNinja\ThinkificSaloon\Tests\GraphQL\GraphQLTestCase;

class AssignmentServiceTest extends GraphQLTestCase
{
    /**
     * A submission node that also carries the fields added to the Assignments
     * query refresh: previousSubmissionCount and the reviewer user.
     */
    private function gqlSubmissionNodeWithReviewer(array $overrides = []): array
    {
        return array_merge($this->gqlSubmissionNodeWithUser(), [
            'previousSubmissionCount' => 2,
            'reviewer'                => [
                'id'        => 7,
                'gid'       => 'gid://thinkific/User/7',
                'email'     => 'reviewer@example.com',
                'firstName' => 'Rita',
                'lastName'  => 'Reviewer',
            ],
        ], $overrides);
    }

    /**
     * An assignmentSubmissionHistory node exactly as SubmissionHistory expects
     * it: labels, current submission, and versioned submissions with feedback
     * emails.
     */
    private function gqlHistoryNode(array $overrides = []): array
    {
        return array_merge([
            'assignmentTitle'         => 'Essay 1',
            'chapterName'             => 'Chapter 1',
            'courseName'              => 'Intro to PHP',
            'previousSubmissionCount' => 3,
            'user'                    => [
                'id'        => 1,
                'gid'       => 'gid://thinkific/User/1',
                'email'     => 'bob@example.com',
                'firstName' => 'Bob',
                'lastName'  => 'Smith',
            ],
            'currentSubmission'       => [
                'id'                      => 501,
                'status'                  => 'PENDING',
                'createdAt'               => '2024-03-01T09:00:00Z',
                'updatedAt'               => '2024-03-02T09:00:00Z',
                'reviewedAt'              => null,
                'previousSubmissionCount' => 3,
                'file'                    => [
                    'name'    => 'current.pdf',
                    'rawSize' => 2048,
                    'size'    => '2 KB',
                    'type'    => 'application/pdf',
                    'url'     => 'https://example.com/files/current.pdf',
                ],
                'reviewer'                => null,
            ],
            'submissions'             => [[
                'id'            => 'sub_1',
                'attemptNumber' => 1,
                'status'        => 'SUPERSEDED',
                'createdAt'     => '2024-01-01T09:00:00Z',
                'reviewedAt'    => '2024-01-02T09:00:00Z',
                'file'          => [
                    'name'    => 'v1.pdf',
                    'rawSize' => 1024,
                    'size'    => '1 KB',
                    'type'    => 'application/pdf',
                    'url'     => 'https://example.com/files/v1.pdf',
                ],
                'reviewer'      => [
                    'id'        => 7,
                    'gid'       => 'gid://thinkific/User/7',
                    'email'     => 'reviewer@example.com',
                    'firstName' => 'Rita',
                    'lastName'  => 'Reviewer',
                ],
                'emails'        => [[
                    'id'                       => 'em_1',
                    'subject'                  => 'Your submission',
                    'snippet'                  => 'Nice work',
                    'bodyHtml'                 => '<p>Nice work</p>',
                    'context'                  => 'REVIEW',
                    'emailDeliveryInstanceId'  => 'edi_1',
                    'sentAt'                   => '2024-01-02T10:00:00Z',
                    'sender'                   => [
                        'id'        => 7,
                        'gid'       => 'gid://thinkific/User/7',
                        'email'     => 'reviewer@example.com',
                        'firstName' => 'Rita',
                        'lastName'  => 'Reviewer',
                    ],
                ]],
            ]],
        ], $overrides);
    }

    // -------------------------------------------------------------------------
    // assignments() — site-level, with optional user filter
    // -------------------------------------------------------------------------

    public function test_site_assignments_returns_submission_dtos(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => [
                    'assignmentSubmissions' => $this->gqlEdgeConnection([
                        $this->gqlSubmissionNodeWithUser(),
                    ]),
                ],
            ]),
        ]);

        $items = iterator_to_array($this->gql->assignments->assignments()->items());

        $this->assertCount(1, $items);
        $this->assertInstanceOf(Submission::class, $items[0]);
        $this->assertEquals(301, $items[0]->id);
        $this->assertEquals('PENDING', $items[0]->status);
    }

    public function test_site_assignments_maps_file_fields(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => [
                    'assignmentSubmissions' => $this->gqlEdgeConnection([
                        $this->gqlSubmissionNodeWithUser(),
                    ]),
                ],
            ]),
        ]);

        $items = iterator_to_array($this->gql->assignments->assignments()->items());

        $this->assertEquals('submission.pdf', $items[0]->name);
        $this->assertEquals('application/pdf', $items[0]->type);
        $this->assertEquals('https://example.com/files/submission.pdf', $items[0]->url);
    }

    public function test_site_assignments_maps_lesson_and_chapter(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => [
                    'assignmentSubmissions' => $this->gqlEdgeConnection([
                        $this->gqlSubmissionNodeWithUser(),
                    ]),
                ],
            ]),
        ]);

        $items = iterator_to_array($this->gql->assignments->assignments()->items());

        $this->assertEquals(401, $items[0]->lesson_id);
        $this->assertEquals('Lesson 1: Introduction', $items[0]->lesson_name);
        $this->assertEquals(10, $items[0]->chapter_id);
        $this->assertEquals('Chapter 1', $items[0]->chapter_name);
        $this->assertEquals(1, $items[0]->product_id);
        $this->assertEquals('Intro to PHP', $items[0]->product_name);
    }

    public function test_site_assignments_maps_per_node_user(): void
    {
        $node = $this->gqlSubmissionNodeWithUser([
            'user' => [
                'id'        => 42,
                'gid'       => 'gid://thinkific/User/42',
                'email'     => 'charlie@example.com',
                'firstName' => 'Charlie',
                'lastName'  => 'Brown',
            ],
        ]);

        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([$node])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->assignments->assignments()->items());

        $this->assertInstanceOf(User::class, $items[0]->user);
        $this->assertEquals(42, $items[0]->user->id);
        $this->assertEquals('charlie@example.com', $items[0]->user->email);
    }

    public function test_site_assignments_reviewed_at_is_nullable(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([
                    $this->gqlSubmissionNodeWithUser(['reviewedAt' => null]),
                ])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->assignments->assignments()->items());

        $this->assertNull($items[0]->reviewed_at);
    }

    public function test_site_assignments_reviewed_at_is_carbon_when_set(): void
    {
        $node = $this->gqlSubmissionNodeWithUser(['reviewedAt' => '2024-02-01T12:00:00Z']);

        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([$node])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->assignments->assignments()->items());

        $this->assertInstanceOf(Carbon::class, $items[0]->reviewed_at);
        $this->assertEquals('2024-02-01', $items[0]->reviewed_at->toDateString());
    }

    public function test_site_assignments_terminates_at_last_page(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection(
                    [$this->gqlSubmissionNodeWithUser()], hasNextPage: false
                )],
            ]),
        ]);

        $pages = 0;
        foreach ($this->gql->assignments->assignments() as $_page) {
            $pages++;
        }

        $this->assertEquals(1, $pages);
    }

    public function test_site_assignments_returns_empty_for_no_results(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([])],
            ]),
        ]);

        $items = iterator_to_array($this->gql->assignments->assignments()->items());

        $this->assertEmpty($items);
    }

    // -------------------------------------------------------------------------
    // users->assignments() — user-scoped submissions (hoisted user)
    //
    // NOTE: Users/Assignments.php omits lesson_id and lesson_name from the
    // Submission constructor call. Since those are required (non-nullable) on
    // the Submission DTO, these tests will fail with an ArgumentCountError until
    // the mapping is corrected to pass lesson_id and lesson_name.
    // -------------------------------------------------------------------------

    public function test_user_assignments_user_is_hoisted_from_parent(): void
    {
        $userNode = array_merge($this->gqlUserMinimal(['id' => 99, 'email' => 'dana@example.com']), [
            'hasAdminRole'        => false,
            'customProfileFields' => null,
            'assignmentSubmissions' => $this->gqlEdgeConnection([
                $this->gqlSubmissionNode(),
            ]),
        ]);

        $this->mockGql([
            UserAssignments::class => $this->gqlResponse(['user' => $userNode]),
        ]);

        $items = iterator_to_array($this->gql->users->assignments('gid://thinkific/User/99')->items());

        $this->assertCount(1, $items);
        $this->assertInstanceOf(User::class, $items[0]->user);
        // User is read from data.user, not from each submission node
        $this->assertEquals(99, $items[0]->user->id);
        $this->assertEquals('dana@example.com', $items[0]->user->email);
    }

    public function test_user_assignments_terminates_at_last_page(): void
    {
        $userNode = array_merge($this->gqlUserMinimal(), [
            'hasAdminRole'          => false,
            'customProfileFields'   => null,
            'assignmentSubmissions' => $this->gqlEdgeConnection(
                [$this->gqlSubmissionNode()], hasNextPage: false
            ),
        ]);

        $this->mockGql([
            UserAssignments::class => $this->gqlResponse(['user' => $userNode]),
        ]);

        $pages = 0;
        foreach ($this->gql->users->assignments('gid://thinkific/User/1') as $_page) {
            $pages++;
        }

        $this->assertEquals(1, $pages);
    }

    // -------------------------------------------------------------------------
    // update() — updateAssignmentSubmissionStatus mutation
    // -------------------------------------------------------------------------

    public function test_update_sends_the_mutation(): void
    {
        $this->mockGql([
            Update::class => $this->gqlResponse([
                'updateAssignmentSubmissionStatus' => [
                    'submission' => [
                        'id'         => 301,
                        'status'     => 'APPROVED',
                        'createdAt'  => '2024-01-14T09:00:00Z',
                        'updatedAt'  => '2024-02-01T12:00:00Z',
                        'reviewedAt' => '2024-02-01T12:00:00Z',
                    ],
                ],
            ]),
        ]);

        $this->gql->assignments->update(new UpdateAssignment(301, AssignmentStatus::APPROVED));

        // Every GraphQL request in this SDK is POST against the single
        // /stable/graphql endpoint; MockClient matches by request class
        // regardless of HTTP method, so this must be asserted explicitly
        // to catch a wrong-method regression (e.g. PUT).
        MockClient::getGlobal()->assertSent(
            fn (Update $request) => $request->getMethod() === Method::POST
        );
    }

    public function test_update_returns_mapped_submission_and_sends_variables(): void
    {
        $this->mockGql([
            Update::class => $this->gqlResponse([
                'updateAssignmentSubmissionStatus' => [
                    'submission' => [
                        'id'                      => 301,
                        'status'                  => 'APPROVED',
                        'createdAt'               => '2024-01-14T09:00:00Z',
                        'updatedAt'               => '2024-02-01T12:00:00Z',
                        'reviewedAt'              => '2024-02-01T12:00:00Z',
                        'previousSubmissionCount' => 2,
                        'file'                    => [
                            'name'    => 'submission.pdf',
                            'rawSize' => 2048,
                            'size'    => '2 KB',
                            'type'    => 'application/pdf',
                            'url'     => 'https://example.com/files/submission.pdf',
                        ],
                        'reviewer'                => [
                            'id'        => 7,
                            'gid'       => 'gid://thinkific/User/7',
                            'email'     => 'reviewer@example.com',
                            'firstName' => 'Rita',
                            'lastName'  => 'Reviewer',
                        ],
                    ],
                    'userErrors' => [],
                ],
            ]),
        ]);

        $submission = $this->gql->assignments->update(
            new UpdateAssignment(
                submission_id: 301,
                status: AssignmentStatus::APPROVED,
                message: 'Nice work',
            )
        );

        $this->assertInstanceOf(CurrentSubmission::class, $submission);
        $this->assertSame('301', $submission->id);
        $this->assertEquals('APPROVED', $submission->status);
        $this->assertSame(2, $submission->previousSubmissionCount);
        $this->assertInstanceOf(Carbon::class, $submission->reviewedAt);
        $this->assertEquals('2024-02-01', $submission->reviewedAt->toDateString());

        $this->assertInstanceOf(SubmissionFile::class, $submission->file);
        $this->assertEquals('submission.pdf', $submission->file->name);
        $this->assertEquals('https://example.com/files/submission.pdf', $submission->file->url);
        $this->assertSame(2048, $submission->file->rawSize);

        $this->assertInstanceOf(User::class, $submission->reviewer);
        $this->assertEquals('Rita Reviewer', $submission->reviewer->getFullName());

        MockClient::getGlobal()->assertSent(function (Update $request) {
            return $request->body()->all()['variables'] === [
                'input' => [
                    'submissionId' => '301',
                    'status'       => 'APPROVED',
                    'message'      => 'Nice work',
                ],
            ];
        });
    }

    public function test_update_omits_message_when_not_supplied(): void
    {
        $this->mockGql([
            Update::class => $this->gqlResponse([
                'updateAssignmentSubmissionStatus' => [
                    'submission' => ['id' => 301, 'status' => 'APPROVED'],
                    'userErrors' => [],
                ],
            ]),
        ]);

        $this->gql->assignments->update(new UpdateAssignment(301, AssignmentStatus::APPROVED));

        MockClient::getGlobal()->assertSent(function (Update $request) {
            $input = $request->body()->all()['variables']['input'];

            return $input === ['submissionId' => '301', 'status' => 'APPROVED']
                && ! array_key_exists('message', $input);
        });
    }

    public function test_update_omits_message_when_empty_string(): void
    {
        $this->mockGql([
            Update::class => $this->gqlResponse([
                'updateAssignmentSubmissionStatus' => [
                    'submission' => ['id' => 301, 'status' => 'REJECTED'],
                    'userErrors' => [],
                ],
            ]),
        ]);

        $this->gql->assignments->update(new UpdateAssignment(301, AssignmentStatus::REJECTED, ''));

        MockClient::getGlobal()->assertSent(function (Update $request) {
            $input = $request->body()->all()['variables']['input'];

            return $input === ['submissionId' => '301', 'status' => 'REJECTED']
                && ! array_key_exists('message', $input);
        });
    }

    public function test_update_email_failure_still_returns_the_updated_submission(): void
    {
        $this->mockGql([
            Update::class => $this->gqlResponse([
                'updateAssignmentSubmissionStatus' => [
                    'submission' => [
                        'id'                      => 301,
                        'status'                  => 'APPROVED',
                        'previousSubmissionCount' => 1,
                        'file'                    => [
                            'name' => 'submission.pdf',
                            'url'  => 'https://example.com/files/submission.pdf',
                        ],
                        'reviewer'                => [
                            'id'        => 7,
                            'gid'       => 'gid://thinkific/User/7',
                            'email'     => 'reviewer@example.com',
                            'firstName' => 'Rita',
                            'lastName'  => 'Reviewer',
                        ],
                    ],
                    'userErrors' => [[
                        'code'    => 'EMAIL_FAILED',
                        'message' => 'The feedback email could not be sent.',
                    ]],
                ],
            ]),
        ]);

        try {
            $this->gql->assignments->update(
                new UpdateAssignment(301, AssignmentStatus::APPROVED, 'Nice work')
            );
            $this->fail('Expected AssignmentSubmissionException.');
        } catch (AssignmentSubmissionException $e) {
            $this->assertTrue($e->isEmailFailure());
            $this->assertTrue($e->statusWasUpdated());
            $this->assertTrue($e->hasErrorCode('EMAIL_FAILED'));
            $this->assertSame(['EMAIL_FAILED'], $e->getErrorCodes());
            $this->assertCount(1, $e->getUserErrors());

            $submission = $e->getSubmission();
            $this->assertInstanceOf(CurrentSubmission::class, $submission);
            $this->assertSame('301', $submission->id);
            $this->assertEquals('APPROVED', $submission->status);
            $this->assertInstanceOf(User::class, $submission->reviewer);
        }
    }

    public function test_update_failed_error_means_status_did_not_change(): void
    {
        $this->mockGql([
            Update::class => $this->gqlResponse([
                'updateAssignmentSubmissionStatus' => [
                    'submission' => null,
                    'userErrors' => [[
                        'code'    => 'UPDATE_FAILED',
                        'message' => 'The submission could not be updated.',
                    ]],
                ],
            ]),
        ]);

        try {
            $this->gql->assignments->update(new UpdateAssignment(301, AssignmentStatus::REJECTED));
            $this->fail('Expected AssignmentSubmissionException.');
        } catch (AssignmentSubmissionException $e) {
            $this->assertFalse($e->isEmailFailure());
            $this->assertFalse($e->statusWasUpdated());
            $this->assertSame(['UPDATE_FAILED'], $e->getErrorCodes());
            $this->assertNull($e->getSubmission());
        }
    }

    public function test_update_throws_when_payload_has_no_submission_and_no_errors(): void
    {
        $this->mockGql([
            Update::class => $this->gqlResponse([
                'updateAssignmentSubmissionStatus' => [
                    'submission' => null,
                    'userErrors' => [],
                ],
            ]),
        ]);

        try {
            $this->gql->assignments->update(new UpdateAssignment(301, AssignmentStatus::APPROVED));
            $this->fail('Expected AssignmentSubmissionException.');
        } catch (AssignmentSubmissionException $e) {
            $this->assertSame([], $e->getErrorCodes());
            $this->assertNull($e->getSubmission());
            $this->assertStringContainsString('no submission and no user errors', $e->getMessage());
        }
    }

    // -------------------------------------------------------------------------
    // SUPERSEDED status + previousSubmissionCount / reviewer mapping
    // -------------------------------------------------------------------------

    public function test_superseded_status_maps_and_is_superseded(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([
                    $this->gqlSubmissionNodeWithUser(['status' => 'SUPERSEDED']),
                ])],
            ]),
        ]);

        $item = iterator_to_array($this->gql->assignments->assignments()->items())[0];

        $this->assertEquals('SUPERSEDED', $item->status);
        $this->assertTrue($item->isSuperseded());
        $this->assertFalse($item->isPending());
    }

    public function test_site_assignments_maps_previous_submission_count_and_reviewer(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([
                    $this->gqlSubmissionNodeWithReviewer(),
                ])],
            ]),
        ]);

        $item = iterator_to_array($this->gql->assignments->assignments()->items())[0];

        $this->assertSame(2, $item->previousSubmissionCount);
        $this->assertInstanceOf(User::class, $item->reviewer);
        $this->assertEquals(7, $item->reviewer->id);
        $this->assertEquals('reviewer@example.com', $item->reviewer->email);
    }

    public function test_site_assignments_defaults_previous_count_and_reviewer_when_absent(): void
    {
        // gqlSubmissionNodeWithUser() carries neither previousSubmissionCount
        // nor reviewer.
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([
                    $this->gqlSubmissionNodeWithUser(),
                ])],
            ]),
        ]);

        $item = iterator_to_array($this->gql->assignments->assignments()->items())[0];

        $this->assertSame(0, $item->previousSubmissionCount);
        $this->assertNull($item->reviewer);
    }

    public function test_user_assignments_maps_previous_count_and_reviewer(): void
    {
        $userNode = array_merge($this->gqlUserMinimal(['id' => 99, 'email' => 'dana@example.com']), [
            'hasAdminRole'          => false,
            'customProfileFields'   => null,
            'assignmentSubmissions' => $this->gqlEdgeConnection([
                $this->gqlSubmissionNodeWithReviewer(),
            ]),
        ]);

        $this->mockGql([
            UserAssignments::class => $this->gqlResponse(['user' => $userNode]),
        ]);

        $item = iterator_to_array($this->gql->users->assignments('gid://thinkific/User/99')->items())[0];

        $this->assertSame(2, $item->previousSubmissionCount);
        $this->assertInstanceOf(User::class, $item->reviewer);
        $this->assertSame(7, $item->reviewer->id);
    }

    // -------------------------------------------------------------------------
    // assignments() filter construction
    // -------------------------------------------------------------------------

    public function test_assignments_latest_only_true_sets_latest_only_filter(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([
                    $this->gqlSubmissionNodeWithUser(),
                ])],
            ]),
        ]);

        iterator_to_array($this->gql->assignments->assignments(latest_only: true)->items());

        MockClient::getGlobal()->assertSent(
            fn (Assignments $request) => $request->body()->all()['variables']['filter'] === ['latestOnly' => true]
        );
    }

    public function test_assignments_latest_only_false_omits_filter(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([
                    $this->gqlSubmissionNodeWithUser(),
                ])],
            ]),
        ]);

        iterator_to_array($this->gql->assignments->assignments()->items());

        MockClient::getGlobal()->assertSent(
            fn (Assignments $request) => $request->body()->all()['variables']['filter'] === null
        );
    }

    public function test_assignments_forwards_filter_array_as_the_filter_variable(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([
                    $this->gqlSubmissionNodeWithUser(),
                ])],
            ]),
        ]);

        iterator_to_array($this->gql->assignments->assignments(filter: ['statuses' => ['PENDING']])->items());

        MockClient::getGlobal()->assertSent(
            fn (Assignments $request) => $request->body()->all()['variables']['filter'] === ['statuses' => ['PENDING']]
        );
    }

    // -------------------------------------------------------------------------
    // submissionHistory()
    // -------------------------------------------------------------------------

    public function test_submission_history_maps_the_history_dto(): void
    {
        $this->mockGql([
            SubmissionHistory::class => $this->gqlResponse([
                'assignmentSubmissionHistory' => $this->gqlHistoryNode(),
            ]),
        ]);

        $history = $this->gql->assignments->submissionHistory('101', '1');

        $this->assertInstanceOf(AssignmentSubmissionHistory::class, $history);
        $this->assertSame(3, $history->previousSubmissionCount);
        $this->assertEquals('Essay 1', $history->assignmentTitle);
        $this->assertEquals('Chapter 1', $history->chapterName);
        $this->assertEquals('Intro to PHP', $history->courseName);
        $this->assertInstanceOf(User::class, $history->user);
        $this->assertEquals(1, $history->user->id);

        $this->assertInstanceOf(CurrentSubmission::class, $history->currentSubmission);
        $this->assertSame('501', $history->currentSubmission->id);
        $this->assertEquals('PENDING', $history->currentSubmission->status);
        $this->assertInstanceOf(SubmissionFile::class, $history->currentSubmission->file);
        $this->assertEquals('current.pdf', $history->currentSubmission->file->name);
        $this->assertNull($history->currentSubmission->reviewer);

        $this->assertCount(1, $history->submissions);
        $version = $history->submissions[0];
        $this->assertInstanceOf(SubmissionVersion::class, $version);
        $this->assertEquals('sub_1', $version->id);
        $this->assertSame(1, $version->attemptNumber);
        $this->assertEquals('SUPERSEDED', $version->status);
        $this->assertInstanceOf(SubmissionFile::class, $version->file);
        $this->assertInstanceOf(User::class, $version->reviewer);
        $this->assertInstanceOf(Carbon::class, $version->createdAt);

        $this->assertCount(1, $version->emails);
        $email = $version->emails[0];
        $this->assertInstanceOf(SubmissionFeedbackEmail::class, $email);
        $this->assertEquals('em_1', $email->id);
        $this->assertSame(SubmissionFeedbackEmailContext::REVIEW, $email->context);
        $this->assertEquals('edi_1', $email->emailDeliveryInstanceId);
        $this->assertInstanceOf(Carbon::class, $email->sentAt);
        $this->assertInstanceOf(User::class, $email->sender);

        // Request variables carry the assignment/user ids.
        MockClient::getGlobal()->assertSent(function (SubmissionHistory $request) {
            $variables = $request->body()->all()['variables'];

            return $variables === ['assignmentId' => '101', 'userId' => '1'];
        });
    }

    public function test_submission_history_handles_empty_and_null_fields(): void
    {
        $node = $this->gqlHistoryNode([
            'previousSubmissionCount' => null,
            'currentSubmission'       => null,
            'submissions'             => [[
                'id'            => 'sub_x',
                'attemptNumber' => null,
                'status'        => null,
                'file'          => null,
                'reviewer'      => null,
                'emails'        => [[
                    'id'      => 'em_x',
                    'context' => 'SOME_UNKNOWN_CONTEXT',
                    'sender'  => null,
                ]],
            ]],
        ]);

        $this->mockGql([
            SubmissionHistory::class => $this->gqlResponse([
                'assignmentSubmissionHistory' => $node,
            ]),
        ]);

        $history = $this->gql->assignments->submissionHistory('101', '1');

        // Null previousSubmissionCount coalesces to the int default.
        $this->assertSame(0, $history->previousSubmissionCount);
        $this->assertNull($history->currentSubmission);

        $version = $history->submissions[0];
        $this->assertSame(0, $version->attemptNumber);
        $this->assertNull($version->status);
        $this->assertNull($version->file);
        $this->assertNull($version->reviewer);
        $this->assertNull($version->createdAt);

        $this->assertCount(1, $version->emails);
        $this->assertNull($version->emails[0]->context);
        $this->assertNull($version->emails[0]->sender);
    }

    public function test_submission_history_handles_no_submissions(): void
    {
        $node = $this->gqlHistoryNode(['submissions' => [], 'currentSubmission' => null]);

        $this->mockGql([
            SubmissionHistory::class => $this->gqlResponse([
                'assignmentSubmissionHistory' => $node,
            ]),
        ]);

        $history = $this->gql->assignments->submissionHistory('101', '1');

        $this->assertSame([], $history->submissions);
        $this->assertNull($history->currentSubmission);
    }

    // -------------------------------------------------------------------------
    // assignments() orderBy forwarding
    // -------------------------------------------------------------------------

    public function test_assignments_forwards_order_by(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([$this->gqlSubmissionNodeWithUser()])],
            ]),
        ]);

        iterator_to_array($this->gql->assignments->assignments(
            orderBy: ['field' => 'STATUS', 'direction' => 'ASC'],
        )->items());

        MockClient::getGlobal()->assertSent(
            fn (Assignments $request) => $request->body()->all()['variables']['orderBy'] === ['field' => 'STATUS', 'direction' => 'ASC']
        );
    }

    public function test_assignments_order_by_defaults_to_null(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([$this->gqlSubmissionNodeWithUser()])],
            ]),
        ]);

        iterator_to_array($this->gql->assignments->assignments()->items());

        MockClient::getGlobal()->assertSent(
            fn (Assignments $request) => $request->body()->all()['variables']['orderBy'] === null
        );
    }

    public function test_assignments_order_by_null_entries_are_dropped(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([$this->gqlSubmissionNodeWithUser()])],
            ]),
        ]);

        iterator_to_array($this->gql->assignments->assignments(
            orderBy: ['field' => 'CREATED_AT', 'direction' => null],
        )->items());

        MockClient::getGlobal()->assertSent(
            fn (Assignments $request) => $request->body()->all()['variables']['orderBy'] === ['field' => 'CREATED_AT']
        );
    }

    // -------------------------------------------------------------------------
    // assignmentsForCourse() / pendingAssignments() helpers
    // -------------------------------------------------------------------------

    public function test_assignments_for_course_builds_course_ids_filter(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([$this->gqlSubmissionNodeWithUser()])],
            ]),
        ]);

        iterator_to_array($this->gql->assignments->assignmentsForCourse('101')->items());

        MockClient::getGlobal()->assertSent(
            fn (Assignments $request) => $request->body()->all()['variables']['filter'] === ['courseIds' => ['101']]
        );
    }

    public function test_pending_assignments_builds_statuses_filter(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([$this->gqlSubmissionNodeWithUser()])],
            ]),
        ]);

        iterator_to_array($this->gql->assignments->pendingAssignments()->items());

        MockClient::getGlobal()->assertSent(
            fn (Assignments $request) => $request->body()->all()['variables']['filter'] === ['statuses' => ['PENDING']]
        );
    }

    // -------------------------------------------------------------------------
    // userAssignments() courseIds / status
    // -------------------------------------------------------------------------

    public function test_user_assignments_forwards_course_ids_and_status(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([$this->gqlSubmissionNodeWithUser()])],
            ]),
        ]);

        iterator_to_array($this->gql->assignments->userAssignments(
            42,
            course_ids: ['101'],
            status: 'PENDING',
        )->items());

        MockClient::getGlobal()->assertSent(
            fn (Assignments $request) => $request->body()->all()['variables']['filter'] === [
                'courseIds' => ['101'],
                'statuses'  => ['PENDING'],
                'userIds'   => ['42'],
            ]
        );
    }

    public function test_user_assignments_defaults_filter_to_user_ids_only(): void
    {
        $this->mockGql([
            Assignments::class => $this->gqlResponse([
                'site' => ['assignmentSubmissions' => $this->gqlEdgeConnection([$this->gqlSubmissionNodeWithUser()])],
            ]),
        ]);

        iterator_to_array($this->gql->assignments->userAssignments(42)->items());

        MockClient::getGlobal()->assertSent(
            fn (Assignments $request) => $request->body()->all()['variables']['filter'] === ['userIds' => ['42']]
        );
    }

    // -------------------------------------------------------------------------
    // Users\Assignments request — courseIds / status forwarding
    // -------------------------------------------------------------------------

    public function test_user_assignments_request_forwards_course_ids_and_status(): void
    {
        $body = (new UserAssignments('gid://thinkific/User/1', 50, ['101'], 'PENDING'))->body()->all();

        $this->assertStringContainsString('courseIds: $courseIds, status: $status', $body['query']);
        $this->assertSame(['101'], $body['variables']['courseIds']);
        $this->assertSame('PENDING', $body['variables']['status']);
    }

    public function test_user_assignments_request_defaults_course_ids_and_status_to_null(): void
    {
        $body = (new UserAssignments('gid://thinkific/User/1'))->body()->all();

        $this->assertNull($body['variables']['courseIds']);
        $this->assertNull($body['variables']['status']);
    }

    // -------------------------------------------------------------------------
    // submissionCounts() — Site aggregate counts
    // -------------------------------------------------------------------------

    public function test_submission_counts_maps_the_counts_dto(): void
    {
        $this->mockGql([
            SubmissionCounts::class => $this->gqlResponse([
                'site' => [
                    'assignmentSubmissionCounts' => [
                        'pending'  => 7,
                        'reviewed' => 12,
                        'total'    => 19,
                    ],
                ],
            ]),
        ]);

        $counts = (new AssignmentService($this->gql))->submissionCounts();

        $this->assertInstanceOf(AssignmentSubmissionCounts::class, $counts);
        $this->assertSame(7, $counts->pending);
        $this->assertSame(12, $counts->reviewed);
        $this->assertSame(19, $counts->total);
    }

    public function test_submission_counts_forwards_filter_as_variable(): void
    {
        $this->mockGql([
            SubmissionCounts::class => $this->gqlResponse([
                'site' => [
                    'assignmentSubmissionCounts' => ['pending' => 1, 'reviewed' => 2, 'total' => 3],
                ],
            ]),
        ]);

        (new AssignmentService($this->gql))->submissionCounts(['statuses' => ['PENDING']]);

        MockClient::getGlobal()->assertSent(function (SubmissionCounts $request) {
            $body = $request->body()->all();

            return str_contains($body['query'], 'assignmentSubmissionCounts(filter: $filter)')
                && $body['variables']['filter'] === ['statuses' => ['PENDING']];
        });
    }

    public function test_submission_counts_sends_null_filter_when_empty(): void
    {
        $this->mockGql([
            SubmissionCounts::class => $this->gqlResponse([
                'site' => [
                    'assignmentSubmissionCounts' => ['pending' => 0, 'reviewed' => 0, 'total' => 0],
                ],
            ]),
        ]);

        (new AssignmentService($this->gql))->submissionCounts();

        MockClient::getGlobal()->assertSent(function (SubmissionCounts $request) {
            $variables = $request->body()->all()['variables'];

            return array_key_exists('filter', $variables) && is_null($variables['filter']);
        });
    }
}