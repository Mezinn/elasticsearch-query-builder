<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore\Weight;

it('holds a non-negative factor', function (): void {
    expect((new Weight(2.5))->value)->toBe(2.5);
});

it('rejects negative and infinite factors', function (float $value): void {
    new Weight($value);
})->with([-1.0, INF, NAN])->throws(ValueOutOfRangeException::class);
