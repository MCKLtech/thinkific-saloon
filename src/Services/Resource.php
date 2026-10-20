<?php

namespace WooNinja\ThinkificSaloon\Services;

use InvalidArgumentException;
use Saloon\PaginationPlugin\PagedPaginator;
use WooNinja\ThinkificSaloon\Connectors\ThinkificConnector;

abstract class Resource
{
    /**
     * @var ThinkificService
     */
    protected ThinkificService $service;

    protected ThinkificConnector $connector;

    /**
     * IntercomService constructor.
     *
     * @param ThinkificService $service
     */
    public function __construct(ThinkificService $service)
    {
        $this->service = $service;

        $this->connector = $this->service->connector();
    }

    /**
     * Determine whether a paginated query returns at least one result,
     * without loading more than a single item off the wire.
     *
     * @param PagedPaginator $paginator
     * @return bool
     */
    protected function paginatorHasAnyItems(PagedPaginator $paginator): bool
    {
        foreach ($paginator->items() as $item) {
            return true;
        }

        return false;
    }

    /**
     * Determine the Thinkific Query Filter for finding a user based on ID or Email
     *
     * @param int|string $user_id_or_email
     * @return array
     * @throws InvalidArgumentException When the email is empty
     */
    protected function getUserFilter(int|string $user_id_or_email): array
    {
        /**
         * Thinkific ignores an empty query[email], which would return every user's rows.
         */
        if (is_string($user_id_or_email) && trim($user_id_or_email) === '') {
            throw new InvalidArgumentException('A user id or email is required.');
        }

        if (is_numeric($user_id_or_email))
            return ['query[user_id]' => $user_id_or_email];
        else
            return ['query[email]' => $user_id_or_email];
    }
}
