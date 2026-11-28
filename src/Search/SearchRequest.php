<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Search;

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Highlight\Highlight;
use Mezinn\ElasticsearchQueryBuilder\Node;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use Mezinn\ElasticsearchQueryBuilder\Size;
use Mezinn\ElasticsearchQueryBuilder\Sort\Sort;
use Mezinn\ElasticsearchQueryBuilder\Suggest\Suggest;
use stdClass;

/**
 * The body of a search request: what to match, how to sort and page, and what to return.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-search.html#search-search-api-request-body
 */
final readonly class SearchRequest implements Node
{
    /**
     * @param ?Query $postFilter filters the hits after the aggregations ran, as faceted search needs
     * @param list<Sort> $sort
     * @param ?int $from the offset of the first hit
     * @param ?float $minScore hits with a lower score are left out
     *
     * @throws ValueOutOfRangeException
     * @throws IncompatibleOptionsException
     */
    public function __construct(
        private ?Query $query = null,
        private ?Query $postFilter = null,
        private Aggregations $aggregations = new Aggregations(),
        private array $sort = [],
        private ?int $from = null,
        private ?Size $size = null,
        private ?SearchAfter $searchAfter = null,
        private ?Source $source = null,
        private ?Highlight $highlight = null,
        private ?Collapse $collapse = null,
        private Suggest $suggest = new Suggest(),
        private ?TrackTotalHits $trackTotalHits = null,
        private ?float $minScore = null,
    ) {
        if ($from !== null && $from < 0) {
            throw ValueOutOfRangeException::negative('offset of the first hit', $from);
        }

        if ($searchAfter !== null && $from !== null && $from !== 0) {
            throw IncompatibleOptionsException::because('A search with search_after starts after the given hit: leave "from" out or set it to 0.');
        }

        if ($searchAfter !== null && $sort === []) {
            throw IncompatibleOptionsException::because('A search with search_after needs a sort to compare its values with.');
        }

        if ($minScore !== null && !is_finite($minScore)) {
            throw ValueOutOfRangeException::notFinite('minimum score');
        }
    }

    public function withQuery(?Query $query): self
    {
        return new self($query, $this->postFilter, $this->aggregations, $this->sort, $this->from, $this->size, $this->searchAfter, $this->source, $this->highlight, $this->collapse, $this->suggest, $this->trackTotalHits, $this->minScore);
    }

    public function withPostFilter(?Query $postFilter): self
    {
        return new self($this->query, $postFilter, $this->aggregations, $this->sort, $this->from, $this->size, $this->searchAfter, $this->source, $this->highlight, $this->collapse, $this->suggest, $this->trackTotalHits, $this->minScore);
    }

    public function withAggregations(Aggregations $aggregations): self
    {
        return new self($this->query, $this->postFilter, $aggregations, $this->sort, $this->from, $this->size, $this->searchAfter, $this->source, $this->highlight, $this->collapse, $this->suggest, $this->trackTotalHits, $this->minScore);
    }

    /**
     * @param list<Sort> $sort
     */
    public function withSort(array $sort): self
    {
        return new self($this->query, $this->postFilter, $this->aggregations, $sort, $this->from, $this->size, $this->searchAfter, $this->source, $this->highlight, $this->collapse, $this->suggest, $this->trackTotalHits, $this->minScore);
    }

    public function withFrom(?int $from): self
    {
        return new self($this->query, $this->postFilter, $this->aggregations, $this->sort, $from, $this->size, $this->searchAfter, $this->source, $this->highlight, $this->collapse, $this->suggest, $this->trackTotalHits, $this->minScore);
    }

    public function withSize(?Size $size): self
    {
        return new self($this->query, $this->postFilter, $this->aggregations, $this->sort, $this->from, $size, $this->searchAfter, $this->source, $this->highlight, $this->collapse, $this->suggest, $this->trackTotalHits, $this->minScore);
    }

    public function withSearchAfter(?SearchAfter $searchAfter): self
    {
        return new self($this->query, $this->postFilter, $this->aggregations, $this->sort, $this->from, $this->size, $searchAfter, $this->source, $this->highlight, $this->collapse, $this->suggest, $this->trackTotalHits, $this->minScore);
    }

    public function withSource(?Source $source): self
    {
        return new self($this->query, $this->postFilter, $this->aggregations, $this->sort, $this->from, $this->size, $this->searchAfter, $source, $this->highlight, $this->collapse, $this->suggest, $this->trackTotalHits, $this->minScore);
    }

    public function withHighlight(?Highlight $highlight): self
    {
        return new self($this->query, $this->postFilter, $this->aggregations, $this->sort, $this->from, $this->size, $this->searchAfter, $this->source, $highlight, $this->collapse, $this->suggest, $this->trackTotalHits, $this->minScore);
    }

    public function withCollapse(?Collapse $collapse): self
    {
        return new self($this->query, $this->postFilter, $this->aggregations, $this->sort, $this->from, $this->size, $this->searchAfter, $this->source, $this->highlight, $collapse, $this->suggest, $this->trackTotalHits, $this->minScore);
    }

    public function withSuggest(Suggest $suggest): self
    {
        return new self($this->query, $this->postFilter, $this->aggregations, $this->sort, $this->from, $this->size, $this->searchAfter, $this->source, $this->highlight, $this->collapse, $suggest, $this->trackTotalHits, $this->minScore);
    }

    public function withTrackTotalHits(?TrackTotalHits $trackTotalHits): self
    {
        return new self($this->query, $this->postFilter, $this->aggregations, $this->sort, $this->from, $this->size, $this->searchAfter, $this->source, $this->highlight, $this->collapse, $this->suggest, $trackTotalHits, $this->minScore);
    }

    public function withMinScore(?float $minScore): self
    {
        return new self($this->query, $this->postFilter, $this->aggregations, $this->sort, $this->from, $this->size, $this->searchAfter, $this->source, $this->highlight, $this->collapse, $this->suggest, $this->trackTotalHits, $minScore);
    }

    /**
     * @return array{query?: array<string, mixed>, post_filter?: array<string, mixed>, aggs?: non-empty-array<non-empty-string, array<string, mixed>>, sort?: non-empty-list<array<string, mixed>>, from?: int, size?: int, search_after?: non-empty-list<int|float|string|bool|null>, _source?: bool|array<string, mixed>, highlight?: array<string, mixed>, collapse?: array<string, mixed>, suggest?: non-empty-array<non-empty-string, array<string, mixed>>, track_total_hits?: bool|int, min_score?: float}
     */
    public function toArray(): array
    {
        $request = [];

        if ($this->query !== null) {
            $request['query'] = $this->query->toArray();
        }

        if ($this->postFilter !== null) {
            $request['post_filter'] = $this->postFilter->toArray();
        }

        $aggregations = $this->aggregations->toArray();

        if ($aggregations !== []) {
            $request['aggs'] = $aggregations;
        }

        if ($this->sort !== []) {
            $request['sort'] = array_map(static fn(Sort $sort): array => $sort->toArray(), $this->sort);
        }

        if ($this->from !== null) {
            $request['from'] = $this->from;
        }

        if ($this->size !== null) {
            $request['size'] = $this->size->value;
        }

        if ($this->searchAfter !== null) {
            $request['search_after'] = $this->searchAfter->values;
        }

        if ($this->source !== null) {
            $request['_source'] = $this->source->toJsonValue();
        }

        if ($this->highlight !== null) {
            $request['highlight'] = $this->highlight->toArray();
        }

        if ($this->collapse !== null) {
            $request['collapse'] = $this->collapse->toArray();
        }

        $suggest = $this->suggest->toArray();

        if ($suggest !== []) {
            $request['suggest'] = $suggest;
        }

        if ($this->trackTotalHits !== null) {
            $request['track_total_hits'] = $this->trackTotalHits->value;
        }

        if ($this->minScore !== null) {
            $request['min_score'] = $this->minScore;
        }

        return $request;
    }

    /**
     * @return array<string, mixed>|stdClass
     */
    public function jsonSerialize(): array|stdClass
    {
        $request = $this->toArray();

        return $request === [] ? new stdClass() : $request;
    }
}
