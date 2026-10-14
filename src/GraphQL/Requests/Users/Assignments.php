<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Users;

use Carbon\Carbon;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Connector;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\Contracts\HasRequestPagination;
use Saloon\PaginationPlugin\Contracts\Paginatable;
use Saloon\PaginationPlugin\CursorPaginator;
use Saloon\PaginationPlugin\Paginator;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\Submission;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;

final class Assignments extends Request implements HasBody, HasRequestPagination, Paginatable
{
    protected Method $method = Method::POST;

    public ?string $after = null;

    use HasJsonBody;

    public function __construct(
        private readonly string $gid,
        private readonly int $per_page = 100,
        private readonly array $course_ids = [],
        private readonly ?string $status = null,

    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): array
    {
        $assignmentUser = $response->json('data.user');

        $user = new User(
            id: $assignmentUser['id'],
            email: $assignmentUser['email'],
            gid: $assignmentUser['gid'],
            first_name: $assignmentUser['firstName'],
            last_name: $assignmentUser['lastName'],
            has_admin_role: $assignmentUser['hasAdminRole'] ?? null,
            custom_profile_fields: $assignmentUser['customProfileFields'] ?? null,
        );

        $edges = $response->json('data.user.assignmentSubmissions.edges') ?? [];

        return array_map(fn($submission) => new Submission(
            id: $submission['node']['id'],
            status: $submission['node']['status'],
            name: $submission['node']['file']['name'] ?? null,
            type: $submission['node']['file']['type'] ?? null,
            url: $submission['node']['file']['url'] ?? null,
            lesson_id: $submission['node']['assignment']['lesson']['id'],
            lesson_name: $submission['node']['assignment']['lesson']['title'],
            chapter_id: $submission['node']['assignment']['lesson']['chapter']['id'],
            chapter_name: $submission['node']['assignment']['lesson']['chapter']['title'],
            product_id: $submission['node']['assignment']['lesson']['course']['product']['id'],
            product_name: $submission['node']['assignment']['lesson']['course']['product']['name'],
            reviewed_at: is_null($submission['node']['reviewedAt']) ? null : Carbon::parse($submission['node']['reviewedAt']),
            updated_at: Carbon::parse($submission['node']['updatedAt']),
            created_at: Carbon::parse($submission['node']['createdAt']),
            user: $user,
            previousSubmissionCount: (int) ($submission['node']['previousSubmissionCount'] ?? 0),
            reviewer: isset($submission['node']['reviewer']) ? new User(
                id: $submission['node']['reviewer']['id'],
                email: $submission['node']['reviewer']['email'] ?? null,
                gid: $submission['node']['reviewer']['gid'] ?? null,
                first_name: $submission['node']['reviewer']['firstName'] ?? null,
                last_name: $submission['node']['reviewer']['lastName'] ?? null,
                has_admin_role: $submission['node']['reviewer']['hasAdminRole'] ?? null,
                custom_profile_fields: $submission['node']['reviewer']['customProfileFields'] ?? null,
            ) : null,
        ), $edges);
    }

    protected function defaultBody(): array
    {
        $courseIds = array_values(array_filter($this->course_ids, fn ($v) => ! is_null($v)));

        return [
            'query' => 'query AssignmentSubmissions($gid: ID!, $first: Int, $after: String, $courseIds: [ID!], $status: AssignmentSubmissionStatus) {
  user(gid: $gid) {
    id
    gid
    email
    lastName
    firstName
    assignmentSubmissions(first: $first, after: $after, courseIds: $courseIds, status: $status) {
      pageInfo {
        endCursor
        hasNextPage
        hasPreviousPage
        startCursor
      }
      edges {
        node {
          file {
            name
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
          previousSubmissionCount
          id
          reviewedAt
          status
          updatedAt
          createdAt
          assignment {
            lesson {
              id
              title
              chapter {
                id
                title
              }
              course {
                product {
                  id
                  name
                }
              }
            }
          }
        }
      }
    }
  }
}',
            'variables' => [
                'gid' => $this->gid,
                'first' => $this->per_page,
                'after' => $this->after,
                'courseIds' => empty($courseIds) ? null : $courseIds,
                'status' => $this->status,
            ]
        ];
    }


    public function paginate(Connector $connector): Paginator
    {
        return new class(connector: $connector, request: $this) extends CursorPaginator
        {
            protected function getNextCursor(Response $response): int|string
            {
                return $response->json('data.user.assignmentSubmissions.pageInfo.endCursor');
            }

            protected function isLastPage(Response $response): bool
            {
                return empty($response->json('data.user.assignmentSubmissions.pageInfo.hasNextPage'));
            }


            protected function getPageItems(Response $response, Request $request): array
            {
                return $response->dto();
            }

            protected function applyPagination(Users|Request $request): Request
            {
                if(is_null($this->currentResponse)) {
                    return $request;
                }

                $request->after = $this->getNextCursor($this->currentResponse);

                return $request;
            }
        };
    }
}