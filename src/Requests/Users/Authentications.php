<?php

namespace WooNinja\ThinkificSaloon\Requests\Users;

use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * GET /users/{id}/authentications/{provider}.
 *
 * $provider must be one of the values Thinkific accepts - `SSO` or
 * `OPENID_CONNECT` (per the API spec). Any other value returns HTTP 400
 * "Invalid provider".
 */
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
