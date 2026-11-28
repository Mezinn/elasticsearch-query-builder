<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation;

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;
use Mezinn\ElasticsearchQueryBuilder\Node;
use stdClass;

/**
 * Aggregations by name: the value of "aggs" in a search request or in a bucket aggregation.
 */
final readonly class Aggregations implements Node
{
    /** @var array<non-empty-string, Aggregation> */
    private array $aggregations;

    /**
     * @param array<array-key, Aggregation> $aggregations
     *
     * @throws InvalidNameException
     */
    public function __construct(array $aggregations = [])
    {
        $named = [];

        foreach ($aggregations as $name => $aggregation) {
            if (!self::isValidName($name)) {
                throw InvalidNameException::aggregation((string) $name);
            }

            $named[$name] = $aggregation;
        }

        $this->aggregations = $named;
    }

    /**
     * @throws InvalidNameException
     * @throws DuplicateKeyException
     */
    public function with(string $name, Aggregation $aggregation): self
    {
        if (array_key_exists($name, $this->aggregations)) {
            throw DuplicateKeyException::in('the aggregations', $name);
        }

        return new self([...$this->aggregations, $name => $aggregation]);
    }

    public function without(string $name): self
    {
        return new self(array_diff_key($this->aggregations, [$name => true]));
    }

    /**
     * @return array<non-empty-string, array<string, mixed>>
     */
    public function toArray(): array
    {
        return array_map(static fn(Aggregation $aggregation): array => $aggregation->toArray(), $this->aggregations);
    }

    /**
     * @return array<non-empty-string, array<string, mixed>>|stdClass
     */
    public function jsonSerialize(): array|stdClass
    {
        return $this->aggregations === [] ? new stdClass() : $this->toArray();
    }

    /**
     * Elasticsearch reads "[", "]" and ">" in names as parts of a path to a bucket or a metric.
     *
     * @phpstan-assert-if-true non-empty-string $name
     */
    private static function isValidName(int|string $name): bool
    {
        return is_string($name) && $name !== '' && strpbrk($name, '[]>') === false;
    }
}
