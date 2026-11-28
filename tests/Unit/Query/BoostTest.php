<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;

it('holds a non-negative factor', function (float $value): void {
    expect((new Boost($value))->value)->toBe($value);
})->with([0.0, 0.5, 1.0, 3.0]);

it('rejects a negative factor', function (): void {
    new Boost(-0.1);
})->throws(ValueOutOfRangeException::class, 'The boost must not be negative, got -0.1.');

it('rejects infinity and NaN', function (float $value): void {
    new Boost($value);
})->with([INF, NAN])->throws(ValueOutOfRangeException::class, 'The boost must be a finite number.');
