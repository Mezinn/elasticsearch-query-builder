<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query;

use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;

/**
 * The "_name" of a query. Hits list the names of the queries they matched in "matched_queries".
 */
final readonly class QueryName
{
    /** @var non-empty-string */
    public string $value;

    /**
     * @throws InvalidNameException
     */
    public function __construct(string $value)
    {
        if ($value === '' || $value !== trim($value)) {
            throw InvalidNameException::query($value);
        }

        $this->value = $value;
    }
}
