<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Community;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\Space as SpaceDto;

/**
 * Fetch a single Space by id.
 */
final class Space extends Request implements HasBody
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

    public function createDtoFromResponse(Response $response): SpaceDto
    {
        $space = $response->json('data.space') ?? [];

        return new SpaceDto(
            id: (string) ($space['id'] ?? ''),
            name: $space['name'] ?? null,
            description: $space['description'] ?? null,
            isPrivate: $space['isPrivate'] ?? null,
            readOnly: $space['readOnly'] ?? false,
            iconName: $space['iconName'] ?? null,
        );
    }

    protected function defaultBody(): array
    {
        return [
            'query' => 'query SpaceById($id: ID!) {
  space(id: $id) {
    id
    name
    description
    isPrivate
    readOnly
    iconName
  }
}',
            'variables' => [
                'id' => $this->id,
            ],
        ];
    }
}
