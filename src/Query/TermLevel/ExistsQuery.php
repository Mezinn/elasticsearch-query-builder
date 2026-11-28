<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\TermLevel;

use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;

/**
 * Matches documents that have an indexed value for the field.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-exists-query.html
 */
final readonly class ExistsQuery implements TermLevelQuery
{
    public function __construct(
        private Field $field,
        private ?Boost $boost = null,
        private ?QueryName $name = null,
    ) {}

    public function withField(Field $field): self
    {
        return new self($field, $this->boost, $this->name);
    }

    public function withBoost(?Boost $boost): self
    {
        return new self($this->field, $boost, $this->name);
    }

    public function withName(?QueryName $name): self
    {
        return new self($this->field, $this->boost, $name);
    }

    /**
     * @return array{exists: array{field: non-empty-string, boost?: float, _name?: non-empty-string}}
     */
    public function toArray(): array
    {
        $exists = ['field' => $this->field->name];

        if ($this->boost !== null) {
            $exists['boost'] = $this->boost->value;
        }

        if ($this->name !== null) {
            $exists['_name'] = $this->name->value;
        }

        return ['exists' => $exists];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
