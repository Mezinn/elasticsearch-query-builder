<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Sort\ScoreSort;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortOrder;

it('sorts the best match first by default', function (): void {
    expect(new ScoreSort())->toSerializeTo('{"_score": {"order": "desc"}}');
});

it('copies itself with another order', function (): void {
    expect((new ScoreSort())->withOrder(SortOrder::Ascending))->toSerializeTo('{"_score": {"order": "asc"}}');
});
