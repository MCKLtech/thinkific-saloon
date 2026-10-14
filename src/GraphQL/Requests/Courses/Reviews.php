<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Courses;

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
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\CourseReview;

/**
 * Fetch the reviews for a single course.
 *
 * Query.course(id:).reviews returns a CourseReviewConnection; this request walks
 * its nodes and emits CourseReview DTOs. Live data has null title/comment
 * values, so both are nullable on the DTO.
 */
final class Reviews extends Request implements HasBody, HasRequestPagination, Paginatable
{
    protected Method $method = Method::POST;

    use HasJsonBody;

    public ?string $after = null;

    public function __construct(
        private readonly string|int $course_id,
        private readonly int $per_page = 50,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): array
    {
        $nodes = $response->json('data.course.reviews.nodes') ?? [];

        return array_map(fn($review) => new CourseReview(
            id: (string) $review['id'],
            rating: (int) $review['rating'],
            title: $review['title'] ?? null,
            comment: $review['comment'] ?? null,
            createdAt: isset($review['createdAt']) ? Carbon::parse($review['createdAt']) : null,
        ), $nodes);
    }

    protected function defaultBody(): array
    {
        return [
            'query' => '
        query ThinkificCourseReviews($courseId: ID!, $first: Int, $after: String) {
  course(id: $courseId) {
    reviews(first: $first, after: $after) {
      nodes {
        comment
        createdAt
        id
        rating
        title
      }
      pageInfo {
        startCursor
        hasPreviousPage
        hasNextPage
        endCursor
      }
    }
  }
}
',
            'variables' => [
                'courseId' => (string) $this->course_id,
                'first' => $this->per_page,
                'after' => $this->after,
            ],
        ];
    }

    public function paginate(Connector $connector): Paginator
    {
        return new class(connector: $connector, request: $this) extends CursorPaginator {
            protected function getNextCursor(Response $response): int|string
            {
                return $response->json('data.course.reviews.pageInfo.endCursor');
            }

            protected function isLastPage(Response $response): bool
            {
                return empty($response->json('data.course.reviews.pageInfo.hasNextPage'));
            }

            protected function getPageItems(Response $response, Request $request): array
            {
                return $response->dto();
            }

            protected function applyPagination(Request $request): Request
            {
                if (is_null($this->currentResponse)) {
                    return $request;
                }

                $request->after = $this->getNextCursor($this->currentResponse);

                return $request;
            }
        };
    }
}
