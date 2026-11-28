<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Sort;

use Mezinn\ElasticsearchQueryBuilder\Script\Script;

/**
 * Sorts by the value a script computes for each document.
 */
final readonly class ScriptSort implements Sort
{
    public function __construct(
        private Script $script,
        private ScriptSortType $type,
        private SortOrder $order = SortOrder::Ascending,
    ) {}

    public function withScript(Script $script): self
    {
        return new self($script, $this->type, $this->order);
    }

    public function withType(ScriptSortType $type): self
    {
        return new self($this->script, $type, $this->order);
    }

    public function withOrder(SortOrder $order): self
    {
        return new self($this->script, $this->type, $order);
    }

    /**
     * @return array{_script: array{type: value-of<ScriptSortType>, script: array<string, mixed>, order: value-of<SortOrder>}}
     */
    public function toArray(): array
    {
        return ['_script' => [
            'type' => $this->type->value,
            'script' => $this->script->toArray(),
            'order' => $this->order->value,
        ]];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
