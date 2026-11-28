<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidRangeException;
use Mezinn\ElasticsearchQueryBuilder\Node;

/**
 * One bucket of a range aggregation: from is included, to is not.
 */
final readonly class BucketRange implements Node
{
    /**
     * @throws InvalidRangeException
     * @throws EmptyValueException
     */
    public function __construct(
        private int|float|null $from = null,
        private int|float|null $to = null,
        private ?string $key = null,
    ) {
        if ($from === null && $to === null) {
            throw InvalidRangeException::unbounded('A bucket range');
        }

        if ($from !== null && $to !== null && $from >= $to) {
            throw InvalidRangeException::empty('A bucket range');
        }

        if ($key === '') {
            throw EmptyValueException::option('bucket key');
        }
    }

    public function withFrom(int|float|null $from): self
    {
        return new self($from, $this->to, $this->key);
    }

    public function withTo(int|float|null $to): self
    {
        return new self($this->from, $to, $this->key);
    }

    public function withKey(?string $key): self
    {
        return new self($this->from, $this->to, $key);
    }

    /**
     * @return array{key?: string, from?: int|float, to?: int|float}
     */
    public function toArray(): array
    {
        $range = [];

        if ($this->key !== null) {
            $range['key'] = $this->key;
        }

        if ($this->from !== null) {
            $range['from'] = $this->from;
        }

        if ($this->to !== null) {
            $range['to'] = $this->to;
        }

        return $range;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
