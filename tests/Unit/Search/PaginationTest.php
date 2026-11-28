<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Search\SearchAfter;
use Mezinn\ElasticsearchQueryBuilder\Search\TrackTotalHits;

it('holds the sort values of the last hit', function (): void {
    expect((new SearchAfter([19.99, 'p-1042', null]))->values)->toBe([19.99, 'p-1042', null]);
});

it('needs at least one sort value', function (): void {
    new SearchAfter([]);
})->throws(EmptyCollectionException::class, 'A search_after needs at least one sort value.');

it('tracks total hits accurately, not at all or up to a limit', function (TrackTotalHits $trackTotalHits, bool|int $value): void {
    expect($trackTotalHits->value)->toBe($value);
})->with([
    [TrackTotalHits::accurately(), true],
    [TrackTotalHits::disabled(), false],
    [TrackTotalHits::upTo(100_000), 100_000],
]);

it('rejects a negative limit of tracked total hits', function (): void {
    TrackTotalHits::upTo(-1);
})->throws(ValueOutOfRangeException::class);
