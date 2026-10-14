<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Courses;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Chapter;

/**
 * Fetch a single Chapter by id (Query.chapter(id:)).
 *
 * The lookup only selects id/position/title; it reuses the existing Chapter DTO
 * with an empty lessons list (the lookup has no curriculum expansion).
 */
final class ChapterById extends Request implements HasBody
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

    public function createDtoFromResponse(Response $response): Chapter
    {
        $chapter = $response->json('data.chapter') ?? [];

        return new Chapter(
            id: (int) ($chapter['id'] ?? 0),
            position: (int) ($chapter['position'] ?? 0),
            title: $chapter['title'] ?? '',
            lessons: [],
        );
    }

    protected function defaultBody(): array
    {
        return [
            'query' => '
        query ThinkificChapterById($id: ID!) {
  chapter(id: $id) {
    id
    position
    title
  }
}
',
            'variables' => [
                'id' => $this->id,
            ],
        ];
    }
}
