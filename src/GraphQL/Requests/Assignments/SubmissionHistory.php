<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Assignments;

use Carbon\Carbon;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\AssignmentSubmissionHistory;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\CurrentSubmission;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\Enums\SubmissionFeedbackEmailContext;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\SubmissionFeedbackEmail;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\SubmissionFile;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\SubmissionVersion;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;

/**
 * Fetch the full submission history for one user's submission of one assignment.
 *
 * Query.assignmentSubmissionHistory returns the assignment/course labels, the
 * current submission, and every prior version (SubmissionVersion) together with
 * the feedback emails sent against each version.
 */
final class SubmissionHistory extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $assignment_id,
        private readonly string $user_id,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): AssignmentSubmissionHistory
    {
        $data = $response->json('data.assignmentSubmissionHistory') ?? [];

        return new AssignmentSubmissionHistory(
            previousSubmissionCount: (int) ($data['previousSubmissionCount'] ?? 0),
            assignmentTitle: $data['assignmentTitle'] ?? null,
            chapterName: $data['chapterName'] ?? null,
            courseName: $data['courseName'] ?? null,
            user: isset($data['user']) ? $this->mapUser($data['user']) : null,
            currentSubmission: isset($data['currentSubmission'])
                ? $this->mapCurrentSubmission($data['currentSubmission'])
                : null,
            submissions: array_map(
                fn (array $version) => $this->mapVersion($version),
                $data['submissions'] ?? []
            ),
        );
    }

    protected function defaultBody(): array
    {
        return [
            'query' => 'query AssignmentSubmissionHistory($assignmentId: ID!, $userId: ID!) {
  assignmentSubmissionHistory(assignmentId: $assignmentId, userId: $userId) {
    assignmentTitle
    chapterName
    courseName
    previousSubmissionCount
    user {
      id
      gid
      email
      firstName
      lastName
    }
    currentSubmission {
      id
      status
      createdAt
      updatedAt
      reviewedAt
      previousSubmissionCount
      file {
        name
        rawSize
        size
        type
        url
      }
      reviewer {
        id
        gid
        email
        firstName
        lastName
      }
    }
    submissions {
      id
      attemptNumber
      status
      createdAt
      reviewedAt
      file {
        name
        rawSize
        size
        type
        url
      }
      reviewer {
        id
        gid
        email
        firstName
        lastName
      }
      emails {
        id
        subject
        snippet
        bodyHtml
        context
        emailDeliveryInstanceId
        sentAt
        sender {
          id
          gid
          email
          firstName
          lastName
        }
      }
    }
  }
}',
            'variables' => [
                'assignmentId' => $this->assignment_id,
                'userId' => $this->user_id,
            ],
        ];
    }

    private function mapCurrentSubmission(array $node): CurrentSubmission
    {
        return new CurrentSubmission(
            id: $node['id'],
            status: $node['status'] ?? null,
            createdAt: isset($node['createdAt']) ? Carbon::parse($node['createdAt']) : null,
            updatedAt: isset($node['updatedAt']) ? Carbon::parse($node['updatedAt']) : null,
            reviewedAt: isset($node['reviewedAt']) ? Carbon::parse($node['reviewedAt']) : null,
            previousSubmissionCount: (int) ($node['previousSubmissionCount'] ?? 0),
            file: isset($node['file']) ? $this->mapFile($node['file']) : null,
            reviewer: isset($node['reviewer']) ? $this->mapUser($node['reviewer']) : null,
        );
    }

    private function mapVersion(array $node): SubmissionVersion
    {
        return new SubmissionVersion(
            id: $node['id'],
            attemptNumber: (int) ($node['attemptNumber'] ?? 0),
            status: $node['status'] ?? null,
            createdAt: isset($node['createdAt']) ? Carbon::parse($node['createdAt']) : null,
            reviewedAt: isset($node['reviewedAt']) ? Carbon::parse($node['reviewedAt']) : null,
            file: isset($node['file']) ? $this->mapFile($node['file']) : null,
            reviewer: isset($node['reviewer']) ? $this->mapUser($node['reviewer']) : null,
            emails: array_map(
                fn (array $email) => $this->mapEmail($email),
                $node['emails'] ?? []
            ),
        );
    }

    private function mapEmail(array $node): SubmissionFeedbackEmail
    {
        return new SubmissionFeedbackEmail(
            id: $node['id'],
            subject: $node['subject'] ?? null,
            snippet: $node['snippet'] ?? null,
            bodyHtml: $node['bodyHtml'] ?? null,
            context: isset($node['context']) ? SubmissionFeedbackEmailContext::tryFrom($node['context']) : null,
            emailDeliveryInstanceId: isset($node['emailDeliveryInstanceId']) ? (string) $node['emailDeliveryInstanceId'] : null,
            sentAt: isset($node['sentAt']) ? Carbon::parse($node['sentAt']) : null,
            sender: isset($node['sender']) ? $this->mapUser($node['sender']) : null,
        );
    }

    private function mapFile(array $node): SubmissionFile
    {
        return new SubmissionFile(
            name: $node['name'] ?? null,
            rawSize: isset($node['rawSize']) ? (int) $node['rawSize'] : null,
            size: $node['size'] ?? null,
            type: $node['type'] ?? null,
            url: $node['url'] ?? null,
        );
    }

    private function mapUser(array $node): User
    {
        return new User(
            id: $node['id'],
            email: $node['email'] ?? null,
            gid: $node['gid'] ?? null,
            first_name: $node['firstName'] ?? null,
            last_name: $node['lastName'] ?? null,
            has_admin_role: $node['hasAdminRole'] ?? null,
            custom_profile_fields: $node['customProfileFields'] ?? null,
        );
    }
}
