<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Services;

use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;


use Saloon\PaginationPlugin\Paginator;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Users\Assignments;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Users\Get;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Users\GetByEmail;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Users\Groups;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Users\Users;


class UserService extends Resource
{

    /**
     * Get a User by their GID
     * @param string $gid
     * @param int $custom_fields_per_page
     * @return User
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function get(string $gid, int $custom_fields_per_page = 50): User
    {
        return $this->connector
            ->send(new Get($gid, $custom_fields_per_page))
            ->dtoOrFail();
    }

    /**
     * Return a list of Users
     *
     * @param int $per_page
     * @param int $custom_fields_per_page
     * @param array $filter
     * @return Paginator
     */
    public function users(int $per_page = 100, int $custom_fields_per_page = 50, array $filter = []): Paginator
    {
        $users = new Users($per_page, $custom_fields_per_page, $filter);

        return $users->paginate($this->connector);

    }

    /**
     * Return a list of Users filtered by role.
     *
     * $role is normalised to the case-insensitive GraphQL `UserRole` enum, so
     * both the REST style ("site_admin") and the enum form ("SITE_ADMIN") work.
     *
     * @param string $role
     * @param int $per_page
     * @param int $custom_fields_per_page
     * @return Paginator
     */
    public function byRole(string $role, int $per_page = 100, int $custom_fields_per_page = 50): Paginator
    {
        return $this->users($per_page, $custom_fields_per_page, ['role' => strtoupper($role)]);
    }

    /**
     * Return a list of Users belonging to a group
     *
     * @param string $group_id
     * @param int $per_page
     * @param int $custom_fields_per_page
     * @return Paginator
     */
    public function inGroup(string $group_id, int $per_page = 100, int $custom_fields_per_page = 50): Paginator
    {
        return $this->users($per_page, $custom_fields_per_page, ['groupId' => [$group_id]]);
    }

    /**
     * Find a User by GID or email address, returning null when neither resolves.
     *
     * @param string $gid_or_email
     * @return User|null
     */
    public function find(string $gid_or_email): ?User
    {
        try {
            if (str_contains($gid_or_email, 'gid://')) {
                return $this->get($gid_or_email);
            }

            return $this->getByEmail($gid_or_email);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Get a user by email address
     *
     * @param string $email
     * @param int $custom_fields_per_page
     * @return User
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function getByEmail(string $email, int $custom_fields_per_page = 50): User
    {
        return $this->connector
            ->send(new GetByEmail($email, $custom_fields_per_page))
            ->dtoOrFail();
    }

    /**
     * Get groups associated with a user by GID or email
     *
     * @param string $gid_or_email
     * @return array
     * @throws FatalRequestException
     * @throws RequestException
     */
    public function groups(string $gid_or_email): array
    {
        return $this->connector
            ->send(new Groups($gid_or_email))
            ->dtoOrFail();
    }

    /**
     * Return a user's assignment submissions, optionally narrowed server-side.
     *
     * @param string      $gid
     * @param int         $per_page
     * @param array       $course_ids Restrict to these course ids ([ID!])
     * @param string|null $status     Restrict to one AssignmentSubmissionStatus
     * @return Paginator
     */
    public function assignments(string $gid, int $per_page = 100, array $course_ids = [], ?string $status = null): Paginator
    {
        $assignments = new Assignments($gid, $per_page, $course_ids, $status);

        return $assignments->paginate($this->connector);
    }

}