<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Search\Builder;

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Builder\AggregationBuilder;
use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidFieldException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\FieldPattern;
use Mezinn\ElasticsearchQueryBuilder\Highlight\Builder\HighlightBuilder;
use Mezinn\ElasticsearchQueryBuilder\Highlight\Highlight;
use Mezinn\ElasticsearchQueryBuilder\NodeBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\QueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use Mezinn\ElasticsearchQueryBuilder\Search\Collapse;
use Mezinn\ElasticsearchQueryBuilder\Search\InnerHits;
use Mezinn\ElasticsearchQueryBuilder\Search\SearchAfter;
use Mezinn\ElasticsearchQueryBuilder\Search\SearchRequest;
use Mezinn\ElasticsearchQueryBuilder\Search\Source;
use Mezinn\ElasticsearchQueryBuilder\Search\TrackTotalHits;
use Mezinn\ElasticsearchQueryBuilder\Size;
use Mezinn\ElasticsearchQueryBuilder\Sort\FieldSort;
use Mezinn\ElasticsearchQueryBuilder\Sort\Sort;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortOrder;
use Mezinn\ElasticsearchQueryBuilder\Suggest\Suggest;
use Mezinn\ElasticsearchQueryBuilder\Suggest\Suggester;

/**
 * The entry point: sets the parts of a search request one by one and takes builders for each part.
 */
final class SearchRequestBuilder implements NodeBuilder
{
    private ?Query $query = null;

    private ?Query $postFilter = null;

    private Aggregations $aggregations;

    /** @var list<Sort> */
    private array $sort = [];

    private ?int $from = null;

    private ?Size $size = null;

    private ?SearchAfter $searchAfter = null;

    private ?Source $source = null;

    private ?Highlight $highlight = null;

    private ?Collapse $collapse = null;

    private Suggest $suggest;

    private ?TrackTotalHits $trackTotalHits = null;

    private ?float $minScore = null;

    private function __construct()
    {
        $this->aggregations = new Aggregations();
        $this->suggest = new Suggest();
    }

    public static function create(): self
    {
        return new self();
    }

    public function query(Query|QueryBuilder $query): self
    {
        $builder = clone $this;
        $builder->query = $query instanceof QueryBuilder ? $query->build() : $query;

        return $builder;
    }

    /**
     * Filters the hits after the aggregations ran: facets keep counting the documents it removes.
     */
    public function postFilter(Query|QueryBuilder $query): self
    {
        $builder = clone $this;
        $builder->postFilter = $query instanceof QueryBuilder ? $query->build() : $query;

        return $builder;
    }

    /**
     * @throws InvalidNameException
     * @throws DuplicateKeyException
     */
    public function aggregation(string $name, Aggregation|AggregationBuilder $aggregation): self
    {
        $builder = clone $this;
        $builder->aggregations = $this->aggregations->with($name, $aggregation instanceof AggregationBuilder ? $aggregation->build() : $aggregation);

        return $builder;
    }

    /**
     * Appends sorts. Hits are ordered by the first sort, ties by the next one and so on.
     */
    public function sort(Sort ...$sorts): self
    {
        $builder = clone $this;
        $builder->sort = [...$this->sort, ...array_values($sorts)];

        return $builder;
    }

    /**
     * Appends a sort by the value of a field.
     *
     * @throws InvalidFieldException
     */
    public function sortBy(string $field, SortOrder $order = SortOrder::Ascending): self
    {
        return $this->sort(new FieldSort(new Field($field), $order));
    }

    public function from(int $from): self
    {
        $builder = clone $this;
        $builder->from = $from;

        return $builder;
    }

    /**
     * @throws ValueOutOfRangeException
     */
    public function size(int $size): self
    {
        $builder = clone $this;
        $builder->size = new Size($size);

        return $builder;
    }

    /**
     * Sets from and size for a page, counted from 1.
     *
     * @throws ValueOutOfRangeException
     */
    public function page(int $page, int $hitsPerPage): self
    {
        if ($page < 1) {
            throw ValueOutOfRangeException::notPositive('page number', $page);
        }

        return $this->from(($page - 1) * $hitsPerPage)->size($hitsPerPage);
    }

    /**
     * @param int|float|string|bool|null ...$values the sort values of the last hit of the previous page
     *
     * @throws EmptyCollectionException
     */
    public function searchAfter(int|float|string|bool|null ...$values): self
    {
        $builder = clone $this;
        $builder->searchAfter = new SearchAfter(array_values($values));

        return $builder;
    }

    /**
     * Returns only these fields of the source. The patterns may contain "*".
     *
     * @throws InvalidFieldException
     * @throws EmptyCollectionException
     */
    public function sourceIncludes(string ...$patterns): self
    {
        return $this->source(Source::filter(self::patterns($patterns)));
    }

    /**
     * Returns the source without these fields. The patterns may contain "*".
     *
     * @throws InvalidFieldException
     * @throws EmptyCollectionException
     */
    public function sourceExcludes(string ...$patterns): self
    {
        return $this->source(Source::filter([], self::patterns($patterns)));
    }

    public function source(Source $source): self
    {
        $builder = clone $this;
        $builder->source = $source;

        return $builder;
    }

    public function highlight(Highlight|HighlightBuilder $highlight): self
    {
        $builder = clone $this;
        $builder->highlight = $highlight instanceof HighlightBuilder ? $highlight->build() : $highlight;

        return $builder;
    }

    /**
     * Returns the top hit per value of the field, with the inner hits of each group.
     *
     * @throws InvalidFieldException
     * @throws DuplicateKeyException
     */
    public function collapse(string $field, InnerHits ...$innerHits): self
    {
        $builder = clone $this;
        $builder->collapse = new Collapse(new Field($field), array_values($innerHits));

        return $builder;
    }

    /**
     * @throws InvalidNameException
     * @throws DuplicateKeyException
     */
    public function suggest(string $name, Suggester $suggester): self
    {
        $builder = clone $this;
        $builder->suggest = $this->suggest->with($name, $suggester);

        return $builder;
    }

    public function trackTotalHits(TrackTotalHits $trackTotalHits): self
    {
        $builder = clone $this;
        $builder->trackTotalHits = $trackTotalHits;

        return $builder;
    }

    public function minScore(float $minScore): self
    {
        $builder = clone $this;
        $builder->minScore = $minScore;

        return $builder;
    }

    /**
     * @throws ValueOutOfRangeException
     * @throws IncompatibleOptionsException
     */
    public function build(): SearchRequest
    {
        return new SearchRequest(
            $this->query,
            $this->postFilter,
            $this->aggregations,
            $this->sort,
            $this->from,
            $this->size,
            $this->searchAfter,
            $this->source,
            $this->highlight,
            $this->collapse,
            $this->suggest,
            $this->trackTotalHits,
            $this->minScore,
        );
    }

    /**
     * @param array<string> $patterns
     *
     * @return list<FieldPattern>
     *
     * @throws InvalidFieldException
     */
    private static function patterns(array $patterns): array
    {
        return array_values(array_map(static fn(string $pattern): FieldPattern => new FieldPattern($pattern), $patterns));
    }
}
