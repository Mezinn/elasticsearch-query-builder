<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\TermLevel;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;

/**
 * Matches documents whose field contains a term that starts with the prefix.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-prefix-query.html
 */
final readonly class PrefixQuery implements TermLevelQuery
{
    /** @var non-empty-string */
    private string $prefix;

    /**
     * @throws EmptyValueException
     */
    public function __construct(
        private Field $field,
        string $prefix,
        private ?bool $caseInsensitive = null,
        private ?Boost $boost = null,
        private ?QueryName $name = null,
    ) {
        if ($prefix === '') {
            throw EmptyValueException::option('prefix');
        }

        $this->prefix = $prefix;
    }

    public function withField(Field $field): self
    {
        return new self($field, $this->prefix, $this->caseInsensitive, $this->boost, $this->name);
    }

    public function withPrefix(string $prefix): self
    {
        return new self($this->field, $prefix, $this->caseInsensitive, $this->boost, $this->name);
    }

    public function withCaseInsensitive(?bool $caseInsensitive): self
    {
        return new self($this->field, $this->prefix, $caseInsensitive, $this->boost, $this->name);
    }

    public function withBoost(?Boost $boost): self
    {
        return new self($this->field, $this->prefix, $this->caseInsensitive, $boost, $this->name);
    }

    public function withName(?QueryName $name): self
    {
        return new self($this->field, $this->prefix, $this->caseInsensitive, $this->boost, $name);
    }

    /**
     * @return array{prefix: non-empty-array<non-empty-string, array{value: non-empty-string, case_insensitive?: bool, boost?: float, _name?: non-empty-string}>}
     */
    public function toArray(): array
    {
        $prefix = ['value' => $this->prefix];

        if ($this->caseInsensitive !== null) {
            $prefix['case_insensitive'] = $this->caseInsensitive;
        }

        if ($this->boost !== null) {
            $prefix['boost'] = $this->boost->value;
        }

        if ($this->name !== null) {
            $prefix['_name'] = $this->name->value;
        }

        return ['prefix' => [$this->field->name => $prefix]];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
