<?php

namespace WooNinja\ThinkificSaloon\Requests\GroupAnalysts;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

final class AddGroups extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly int   $user_id,
        private readonly array $group_ids
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return "group_analysts/{$this->user_id}/groups";
    }

    protected function defaultBody(): array
    {
        return [
            'group_ids' => $this->group_ids,
        ];
    }

}
