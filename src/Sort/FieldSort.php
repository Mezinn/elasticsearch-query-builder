<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Sort;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Field;

/**
 * Sorts by the value of a field.
 */
final readonly class FieldSort implements Sort
{
    /**
     * @param ?string $unmappedType the field type to assume on indices without the field, such as "long"
     *
     * @throws EmptyValueException
     */
    public function __construct(
        private Field $field,
        private SortOrder $order = SortOrder::Ascending,
        private ?SortMode $mode = null,
        private ?Missing $missing = null,
        private ?string $unmappedType = null,
        private ?NestedSort $nested = null,
    ) {
        if ($unmappedType === '') {
            throw EmptyValueException::option('unmapped type');
        }
    }

    public function withField(Field $field): self
    {
        return new self($field, $this->order, $this->mode, $this->missing, $this->unmappedType, $this->nested);
    }

    public function withOrder(SortOrder $order): self
    {
        return new self($this->field, $order, $this->mode, $this->missing, $this->unmappedType, $this->nested);
    }

    public function withMode(?SortMode $mode): self
    {
        return new self($this->field, $this->order, $mode, $this->missing, $this->unmappedType, $this->nested);
    }

    public function withMissing(?Missing $missing): self
    {
        return new self($this->field, $this->order, $this->mode, $missing, $this->unmappedType, $this->nested);
    }

    public function withUnmappedType(?string $unmappedType): self
    {
        return new self($this->field, $this->order, $this->mode, $this->missing, $unmappedType, $this->nested);
    }

    public function withNested(?NestedSort $nested): self
    {
        return new self($this->field, $this->order, $this->mode, $this->missing, $this->unmappedType, $nested);
    }

    /**
     * @return non-empty-array<non-empty-string, array{order: value-of<SortOrder>, mode?: value-of<SortMode>, missing?: int|float|string|bool, unmapped_type?: string, nested?: array<string, mixed>}>
     */
    public function toArray(): array
    {
        $sort = ['order' => $this->order->value];

        if ($this->mode !== null) {
            $sort['mode'] = $this->mode->value;
        }

        if ($this->missing !== null) {
            $sort['missing'] = $this->missing->value;
        }

        if ($this->unmappedType !== null) {
            $sort['unmapped_type'] = $this->unmappedType;
        }

        if ($this->nested !== null) {
            $sort['nested'] = $this->nested->toArray();
        }

        return [$this->field->name => $sort];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
