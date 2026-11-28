# Elasticsearch query builder

[![CI](https://github.com/Mezinn/elasticsearch-query-builder/actions/workflows/ci.yml/badge.svg)](https://github.com/Mezinn/elasticsearch-query-builder/actions/workflows/ci.yml)

A strictly typed PHP library for the Elasticsearch 8 search DSL. Every clause is its own immutable class named after the clause, every option set is an enum, and every invariant is checked when the object is created. Fluent builders sit on top. A strict reader turns the response into typed hits and aggregation results.

No runtime dependencies besides PHP 8.3. The library builds request bodies and reads response bodies; any client sends them.

```bash
composer require mezinn/elasticsearch-query-builder
```

## Building a request

```php
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\TermsAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Builder\BucketAggregationBuilder;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\AvgAggregation;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Highlight\Builder\HighlightBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\BoolQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\MultiMatchQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\RangeQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MultiMatchType;
use Mezinn\ElasticsearchQueryBuilder\Query\Fuzziness;
use Mezinn\ElasticsearchQueryBuilder\Query\Operator;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\TermQuery;
use Mezinn\ElasticsearchQueryBuilder\Search\Builder\SearchRequestBuilder;
use Mezinn\ElasticsearchQueryBuilder\Size;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortOrder;

$request = SearchRequestBuilder::create()
    ->query(BoolQueryBuilder::create()
        ->must(MultiMatchQueryBuilder::create('running shoes')
            ->field('title', boost: 3)
            ->field('description')
            ->type(MultiMatchType::BestFields)
            ->operator(Operator::And)
            ->fuzziness(Fuzziness::auto()))
        ->filter(new TermQuery(new Field('in_stock'), true))
        ->filter(RangeQueryBuilder::create('price')->greaterThanOrEqualTo(20)->lessThan(150)))
    ->aggregation('brands', BucketAggregationBuilder::create(new TermsAggregation(new Field('brand'), new Size(10)))
        ->aggregation('average_price', new AvgAggregation(new Field('price'))))
    ->highlight(HighlightBuilder::create()->field('title'))
    ->sortBy('price', SortOrder::Descending)
    ->sortBy('id')
    ->size(20)
    ->build();

json_encode($request); // {"query":{"bool":{"must":[{"multi_match":{"query":"running shoes","fields":["title^3","description"],...
```

Wherever a builder takes a query, it also takes a query builder, and the same holds for aggregations and highlights, so requests nest as deep as the DSL does. Every builder step returns a new builder.

The nodes work without builders too. A builder only gathers arguments for the node constructor:

```php
$query = new BoolQuery(
    must: [new MatchQuery(new Field('title'), 'boots', Operator::And)],
    filter: [new RangeQuery(new Field('price'), upperBound: RangeBound::exclusive(150))],
);
```

## Copying

Nodes are `final readonly`. Each constructor argument has a `with*()` method that returns a copy with that argument replaced and runs the checks again:

```php
$term = new TermQuery(new Field('brand'), 'acme');
$boosted = $term->withBoost(new Boost(2.0));   // {"term":{"brand":{"value":"acme","boost":2.0}}}
$plain = $boosted->withBoost(null);            // the boost is gone again
```

Collections (`Aggregations`, `Suggest`, `ScriptParameters`) have `with($name, …)` and `without($name)`. `with()` never replaces an entry silently.

## Sending and reading

`toArray()` returns the native request body and `json_encode()` gives the same JSON. Any client accepts either:

```php
$response = SearchResponse::fromArray(
    $client->search(['index' => 'products', 'body' => $request->toArray()])->asArray(),
);

foreach ($response->hits as $hit) {
    $hit->id;
    $hit->source;
    $hit->highlight['title'];
}

$next = $request->withSearchAfter($response->hits->searchAfter());
```

The reader checks every value it reads. A value of the wrong type fails with its JSON path, for example `Expected an integer at "aggregations.brands.buckets.0.doc_count", got string.` Aggregation results are read on access, as the kind of result the caller asks for: `buckets()`, `bucket()` for filter and nested, `metric()`.

`walk()` goes down nested aggregations to any depth and yields one path per bucket of the last level. Filter and nested levels take part with a `null` key:

```php
foreach ($response->aggregations->walk('categories', 'brands', 'variants', 'colors', 'sizes') as $path) {
    ['categories' => $category, 'brands' => $brand, 'colors' => $color, 'sizes' => $size] = $path->keys();

    $path->leaf()->docCount;
    $path->leaf()->aggregations->metric('average_price')->value;
    $path->bucket('brands')->docCount;
}
```

## Strictness

- One class per clause, named after it: `MultiMatchQuery`, `DateHistogramAggregation`, `FieldSort`. Categories from the Elasticsearch reference are types too: `TermLevelQuery`, `FullTextQuery`, `CompoundQuery`, `JoiningQuery`, `BucketAggregation`, `MetricAggregation`.
- Enumerated options are string-backed enums (`Operator`, `MultiMatchType`, `ScoreMode`, `BoostMode`, `SortOrder`, `CalendarInterval`…). Options with structure are value objects with named constructors: `Fuzziness::autoBetween(3, 6)`, `MinimumShouldMatch::percentage(75)`, `RangeBound::exclusive(100)`, `Missing::last()`, `TrackTotalHits::upTo(10_000)`.
- Field names are `Field` (one concrete field) or `FieldPattern` (wildcards allowed). Boosts, weights, sizes and names are value objects that refuse invalid values.
- Invariants are checked at construction and fail with typed exceptions under `Exception\ExceptionInterface`. Examples: a range without bounds or with crossed bounds, an empty `terms` list, fuzziness on a `phrase` multi_match, `search_after` with an offset or without a sort, a field listed twice in a highlight, aggregation names Elasticsearch would read as paths.
- There is no `array $options`, no `__call` and no traits. Every `toArray()` declares its array shape for PHPStan.

The checks:

- Pint with strict rules
- PHPStan at max level with strict and deprecation rules
- Pest unit tests that compare the exact JSON of every node and builder
- Architecture tests. Nodes must be immutable and every constructor argument must have a `with*()`. Each class must implement the contract its name promises. Nodes must not know about builders, and the request must not know about the response.
- Integration tests that run every clause against Elasticsearch 8.19

## Coverage

| Area | Classes |
|---|---|
| Term-level queries | `term`, `terms`, `range`, `exists`, `prefix` |
| Full-text queries | `match`, `match_phrase`, `multi_match` |
| Compound queries | `bool`, `dis_max`, `constant_score`, `function_score` with `weight`, `field_value_factor`, `script_score`, `random_score`, `gauss`/`exp`/`linear` |
| Joining and other queries | `nested`, `match_all`, `match_none` |
| Bucket aggregations | `terms`, `histogram`, `date_histogram`, `range`, `filter`, `filters`, `nested` |
| Metric aggregations | `avg`, `sum`, `min`, `max`, `cardinality` |
| Sorts | field (with `nested`, `mode`, `missing`, `unmapped_type`), `_score`, `_doc`, `_script` |
| Request | `query`, `post_filter`, `aggs`, `sort`, `from`/`size`, `search_after`, `_source`, `highlight`, `collapse` with `inner_hits`, `suggest` (term, phrase, completion), `track_total_hits`, `min_score` |
| Response | hits, totals, inner hits, buckets, single buckets, metrics, nested walks |

To add a clause, write a `final readonly` class that implements its category interface and has a `with*()` for each constructor argument. The conventions test fails until the class follows these rules.

## Development

Everything runs in Docker; a local PHP is not needed.

```bash
docker compose up -d --wait elasticsearch
```

```bash
docker compose run --rm php composer install
```

```bash
docker compose run --rm php composer check
```

```bash
docker compose run --rm php composer test:integration
```

`composer check` runs the coding standard, static analysis, unit and architecture tests. The integration suite reads `ELASTICSEARCH_URL`.

## License

MIT
