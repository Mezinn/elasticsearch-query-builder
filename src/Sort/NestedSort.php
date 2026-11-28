<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Sort;

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Node;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;

/**
 * Sorts by a field of nested objects, only of those that match the filter, if there is one.
 */
final readonly class NestedSort implements Node
{
    /**
     * @param ?int $maxChildren how many nested objects per document to consider
     * @param ?NestedSort $nested the next level, for objects nested in nested objects
     *
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        private Field $path,
        private ?Query $filter = null,
        private ?int $maxChildren = null,
        private ?self $nested = null,
    ) {
        if ($maxChildren !== null && $maxChildren < 1) {
            throw ValueOutOfRangeException::notPositive('maximum number of children', $maxChildren);
        }
    }

    public function withPath(Field $path): self
    {
        return new self($path, $this->filter, $this->maxChildren, $this->nested);
    }

    public function withFilter(?Query $filter): self
    {
        return new self($this->path, $filter, $this->maxChildren, $this->nested);
    }

    public function withMaxChildren(?int $maxChildren): self
    {
        return new self($this->path, $this->filter, $maxChildren, $this->nested);
    }

    public function withNested(?self $nested): self
    {
        return new self($this->path, $this->filter, $this->maxChildren, $nested);
    }

    /**
     * @return array{path: non-empty-string, filter?: array<string, mixed>, max_children?: int, nested?: array<string, mixed>}
     */
    public function toArray(): array
    {
        $nested = ['path' => $this->path->name];

        if ($this->filter !== null) {
            $nested['filter'] = $this->filter->toArray();
        }

        if ($this->maxChildren !== null) {
            $nested['max_children'] = $this->maxChildren;
        }

        if ($this->nested !== null) {
            $nested['nested'] = $this->nested->toArray();
        }

        return $nested;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
