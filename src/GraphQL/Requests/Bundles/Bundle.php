<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Bundles;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Catalog\Bundle as BundleDto;

/**
 * Fetch a single Bundle by id.
 */
final class Bundle extends Request implements HasBody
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

    public function createDtoFromResponse(Response $response): ?BundleDto
    {
        $bundle = $response->json('data.bundle');

        if (empty($bundle)) {
            return null;
        }

        return new BundleDto(
            id: (string) $bundle['id'],
            name: (string) ($bundle['name'] ?? ''),
            slug: (string) ($bundle['slug'] ?? ''),
            enforcedOrder: (bool) ($bundle['enforcedOrder'] ?? false),
        );
    }

    protected function defaultBody(): array
    {
        return [
            'query' => 'query BundleById($id: ID!) {
  bundle(id: $id) {
    id
    name
    slug
    enforcedOrder
  }
}',
            'variables' => [
                'id' => $this->id,
            ],
        ];
    }
}
