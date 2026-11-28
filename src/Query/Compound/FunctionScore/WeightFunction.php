<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore;

use Mezinn\ElasticsearchQueryBuilder\Query\Query;

/**
 * Gives a constant score, the weight, to the documents that match the filter, or to all documents.
 */
final readonly class WeightFunction implements ScoreFunction
{
    public function __construct(
        private Weight $weight,
        private ?Query $filter = null,
    ) {}

    public function withWeight(Weight $weight): self
    {
        return new self($weight, $this->filter);
    }

    public function withFilter(?Query $filter): self
    {
        return new self($this->weight, $filter);
    }

    /**
     * @return array{filter?: array<string, mixed>, weight: float}
     */
    public function toArray(): array
    {
        $function = [];

        if ($this->filter !== null) {
            $function['filter'] = $this->filter->toArray();
        }

        $function['weight'] = $this->weight->value;

        return $function;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
