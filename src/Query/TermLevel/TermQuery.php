<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\TermLevel;

use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;

/**
 * Matches documents whose field contains the exact term. The value is not analysed.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-term-query.html
 */
final readonly class TermQuery implements TermLevelQuery
{
    public function __construct(
        private Field $field,
        private string|int|float|bool $value,
        private ?bool $caseInsensitive = null,
        private ?Boost $boost = null,
        private ?QueryName $name = null,
    ) {}

    public function withField(Field $field): self
    {
        return new self($field, $this->value, $this->caseInsensitive, $this->boost, $this->name);
    }

    public function withValue(string|int|float|bool $value): self
    {
        return new self($this->field, $value, $this->caseInsensitive, $this->boost, $this->name);
    }

    public function withCaseInsensitive(?bool $caseInsensitive): self
    {
        return new self($this->field, $this->value, $caseInsensitive, $this->boost, $this->name);
    }

    public function withBoost(?Boost $boost): self
    {
        return new self($this->field, $this->value, $this->caseInsensitive, $boost, $this->name);
    }

    public function withName(?QueryName $name): self
    {
        return new self($this->field, $this->value, $this->caseInsensitive, $this->boost, $name);
    }

    /**
     * @return array{term: non-empty-array<non-empty-string, array{value: string|int|float|bool, case_insensitive?: bool, boost?: float, _name?: non-empty-string}>}
     */
    public function toArray(): array
    {
        $term = ['value' => $this->value];

        if ($this->caseInsensitive !== null) {
            $term['case_insensitive'] = $this->caseInsensitive;
        }

        if ($this->boost !== null) {
            $term['boost'] = $this->boost->value;
        }

        if ($this->name !== null) {
            $term['_name'] = $this->name->value;
        }

        return ['term' => [$this->field->name => $term]];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
