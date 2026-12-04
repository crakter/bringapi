<?php

declare(strict_types=1);

namespace Bring\Api\Exception;

/** A single error item parsed from a Bring error response. */
final class BringApiError
{
    /**
     * @param string      $code     Bring's error code, e.g. "BOOK-INPUT-012"; '' when Bring sends none
     * @param string      $message  human-readable text (English when Bring offers a choice)
     * @param string|null $type     messageType, title or system, where Bring sends one
     * @param string|null $field    the request field or parameter the error is about
     * @param string|null $uniqueId Bring's id for this error occurrence; quote it to Bring support
     */
    public function __construct(
        public readonly string $code,
        public readonly string $message,
        public readonly ?string $type = null,
        public readonly ?string $field = null,
        public readonly ?string $uniqueId = null,
    ) {
    }
}
