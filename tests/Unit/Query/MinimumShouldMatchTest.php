<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Query\MinimumShouldMatch;

it('has the values Elasticsearch accepts', function (MinimumShouldMatch $minimum, int|string $value): void {
    expect($minimum->value)->toBe($value);
})->with([
    [MinimumShouldMatch::count(2), 2],
    [MinimumShouldMatch::count(-1), -1],
    [MinimumShouldMatch::percentage(75), '75%'],
    [MinimumShouldMatch::percentage(-25), '-25%'],
]);

it('keeps percentages between -100 and 100', function (int $percentage): void {
    MinimumShouldMatch::percentage($percentage);
})->with([-101, 101])->throws(ValueOutOfRangeException::class);
