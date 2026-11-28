<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Search;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\FieldPattern;

/**
 * Which parts of the original document hits return in "_source".
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-fields.html#source-filtering
 */
final readonly class Source
{
    /**
     * @param list<FieldPattern> $includes
     * @param list<FieldPattern> $excludes
     */
    private function __construct(
        private bool $enabled,
        private array $includes,
        private array $excludes,
    ) {}

    /**
     * Hits return no source at all.
     */
    public static function disabled(): self
    {
        return new self(false, [], []);
    }

    /**
     * Hits return only the included fields, without the excluded ones. Without includes,
     * hits return every field but the excluded ones.
     *
     * @param list<FieldPattern> $includes
     * @param list<FieldPattern> $excludes
     *
     * @throws EmptyCollectionException
     */
    public static function filter(array $includes, array $excludes = []): self
    {
        if ($includes === [] && $excludes === []) {
            throw EmptyCollectionException::needsOne('A source filter', 'included or excluded field');
        }

        return new self(true, $includes, $excludes);
    }

    /**
     * @return false|array{includes?: non-empty-list<non-empty-string>, excludes?: non-empty-list<non-empty-string>}
     */
    public function toJsonValue(): bool|array
    {
        if (!$this->enabled) {
            return false;
        }

        $filter = [];

        if ($this->includes !== []) {
            $filter['includes'] = array_map(static fn(FieldPattern $pattern): string => $pattern->pattern, $this->includes);
        }

        if ($this->excludes !== []) {
            $filter['excludes'] = array_map(static fn(FieldPattern $pattern): string => $pattern->pattern, $this->excludes);
        }

        return $filter;
    }
}
