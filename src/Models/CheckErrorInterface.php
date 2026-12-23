<?php

declare(strict_types=1);

namespace OpenFGA\Models;

use Override;

/**
 * Represents the error OpenFGA reports for one check of a batch check.
 *
 * When a single check inside `batchCheck()` cannot be answered, the server returns this error in
 * place of an answer, while the other checks of the batch still complete. Read it to tell a check
 * the server refused, such as one naming a relation the model does not define, from a check the
 * server could not finish. It carries a message and one of two codes: an input error when the check
 * itself was wrong, or an internal error when the server failed.
 *
 * The codes are strings rather than enums, because the server adds codes over time.
 *
 * @example Reporting the checks of a batch that failed
 * foreach ($response->getResult() as $correlationId => $result) {
 *     $error = $result->getError();
 *
 *     if (null !== $error) {
 *         $code = $error->getInputError() ?? $error->getInternalError() ?? 'unknown';
 *         $reason = json_encode(substr("{$code}: {$error->getMessage()}", 0, 1_000), JSON_INVALID_UTF8_SUBSTITUTE);
 *         $id = json_encode(substr((string) $correlationId, 0, 1_000), JSON_INVALID_UTF8_SUBSTITUTE);
 *         echo "Check {$id} failed: {$reason}\n";
 *     }
 * }
 *
 * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck
 */
interface CheckErrorInterface extends ModelInterface
{
    /**
     * Get the code the server gives when the check itself was wrong.
     *
     * The server sets this code when it rejects the check as asked, for example because it names a
     * relation the model does not define, or a type the model does not know. Retrying the same check
     * fails the same way; correct the check or the model instead.
     *
     * @return string|null The input error code, such as "validation_error", or null when the server sent none
     *
     * @example Report a check of a batch that the server refused
     * $code = $result->getError()?->getInputError();
     *
     * if (null !== $code) {
     *     $code = json_encode(substr($code, 0, 1_000), JSON_INVALID_UTF8_SUBSTITUTE);
     *     $id = json_encode(substr((string) $correlationId, 0, 1_000), JSON_INVALID_UTF8_SUBSTITUTE);
     *     echo "Check {$id} was refused ({$code}); correct the check or the model\n";
     * }
     *
     * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck
     */
    public function getInputError(): ?string;

    /**
     * Get the code the server gives when it failed to answer the check.
     *
     * The server sets this code when the check was valid but the server could not finish it, for
     * example because it ran out of time or hit an internal fault. The same check may succeed when
     * you send it again.
     *
     * @return string|null The internal error code, such as "internal_error" or "deadline_exceeded",
     *                     or null when the server sent none
     *
     * @example Collect the checks of a batch that the server failed to answer, to send again
     * if (null !== $result->getError()?->getInternalError()) {
     *     $retry[] = $correlationId;
     * }
     *
     * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck
     */
    public function getInternalError(): ?string;

    /**
     * Get the server's description of what went wrong.
     *
     * Use this text in logs and diagnostics. It explains the failure in words, for example which
     * relation was not found, while the codes say what kind of failure it was. It is the server's text
     * exactly as sent, so it can be long and can hold control characters, such as line breaks and terminal
     * escape sequences: cut and escape it before it goes to a log or a terminal.
     *
     * @return string|null The message, such as "relation 'document#approver' not found",
     *                     or null when the server sent none
     *
     * @example Log why a check of a batch failed
     * $id = json_encode(substr((string) $correlationId, 0, 1_000), JSON_INVALID_UTF8_SUBSTITUTE);
     * $message = $result->getError()?->getMessage() ?? 'no message from the server';
     *
     * $logger->warning("Check {$id} failed: " . json_encode(
     *     substr($message, 0, 1_000),
     *     JSON_INVALID_UTF8_SUBSTITUTE,
     * ));
     *
     * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck
     */
    public function getMessage(): ?string;

    /**
     * @return array{input_error?: string, internal_error?: string, message?: string}
     */
    #[Override]
    public function jsonSerialize(): array;
}
