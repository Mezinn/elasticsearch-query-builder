<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\FullText;

/**
 * How a multi_match query combines the scores of its fields.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-multi-match-query.html#multi-match-types
 */
enum MultiMatchType: string
{
    case BestFields = 'best_fields';
    case MostFields = 'most_fields';
    case CrossFields = 'cross_fields';
    case Phrase = 'phrase';
    case PhrasePrefix = 'phrase_prefix';
    case BoolPrefix = 'bool_prefix';

    public function allowsFuzziness(): bool
    {
        return match ($this) {
            self::BestFields, self::MostFields, self::BoolPrefix => true,
            self::CrossFields, self::Phrase, self::PhrasePrefix => false,
        };
    }
}
