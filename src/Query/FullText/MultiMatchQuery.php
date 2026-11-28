<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\FullText;

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\BoostedField;
use Mezinn\ElasticsearchQueryBuilder\Query\Fuzziness;
use Mezinn\ElasticsearchQueryBuilder\Query\MinimumShouldMatch;
use Mezinn\ElasticsearchQueryBuilder\Query\Operator;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\ZeroTermsQuery;

/**
 * Runs a match query on several fields and combines the scores as the type says.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/query-dsl-multi-match-query.html
 */
final readonly class MultiMatchQuery implements FullTextQuery
{
    /** @var non-empty-list<BoostedField> */
    private array $fields;

    /**
     * @param list<BoostedField> $fields
     * @param ?float $tieBreaker how much the scores of the other fields add to the best one, from 0.0 to 1.0
     *
     * @throws EmptyCollectionException
     * @throws DuplicateKeyException
     * @throws IncompatibleOptionsException
     * @throws ValueOutOfRangeException
     * @throws EmptyValueException
     */
    public function __construct(
        private string $query,
        array $fields,
        private ?MultiMatchType $type = null,
        private ?Operator $operator = null,
        private ?MinimumShouldMatch $minimumShouldMatch = null,
        private ?Fuzziness $fuzziness = null,
        private ?float $tieBreaker = null,
        private ?string $analyzer = null,
        private ?ZeroTermsQuery $zeroTermsQuery = null,
        private ?Boost $boost = null,
        private ?QueryName $name = null,
    ) {
        if ($fields === []) {
            throw EmptyCollectionException::needsOne('A multi_match query', 'field');
        }

        $patterns = [];

        foreach ($fields as $field) {
            if (isset($patterns[$field->field->pattern])) {
                throw DuplicateKeyException::in('the multi_match query', $field->field->pattern);
            }

            $patterns[$field->field->pattern] = true;
        }

        if ($fuzziness !== null && $type !== null && !$type->allowsFuzziness()) {
            throw IncompatibleOptionsException::because(sprintf('A multi_match query of type "%s" does not support fuzziness.', $type->value));
        }

        if ($tieBreaker !== null && ($tieBreaker < 0.0 || $tieBreaker > 1.0)) {
            throw ValueOutOfRangeException::notBetween('tie breaker', $tieBreaker, 0.0, 1.0);
        }

        if ($analyzer === '') {
            throw EmptyValueException::option('analyzer');
        }

        $this->fields = $fields;
    }

    public function withQuery(string $query): self
    {
        return new self($query, $this->fields, $this->type, $this->operator, $this->minimumShouldMatch, $this->fuzziness, $this->tieBreaker, $this->analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    /**
     * @param list<BoostedField> $fields
     */
    public function withFields(array $fields): self
    {
        return new self($this->query, $fields, $this->type, $this->operator, $this->minimumShouldMatch, $this->fuzziness, $this->tieBreaker, $this->analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withType(?MultiMatchType $type): self
    {
        return new self($this->query, $this->fields, $type, $this->operator, $this->minimumShouldMatch, $this->fuzziness, $this->tieBreaker, $this->analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withOperator(?Operator $operator): self
    {
        return new self($this->query, $this->fields, $this->type, $operator, $this->minimumShouldMatch, $this->fuzziness, $this->tieBreaker, $this->analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withMinimumShouldMatch(?MinimumShouldMatch $minimumShouldMatch): self
    {
        return new self($this->query, $this->fields, $this->type, $this->operator, $minimumShouldMatch, $this->fuzziness, $this->tieBreaker, $this->analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withFuzziness(?Fuzziness $fuzziness): self
    {
        return new self($this->query, $this->fields, $this->type, $this->operator, $this->minimumShouldMatch, $fuzziness, $this->tieBreaker, $this->analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withTieBreaker(?float $tieBreaker): self
    {
        return new self($this->query, $this->fields, $this->type, $this->operator, $this->minimumShouldMatch, $this->fuzziness, $tieBreaker, $this->analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withAnalyzer(?string $analyzer): self
    {
        return new self($this->query, $this->fields, $this->type, $this->operator, $this->minimumShouldMatch, $this->fuzziness, $this->tieBreaker, $analyzer, $this->zeroTermsQuery, $this->boost, $this->name);
    }

    public function withZeroTermsQuery(?ZeroTermsQuery $zeroTermsQuery): self
    {
        return new self($this->query, $this->fields, $this->type, $this->operator, $this->minimumShouldMatch, $this->fuzziness, $this->tieBreaker, $this->analyzer, $zeroTermsQuery, $this->boost, $this->name);
    }

    public function withBoost(?Boost $boost): self
    {
        return new self($this->query, $this->fields, $this->type, $this->operator, $this->minimumShouldMatch, $this->fuzziness, $this->tieBreaker, $this->analyzer, $this->zeroTermsQuery, $boost, $this->name);
    }

    public function withName(?QueryName $name): self
    {
        return new self($this->query, $this->fields, $this->type, $this->operator, $this->minimumShouldMatch, $this->fuzziness, $this->tieBreaker, $this->analyzer, $this->zeroTermsQuery, $this->boost, $name);
    }

    /**
     * @return array{multi_match: array{query: string, fields: non-empty-list<non-empty-string>, type?: value-of<MultiMatchType>, operator?: value-of<Operator>, minimum_should_match?: int|string, fuzziness?: int|string, tie_breaker?: float, analyzer?: string, zero_terms_query?: value-of<ZeroTermsQuery>, boost?: float, _name?: non-empty-string}}
     */
    public function toArray(): array
    {
        $multiMatch = [
            'query' => $this->query,
            'fields' => array_map(static fn(BoostedField $field): string => $field->toJsonValue(), $this->fields),
        ];

        if ($this->type !== null) {
            $multiMatch['type'] = $this->type->value;
        }

        if ($this->operator !== null) {
            $multiMatch['operator'] = $this->operator->value;
        }

        if ($this->minimumShouldMatch !== null) {
            $multiMatch['minimum_should_match'] = $this->minimumShouldMatch->value;
        }

        if ($this->fuzziness !== null) {
            $multiMatch['fuzziness'] = $this->fuzziness->value;
        }

        if ($this->tieBreaker !== null) {
            $multiMatch['tie_breaker'] = $this->tieBreaker;
        }

        if ($this->analyzer !== null) {
            $multiMatch['analyzer'] = $this->analyzer;
        }

        if ($this->zeroTermsQuery !== null) {
            $multiMatch['zero_terms_query'] = $this->zeroTermsQuery->value;
        }

        if ($this->boost !== null) {
            $multiMatch['boost'] = $this->boost->value;
        }

        if ($this->name !== null) {
            $multiMatch['_name'] = $this->name->value;
        }

        return ['multi_match' => $multiMatch];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
