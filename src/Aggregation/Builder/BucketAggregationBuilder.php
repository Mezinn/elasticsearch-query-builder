<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Aggregation\Builder;

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\BucketAggregation;
use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;

/**
 * Adds sub-aggregations to any bucket aggregation, level by level:
 *
 *     BucketAggregationBuilder::create($categories)
 *         ->aggregation('brands', BucketAggregationBuilder::create($brands)
 *             ->aggregation('average_price', $averagePrice))
 */
final class BucketAggregationBuilder implements AggregationBuilder
{
    private function __construct(
        private BucketAggregation $aggregation,
    ) {}

    public static function create(BucketAggregation $aggregation): self
    {
        return new self($aggregation);
    }

    /**
     * Adds a sub-aggregation to those the bucket aggregation already has.
     *
     * @throws InvalidNameException
     * @throws DuplicateKeyException
     */
    public function aggregation(string $name, Aggregation|AggregationBuilder $aggregation): self
    {
        $builder = clone $this;
        $builder->aggregation = $this->aggregation->withAggregations($this->aggregation->aggregations()->with(
            $name,
            $aggregation instanceof AggregationBuilder ? $aggregation->build() : $aggregation,
        ));

        return $builder;
    }

    public function build(): BucketAggregation
    {
        return $this->aggregation;
    }
}
