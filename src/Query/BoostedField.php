<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query;

use Mezinn\ElasticsearchQueryBuilder\FieldPattern;

/**
 * A field or pattern of a multi-field query with an optional boost, written as "title^3".
 */
final readonly class BoostedField
{
    public function __construct(
        public FieldPattern $field,
        public ?Boost $boost = null,
    ) {}

    public function withField(FieldPattern $field): self
    {
        return new self($field, $this->boost);
    }

    public function withBoost(?Boost $boost): self
    {
        return new self($this->field, $boost);
    }

    /**
     * @return non-empty-string
     */
    public function toJsonValue(): string
    {
        return $this->boost === null
            ? $this->field->pattern
            : sprintf('%s^%s', $this->field->pattern, $this->boost->value);
    }
}
