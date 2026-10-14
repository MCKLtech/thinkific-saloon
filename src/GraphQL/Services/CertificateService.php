<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Services;

use Saloon\PaginationPlugin\Paginator;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Certificates\CertificatesForCourse;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Certificates\CertificatesForUser;

class CertificateService extends Resource
{
    /**
     * Return a list of certificates for a given course
     *
     * @param string $courseName
     * @param int $per_page
     * @param string|null $user_id
     * @return Paginator
     */
    public function certificatesByCourse(string $courseName, int $per_page = 50, ?string $user_id = null): Paginator
    {
        $certificates = new CertificatesForCourse($courseName, $per_page, $user_id);

        return $certificates->paginate($this->connector);
    }

    /**
     * Return a list of certificates for a given user email
     *
     * @param string $email
     * @param int $per_page
     * @param string|null $course_id
     * @return Paginator
     */
    public function certificatesByUserEmail(string $email, int $per_page = 50, ?string $course_id = null): Paginator
    {
        $certificates = new CertificatesForUser($email, $per_page, $course_id);

        return $certificates->paginate($this->connector);
    }

    /**
     * Return the certificates a user holds for a single course.
     *
     * @param string $email
     * @param string $course_id
     * @param int $per_page
     * @return Paginator
     */
    public function certificatesForUserAndCourse(string $email, string $course_id, int $per_page = 50): Paginator
    {
        return $this->certificatesByUserEmail($email, $per_page, $course_id);
    }


}