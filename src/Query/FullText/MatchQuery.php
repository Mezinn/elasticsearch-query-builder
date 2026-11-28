<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\FullText;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\Fuzziness;
use Mezinn\ElasticsearchQueryBuilder\Query\MinimumShouldMatch;
use Mezinn\ElasticsearchQueryBuilder\Query\Operator;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\ZeroTermsQuery;

/**
 * Analyses the text and matches documents that contain its terms.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-match-query.html
 */
final readonly class MatchQuery implements FullTextQuery
{
    /**
     * @throws EmptyValueException
     */
    public function __construct(
        private Field $field,
        private string|int|float|bool $query,
        private ?Operator $operator = null,
        private ?MinimumShouldMatch $minimumShouldMatch = null,
        private ?Fuzziness $fuzziness = null,
        private ?string $analyzer = null,
        private ?ZeroTermsQuery $zeroTermsQuery = null,
        private ?Boost $boost = null,
        private ?QueryName $name = null,
    ) {
        if ($analyzer === '') {
            throw EmptyValueException::option('analyzer');
        }
    }

    public function withField(Field $field): self
    {
        return new self($field, $this->query, $this->operator, $this->minimumShouldMatch, $this->fuzziness, $this->analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withQuery(string|int|float|bool $query): self
    {
        return new self($this->field, $query, $this->operator, $this->minimumShouldMatch, $this->fuzziness, $this->analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withOperator(?Operator $operator): self
    {
        return new self($this->field, $this->query, $operator, $this->minimumShouldMatch, $this->fuzziness, $this->analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withMinimumShouldMatch(?MinimumShouldMatch $minimumShouldMatch): self
    {
        return new self($this->field, $this->query, $this->operator, $minimumShouldMatch, $this->fuzziness, $this->analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withFuzziness(?Fuzziness $fuzziness): self
    {
        return new self($this->field, $this->query, $this->operator, $this->minimumShouldMatch, $fuzziness, $this->analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withAnalyzer(?string $analyzer): self
    {
        return new self($this->field, $this->query, $this->operator, $this->minimumShouldMatch, $this->fuzziness, $analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withZeroTermsQuery(?ZeroTermsQuery $zeroTermsQuery): self
    {
        return new self($this->field, $this->query, $this->operator, $this->minimumShouldMatch, $this->fuzziness, $this->analyzer, $zeroTermsQuery, $this->boost, $this->name);
    }

    public function withBoost(?Boost $boost): self
    {
        return new self($this->field, $this->query, $this->operator, $this->minimumShouldMatch, $this->fuzziness, $this->analyzer, $this->zeroTermsQuery, $boost, $this->name);
    }

    public function withName(?QueryName $name): self
    {
        return new self($this->field, $this->query, $this->operator, $this->minimumShouldMatch, $this->fuzziness, $this->analyzer, $this->zeroTermsQuery, $this->boost, $name);
    }

    /**
     * @return array{match: non-empty-array<non-empty-string, array{query: string|int|float|bool, operator?: value-of<Operator>, minimum_should_match?: int|string, fuzziness?: int|string, analyzer?: string, zero_terms_query?: value-of<ZeroTermsQuery>, boost?: float, _name?: non-empty-string}>}
     */
    public function toArray(): array
    {
        $match = ['query' => $this->query];

        if ($this->operator !== null) {
            $match['operator'] = $this->operator->value;
        }

        if ($this->minimumShouldMatch !== null) {
            $match['minimum_should_match'] = $this->minimumShouldMatch->value;
        }

        if ($this->fuzziness !== null) {
            $match['fuzziness'] = $this->fuzziness->value;
        }

        if ($this->analyzer !== null) {
            $match['analyzer'] = $this->analyzer;
        }

        if ($this->zeroTermsQuery !== null) {
            $match['zero_terms_query'] = $this->zeroTermsQuery->value;
        }

        if ($this->boost !== null) {
            $match['boost'] = $this->boost->value;
        }

        if ($this->name !== null) {
            $match['_name'] = $this->name->value;
        }

        return ['match' => [$this->field->name => $match]];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
