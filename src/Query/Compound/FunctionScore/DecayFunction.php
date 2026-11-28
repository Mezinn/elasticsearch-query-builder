<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore;

use DateTimeInterface;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;

/**
 * Lowers the score with the distance of a numeric, date or geo field from the origin.
 * At the distance offset + scale the score is "decay", 0.5 by default.
 *
 * Distances are numbers for numeric fields, durations such as "10d" for dates and lengths
 * such as "2km" for geo points.
 */
final readonly class DecayFunction implements ScoreFunction
{
    /**
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        private DecayFunctionType $type,
        private Field $field,
        private int|float|string|DateTimeInterface $origin,
        private int|float|string $scale,
        private int|float|string|null $offset = null,
        private ?float $decay = null,
        private ?Query $filter = null,
        private ?Weight $weight = null,
    ) {
        if ($decay !== null && ($decay <= 0.0 || $decay >= 1.0)) {
            throw ValueOutOfRangeException::notBetween('decay', $decay, 0.0, 1.0);
        }
    }

    public function withType(DecayFunctionType $type): self
    {
        return new self($type, $this->field, $this->origin, $this->scale, $this->offset, $this->decay, $this->filter, $this->weight);
    }

    public function withField(Field $field): self
    {
        return new self($this->type, $field, $this->origin, $this->scale, $this->offset, $this->decay, $this->filter, $this->weight);
    }

    public function withOrigin(int|float|string|DateTimeInterface $origin): self
    {
        return new self($this->type, $this->field, $origin, $this->scale, $this->offset, $this->decay, $this->filter, $this->weight);
    }

    public function withScale(int|float|string $scale): self
    {
        return new self($this->type, $this->field, $this->origin, $scale, $this->offset, $this->decay, $this->filter, $this->weight);
    }

    public function withOffset(int|float|string|null $offset): self
    {
        return new self($this->type, $this->field, $this->origin, $this->scale, $offset, $this->decay, $this->filter, $this->weight);
    }

    public function withDecay(?float $decay): self
    {
        return new self($this->type, $this->field, $this->origin, $this->scale, $this->offset, $decay, $this->filter, $this->weight);
    }

    public function withFilter(?Query $filter): self
    {
        return new self($this->type, $this->field, $this->origin, $this->scale, $this->offset, $this->decay, $filter, $this->weight);
    }

    public function withWeight(?Weight $weight): self
    {
        return new self($this->type, $this->field, $this->origin, $this->scale, $this->offset, $this->decay, $this->filter, $weight);
    }

    /**
     * @return non-empty-array<value-of<DecayFunctionType>|'filter'|'weight', array<string, mixed>|float>
     */
    public function toArray(): array
    {
        $decay = [
            'origin' => $this->origin instanceof DateTimeInterface
                ? $this->origin->format(DateTimeInterface::RFC3339_EXTENDED)
                : $this->origin,
            'scale' => $this->scale,
        ];

        if ($this->offset !== null) {
            $decay['offset'] = $this->offset;
        }

        if ($this->decay !== null) {
            $decay['decay'] = $this->decay;
        }

        $function = [$this->type->value => [$this->field->name => $decay]];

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
