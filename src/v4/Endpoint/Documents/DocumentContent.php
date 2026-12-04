<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Documents;

use Bring\Api\Exception\UnexpectedResponseException;

/**
 * A fetched document: the raw bytes plus the Content-Type Bring sent
 * (application/pdf or application/json).
 */
final class DocumentContent
{
    public function __construct(
        public readonly string $content,
        public readonly ?string $contentType,
    ) {
    }

    public function isPdf(): bool
    {
        return $this->mediaType() === 'application/pdf';
    }

    public function isJson(): bool
    {
        $type = $this->mediaType();

        return $type === 'application/json' || str_ends_with((string) $type, '+json');
    }

    /**
     * Decodes a JSON document.
     *
     * @return array<mixed, mixed>
     */
    public function toArray(): array
    {
        try {
            $decoded = json_decode($this->content, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new UnexpectedResponseException('The fetched document is not valid JSON.', 0, $e);
        }

        return is_array($decoded) ? $decoded : [];
    }

    private function mediaType(): ?string
    {
        if ($this->contentType === null) {
            return null;
        }

        return strtolower(trim(explode(';', $this->contentType)[0]));
    }
}
