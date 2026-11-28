<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Response;

use Mezinn\ElasticsearchQueryBuilder\Exception\UnexpectedResponseException;

/**
 * One matching document.
 */
final readonly class Hit
{
    /**
     * @param ?array<array-key, mixed> $source the original document, or null when the source was not requested
     * @param array<string, list<string>> $highlight the highlighted fragments by field
     * @param list<int|float|string|bool|null> $sort the sort values, for search_after
     * @param list<string> $matchedQueries the names of the queries the document matched
     * @param array<string, Hits> $innerHits
     */
    private function __construct(
        public string $index,
        public string $id,
        public ?float $score,
        public ?array $source,
        public array $highlight,
        public array $sort,
        public array $matchedQueries,
        private array $innerHits,
    ) {}

    /**
     * @internal
     *
     * @throws UnexpectedResponseException
     */
    public static function fromJson(JsonObject $hit): self
    {
        $highlights = $hit->optionalObject('highlight');
        $highlight = [];

        foreach ($highlights->keys() as $field) {
            $highlight[$field] = $highlights->listOfStrings($field);
        }

        $innerHits = array_map(
            static fn(JsonObject $innerHits): Hits => Hits::fromJson($innerHits->object('hits')),
            $hit->optionalObject('inner_hits')->objects(),
        );

        return new self(
            $hit->string('_index'),
            $hit->string('_id'),
            $hit->optionalFloat('_score'),
            $hit->has('_source') ? $hit->object('_source')->toArray() : null,
            $highlight,
            $hit->has('sort') ? $hit->listOfScalars('sort') : [],
            $hit->has('matched_queries') ? $hit->listOfStrings('matched_queries') : [],
            $innerHits,
        );
    }

    /**
     * The inner hits of a collapsed group, or of a nested query, by name.
     *
     * @throws UnexpectedResponseException
     */
    public function innerHits(string $name): Hits
    {
        return $this->innerHits[$name] ?? throw UnexpectedResponseException::missing(sprintf('inner_hits.%s', $name));
    }
}
