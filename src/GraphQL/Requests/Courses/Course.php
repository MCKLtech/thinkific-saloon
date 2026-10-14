<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Courses;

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
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Chapter;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Content;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Lesson;

final class Course extends Request implements HasBody, HasRequestPagination, Paginatable
{
    protected Method $method = Method::POST;

    public ?string $after = null;

    use HasJsonBody;

    public function __construct(
        private readonly int $course_id,
        private readonly int $chapters_per_page,
        private readonly int $lessons_per_page,
        private readonly bool $include_draft_lessons = false,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): array
    {
        $nodes = $response->json('data.course.curriculum.chapters.nodes') ?? [];

        return array_map(fn($chapter) => new Chapter(
            id: $chapter['id'],
            position: $chapter['position'],
            title: $chapter['title'],
            lessons: array_map(fn($lesson) => new Lesson(
                id: $lesson['id'],
                lessonType: $lesson['lessonType'],
                title: $lesson['title'],
                takeUrl: $lesson['takeUrl'],
                // A lesson may have no Content (GraphQL returns null). Guarding here
                // prevents "Trying to access array offset on null" from aborting the
                // whole curriculum page (and the quiz-answer sync that depends on it).
                content: isset($lesson['content']) ? new Content(
                    id: $lesson['content']['id'],
                    contentType: $lesson['content']['contentType'],
                    quizId: $lesson['content']['quiz']['id'] ?? null
                ) : null
            ), $chapter['lessons']['nodes'] ?? [])
        ), $nodes);
    }

    protected function defaultBody(): array
    {

        return [
            'query' => '
        query ThinkificCourseGet($courseId: ID!, $first: Int, $after: String, $lessonsFirst: Int, $lessonsAfter: String, $includeDraftLessons: Boolean) {
  course(id: $courseId) {
    allowDownloads
    customLogo
    logoSize
    branding {
      headerFont
    }
    settings {
      presentationCompletionRequired
    }
    product {
      id
      name
      slug
      status
      itemType
      itemId
    }
    curriculum {
      chapters(first: $first, after: $after, includeDraftLessons: $includeDraftLessons) {
        nodes {
          id
          position
          title
          lessons(first: $lessonsFirst, after: $lessonsAfter, includeDraftLessons: $includeDraftLessons) {
            nodes {
              id
              lessonType
              title
              takeUrl
              content {
                contentType
                id
                ... on QuizContent {
                  quiz {
                    id
                  }
                }
              }
            }
          }
        }
        pageInfo {
          endCursor
          hasNextPage
          hasPreviousPage
          startCursor
        }
      }
    }
  }
}
',
            'variables' => [
                'courseId' => $this->course_id,
                'first' => $this->chapters_per_page,
                'after' => $this->after,
                'lessonsFirst' => $this->lessons_per_page,
                'lessonsAfter' => null,
                'includeDraftLessons' => $this->include_draft_lessons
            ]
        ];

    }


    public function paginate(Connector $connector): Paginator
    {
        return new class(connector: $connector, request: $this) extends CursorPaginator {
            protected function getNextCursor(Response $response): int|string
            {
                return $response->json('data.course.curriculum.chapters.pageInfo.endCursor');
            }

            protected function isLastPage(Response $response): bool
            {
                return empty($response->json('data.course.curriculum.chapters.pageInfo.hasNextPage'));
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