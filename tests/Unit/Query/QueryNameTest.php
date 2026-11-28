<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;
use Mezinn\ElasticsearchQueryBuilder\Query\QueryName;

it('holds a name', function (): void {
    expect((new QueryName('in stock'))->value)->toBe('in stock');
});

it('rejects empty names and surrounding spaces', function (string $name): void {
    new QueryName($name);
})->with(['', ' ', ' brand', 'brand '])->throws(InvalidNameException::class);
