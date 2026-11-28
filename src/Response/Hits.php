<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Response;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Mezinn\ElasticsearchQueryBuilder\Exception\UnexpectedResponseException;
use Mezinn\ElasticsearchQueryBuilder\Search\SearchAfter;

/**
 * The "hits" of a response: the total, the best score and the hits of the page.
 *
 * @implements IteratorAggregate<int, Hit>
 */
final readonly class Hits implements IteratorAggregate, Countable
{
    /**
     * @param ?TotalHits $total null when the request did not track total hits
     * @param list<Hit> $hits
     */
    private function __construct(
        public ?TotalHits $total,
        public ?float $maxScore,
        public array $hits,
    ) {}

    /**
     * @internal
     *
     * @throws UnexpectedResponseException
     */
    public static function fromJson(JsonObject $hits): self
    {
        return new self(
            $hits->has('total') ? TotalHits::fromJson($hits->object('total')) : null,
            $hits->optionalFloat('max_score'),
            array_map(static fn(JsonObject $hit): Hit => Hit::fromJson($hit), $hits->listOfObjects('hits')),
        );
    }

    /**
     * Where the next page starts: after the last hit of this one. Null when there is no hit
     * or the hits were not sorted.
     */
    public function searchAfter(): ?SearchAfter
    {
        $hits = $this->hits;
        $last = array_pop($hits);

        return $last === null || $last->sort === [] ? null : new SearchAfter($last->sort);
    }

    /**
     * @return ArrayIterator<int, Hit>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->hits);
    }

    public function count(): int
    {
        return count($this->hits);
    }
}
