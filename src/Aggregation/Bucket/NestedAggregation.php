<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket;

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Field;

/**
 * A single bucket of the nested objects at the path. Sub-aggregations see these objects,
 * not the documents that hold them.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-aggregations-bucket-nested-aggregation.html
 */
final readonly class NestedAggregation implements BucketAggregation
{
    public function __construct(
        private Field $path,
        private Aggregations $aggregations = new Aggregations(),
    ) {}

    public function withPath(Field $path): self
    {
        return new self($path, $this->aggregations);
    }

    public function withAggregations(Aggregations $aggregations): self
    {
        return new self($this->path, $aggregations);
    }

    public function aggregations(): Aggregations
    {
        return $this->aggregations;
    }

    /**
     * @return array{nested: array{path: non-empty-string}, aggs?: non-empty-array<non-empty-string, array<string, mixed>>}
     */
    public function toArray(): array
    {
        $aggregation = ['nested' => ['path' => $this->path->name]];
        $aggregations = $this->aggregations->toArray();

        if ($aggregations !== []) {
            $aggregation['aggs'] = $aggregations;
        }

        return $aggregation;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
