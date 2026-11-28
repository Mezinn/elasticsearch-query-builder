<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Size;

it('holds a non-negative number', function (int $value): void {
    expect((new Size($value))->value)->toBe($value);
})->with([0, 1, 10_000]);

it('rejects a negative number', function (): void {
    new Size(-1);
})->throws(ValueOutOfRangeException::class, 'The size must not be negative, got -1.');
