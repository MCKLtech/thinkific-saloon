<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Certificates;

use Carbon\Carbon;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Connector;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\Contracts\HasRequestPagination;
use Saloon\PaginationPlugin\Contracts\Paginatable;
use Saloon\PaginationPlugin\CursorPaginator;
use Saloon\PaginationPlugin\Paginator;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Certificates\Certificate;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Course;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Products\Product;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;

final class CertificatesForUser extends Request implements HasBody, HasRequestPagination, Paginatable
{
    protected Method $method = Method::POST;

    use HasJsonBody;

    public ?string $after = null;

    public function __construct(
        private readonly string $email,
        private readonly int    $per_page = 50,
        private readonly ?string $course_id = null,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): array
    {
        $user = $response->json('data.userByEmail');

        if (!$user || !isset($user['certificates']['nodes'])) {
            return [];
        }

        // Every certificate belongs to the user we queried by email, so the user is
        // fetched once at the userByEmail level and reused for each certificate DTO.
        $owner = new User(
            id: $user['id'],
            email: $user['email'],
            gid: $user['gid'],
            first_name: $user['firstName'],
            last_name: $user['lastName'],
        );

        $certificates = [];

        // The schema types nodes as [CertificateRecord] (nullable items), so a
        // null entry is skipped rather than allowed to fail the whole page.
        foreach ($user['certificates']['nodes'] as $certificate) {
            if (!is_array($certificate)) {
                continue;
            }

            // CertificateRecord.course is nullable in the schema (e.g. the course was
            // deleted after the certificate was issued). Such certificates are still
            // returned, with course and product null, matching the DTO's ?Course/?Product.
            // Course.product is non-null, so it is only absent when course itself is.
            $course = $certificate['course'] ?? null;
            $product = is_array($course) ? ($course['product'] ?? null) : null;

            $certificates[] = new Certificate(
                id: $certificate['id'],
                credential_id: $certificate['issuedId'] ?? null,
                pdf_download_path: $certificate['pdfDownloadPath'],
                issued_at: !empty($certificate['issuedAt']) ? Carbon::parse($certificate['issuedAt']) : null,
                expiry_date: isset($certificate['expiryDate']) ? Carbon::parse($certificate['expiryDate']) : null,
                user: $owner,
                course: is_array($course) ? new Course(
                    id: (int) $course['id'],
                    title: $course['title'],
                    name: $course['name'],
                    slug: $course['slug'],
                ) : null,
                product: is_array($product) ? new Product(
                    id: $product['id'],
                    productable_id: $product['itemId'],
                    status: $product['status'],
                    slug: $product['slug'],
                    name: $product['name']
                ) : null,
            );
        }

        return $certificates;
    }

    protected function defaultBody(): array
    {
        $variables = [
            'email' => $this->email,
            'first' => $this->per_page,
            'after' => $this->after,
            'courseId' => $this->course_id,
        ];

        return [
            'query' => 'query Certificates($email: EmailAddress!, $first: Int, $after: String, $courseId: ID) {
  userByEmail(email: $email) {
    id
    firstName
    lastName
    email
    gid
    certificates(first: $first, after: $after, courseId: $courseId) {
      nodes {
        issuedId
        expiryDate
        id
        issuedAt
        pdfDownloadPath
        course {
          id
          slug
          title
          name
          product {
            id
            itemId
            status
            slug
            name
          }
        }
      }
      pageInfo {
        endCursor
        hasNextPage
        hasPreviousPage
        startCursor
      }
    }
  }
}',
            'variables' => $variables
        ];
    }

    public function paginate(Connector $connector): Paginator
    {
        return new class(connector: $connector, request: $this) extends CursorPaginator {
            protected function getNextCursor(Response $response): int|string
            {
                return $response->json('data.userByEmail.certificates.pageInfo.endCursor');
            }

            protected function isLastPage(Response $response): bool
            {
                return !$response->json('data.userByEmail.certificates.pageInfo.hasNextPage');
            }


            protected function getPageItems(Response $response, Request $request): array
            {
                return $response->dto();
            }

            protected function applyPagination(Request $request): Request
            {
                if (is_null($this->currentResponse)) {
                    return $request;
                }

                $request->after = $this->getNextCursor($this->currentResponse);

                return $request;
            }
        };
    }
}