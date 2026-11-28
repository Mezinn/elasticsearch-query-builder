<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore;

use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use stdClass;

/**
 * Scores randomly. With a seed and a field the scores are reproducible across requests.
 */
final readonly class RandomScoreFunction implements ScoreFunction
{
    /**
     * @param ?Field $field a field with doc values whose value, with the seed, decides the score
     *
     * @throws IncompatibleOptionsException
     */
    public function __construct(
        private ?int $seed = null,
        private ?Field $field = null,
        private ?Query $filter = null,
        private ?Weight $weight = null,
    ) {
        if (($seed === null) !== ($field === null)) {
            throw IncompatibleOptionsException::because('A random_score function needs both a seed and a field, or neither.');
        }
    }

    public function withSeed(?int $seed): self
    {
        return new self($seed, $this->field, $this->filter, $this->weight);
    }

    public function withField(?Field $field): self
    {
        return new self($this->seed, $field, $this->filter, $this->weight);
    }

    public function withFilter(?Query $filter): self
    {
        return new self($this->seed, $this->field, $filter, $this->weight);
    }

    public function withWeight(?Weight $weight): self
    {
        return new self($this->seed, $this->field, $this->filter, $weight);
    }

    /**
     * @return array{random_score: stdClass|array{seed: int, field: non-empty-string}, filter?: array<string, mixed>, weight?: float}
     */
    public function toArray(): array
    {
        $function = ['random_score' => $this->seed !== null && $this->field !== null
            ? ['seed' => $this->seed, 'field' => $this->field->name]
            : new stdClass()];

        if ($this->filter !== null) {
            $function['filter'] = $this->filter->toArray();
        }

        if ($this->weight !== null) {
            $function['weight'] = $this->weight->value;
        }

        return $function;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
