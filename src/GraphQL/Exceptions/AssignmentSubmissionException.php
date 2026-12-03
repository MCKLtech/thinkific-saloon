<?php

declare(strict_types=1);

namespace WooNinja\ThinkificSaloon\GraphQL\Exceptions;

use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\CurrentSubmission;

/**
 * Thrown when updateAssignmentSubmissionStatus returns `userErrors`.
 *
 * These are field-level mutation errors (code + message), not transport
 * failures, so they are surfaced here instead of GraphQLException (which
 * requires a Response and describes top-level `errors`).
 *
 * Codes: EMAIL_FAILED, NOT_FOUND, NOT_VALID, UPDATE_FAILED.
 *
 * IMPORTANT: EMAIL_FAILED means the status change DID succeed but the
 * feedback email could not be delivered. The updated submission is therefore
 * attached to this exception; use getSubmission() to read it and
 * statusWasUpdated() to decide whether a retry would re-apply the change.
 */
final class AssignmentSubmissionException extends \RuntimeException
{
    /**
     * @param array<int, array<string, mixed>> $userErrors The raw `userErrors` array
     * @param CurrentSubmission|null $submission The mapped submission, when Thinkific returned one
     */
    public function __construct(
        protected readonly array $userErrors,
        protected readonly ?CurrentSubmission $submission = null,
        string $message = '',
    ) {
        parent::__construct($message !== '' ? $message : static::buildMessage($userErrors));
    }

    /**
     * The raw `userErrors` array as returned by Thinkific.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getUserErrors(): array
    {
        return $this->userErrors;
    }

    /**
     * Distinct `code` values across all user errors, in order of first appearance.
     *
     * @return array<int, string>
     */
    public function getErrorCodes(): array
    {
        $codes = [];

        foreach ($this->userErrors as $error) {
            $code = $error['code'] ?? null;

            if (is_string($code) && $code !== '' && !in_array($code, $codes, true)) {
                $codes[] = $code;
            }
        }

        return $codes;
    }

    public function hasErrorCode(string $code): bool
    {
        return in_array($code, $this->getErrorCodes(), true);
    }

    public function getSubmission(): ?CurrentSubmission
    {
        return $this->submission;
    }

    /**
     * True when the only failure was the feedback email: the status change
     * itself succeeded, so the submission is already graded.
     */
    public function isEmailFailure(): bool
    {
        return $this->userErrors !== [] && $this->getErrorCodes() === ['EMAIL_FAILED'];
    }

    /**
     * Whether the status change took effect.
     *
     * False for NOT_FOUND, NOT_VALID and UPDATE_FAILED. True otherwise,
     * including EMAIL_FAILED (the status changed even though the email failed).
     */
    public function statusWasUpdated(): bool
    {
        foreach (['NOT_FOUND', 'NOT_VALID', 'UPDATE_FAILED'] as $code) {
            if ($this->hasErrorCode($code)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<int, array<string, mixed>> $userErrors
     */
    protected static function buildMessage(array $userErrors): string
    {
        $messages = [];

        foreach ($userErrors as $error) {
            $message = $error['message'] ?? null;

            if (is_string($message) && $message !== '') {
                $messages[] = $message;
            }
        }

        return $messages === []
            ? 'Thinkific returned no submission and no user errors for updateAssignmentSubmissionStatus.'
            : implode(' | ', $messages);
    }
}
