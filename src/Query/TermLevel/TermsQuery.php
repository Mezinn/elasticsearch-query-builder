<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\TermLevel;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;

/**
 * Matches documents whose field contains at least one of the exact terms.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-terms-query.html
 */
final readonly class TermsQuery implements TermLevelQuery
{
    /** @var non-empty-list<string|int|float|bool> */
    private array $values;

    /**
     * @param list<string|int|float|bool> $values
     *
     * @throws EmptyCollectionException
     */
    public function __construct(
        private Field $field,
        array $values,
        private ?Boost $boost = null,
        private ?QueryName $name = null,
    ) {
        if ($values === []) {
            throw EmptyCollectionException::needsOne(sprintf('A terms query on "%s"', $field->name), 'value');
        }

        $this->values = $values;
    }

    public function withField(Field $field): self
    {
        return new self($field, $this->values, $this->boost, $this->name);
    }

    /**
     * @param list<string|int|float|bool> $values
     */
    public function withValues(array $values): self
    {
        return new self($this->field, $values, $this->boost, $this->name);
    }

    public function withBoost(?Boost $boost): self
    {
        return new self($this->field, $this->values, $boost, $this->name);
    }

    public function withName(?QueryName $name): self
    {
        return new self($this->field, $this->values, $this->boost, $name);
    }

    /**
     * @return array{terms: non-empty-array<non-empty-string, non-empty-list<string|int|float|bool>|float|non-empty-string>}
     */
    public function toArray(): array
    {
        $terms = [$this->field->name => $this->values];

        if ($this->boost !== null) {
            $terms['boost'] = $this->boost->value;
        }

        if ($this->name !== null) {
            $terms['_name'] = $this->name->value;
        }

        return ['terms' => $terms];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
