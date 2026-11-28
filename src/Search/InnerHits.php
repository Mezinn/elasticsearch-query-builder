<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Search;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Node;
use Mezinn\ElasticsearchQueryBuilder\Size;
use Mezinn\ElasticsearchQueryBuilder\Sort\Sort;

/**
 * Hits inside a hit: here, the other documents of a collapsed group.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/collapse-search-results.html#expand-collapse-results
 */
final readonly class InnerHits implements Node
{
    /**
     * @param string $name the key of the inner hits in each hit
     * @param list<Sort> $sort
     *
     * @throws EmptyValueException
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        public string $name,
        private ?Size $size = null,
        private ?int $from = null,
        private array $sort = [],
        private ?Source $source = null,
    ) {
        if ($name === '') {
            throw EmptyValueException::option('name of inner hits');
        }

        if ($from !== null && $from < 0) {
            throw ValueOutOfRangeException::negative('offset of inner hits', $from);
        }
    }

    public function withName(string $name): self
    {
        return new self($name, $this->size, $this->from, $this->sort, $this->source);
    }

    public function withSize(?Size $size): self
    {
        return new self($this->name, $size, $this->from, $this->sort, $this->source);
    }

    public function withFrom(?int $from): self
    {
        return new self($this->name, $this->size, $from, $this->sort, $this->source);
    }

    /**
     * @param list<Sort> $sort
     */
    public function withSort(array $sort): self
    {
        return new self($this->name, $this->size, $this->from, $sort, $this->source);
    }

    public function withSource(?Source $source): self
    {
        return new self($this->name, $this->size, $this->from, $this->sort, $source);
    }

    /**
     * @return array{name: string, size?: int, from?: int, sort?: non-empty-list<array<string, mixed>>, _source?: bool|array<string, mixed>}
     */
    public function toArray(): array
    {
        $innerHits = ['name' => $this->name];

        if ($this->size !== null) {
            $innerHits['size'] = $this->size->value;
        }

        if ($this->from !== null) {
            $innerHits['from'] = $this->from;
        }

        if ($this->sort !== []) {
            $innerHits['sort'] = array_map(static fn(Sort $sort): array => $sort->toArray(), $this->sort);
        }

        if ($this->source !== null) {
            $innerHits['_source'] = $this->source->toJsonValue();
        }

        return $innerHits;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
