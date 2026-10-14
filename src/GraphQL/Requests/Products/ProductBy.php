<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Products;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Products\Product;

/**
 * Fetch a single Product by id or by a ProductItemRef.
 *
 * Query.product takes a ProductByInput of either an id or an item reference.
 */
final class ProductBy extends Request implements HasBody
{
    protected Method $method = Method::POST;

    use HasJsonBody;

    public function __construct(
        private readonly ?string $id = null,
        private readonly array $item = [],
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): ?Product
    {
        $product = $response->json('data.product');

        if (empty($product)) {
            return null;
        }

        $item = $product['item'] ?? [];

        return new Product(
            id: $product['id'],
            productable_id: $item['id'] ?? '',
            status: $product['status'],
            slug: $product['slug'],
            name: $product['name'],
            productable_type: $product['itemType'],
            hasCertificates: false,
        );
    }

    protected function defaultBody(): array
    {
        $item = array_filter($this->item, fn ($v) => ! is_null($v));

        $by = [];
        if (! is_null($this->id)) {
            $by['id'] = $this->id;
        }
        if (! empty($item)) {
            $by['item'] = $item;
        }

        return [
            'query' => '
        query FindProduct($by: ProductByInput) {
  product(by: $by) {
    id
    name
    slug
    status
    itemType
    item {
      ... on Course {
        id
        name
        slug
      }
    }
  }
}
',
            'variables' => [
                'by' => empty($by) ? null : $by,
            ]
        ];
    }
}
