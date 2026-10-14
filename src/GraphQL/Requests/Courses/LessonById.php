<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Courses;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Chapter;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Course;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\LessonLookup;

/**
 * Fetch a single Lesson by id (Query.lesson(id:)).
 *
 * Maps to LessonLookup (see that DTO for why the curriculum-shaped Lesson DTO
 * does not fit): the lookup carries the draft flag plus the owning chapter and
 * course.
 */
final class LessonById extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $id,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): LessonLookup
    {
        $lesson = $response->json('data.lesson') ?? [];

        $chapter = $lesson['chapter'] ?? null;
        $course = $lesson['course'] ?? null;

        return new LessonLookup(
            id: (int) ($lesson['id'] ?? 0),
            title: $lesson['title'] ?? '',
            draft: (bool) ($lesson['draft'] ?? false),
            lessonType: $lesson['lessonType'] ?? null,
            takeUrl: $lesson['takeUrl'] ?? null,
            chapter: $chapter ? new Chapter(
                id: (int) $chapter['id'],
                position: (int) ($chapter['position'] ?? 0),
                title: $chapter['title'] ?? '',
                lessons: [],
            ) : null,
            course: $course ? new Course(
                id: (int) $course['id'],
                title: $course['title'] ?? '',
                name: $course['name'] ?? '',
                slug: $course['slug'] ?? '',
            ) : null,
        );
    }

    protected function defaultBody(): array
    {
        return [
            'query' => '
        query ThinkificLessonById($id: ID!) {
  lesson(id: $id) {
    id
    title
    draft
    lessonType
    takeUrl
    chapter {
      id
      position
      title
    }
    course {
      id
      title
      name
      slug
    }
  }
}
',
            'variables' => [
                'id' => $this->id,
            ],
        ];
    }
}
