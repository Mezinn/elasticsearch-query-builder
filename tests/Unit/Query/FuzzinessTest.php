<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Query\Fuzziness;

it('has the values Elasticsearch accepts', function (Fuzziness $fuzziness, int|string $value): void {
    expect($fuzziness->value)->toBe($value);
})->with([
    [Fuzziness::auto(), 'AUTO'],
    [Fuzziness::autoBetween(4, 7), 'AUTO:4,7'],
    [Fuzziness::edits(0), 0],
    [Fuzziness::edits(2), 2],
]);

it('allows at most two edits', function (int $edits): void {
    Fuzziness::edits($edits);
})->with([-1, 3])->throws(ValueOutOfRangeException::class);

it('needs ascending term lengths', function (int $low, int $high): void {
    Fuzziness::autoBetween($low, $high);
})->with([[-1, 3], [5, 5], [6, 3]])->throws(ValueOutOfRangeException::class);

it('says which term length is out of order', function (): void {
    Fuzziness::autoBetween(5, 3);
})->throws(ValueOutOfRangeException::class, 'The high term length of the fuzziness must be greater than 5, got 3.');
