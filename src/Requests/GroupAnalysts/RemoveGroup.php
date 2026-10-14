<?php

namespace WooNinja\ThinkificSaloon\Requests\GroupAnalysts;

use Saloon\Enums\Method;
use Saloon\Http\Request;

final class RemoveGroup extends Request
{
    protected Method $method = Method::DELETE;

    public function __construct(
        private readonly int $user_id,
        private readonly int $group_id
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return "group_analysts/{$this->user_id}/groups/{$this->group_id}";
    }

}
