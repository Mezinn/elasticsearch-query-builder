<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Aggregation\Aggregations;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\AvgAggregation;
use Mezinn\ElasticsearchQueryBuilder\Aggregation\Metric\MaxAggregation;
use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;
use Mezinn\ElasticsearchQueryBuilder\Field;

it('serializes the aggregations by name', function (): void {
    $aggregations = new Aggregations([
        'average_price' => new AvgAggregation(new Field('price')),
        'highest_price' => new MaxAggregation(new Field('price')),
    ]);

    expect($aggregations)->toSerializeTo(<<<'JSON'
        {"average_price": {"avg": {"field": "price"}}, "highest_price": {"max": {"field": "price"}}}
        JSON);
});

it('serializes no aggregations to an empty object', function (): void {
    expect(new Aggregations())->toSerializeTo('{}')
        ->and((new Aggregations())->toArray())->toBe([]);
});

it('copies itself with an aggregation added or removed', function (): void {
    $aggregations = new Aggregations(['average_price' => new AvgAggregation(new Field('price'))]);

    expect($aggregations->with('highest_price', new MaxAggregation(new Field('price'))))
        ->toSerializeTo('{"average_price": {"avg": {"field": "price"}}, "highest_price": {"max": {"field": "price"}}}')
        ->and($aggregations->without('average_price'))->toSerializeTo('{}')
        ->and($aggregations)->toSerializeTo('{"average_price": {"avg": {"field": "price"}}}');
});

it('does not replace an aggregation silently', function (): void {
    (new Aggregations(['price' => new AvgAggregation(new Field('price'))]))->with('price', new MaxAggregation(new Field('price')));
})->throws(DuplicateKeyException::class, '"price" is already in the aggregations.');

it('rejects names Elasticsearch would read as a path', function (array $aggregations): void {
    new Aggregations($aggregations);
})->with([
    'empty' => [['' => new AvgAggregation(new Field('price'))]],
    'integer' => [[new AvgAggregation(new Field('price'))]],
    'bracket' => [['price[avg]' => new AvgAggregation(new Field('price'))]],
    'path' => [['price>avg' => new AvgAggregation(new Field('price'))]],
])->throws(InvalidNameException::class);
