<?php

declare(strict_types=1);

namespace Bring\Api\Endpoint\Documents;

/**
 * Answer of the Documents API search: `{"documents": [ ... ]}`.
 *
 * @implements \IteratorAggregate<int, Document>
 */
final class DocumentSearchResult implements \IteratorAggregate, \Countable
{
    public function __construct(
        /** @var list<Document> */
        public readonly array $documents,
        /** @var array<mixed, mixed> */
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed, mixed> $decoded */
    public static function fromArray(array $decoded): self
    {
        $documents = [];
        if (isset($decoded['documents']) && is_array($decoded['documents'])) {
            foreach ($decoded['documents'] as $document) {
                if (is_array($document)) {
                    $documents[] = Document::fromArray($document);
                }
            }
        }

        return new self($documents, $decoded);
    }

    /** @return \ArrayIterator<int, Document> */
    #[\Override]
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->documents);
    }

    #[\Override]
    public function count(): int
    {
        return count($this->documents);
    }
}
