<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\BucketOrder;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\CalendarInterval;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\DateHistogramAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\FixedInterval;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Bucket\TimeUnit;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\SumAggregation;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortOrder;

$everyOption = <<<'JSON'
    {
        "date_histogram": {
            "field": "created_at",
            "calendar_interval": "month",
            "format": "yyyy-MM",
            "time_zone": "Europe/Warsaw",
            "min_doc_count": 0,
            "order": [{"_key": "desc"}],
            "keyed": true
        },
        "aggs": {"revenue": {"sum": {"field": "price"}}}
    }
    JSON;

it('serializes a calendar interval', function (): void {
    expect(new DateHistogramAggregation(new Field('created_at'), CalendarInterval::Week))
        ->toSerializeTo('{"date_histogram": {"field": "created_at", "calendar_interval": "week"}}');
});

it('serializes a fixed interval', function (): void {
    expect(new DateHistogramAggregation(new Field('created_at'), new FixedInterval(90, TimeUnit::Minutes)))
        ->toSerializeTo('{"date_histogram": {"field": "created_at", "fixed_interval": "90m"}}');
});

it('serializes every option and the sub-aggregations', function () use ($everyOption): void {
    $aggregation = new DateHistogramAggregation(
        new Field('created_at'),
        CalendarInterval::Month,
        format: 'yyyy-MM',
        timeZone: new DateTimeZone('Europe/Warsaw'),
        minDocCount: 0,
        order: [BucketOrder::byKey(SortOrder::Descending)],
        keyed: true,
        aggregations: new Aggregations(['revenue' => new SumAggregation(new Field('price'))]),
    );

    expect($aggregation)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption): void {
    $aggregation = new DateHistogramAggregation(new Field('updated_at'), new FixedInterval(1, TimeUnit::Days));

    $copy = $aggregation
        ->withField(new Field('created_at'))
        ->withInterval(CalendarInterval::Month)
        ->withFormat('yyyy-MM')
        ->withTimeZone(new DateTimeZone('Europe/Warsaw'))
        ->withMinDocCount(0)
        ->withOrder([BucketOrder::byKey(SortOrder::Descending)])
        ->withKeyed(true)
        ->withAggregations(new Aggregations(['revenue' => new SumAggregation(new Field('price'))]));

    expect($copy)->toSerializeTo($everyOption)
        ->and($aggregation)->toSerializeTo('{"date_histogram": {"field": "updated_at", "fixed_interval": "1d"}}');
});

it('rejects an empty format and a negative minimum document count', function (?string $format, ?int $minDocCount, string $exception): void {
    expect(static fn(): DateHistogramAggregation => new DateHistogramAggregation(new Field('created_at'), CalendarInterval::Day, format: $format, minDocCount: $minDocCount))
        ->toThrow($exception);
})->with([
    ['', null, EmptyValueException::class],
    [null, -1, ValueOutOfRangeException::class],
]);

it('writes fixed intervals as an amount and a unit', function (): void {
    $interval = new FixedInterval(12, TimeUnit::Hours);

    expect($interval->toJsonValue())->toBe('12h')
        ->and($interval->withAmount(30)->withUnit(TimeUnit::Seconds)->toJsonValue())->toBe('30s');
});

it('needs a positive amount for a fixed interval', function (): void {
    new FixedInterval(0, TimeUnit::Days);
})->throws(ValueOutOfRangeException::class, 'The fixed interval must be positive, got 0.');
