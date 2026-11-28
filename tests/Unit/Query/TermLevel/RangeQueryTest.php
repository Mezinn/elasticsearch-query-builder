<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidRangeException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\RangeBound;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\RangeQuery;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\RangeRelation;

it('maps inclusive and exclusive bounds to gte, gt, lte and lt', function (RangeBound $lower, RangeBound $upper, string $json): void {
    expect(new RangeQuery(new Field('price'), $lower, $upper))->toSerializeTo(sprintf('{"range": {"price": %s}}', $json));
})->with([
    [RangeBound::inclusive(10), RangeBound::inclusive(100), '{"gte": 10, "lte": 100}'],
    [RangeBound::exclusive(10), RangeBound::exclusive(100), '{"gt": 10, "lt": 100}'],
    [RangeBound::inclusive(9.99), RangeBound::exclusive(100), '{"gte": 9.99, "lt": 100}'],
]);

it('accepts a single bound', function (): void {
    expect(new RangeQuery(new Field('price'), lowerBound: RangeBound::exclusive(0)))
        ->toSerializeTo('{"range": {"price": {"gt": 0}}}')
        ->and(new RangeQuery(new Field('price'), upperBound: RangeBound::inclusive(50)))
        ->toSerializeTo('{"range": {"price": {"lte": 50}}}');
});

it('formats dates in RFC 3339 and passes date math through', function (): void {
    $query = new RangeQuery(
        new Field('created_at'),
        RangeBound::inclusive(new DateTimeImmutable('2026-01-31 12:30:00.250', new DateTimeZone('+01:00'))),
        RangeBound::exclusive('now/d'),
    );

    expect($query)->toSerializeTo(<<<'JSON'
        {"range": {"created_at": {"gte": "2026-01-31T12:30:00.250+01:00", "lt": "now/d"}}}
        JSON);
});

it('serializes every option', function (): void {
    $query = new RangeQuery(
        new Field('created_at'),
        RangeBound::inclusive('2026-01-01'),
        RangeBound::inclusive('2026-12-31'),
        format: 'yyyy-MM-dd',
        relation: RangeRelation::Within,
        timeZone: new DateTimeZone('Europe/Berlin'),
        boost: new Boost(2.0),
        name: new QueryName('this year'),
    );

    expect($query)->toSerializeTo(<<<'JSON'
        {"range": {"created_at": {
            "gte": "2026-01-01",
            "lte": "2026-12-31",
            "format": "yyyy-MM-dd",
            "relation": "WITHIN",
            "time_zone": "Europe/Berlin",
            "boost": 2.0,
            "_name": "this year"
        }}}
        JSON);
});

it('needs a bound', function (): void {
    new RangeQuery(new Field('price'));
})->throws(InvalidRangeException::class, 'A range query on "price" needs a lower bound, an upper bound or both.');

it('rejects ranges that match nothing', function (RangeBound $lower, RangeBound $upper): void {
    new RangeQuery(new Field('price'), $lower, $upper);
})->with([
    [RangeBound::inclusive(100), RangeBound::inclusive(10)],
    [RangeBound::inclusive(10), RangeBound::exclusive(10)],
    [RangeBound::exclusive(10.0), RangeBound::inclusive(10)],
    [RangeBound::inclusive(new DateTimeImmutable('2026-02-01')), RangeBound::inclusive(new DateTimeImmutable('2026-01-01'))],
])->throws(InvalidRangeException::class, 'A range query on "price" matches nothing: its lower bound is not below its upper bound.');

it('accepts a range of a single value', function (): void {
    expect(new RangeQuery(new Field('price'), RangeBound::inclusive(10), RangeBound::inclusive(10.0)))
        ->toSerializeTo('{"range": {"price": {"gte": 10, "lte": 10.0}}}');
});

it('leaves the order of string bounds to Elasticsearch', function (): void {
    expect(new RangeQuery(new Field('created_at'), RangeBound::inclusive('now'), RangeBound::inclusive('now-1d')))
        ->toSerializeTo('{"range": {"created_at": {"gte": "now", "lte": "now-1d"}}}');
});

it('rejects an empty date format', function (): void {
    new RangeQuery(new Field('created_at'), RangeBound::inclusive('2026'), format: '');
})->throws(EmptyValueException::class, 'The date format must not be empty.');

it('rejects bounds that are not finite', function (): void {
    RangeBound::inclusive(INF);
})->throws(ValueOutOfRangeException::class, 'The range bound must be a finite number.');

it('copies itself with any option changed', function (): void {
    $query = new RangeQuery(new Field('price'), RangeBound::inclusive(10));

    $copy = $query
        ->withField(new Field('created_at'))
        ->withLowerBound(RangeBound::inclusive('2026-01-01'))
        ->withUpperBound(RangeBound::inclusive('2026-12-31'))
        ->withFormat('yyyy-MM-dd')
        ->withRelation(RangeRelation::Within)
        ->withTimeZone(new DateTimeZone('Europe/Berlin'))
        ->withBoost(new Boost(2.0))
        ->withName(new QueryName('this year'));

    expect($copy)->toSerializeTo(<<<'JSON'
        {"range": {"created_at": {
            "gte": "2026-01-01",
            "lte": "2026-12-31",
            "format": "yyyy-MM-dd",
            "relation": "WITHIN",
            "time_zone": "Europe/Berlin",
            "boost": 2.0,
            "_name": "this year"
        }}}
        JSON)
        ->and($query)->toSerializeTo('{"range": {"price": {"gte": 10}}}');
});

it('checks the bounds of a copy', function (): void {
    (new RangeQuery(new Field('price'), RangeBound::inclusive(10)))->withLowerBound(null);
})->throws(InvalidRangeException::class);
