<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Suggest;

use Mezinn\ElasticsearchQueryBuilder\Node;

/**
 * The tags a phrase suggester puts around the corrected terms of a suggestion.
 */
final readonly class SuggestionHighlight implements Node
{
    public function __construct(
        private string $preTag,
        private string $postTag,
    ) {}

    public function withPreTag(string $preTag): self
    {
        return new self($preTag, $this->postTag);
    }

    public function withPostTag(string $postTag): self
    {
        return new self($this->preTag, $postTag);
    }

    /**
     * @return array{pre_tag: string, post_tag: string}
     */
    public function toArray(): array
    {
        return ['pre_tag' => $this->preTag, 'post_tag' => $this->postTag];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
