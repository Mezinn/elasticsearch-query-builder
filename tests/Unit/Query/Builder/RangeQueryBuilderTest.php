<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidFieldException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidRangeException;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\RangeQueryBuilder;
use Mezinn\ElasticsearchQueryBuilder\Query\TermLevel\RangeRelation;

it('builds every bound', function (RangeQueryBuilder $builder, string $json): void {
    expect($builder->build())->toSerializeTo(sprintf('{"range": {"price": %s}}', $json));
})->with([
    [RangeQueryBuilder::create('price')->greaterThan(10), '{"gt": 10}'],
    [RangeQueryBuilder::create('price')->greaterThanOrEqualTo(10), '{"gte": 10}'],
    [RangeQueryBuilder::create('price')->lessThan(100), '{"lt": 100}'],
    [RangeQueryBuilder::create('price')->lessThanOrEqualTo(100), '{"lte": 100}'],
]);

it('replaces a bound set before', function (): void {
    expect(RangeQueryBuilder::create('price')->greaterThan(10)->greaterThanOrEqualTo(20)->build())
        ->toSerializeTo('{"range": {"price": {"gte": 20}}}');
});

it('builds every option', function (): void {
    $query = RangeQueryBuilder::create('created_at')
        ->greaterThanOrEqualTo('2026-01-01')
        ->lessThan('2027-01-01')
        ->format('yyyy-MM-dd')
        ->relation(RangeRelation::Intersects)
        ->timeZone(new DateTimeZone('+01:00'))
        ->boost(2)
        ->name('this year')
        ->build();

    expect($query)->toSerializeTo(<<<'JSON'
        {"range": {"created_at": {
            "gte": "2026-01-01",
            "lt": "2027-01-01",
            "format": "yyyy-MM-dd",
            "relation": "INTERSECTS",
            "time_zone": "+01:00",
            "boost": 2.0,
            "_name": "this year"
        }}}
        JSON);
});

it('checks the range when built', function (RangeQueryBuilder $builder): void {
    $builder->build();
})->with([
    'without bounds' => [RangeQueryBuilder::create('price')],
    'with bounds out of order' => [RangeQueryBuilder::create('price')->greaterThan(100)->lessThan(10)],
])->throws(InvalidRangeException::class);

it('checks the field', function (): void {
    RangeQueryBuilder::create('price^2');
})->throws(InvalidFieldException::class);
