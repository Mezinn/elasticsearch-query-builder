<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Search;

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Node;

/**
 * Returns only the top hit per value of a keyword or numeric field.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/collapse-search-results.html
 */
final readonly class Collapse implements Node
{
    /**
     * @param list<InnerHits> $innerHits other hits of each group, each under its own name
     * @param ?int $maxConcurrentGroupSearches how many groups may load their inner hits at once
     *
     * @throws DuplicateKeyException
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        private Field $field,
        private array $innerHits = [],
        private ?int $maxConcurrentGroupSearches = null,
    ) {
        $names = [];

        foreach ($innerHits as $innerHit) {
            if (isset($names[$innerHit->name])) {
                throw DuplicateKeyException::in('the inner hits of the collapse', $innerHit->name);
            }

            $names[$innerHit->name] = true;
        }

        if ($maxConcurrentGroupSearches !== null && $maxConcurrentGroupSearches < 1) {
            throw ValueOutOfRangeException::notPositive('maximum number of concurrent group searches', $maxConcurrentGroupSearches);
        }
    }

    public function withField(Field $field): self
    {
        return new self($field, $this->innerHits, $this->maxConcurrentGroupSearches);
    }

    /**
     * @param list<InnerHits> $innerHits
     */
    public function withInnerHits(array $innerHits): self
    {
        return new self($this->field, $innerHits, $this->maxConcurrentGroupSearches);
    }

    public function withMaxConcurrentGroupSearches(?int $maxConcurrentGroupSearches): self
    {
        return new self($this->field, $this->innerHits, $maxConcurrentGroupSearches);
    }

    /**
     * @return array{field: non-empty-string, inner_hits?: non-empty-list<array<string, mixed>>, max_concurrent_group_searches?: int}
     */
    public function toArray(): array
    {
        $collapse = ['field' => $this->field->name];

        if ($this->innerHits !== []) {
            $collapse['inner_hits'] = array_map(static fn(InnerHits $innerHits): array => $innerHits->toArray(), $this->innerHits);
        }

        if ($this->maxConcurrentGroupSearches !== null) {
            $collapse['max_concurrent_group_searches'] = $this->maxConcurrentGroupSearches;
        }

        return $collapse;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
