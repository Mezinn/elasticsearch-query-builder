<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore;

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;

/**
 * Scores by a numeric field: modifier(factor * value), with "missing" for documents without one.
 */
final readonly class FieldValueFactorFunction implements ScoreFunction
{
    /**
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        private Field $field,
        private ?float $factor = null,
        private ?FieldValueFactorModifier $modifier = null,
        private ?float $missing = null,
        private ?Query $filter = null,
        private ?Weight $weight = null,
    ) {
        if ($factor !== null && !is_finite($factor)) {
            throw ValueOutOfRangeException::notFinite('field value factor');
        }

        if ($missing !== null && !is_finite($missing)) {
            throw ValueOutOfRangeException::notFinite('missing field value');
        }
    }

    public function withField(Field $field): self
    {
        return new self($field, $this->factor, $this->modifier, $this->missing, $this->filter, $this->weight);
    }

    public function withFactor(?float $factor): self
    {
        return new self($this->field, $factor, $this->modifier, $this->missing, $this->filter, $this->weight);
    }

    public function withModifier(?FieldValueFactorModifier $modifier): self
    {
        return new self($this->field, $this->factor, $modifier, $this->missing, $this->filter, $this->weight);
    }

    public function withMissing(?float $missing): self
    {
        return new self($this->field, $this->factor, $this->modifier, $missing, $this->filter, $this->weight);
    }

    public function withFilter(?Query $filter): self
    {
        return new self($this->field, $this->factor, $this->modifier, $this->missing, $filter, $this->weight);
    }

    public function withWeight(?Weight $weight): self
    {
        return new self($this->field, $this->factor, $this->modifier, $this->missing, $this->filter, $weight);
    }

    /**
     * @return array{field_value_factor: array{field: non-empty-string, factor?: float, modifier?: value-of<FieldValueFactorModifier>, missing?: float}, filter?: array<string, mixed>, weight?: float}
     */
    public function toArray(): array
    {
        $fieldValueFactor = ['field' => $this->field->name];

        if ($this->factor !== null) {
            $fieldValueFactor['factor'] = $this->factor;
        }

        if ($this->modifier !== null) {
            $fieldValueFactor['modifier'] = $this->modifier->value;
        }

        if ($this->missing !== null) {
            $fieldValueFactor['missing'] = $this->missing;
        }

        $function = ['field_value_factor' => $fieldValueFactor];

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
