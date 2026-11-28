<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Response;

use Mezinn\ElasticsearchQueryBuilder\Exception\UnexpectedResponseException;

/**
 * The number of matching documents, exact or a lower bound.
 */
final readonly class TotalHits
{
    private function __construct(
        public int $value,
        public TotalHitsRelation $relation,
    ) {}

    /**
     * @internal
     *
     * @throws UnexpectedResponseException
     */
    public static function fromJson(JsonObject $total): self
    {
        $relation = TotalHitsRelation::tryFrom($total->string('relation'))
            ?? throw UnexpectedResponseException::type($total->pathOf('relation'), '"eq" or "gte"', $total->string('relation'));

        return new self($total->int('value'), $relation);
    }

    public function isExact(): bool
    {
        return $this->relation === TotalHitsRelation::EqualTo;
    }
}
