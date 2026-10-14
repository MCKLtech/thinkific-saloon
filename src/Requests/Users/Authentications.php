<?php

namespace WooNinja\ThinkificSaloon\Requests\Users;

use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

final class Authentications extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly int    $user_id,
        private readonly string $provider
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return "users/{$this->user_id}/authentications/{$this->provider}";
    }

    public function createDtoFromResponse(Response $response): array
    {
        return $response->json();
    }

}
